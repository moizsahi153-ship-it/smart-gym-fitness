<?php
/*
 * Database configuration
 * -------------------------------------------------------------
 * Values are read from a ".env" file in the project root (see .env.example).
 * If no .env file exists, the local XAMPP defaults below are used.
 */
$envFile = __DIR__ . '/../.env';
$env = [];
if (is_readable($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
        [$k, $v] = array_map('trim', explode('=', $line, 2));
        $env[$k] = trim($v, "\"'");
    }
}
define('DB_HOST', $env['DB_HOST'] ?? 'localhost');
define('DB_USER', $env['DB_USER'] ?? 'root');
define('DB_PASS', $env['DB_PASS'] ?? '');
define('DB_NAME', $env['DB_NAME'] ?? 'smart_gym');
define('APP_TIMEZONE', $env['APP_TIMEZONE'] ?? 'Asia/Karachi');

define('SITE_NAME', 'Smart Gym');
define('SITE_FULL', 'Smart Gym & Fitness Management System');

date_default_timezone_set(APP_TIMEZONE);

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
    $pdo->exec("SET time_zone = '+05:00'");
} catch (PDOException $e) {
    http_response_code(500);
    die('<h2 style="font-family:sans-serif;color:#c0392b">Database connection failed.</h2>'
      . '<p style="font-family:sans-serif">Please check the settings in <b>config/db.php</b>.</p>');
}
