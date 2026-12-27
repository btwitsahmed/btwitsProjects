<?php
/** Google sends the customer back here. */
require_once __DIR__ . '/includes/google.php';

$request = $_SESSION['google_request'] ?? null;
unset($_SESSION['google_request']); // each request works once
$state = $_GET['state'] ?? null;
$code = $_GET['code'] ?? null;

if (!google() || !$request || !is_string($state) || !hash_equals($request['state'], $state)) {
    flash('That Google sign-in has expired. Try again.');
    redirect('signin-up.php');
}
if (!is_string($code)) {
    flash('Google sign-in was cancelled.');
    redirect('signin-up.php');
}

try {
    $claims = google_claims($code, $request['nonce']);
} catch (GoogleError $error) {
    error_log('Google sign-in failed: ' . $error->getMessage());
    flash('Google sign-in did not work. Try again, or use a username and password.');
    redirect('signin-up.php');
}

// By Google's id, never by email: an email address can change hands, the id cannot.
$account = first_row(
    "SELECT a.user_id, a.username FROM social_login s JOIN account a ON a.account_id = s.account_id
     WHERE s.provider = 'google' AND s.provider_id = ?",
    [$claims['sub']]
);
if ($account) {
    sign_in((int) $account['user_id'], $account['username']);
}

if (!filter_var($claims['email'] ?? '', FILTER_VALIDATE_EMAIL) || !filter_var($claims['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
    flash('Google has not confirmed your email address yet. Confirm it with Google first.');
    redirect('signin-up.php');
}
session_regenerate_id(true);
$_SESSION['google'] = [
    'id' => $claims['sub'],
    'email' => $claims['email'],
    'name' => mb_substr((string) ($claims['name'] ?? $claims['email']), 0, 255),
    'until' => time() + 15 * 60,
];
redirect('google-finish.php');
