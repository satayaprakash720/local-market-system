<?php
// config/db.php - standalone PDO connection (kept in sync with core/Database.php)
// Environment variables (DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS) override
// the optional uncommitted config/db.local.php file and the defaults below.
$local = $GLOBALS['app_local_config'] ?? (is_file(__DIR__ . '/db.local.php') ? (require __DIR__ . '/db.local.php') : []);
if (!is_array($local)) {
    $local = [];
}
$host = getenv('DB_HOST') ?: ($local['host'] ?? '127.0.0.1');
$port = getenv('DB_PORT') ?: ($local['port'] ?? '3306');
$db   = getenv('DB_NAME') ?: ($local['name'] ?? 'local_farmer_db');
$user = getenv('DB_USER') ?: ($local['user'] ?? 'root');
$passEnv = getenv('DB_PASS');
$pass = $passEnv !== false ? $passEnv : ($local['pass'] ?? '');

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    http_response_code(500);
    die('Database connection failed. Please try again later.');
}
