<?php
/** Lists, adds, updates and deletes rows of one table from tables.php: manage.php?table=country */
require_once __DIR__ . '/guard.php';
$tables = require __DIR__ . '/tables.php';

$key = is_string($_GET['table'] ?? null) ? $_GET['table'] : '';
if (!isset($tables[$key])) {
    http_response_code(404);
    exit('There is no such table.');
}
['title' => $title, 'one' => $one, 'table' => $table, 'id' => $id, 'fields' => $fields] = $tables[$key];
$read_only = $tables[$key]['read_only'] ?? false;

/** Returns what is wrong with a value, or null. */
function field_problem(string $label, string $kind, string $value): ?string
{
    $ok = match ($kind) {
        'email' => (bool) filter_var($value, FILTER_VALIDATE_EMAIL),
        'date' => valid_date($value),
        'time' => (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $value),
        'number' => is_numeric($value),
        'gender' => in_array($value, ['0', '1'], true),
        default => true,
    };
    if (!$ok) {
        return "Check this field: $label.";
    }
    return $kind === 'password' ? password_problem($value) : null;
}

/** Does what one of the three forms asks and returns the message to show. */
function save(string $table, string $id, string $one, array $fields): string
{
    $action = posted('action');
    $row_id = posted('id');
    if ($action !== 'add' && !ctype_digit($row_id)) {
        return 'Enter the ID as a number.';
    }
    if ($action !== 'add' && !first_row("SELECT 1 FROM `$table` WHERE `$id` = ?", [$row_id])) {
        return "There is no $one with ID $row_id.";
    }

    if ($action === 'delete') {
        db()->begin_transaction();
        if ($table === 'user') {
            query('DELETE FROM account WHERE user_id = ?', [$row_id]); // or a deleted user could still sign in
        }
        query("DELETE FROM `$table` WHERE `$id` = ?", [$row_id]);
        db()->commit();
        return ucfirst($one) . " $row_id deleted.";
    }

    $values = [];
    foreach ($fields as $column => [$label, $kind]) {
        $value = $kind === 'password' && is_string($_POST[$column] ?? null) ? $_POST[$column] : posted($column);
        if ($value === '') {
            if ($action === 'add') {
                return "Fill in this field: $label.";
            }
            continue; // an empty field in the update form means: leave it as it is
        }
        if ($problem = field_problem($label, $kind, $value)) {
            return $problem;
        }
        $values[$column] = in_array($kind, ['password', 'passport'], true) ? password_hash($value, PASSWORD_BCRYPT) : $value;
    }
    if (!$values) {
        return 'Nothing to change: every field was empty.';
    }

    if ($action === 'add') {
        $columns = '`' . implode('`, `', array_keys($values)) . '`';
        $marks = implode(', ', array_fill(0, count($values), '?'));
        query("INSERT INTO `$table` ($columns) VALUES ($marks)", array_values($values));
        return ucfirst($one) . ' ' . db()->insert_id . ' added.';
    }
    if ($action === 'update') {
        $changes = '`' . implode('` = ?, `', array_keys($values)) . '` = ?';
        query("UPDATE `$table` SET $changes WHERE `$id` = ?", [...array_values($values), $row_id]);
        return ucfirst($one) . " $row_id updated.";
    }
    return 'Unknown action.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_own_form();
    if ($read_only) {
        http_response_code(403);
        exit('This table can only be read.');
    }
    try {
        flash(save($table, $id, $one, $fields));
    } catch (mysqli_sql_exception $error) {
        error_log("Admin, $table: " . $error->getMessage());
        flash(match ($error->getCode()) {
            1062 => 'That username is taken.',
            1406, 1264 => 'One of the values is too long or too large.',
            default => 'The database refused this. The reason is in the server log.',
        });
    }
    redirect('manage.php?table=' . urlencode($key)); // so reloading the page does not send the form again
}

$message = flash();
$shown = array_filter($fields, fn(array $field): bool => !in_array($field[1], ['password', 'passport'], true));
$rows = query("SELECT * FROM `$table` ORDER BY `$id` DESC LIMIT 100")->get_result()->fetch_all(MYSQLI_ASSOC);

function show_fields(array $fields, bool $required): void
{
    $must = $required ? ' required' : '';
    foreach ($fields as $column => [$label, $kind]) {
        $name = e($column);
        echo '<label>' . e($label);
        echo match ($kind) {
            'long' => "<textarea name=\"$name\"$must></textarea>",
            'gender' => "<select name=\"$name\"$must><option value=\"\"></option><option value=\"0\">Male</option><option value=\"1\">Female</option></select>",
            'number' => "<input type=\"number\" step=\"any\" name=\"$name\"$must>",
            'password' => "<input type=\"password\" name=\"$name\" minlength=\"8\" autocomplete=\"new-password\"$must>",
            'email', 'date', 'time' => "<input type=\"$kind\" name=\"$name\"$must>",
            default => "<input type=\"text\" name=\"$name\" maxlength=\"255\"$must>",
        };
        echo "</label>\n";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> | Safarny admin</title>
    <link rel="stylesheet" href="manage.css">
</head>
<body>
    <div class="container">
        <h1><?= e($title) ?></h1>
        <p><a href="index.php" class="back-button">Back to Main Dashboard</a></p>
<?php if ($message): ?>
        <p class="message" role="status"><?= e($message) ?></p>
<?php endif ?>

        <div class="rows">
            <table>
                <tr><th>ID</th><?php foreach ($shown as [$label]): ?><th><?= e($label) ?></th><?php endforeach ?></tr>
<?php foreach ($rows as $row): ?>
                <tr><td><?= e($row[$id]) ?></td><?php foreach ($shown as $column => [, $kind]): ?><td><?= e($kind === 'gender' ? (match ($row[$column]) { null => '', 0 => 'Male', default => 'Female' }) : $row[$column]) ?></td><?php endforeach ?></tr>
<?php endforeach ?>
            </table>
<?php if (!$rows): ?>
            <p>Nothing here yet.</p>
<?php elseif (count($rows) === 100): ?>
            <p>Only the newest 100 are shown.</p>
<?php endif ?>
        </div>

<?php if (!$read_only): ?>
        <form method="post">
            <h2>Add <?= e($one) ?></h2>
            <?= form_token() ?>

            <input type="hidden" name="action" value="add">
            <?php show_fields($fields, true) ?>
            <button type="submit">Add <?= e($one) ?></button>
        </form>

        <form method="post">
            <h2>Update <?= e($one) ?></h2>
            <p>Fields you leave empty stay as they are.</p>
            <?= form_token() ?>

            <input type="hidden" name="action" value="update">
            <label>ID to update<input type="number" name="id" min="0" required></label>
            <?php show_fields($fields, false) ?>
            <button type="submit">Update <?= e($one) ?></button>
        </form>

        <form method="post" onsubmit="return confirm('Delete this for good?')">
            <h2>Delete <?= e($one) ?></h2>
<?php if ($table === 'user'): ?>
            <p>This also deletes the user's account.</p>
<?php endif ?>
            <?= form_token() ?>

            <input type="hidden" name="action" value="delete">
            <label>ID to delete<input type="number" name="id" min="0" required></label>
            <button type="submit">Delete <?= e($one) ?></button>
        </form>
<?php endif ?>
    </div>
</body>
</html>
