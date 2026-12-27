<?php
/** Paymob calls this after every payment, refund and cancellation. Nobody else can: the signature must match. */
require_once __DIR__ . '/includes/payments.php';

$paymob = paymob();
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$paymob) {
    http_response_code(404);
    exit;
}

$message = json_decode(file_get_contents('php://input'), true);
$transaction = is_array($message) ? ($message['obj'] ?? null) : null;
$signature = $_GET['hmac'] ?? '';
$expected = is_array($transaction) ? hash_hmac('sha512', paymob_signed_text($transaction), $paymob['hmac_secret']) : '';
if ($expected === '' || !is_string($signature) || !hash_equals($expected, strtolower($signature))) {
    http_response_code(403);
    exit('Wrong signature.');
}

// Other kinds of message, such as a saved card, are not about a payment.
$complete = ['pending', 'success', 'is_refunded', 'is_voided', 'is_capture', 'has_parent_transaction'];
if (($message['type'] ?? '') === 'TRANSACTION' && isset($transaction['order']['id'], $transaction['id'])
    && array_filter($complete, fn(string $name): bool => is_bool($transaction[$name] ?? null)) === $complete) {
    record_transaction($transaction);
}
echo 'OK';
