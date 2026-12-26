<?php
require_once __DIR__ . '/../includes/session.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_own_form();
    $admin = check_login('admin');
    if (!$admin) {
        redirect('login.php');
    }
    $_SESSION['admin_id'] = $admin['admin_id'];
    $_SESSION['admin_name'] = $admin['username'];
}
if (!empty($_SESSION['admin_id'])) {
    redirect('index.php');
}
$message = flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin login | Safarny</title>
    <link rel="stylesheet" href="login.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css" integrity="sha512-KfkfwYDsLkIlwQp6LFnl8zNdLGxu9YAA1QvwINks4PhcElQSvqcyVLLD9aMhXd13uQjoXtEKNosOWaZqXgel0g==" crossorigin="anonymous" referrerpolicy="no-referrer" />
</head>
<body>
    <div class="login-container">
        <h1>Admin Login</h1>
<?php if ($message): ?>
        <p class="message" role="alert"><?= e($message) ?></p>
<?php endif ?>
        <form method="post">
            <?= form_token() ?>

            <div class="input-group">
                <i class="fas fa-user"></i>
                <input type="text" name="username" placeholder="Username" aria-label="Username" autocomplete="username" required>
            </div>
            <div class="input-group">
                <i class="fas fa-lock"></i>
                <input type="password" name="password" placeholder="Password" aria-label="Password" autocomplete="current-password" required>
            </div>
            <button type="submit">Login</button>
        </form>
    </div>
</body>
</html>
