<?php
/**
 * Where Paymob sends the customer afterwards. The address contains a result, but it is ignored on purpose: this page
 * shows what payment_callback.php recorded.
 */
require_once __DIR__ . '/includes/payments.php';
$customer = require_customer();
$payment = first_row(
    'SELECT status, created_at < NOW() - INTERVAL 10 MINUTE AS slow FROM payment WHERE account_id = ? ORDER BY payment_id DESC LIMIT 1',
    [$customer['account_id']]
);
if (!$payment) {
    redirect('payment.php');
}
[$title, $text] = match ($payment['status']) {
    'paid' => ['Payment received', 'You now have Premium.'],
    'failed' => ['Payment did not go through', 'You can try again, or use another card.'],
    'refunded' => ['Payment refunded', 'Premium has ended.'],
    default => $payment['slow']
        ? ['Still waiting', 'Paymob has not confirmed this payment. If you were charged, contact us before you pay again.']
        : ['Checking your payment', 'This page updates by itself.'],
};
$waiting = $payment['status'] === 'pending' && !$payment['slow'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
<?php if ($waiting): ?>
    <meta http-equiv="refresh" content="5;url=payment_result.php">
<?php endif ?>
    <title><?= e($title) ?> | Safarny</title>
    <link rel="stylesheet" href="css/Payment.css">
</head>
<body>
    <div class="container">
        <div class="box">
            <h1><?= e($title) ?></h1>
            <p><?= e($text) ?></p>
<?php if ($payment['status'] === 'failed'): ?>
            <a href="payment.php" class="btn">Try again</a>
<?php elseif (!$waiting): ?>
            <a href="index.php" class="btn">Go to the home page</a>
<?php endif ?>
        </div>
    </div>
</body>
</html>
