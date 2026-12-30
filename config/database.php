<?php
// Local development database configuration.
$host = '127.0.0.1';
$dbname = 'bussinessmen_db';
$username = 'root';
$password = ''; // Add your MySQL password here if you have one.

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$dbname};charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    // Do not expose database credentials or technical details to visitors.
    error_log($e->getMessage());
    exit('Database connection failed. Check config/database.php and make sure MySQL is running.');
}
