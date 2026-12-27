<?php
/** Sessions, form protection and sign-in, shared by the site and the admin pages. */
require_once __DIR__ . '/db.php';

ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'path' => '/',
    'httponly' => true,   // JavaScript cannot read the cookie
    'samesite' => 'Lax',  // other sites cannot send it along with a form
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();

/** Makes text safe to print inside HTML. */
function e(mixed $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

function redirect(string $to): never
{
    header("Location: $to");
    exit;
}

/** Where to go after signing in: the page that asked for it, or home. Only our own code sets it. */
function after_login(): string
{
    $next = $_SESSION['next'] ?? 'index.php';
    unset($_SESSION['next']);
    return $next;
}

/** One value from the submitted form. Anything that is not text counts as empty. */
function posted(string $name): string
{
    $value = $_POST[$name] ?? '';
    return is_string($value) ? trim($value) : '';
}

/** A hidden field that proves a form came from our own page. Put it in every form that posts. */
function form_token(): string
{
    $_SESSION['token'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="token" value="' . $_SESSION['token'] . '">';
}

/** Stops the request unless it is a form from our own page. */
function require_own_form(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('This page only accepts a form.');
    }
    if (!hash_equals($_SESSION['token'] ?? '', posted('token')) || empty($_SESSION['token'])) {
        http_response_code(403);
        exit('This form has expired. Go back, reload the page and try again.');
    }
}

/** Keeps a message for the next page. Without an argument, returns the kept message and forgets it. */
function flash(?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['flash'] = $message;
        return null;
    }
    $kept = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $kept;
}

/**
 * Checks a username and password against one table. Returns the row, or null after setting a message.
 * $table is always written in our code ('account' or 'admin'), never taken from a visitor.
 */
function check_login(string $table): ?array
{
    $username = posted('username');
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    // Five wrong tries in 15 minutes, for one username from one address, and that pair has to wait.
    $who = hash('sha256', $table . '|' . mb_strtolower($username) . '|' . $_SERVER['REMOTE_ADDR']);
    query('DELETE FROM login_attempt WHERE tried_at < NOW() - INTERVAL 15 MINUTE');
    if (first_row('SELECT COUNT(*) AS tries FROM login_attempt WHERE who = ?', [$who])['tries'] >= 5) {
        flash('Too many wrong tries. Wait 15 minutes and try again.');
        return null;
    }

    $row = first_row("SELECT * FROM `$table` WHERE username = ?", [$username]);
    // Without a match, check a dummy hash anyway. Otherwise the faster answer would reveal which usernames exist.
    // Accounts made with Google have an empty password, and those never match.
    $hash = ($row['password'] ?? '') ?: '$2y$10$.7tZk5OPuvkreNa9wnG4oeTsWTyJiq0Io6UFdoR4wDmNGakpx2w1a';
    if (!password_verify($password, $hash) || !$row || $row['password'] === '') {
        query('INSERT INTO login_attempt (who) VALUES (?)', [$who]);
        flash('Wrong username or password.');
        return null;
    }
    query('DELETE FROM login_attempt WHERE who = ?', [$who]);
    session_regenerate_id(true); // a session id someone planted before the sign-in is now useless
    return $row;
}

function valid_date(string $date): bool
{
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    return $parsed && $parsed->format('Y-m-d') === $date;
}

/** Returns what is wrong with a new password, or null. bcrypt ignores everything after 72 bytes. */
function password_problem(string $password): ?string
{
    if (mb_strlen($password) < 8) {
        return 'The password needs at least 8 characters.';
    }
    return strlen($password) > 72 ? 'The password is too long.' : null;
}
