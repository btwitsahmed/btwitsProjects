<?php
/**
 * Settings. The defaults suit XAMPP. Put real values in config.local.php, which is not in git, so secrets stay
 * out of it. Copy config.example.php to start.
 */
function config(string $name): mixed
{
    static $config = null;
    if ($config === null) {
        $local = __DIR__ . '/../config.local.php';
        $config = (is_file($local) ? require $local : []) + [
            'host' => 'localhost',
            'user' => 'root',
            'password' => '',
            'name' => 'safarnydb',
            'site_url' => '',
            'paymob' => null,
            'google' => null,
        ];
    }
    return $config[$name];
}
