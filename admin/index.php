<?php
require_once __DIR__ . '/guard.php';
$tables = require __DIR__ . '/tables.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin | Safarny</title>
    <link rel="stylesheet" href="dashboard.css">
</head>
<body>
    <div class="container">
        <h1>Admin Dashboard</h1>
        <ul class="dashboard-links">
<?php foreach ($tables as $key => $table): ?>
            <li><a href="manage.php?table=<?= e($key) ?>"><?= empty($table['read_only']) ? 'Manage' : 'View' ?> <?= e($table['title']) ?></a></li>
<?php endforeach ?>
        </ul>
        <form action="logout.php" method="post">
            <?= form_token() ?>

            <p>Signed in as <?= e($_SESSION['admin_name']) ?>. <button type="submit">Log out</button></p>
        </form>
    </div>
</body>
</html>
