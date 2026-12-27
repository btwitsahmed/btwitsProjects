<?php
require_once __DIR__ . '/includes/payments.php';
$customer = require_customer();
$paymob = paymob();
$premium = $customer['subscription'] === 'premium';

[$first, $last] = explode(' ', trim($customer['name']), 2) + ['', ''];
$billing = ['first_name' => $first, 'last_name' => $last, 'email' => $customer['user_mail'], 'phone_number' => $customer['user_phone']];

$problem = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_own_form();
    foreach (array_keys($billing) as $field) {
        $billing[$field] = posted($field);
    }
    $problem = match (true) {
        $premium => 'You already have Premium.',
        !$paymob => 'Payments are not open yet.',
        in_array('', $billing, true) => 'Fill in every field.',
        max(mb_strlen($billing['first_name']), mb_strlen($billing['last_name'])) > 50 => 'Names can have at most 50 characters.',
        !filter_var($billing['email'], FILTER_VALIDATE_EMAIL) => 'Check the email address.',
        !preg_match('/^\+?[0-9 ()-]{8,20}$/', $billing['phone_number']) => 'Check the phone number.',
        default => null,
    };
    if (!$problem) {
        try {
            redirect(create_payment((int) $customer['account_id'], $billing));
        } catch (PaymentError) {
            $problem = 'We could not reach the payment provider. You have not been charged. Try again in a few minutes.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment | Safarny</title>
    <link rel="stylesheet" href="css/Payment.css">
</head>
<body>
    <div class="container">
        <div class="box">
            <a href="Subscriptions.html" class="back">Back to plans</a>
            <h1>Safarny Premium</h1>
<?php if ($premium): ?>
            <p>You have Premium.</p>
<?php elseif (!$paymob): ?>
            <p>Payments are not open yet.</p>
<?php else: ?>
            <p class="amount"><?= number_format(PREMIUM_CENTS / 100) ?> <?= CURRENCY ?></p>
            <p>One payment. It does not renew by itself.</p>
<?php if ($problem): ?>
            <p class="problem" role="alert"><?= e($problem) ?></p>
<?php endif ?>
            <form method="post">
                <?= form_token() ?>

                <div class="flex">
                    <label>First name<input type="text" name="first_name" value="<?= e($billing['first_name']) ?>" maxlength="50" autocomplete="given-name" required></label>
                    <label>Last name<input type="text" name="last_name" value="<?= e($billing['last_name']) ?>" maxlength="50" autocomplete="family-name" required></label>
                </div>
                <label>Email<input type="email" name="email" value="<?= e($billing['email']) ?>" autocomplete="email" required></label>
                <label>Phone<input type="tel" name="phone_number" value="<?= e($billing['phone_number']) ?>" autocomplete="tel" required></label>
                <button type="submit" class="btn">Continue to payment</button>
            </form>
            <p class="small">You pay on Paymob's page. Safarny never sees your card number.</p>
<?php endif ?>
        </div>
    </div>
</body>
</html>
