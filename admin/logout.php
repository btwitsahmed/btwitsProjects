<?php
require_once __DIR__ . '/guard.php';
require_own_form();

unset($_SESSION['admin_id'], $_SESSION['admin_name']);
session_regenerate_id(true);
redirect('login.php');
