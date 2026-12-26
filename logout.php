<?php
require_once __DIR__ . '/includes/session.php';
require_own_form();

unset($_SESSION['user_id'], $_SESSION['username']);
session_regenerate_id(true);
redirect('index.php');
