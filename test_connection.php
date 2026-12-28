<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';

try {
    $pdo = getPDO();
    $stmt = $pdo->query('SELECT DATABASE() AS database_name');
    $db = $stmt->fetch();

    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);

    http_response_code(200);
    $status = 'Connected successfully';
    $statusClass = 'success';
} catch (Throwable $e) {
    http_response_code(500);
    $status = 'Connection failed';
    $statusClass = 'error';
    // Show a safe local-development diagnostic. Do not expose credentials.
    $errorMessage = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Test | Bussinessmen.lk</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
<link rel="stylesheet" href="assets/css/premium.css?v=14"><link rel="stylesheet" href="assets/css/luxe.css?v=14">
</head>
<body>
<main class="container">
    <p class="eyebrow">BUSSINESSMEN.LK • SETUP CHECK</p>
    <h1>Database Connection</h1>
    <h2 class="<?= htmlspecialchars($statusClass, ENT_QUOTES, 'UTF-8') ?>">
        <?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>
    </h2>

    <?php if (isset($db)): ?>
        <p>Database: <strong><?= htmlspecialchars((string)$db['database_name'], ENT_QUOTES, 'UTF-8') ?></strong></p>
        <p>Tables found: <strong><?= count($tables) ?></strong></p>
        <h3>Table list</h3>
        <ul>
            <?php foreach ($tables as $table): ?>
                <li><?= htmlspecialchars((string)$table, ENT_QUOTES, 'UTF-8') ?></li>
            <?php endforeach; ?>
        </ul>
        <p class="hint">Check that the imported tables appear above. The current schema is expected to contain 18 tables.</p>
    <?php elseif (isset($errorMessage)): ?>
        <p><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></p>
        <p class="hint">Check that MySQL is running, the database name is correct, and the username/password in config/database.php match your XAMPP setup.</p>
    <?php endif; ?>

    <a class="link" href="index.php">Back to home</a>
</main>
<script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
<script src="assets/js/premium.js?v=14"></script>
</body>
</html>

