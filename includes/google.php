<?php
/**
 * Sign in with Google.
 *
 *   1. google-login.php sends the customer to Google with a random state and nonce that we remember.
 *   2. Google sends them back to google-callback.php with a code, which our server exchanges for their id and email.
 *   3. Known Google id: signed in. New one: google-finish.php asks for a username, or for the password of an
 *      account they already have.
 *
 * Docs: https://developers.google.com/identity/openid-connect/openid-connect
 */
require_once __DIR__ . '/session.php';

class GoogleError extends Exception
{
}

/** Google's settings, or null while they are not filled in. */
function google(): ?array
{
    $google = config('google');
    return empty($google['client_id']) || empty($google['client_secret']) || !config('site_url') ? null : $google;
}

/** Must be exactly the address registered in the Google Cloud console. */
function google_redirect_uri(): string
{
    return config('site_url') . '/google-callback.php';
}

/** Exchanges the code for who the customer is. Returns Google's claims: sub, email, name and so on. */
function google_claims(string $code, string $nonce): array
{
    $google = google();
    $request = curl_init($google['token_url'] ?? 'https://oauth2.googleapis.com/token');
    curl_setopt_array($request, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_POSTFIELDS => http_build_query([
            'code' => $code,
            'client_id' => $google['client_id'],
            'client_secret' => $google['client_secret'],
            'redirect_uri' => google_redirect_uri(),
            'grant_type' => 'authorization_code',
        ]),
    ]);
    $body = curl_exec($request);
    $status = curl_getinfo($request, CURLINFO_RESPONSE_CODE);
    $answer = is_string($body) ? json_decode($body, true) : null;
    if ($status !== 200 || !is_string($answer['id_token'] ?? null)) {
        // Only the error, never the whole answer: a good answer contains tokens.
        throw new GoogleError("status $status " . curl_error($request) . ' ' . json_encode($answer['error'] ?? null));
    }

    // The middle part holds the claims. Google says its signature needs no check when, as here, the token comes
    // straight from Google over HTTPS. Never accept one from a browser this way.
    $claims = json_decode(base64_decode(strtr(explode('.', $answer['id_token'])[1] ?? '', '-_', '+/')), true);
    $problem = match (true) {
        !is_array($claims) => 'unreadable',
        ($claims['aud'] ?? null) !== $google['client_id'] => 'made for another site',
        !in_array($claims['iss'] ?? null, ['https://accounts.google.com', 'accounts.google.com'], true) => 'not from Google',
        ($claims['exp'] ?? 0) < time() => 'expired',
        !is_string($claims['nonce'] ?? null) || !hash_equals($nonce, $claims['nonce']) => 'not the answer to our request',
        !is_string($claims['sub'] ?? null) || $claims['sub'] === '' => 'without an id',
        default => null,
    };
    if ($problem) {
        throw new GoogleError("id token $problem");
    }
    return $claims;
}

function sign_in(int $user_id, string $username): never
{
    session_regenerate_id(true);
    unset($_SESSION['google'], $_SESSION['google_request']);
    $_SESSION['user_id'] = $user_id;
    $_SESSION['username'] = $username;
    redirect(after_login());
}
