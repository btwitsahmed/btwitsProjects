<?php
/**
 * The one place that connects to the database.
 * XAMPP's defaults are used unless config.local.php exists. That file is not in git, so real passwords stay out of it:
 *     <?php return ['host' => 'localhost', 'user' => 'safarny', 'password' => '...', 'name' => 'safarnydb'];
 */
function db(): mysqli
{
    static $db = null;
    if ($db === null) {
        $local = __DIR__ . '/../config.local.php';
        $config = (is_file($local) ? require $local : [])
            + ['host' => 'localhost', 'user' => 'root', 'password' => '', 'name' => 'safarnydb'];
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        try {
            $db = new mysqli($config['host'], $config['user'], $config['password'], $config['name']);
            $db->set_charset('utf8mb4');
            // Refuse values that do not fit. XAMPP's default cuts them short without saying so.
            $db->query("SET SESSION sql_mode = 'STRICT_ALL_TABLES,NO_ENGINE_SUBSTITUTION'");
        } catch (mysqli_sql_exception $error) {
            // The details go to the server's log. Visitors must not see them.
            error_log('Database connection failed: ' . $error->getMessage());
            http_response_code(503);
            exit('The database is not available right now.');
        }
    }
    return $db;
}

/**
 * Runs one query. Values go in $values and never into $sql: the database gets them separately, so nothing a
 * visitor types can become part of the command. That is what stops SQL injection.
 *     query('SELECT * FROM account WHERE username = ?', [$username])
 */
function query(string $sql, array $values = []): mysqli_stmt
{
    $statement = db()->prepare($sql);
    if ($values) {
        $statement->bind_param(str_repeat('s', count($values)), ...$values);
    }
    $statement->execute();
    return $statement;
}

function first_row(string $sql, array $values = []): ?array
{
    return query($sql, $values)->get_result()->fetch_assoc();
}
