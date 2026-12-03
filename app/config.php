<?php
declare(strict_types=1);

/**
 * SOAMS (Student Organization & Appointment Management System)
 * Central Configuration File
 */

// Application Info
defined('APP_NAME') || define('APP_NAME', 'SOAMS');
defined('APP_FULL_NAME') || define('APP_FULL_NAME', 'Student Organization & Appointment Management System');
defined('APP_INSTITUTION') || define('APP_INSTITUTION', 'Cavite State University - Bacoor Campus');
defined('APP_VERSION') || define('APP_VERSION', '2.0.0');
defined('APP_TIMEZONE') || define('APP_TIMEZONE', 'Asia/Manila');
date_default_timezone_set(APP_TIMEZONE);

// Base Paths
defined('ROOT_PATH') || define('ROOT_PATH', dirname(__DIR__));
defined('APP_PATH') || define('APP_PATH', __DIR__);
defined('DOCS_PATH') || define('DOCS_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'docs');
defined('DATABASE_PATH') || define('DATABASE_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'database');
defined('BACKUP_PATH') || define('BACKUP_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'backups');
defined('ASSETS_PATH') || define('ASSETS_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'assets');

// Resolve optional Railway / Render / Cloud MySQL environment variables
$envDb = [];
$mysqlUrl = getenv('MYSQL_URL') ?: (getenv('DATABASE_URL') ?: '');
if ($mysqlUrl !== '' && ($parsed = parse_url($mysqlUrl)) && !empty($parsed['host'])) {
    $envDb = [
        'host' => $parsed['host'],
        'port' => (int)($parsed['port'] ?? 3306),
        'database' => ltrim($parsed['path'] ?? 'soams_fresh', '/'),
        'username' => $parsed['user'] ?? 'root',
        'password' => $parsed['pass'] ?? '',
    ];
}

// Default Database Configuration (supports Cloud Env Vars -> config.local.php -> XAMPP defaults)
$dbConfig = [
    'host' => getenv('DB_HOST') ?: (getenv('MYSQLHOST') ?: ($envDb['host'] ?? '127.0.0.1')),
    'port' => (int)(getenv('DB_PORT') ?: (getenv('MYSQLPORT') ?: ($envDb['port'] ?? 3306))),
    'database' => getenv('DB_NAME') ?: (getenv('MYSQLDATABASE') ?: ($envDb['database'] ?? 'soams_fresh')),
    'fallback_database' => 'soams',
    'username' => getenv('DB_USER') ?: (getenv('MYSQLUSER') ?: ($envDb['username'] ?? 'root')),
    'password' => getenv('DB_PASS') !== false ? (string)getenv('DB_PASS') : (getenv('MYSQLPASSWORD') !== false ? (string)getenv('MYSQLPASSWORD') : ($envDb['password'] ?? '')),
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
];

// Mail / SMTP Configuration
$mailConfig = [
    'enabled' => false, // Set to true when SMTP credentials are set
    'host' => 'smtp.gmail.com',
    'port' => 587,
    'encryption' => 'tls',
    'username' => '',
    'password' => '',
    'from_email' => 'soams@cvsu.edu.ph',
    'from_name' => 'CvSU Bacoor SOAMS Office',
];

// System Settings Defaults
$systemSettings = [
    'operating_days' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'],
    'operating_hours_start' => '08:00',
    'operating_hours_end' => '17:00',
    'lunch_break_start' => '12:00',
    'lunch_break_end' => '13:00',
    'slot_duration_minutes' => 30,
    'max_appointments_per_slot' => 3,
    'courses' => ['BSCS', 'BSIT', 'HM', 'CRIMINOLOGY', 'EDUC'],
    'years' => ['1st Year', '2nd Year', '3rd Year', '4th Year'],
    'documents' => [
        'Certificate of Enrollment',
        'Good Moral Certificate',
        'TOR (Transcript of Records)',
        'Diploma',
        'COG (Certificate of Grades)',
        'Others'
    ],
    'statuses' => ['Pending', 'Approved', 'Ready for Pickup', 'Completed', 'Cancelled'],
];

// Load local configuration override if available (e.g. for custom ports, passwords)
$localConfigFile = __DIR__ . '/config.local.php';
if (file_exists($localConfigFile)) {
    $localConfig = require $localConfigFile;
    if (is_array($localConfig)) {
        if (!empty($localConfig['db'])) {
            $dbConfig = array_merge($dbConfig, $localConfig['db']);
        }
        if (!empty($localConfig['mail'])) {
            $mailConfig = array_merge($mailConfig, $localConfig['mail']);
        }
        if (!empty($localConfig['settings'])) {
            $systemSettings = array_merge($systemSettings, $localConfig['settings']);
        }
    }
}

return [
    'db' => $dbConfig,
    'mail' => $mailConfig,
    'settings' => $systemSettings,
];
