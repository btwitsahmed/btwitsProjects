<?php
/**
 * Payments through Paymob. The customer types their card on Paymob's own page, so card numbers never reach this site.
 *
 *   1. payment.php asks Paymob for a payment (create_payment) and sends the customer to Paymob's page.
 *   2. Paymob tells payment_callback.php what happened, server to server. Only this message makes someone Premium.
 *   3. Paymob sends the customer back to payment_result.php, which shows what our database says.
 *
 * Docs: https://developers.paymob.com/paymob-docs/developers/intention-apis/create-intention
 */
require_once __DIR__ . '/session.php';

const PREMIUM_CENTS = 20000; // 200 EGP. Subscriptions.html shows this price too
const CURRENCY = 'EGP';

class PaymentError extends Exception
{
}

/** Paymob's settings, or null while they are not filled in. */
function paymob(): ?array
{
    $paymob = config('paymob');
    foreach (['secret_key', 'public_key', 'hmac_secret', 'integration_ids'] as $name) {
        if (empty($paymob[$name])) {
            return null;
        }
    }
    return config('site_url') ? $paymob : null;
}

/** The signed-in customer with their account, or a trip to the sign-in page. */
function require_customer(): array
{
    $customer = empty($_SESSION['user_id']) ? null : first_row(
        'SELECT a.account_id, a.subscription, u.name, u.user_mail, u.user_phone
         FROM account a JOIN user u ON u.user_id = a.user_id WHERE a.user_id = ? AND a.username = ?',
        [$_SESSION['user_id'], $_SESSION['username']]
    );
    if (!$customer) {
        unset($_SESSION['user_id'], $_SESSION['username']);
        $_SESSION['next'] = 'payment.php';
        flash('Sign in or create an account first.');
        redirect('signin-up.php');
    }
    return $customer;
}

/** Registers a payment with Paymob and returns the address of its payment page. */
function create_payment(int $account_id, array $billing): string
{
    $paymob = paymob();
    $reference = bin2hex(random_bytes(16));
    query(
        'INSERT INTO payment (account_id, reference, amount_cents, currency) VALUES (?, ?, ?, ?)',
        [$account_id, $reference, PREMIUM_CENTS, CURRENCY]
    );

    $request = curl_init(($paymob['api_url'] ?? 'https://accept.paymob.com') . '/v1/intention/');
    curl_setopt_array($request, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Token ' . $paymob['secret_key']],
        CURLOPT_POSTFIELDS => json_encode([
            'amount' => PREMIUM_CENTS,
            'currency' => CURRENCY,
            'payment_methods' => $paymob['integration_ids'],
            'items' => [['name' => 'Safarny Premium', 'amount' => PREMIUM_CENTS, 'quantity' => 1]],
            'billing_data' => $billing,
            'special_reference' => $reference,
            'expiration' => 3600,
            'notification_url' => config('site_url') . '/payment_callback.php',
            'redirection_url' => config('site_url') . '/payment_result.php',
        ]),
    ]);
    $body = curl_exec($request);
    $status = curl_getinfo($request, CURLINFO_RESPONSE_CODE);
    $answer = is_string($body) ? json_decode($body, true) : null;
    if ($status !== 201 || empty($answer['client_secret']) || empty($answer['intention_order_id'])) {
        query("UPDATE payment SET status = 'failed' WHERE reference = ?", [$reference]);
        error_log("Paymob refused payment $reference: status $status " . curl_error($request) . ' ' . substr((string) $body, 0, 500));
        throw new PaymentError('Paymob did not accept the request.');
    }
    query('UPDATE payment SET paymob_order_id = ? WHERE reference = ?', [$answer['intention_order_id'], $reference]);

    return ($paymob['checkout_url'] ?? 'https://eg.checkout.paymob.com/') . '?'
        . http_build_query(['publicKey' => $paymob['public_key'], 'clientSecret' => $answer['client_secret']]);
}

/** The text that Paymob signs: these values, in this order, with nothing between them. */
function paymob_signed_text(array $transaction): string
{
    $text = '';
    foreach ([
        'amount_cents', 'created_at', 'currency', 'error_occured', 'has_parent_transaction', 'id', 'integration_id',
        'is_3d_secure', 'is_auth', 'is_capture', 'is_refunded', 'is_standalone_payment', 'is_voided', 'order.id',
        'owner', 'pending', 'source_data.pan', 'source_data.sub_type', 'source_data.type', 'success',
    ] as $path) {
        $value = $transaction;
        foreach (explode('.', $path) as $step) {
            $value = is_array($value) ? ($value[$step] ?? null) : null;
        }
        $text .= is_bool($value) ? ($value ? 'true' : 'false') : (is_scalar($value) ? $value : '');
    }
    return $text;
}

/**
 * Records what Paymob says about a transaction. Its signature must have been checked.
 *
 * Every decision here uses signed values only. The customer's own browser gets a valid signature for them too, so
 * someone could send a real signature together with other values that they changed.
 */
function record_transaction(array $transaction): void
{
    if ($transaction['pending']) {
        return; // not decided yet, another message follows
    }
    db()->begin_transaction();
    try {
        // FOR UPDATE makes a second message about the same payment wait for this one.
        $payment = first_row('SELECT * FROM payment WHERE paymob_order_id = ? FOR UPDATE', [$transaction['order']['id']]);
        if (!$payment) {
            error_log("Paymob: no payment for order {$transaction['order']['id']}");
            db()->rollback();
            return;
        }

        // A refund or cancellation marks the first transaction, or comes as a new one that has a parent.
        $child = $transaction['has_parent_transaction'];
        $undone = $transaction['is_refunded'] || $transaction['is_voided']
            || ($child && $transaction['success'] && !$transaction['is_capture']);
        $right_price = (int) $transaction['amount_cents'] === (int) $payment['amount_cents']
            && $transaction['currency'] === $payment['currency'];

        if ($undone && $payment['status'] === 'paid') {
            query("UPDATE payment SET status = 'refunded' WHERE payment_id = ?", [$payment['payment_id']]);
            if (!first_row("SELECT 1 FROM payment WHERE account_id = ? AND status = 'paid'", [$payment['account_id']])) {
                query("UPDATE account SET subscription = '' WHERE account_id = ?", [$payment['account_id']]);
            }
        } elseif (!$undone && !$child && $transaction['success'] && in_array($payment['status'], ['pending', 'failed'], true)) {
            // 'refunded' is not in that list, so sending an old success message again cannot bring Premium back.
            if (!$right_price) {
                error_log("Paymob: payment {$payment['payment_id']} has the wrong amount or currency");
            } else {
                query(
                    "UPDATE payment SET status = 'paid', transaction_id = ?, paid_at = NOW() WHERE payment_id = ?",
                    [$transaction['id'], $payment['payment_id']]
                );
                query("UPDATE account SET subscription = 'premium' WHERE account_id = ?", [$payment['account_id']]);
            }
        } elseif (!$undone && !$child && !$transaction['success'] && $payment['status'] === 'pending') {
            query("UPDATE payment SET status = 'failed' WHERE payment_id = ?", [$payment['payment_id']]);
        }
        db()->commit();
    } catch (Throwable $error) {
        db()->rollback();
        throw $error;
    }
}
