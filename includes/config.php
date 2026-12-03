<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Load central configuration (supports Cloud Env Vars, app/config.local.php, and XAMPP defaults)
$appConfig = require __DIR__ . '/../app/config.php';
$dbCfg = $appConfig['db'];

if (!defined('DB_HOST')) define('DB_HOST', (string)($dbCfg['host'] ?? '127.0.0.1'));
if (!defined('DB_PORT')) define('DB_PORT', (int)($dbCfg['port'] ?? 3306));
if (!defined('DB_NAME')) define('DB_NAME', (string)($dbCfg['database'] ?? 'soams_fresh'));
if (!defined('DB_USER')) define('DB_USER', (string)($dbCfg['username'] ?? 'root'));
if (!defined('DB_PASS')) define('DB_PASS', (string)($dbCfg['password'] ?? ''));

try {
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        $dbCfg['charset'] ?? 'utf8mb4'
    );
    $pdo = new PDO(
        $dsn,
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    exit('Database connection failed. Please verify MySQL is running, import database/soams_cloud_import.sql (or database.sql), and check app/config.local.php. Technical detail: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}

if (!defined('COURSES')) {
    define('COURSES', ['BSCS', 'BSIT', 'HM', 'CRIMINOLOGY', 'EDUC']);
}
if (!defined('YEARS')) {
    define('YEARS', ['1st Year', '2nd Year', '3rd Year', '4th Year']);
}

if (!function_exists('e')) {
    function e($value): string {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('current_user')) {
    function current_user(): ?array {
        global $pdo;
        if (empty($_SESSION['user_id'])) {
            return null;
        }
        $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        if (!$user) {
            unset($_SESSION['user_id']);
            return null;
        }
        return $user;
    }
}
