<?php
/** Every admin page starts with this. Without an admin signed in, nothing after it runs. */
require_once __DIR__ . '/../includes/session.php';

if (empty($_SESSION['admin_id'])) {
    redirect('login.php');
}
