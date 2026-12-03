<?php
declare(strict_types=1);

/**
 * SOAMS Application Bootstrap
 * Initializes environment, error handling, session, and core modules.
 */

// Set Timezone
date_default_timezone_set('Asia/Manila');

// Session setup
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
}

// Require Core Modules
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/settings.php';
require_once __DIR__ . '/notifications.php';
require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/backup.php';

// Expose legacy constants and global $pdo for backward compatibility with existing code
if (!defined('COURSES')) {
    define('COURSES', Settings::courses());
}
if (!defined('YEARS')) {
    define('YEARS', Settings::yearLevels());
}

try {
    $GLOBALS['pdo'] = get_pdo();

    // Auto-create admin_notifications table if not exists
    $GLOBALS['pdo']->exec("CREATE TABLE IF NOT EXISTS `admin_notifications` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `appointment_id` INT UNSIGNED NULL,
        `title` VARCHAR(150) NOT NULL,
        `message` TEXT NOT NULL,
        `is_read` TINYINT(1) NOT NULL DEFAULT 0,
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX `idx_notif_read` (`is_read`),
        INDEX `idx_notif_appt` (`appointment_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    // Ensure status column supports 'pending', 'active', 'rejected'
    try {
        $GLOBALS['pdo']->exec("ALTER TABLE `users` MODIFY COLUMN `status` VARCHAR(20) NOT NULL DEFAULT 'pending'");
    } catch (\Throwable $t) {}

    // Ensure Officer and Faculty accounts exist and are active
    $chk = $GLOBALS['pdo']->prepare("SELECT COUNT(*) FROM users WHERE student_id IN ('OFFICER-001', 'FACULTY-001', 'ADMIN-001')");
    $chk->execute();
    if ((int)$chk->fetchColumn() < 3) {
        $GLOBALS['pdo']->exec("INSERT IGNORE INTO users (first_name, middle_name, last_name, student_id, course, year_level, student_type, enrollment, email, email_type, role, status) VALUES
        ('Student Org', 'Executive', 'Officer', 'OFFICER-001', 'BSIT', '4th Year', 'Regular', 'Enrolled', 'officer@cvsu.edu.ph', 'CvSU email', 'officer', 'active'),
        ('Prof. Adviser', 'Faculty', 'Teacher', 'FACULTY-001', 'BSCS', '4th Year', 'Regular', 'Enrolled', 'faculty@cvsu.edu.ph', 'CvSU email', 'faculty', 'active'),
        ('Registrar', 'Admin', 'Staff', 'ADMIN-001', 'BSIT', '4th Year', 'Regular', 'Enrolled', 'admin@cvsu.edu.ph', 'CvSU email', 'admin', 'active')");
    }
} catch (\Throwable $e) {
    // If DB is not connected yet, $pdo remains uninitialized; setup-check.php handles reporting
}
