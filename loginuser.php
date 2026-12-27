<?php
require_once __DIR__ . '/includes/session.php';
require_own_form();

$account = check_login('account');
if (!$account) {
    redirect('signin-up.php');
}
$_SESSION['user_id'] = $account['user_id'];
$_SESSION['username'] = $account['username'];
redirect(after_login());
