<?php
/** Sends the customer to Google to sign in. */
require_once __DIR__ . '/includes/google.php';

if (!empty($_SESSION['user_id'])) {
    redirect('index.php');
}
$google = google();
if (!$google) {
    flash('Google sign-in is not open yet. Use a username and password.');
    redirect('signin-up.php');
}

// Google returns the state and puts the nonce in its answer. Without them, someone could finish a sign-in that they
// started themselves in another person's browser.
$_SESSION['google_request'] = ['state' => bin2hex(random_bytes(32)), 'nonce' => bin2hex(random_bytes(32))];

redirect(($google['auth_url'] ?? 'https://accounts.google.com/o/oauth2/v2/auth') . '?' . http_build_query([
    'client_id' => $google['client_id'],
    'redirect_uri' => google_redirect_uri(),
    'response_type' => 'code',
    'scope' => 'openid email profile',
    'state' => $_SESSION['google_request']['state'],
    'nonce' => $_SESSION['google_request']['nonce'],
    'prompt' => 'select_account',
]));
