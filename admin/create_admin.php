<?php
/**
 * Creates an admin, or gives an existing one a new password. It only runs in a terminal, never from a browser:
 *     php admin/create_admin.php
 * With XAMPP on Windows: C:\xampp\php\php.exe admin\create_admin.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../includes/session.php';

echo 'Admin username: ';
$username = trim((string) fgets(STDIN));
echo 'Password, at least 8 characters (it shows while you type): ';
$password = rtrim((string) fgets(STDIN), "\r\n");

$problem = $username === '' ? 'Enter a username.' : password_problem($password);
if ($problem) {
    exit("$problem\n");
}
query(
    'INSERT INTO admin (username, password) VALUES (?, ?) ON DUPLICATE KEY UPDATE password = VALUES(password)',
    [$username, password_hash($password, PASSWORD_BCRYPT)]
);
echo "Saved. Sign in at admin/login.php as $username.\n";
