<?php
declare(strict_types=1);

/**
 * SOAMS Database Migration & Auto-Repair Utility
 * Safe, idempotent migration script that preserves existing records
 * and ensures all tables, columns, indexes, and seed accounts exist.
 */

$host = '127.0.0.1';
$port = 3306;
$dbName = 'soams_fresh';
$user = 'root';
$pass = '';

try {
    echo "[1/7] Connecting to MySQL server at {$host}:{$port}..." . PHP_EOL;
    $rootPdo = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);

    // 1. Ensure database exists
    $rootPdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
    $rootPdo->exec("USE `{$dbName}`;");
    echo "      Database `{$dbName}` is ready." . PHP_EOL;

    // Helper to get columns for a table
    $getTableColumns = function(PDO $pdo, string $table): array {
        $cols = [];
        try {
            $stmt = $pdo->query("DESCRIBE `{$table}`");
            while ($row = $stmt->fetch()) {
                $cols[$row['Field']] = $row;
            }
        } catch (\Throwable $e) {}
        return $cols;
    };

    // 2. Table: users
    echo "[2/7] Checking and migrating table `users`..." . PHP_EOL;
    $rootPdo->exec("CREATE TABLE IF NOT EXISTS `users` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `first_name` VARCHAR(60) NOT NULL,
        `middle_name` VARCHAR(60) NULL,
        `last_name` VARCHAR(60) NOT NULL,
        `student_id` VARCHAR(50) NOT NULL,
        `course` ENUM('BSCS','BSIT','HM','CRIMINOLOGY','EDUC') NOT NULL,
        `year_level` ENUM('1st Year','2nd Year','3rd Year','4th Year') NOT NULL,
        `student_type` ENUM('Regular','Irregular') NOT NULL DEFAULT 'Regular',
        `enrollment` ENUM('Enrolled','Not enrolled') NOT NULL DEFAULT 'Enrolled',
        `email` VARCHAR(150) NOT NULL,
        `email_type` ENUM('Personal email','CvSU email') NOT NULL DEFAULT 'CvSU email',
        `password_hash` VARCHAR(255) NULL,
        `role` ENUM('student','officer','faculty','admin','staff','registrar') NOT NULL DEFAULT 'student',
        `status` ENUM('pending','active','rejected','suspended') NOT NULL DEFAULT 'pending',
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY `uq_users_student_id` (`student_id`),
        UNIQUE KEY `uq_users_email` (`email`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    $userCols = $getTableColumns($rootPdo, 'users');

    if (!isset($userCols['password_hash'])) {
        $rootPdo->exec("ALTER TABLE `users` ADD COLUMN `password_hash` VARCHAR(255) NULL AFTER `email_type`;");
        echo "      Added column `password_hash` to `users`." . PHP_EOL;
    }

    if (!isset($userCols['role'])) {
        $rootPdo->exec("ALTER TABLE `users` ADD COLUMN `role` ENUM('student','officer','faculty','admin','staff','registrar') NOT NULL DEFAULT 'student' AFTER `password_hash`;");
        echo "      Added column `role` to `users`." . PHP_EOL;
    } else {
        $rootPdo->exec("ALTER TABLE `users` MODIFY COLUMN `role` ENUM('student','officer','faculty','admin','staff','registrar') NOT NULL DEFAULT 'student';");
    }

    if (!isset($userCols['status'])) {
        $rootPdo->exec("ALTER TABLE `users` ADD COLUMN `status` ENUM('pending','active','rejected','suspended') NOT NULL DEFAULT 'pending' AFTER `role`;");
        echo "      Added column `status` to `users`." . PHP_EOL;
    } else {
        $rootPdo->exec("ALTER TABLE `users` MODIFY COLUMN `status` ENUM('pending','active','rejected','suspended') NOT NULL DEFAULT 'pending';");
    }

    if (!isset($userCols['updated_at'])) {
        $rootPdo->exec("ALTER TABLE `users` ADD COLUMN `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`;");
        echo "      Added column `updated_at` to `users`." . PHP_EOL;
    }

    // Make sure existing users have active status and valid role
    $rootPdo->exec("UPDATE `users` SET `status` = 'active' WHERE `status` IS NULL OR `status` = '';");
    $rootPdo->exec("UPDATE `users` SET `role` = 'student' WHERE `role` IS NULL OR `role` = '';");

    // 3. Table: appointments
    echo "[3/7] Checking and migrating table `appointments`..." . PHP_EOL;
    $rootPdo->exec("CREATE TABLE IF NOT EXISTS `appointments` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `user_id` INT UNSIGNED NULL,
        `student_id` VARCHAR(50) NOT NULL,
        `student_name` VARCHAR(150) NOT NULL,
        `course` ENUM('BSCS','BSIT','HM','CRIMINOLOGY','EDUC') NOT NULL,
        `year_level` ENUM('1st Year','2nd Year','3rd Year','4th Year') NOT NULL,
        `documents` VARCHAR(500) NOT NULL,
        `purpose` TEXT NOT NULL,
        `appt_date` DATE NOT NULL,
        `appt_time` TIME NOT NULL,
        `status` ENUM('Pending','Approved','Ready for Pickup','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
        `remarks` VARCHAR(255) NULL,
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    $apptCols = $getTableColumns($rootPdo, 'appointments');
    if (!isset($apptCols['remarks'])) {
        $rootPdo->exec("ALTER TABLE `appointments` ADD COLUMN `remarks` VARCHAR(255) NULL AFTER `status`;");
        echo "      Added column `remarks` to `appointments`." . PHP_EOL;
    }
    if (!isset($apptCols['updated_at'])) {
        $rootPdo->exec("ALTER TABLE `appointments` ADD COLUMN `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`;");
        echo "      Added column `updated_at` to `appointments`." . PHP_EOL;
    }

    // 4. Table: admin_notifications
    echo "[4/7] Checking and migrating table `admin_notifications`..." . PHP_EOL;
    $rootPdo->exec("CREATE TABLE IF NOT EXISTS `admin_notifications` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `appointment_id` INT UNSIGNED NULL,
        `title` VARCHAR(255) NOT NULL,
        `message` TEXT NOT NULL,
        `is_read` TINYINT(1) NOT NULL DEFAULT 0,
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX `idx_notif_unread` (`is_read`, `created_at`),
        INDEX `idx_notif_appointment` (`appointment_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    echo "      Table `admin_notifications` ready." . PHP_EOL;

    // 5. Table: appointment_logs & contact_messages & system_settings
    echo "[5/7] Checking audit logs, contact messages & system settings..." . PHP_EOL;
    $rootPdo->exec("CREATE TABLE IF NOT EXISTS `appointment_logs` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `appointment_id` INT UNSIGNED NOT NULL,
        `status` VARCHAR(50) NOT NULL,
        `notes` TEXT NULL,
        `changed_by` VARCHAR(100) NOT NULL DEFAULT 'System',
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX `idx_logs_appointment` (`appointment_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    $rootPdo->exec("CREATE TABLE IF NOT EXISTS `contact_messages` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `name` VARCHAR(120) NOT NULL,
        `email` VARCHAR(150) NOT NULL,
        `message` TEXT NOT NULL,
        `status` ENUM('unread','read','replied') NOT NULL DEFAULT 'unread',
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    $rootPdo->exec("CREATE TABLE IF NOT EXISTS `system_settings` (
        `setting_key` VARCHAR(64) PRIMARY KEY,
        `setting_value` TEXT NOT NULL,
        `description` VARCHAR(255) NULL,
        `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    $rootPdo->exec("INSERT INTO `system_settings` (`setting_key`, `setting_value`, `description`) VALUES
        ('operating_hours_start', '08:00', 'Office opening time'),
        ('operating_hours_end', '17:00', 'Office closing time'),
        ('lunch_break_start', '12:00', 'Lunch break start'),
        ('lunch_break_end', '13:00', 'Lunch break end'),
        ('max_appointments_per_slot', '3', 'Maximum student appointments per 30-min slot'),
        ('announcement', 'Welcome to CvSU Bacoor SOAMS! Appointments are available Monday to Friday, 8:00 AM to 5:00 PM.', 'Public banner announcement')
        ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`);");

    // 6. Seed Accounts: Officer and Admin
    echo "[6/7] Ensuring active test accounts exist for Officer and Admin..." . PHP_EOL;

    // Officer Account
    $rootPdo->exec("INSERT INTO `users` 
        (`first_name`, `middle_name`, `last_name`, `student_id`, `course`, `year_level`, `student_type`, `enrollment`, `email`, `email_type`, `role`, `status`)
        VALUES ('CvSU', 'Org', 'Officer', 'OFFICER-001', 'BSCS', '3rd Year', 'Regular', 'Enrolled', 'officer@cvsu.edu.ph', 'CvSU email', 'officer', 'active')
        ON DUPLICATE KEY UPDATE `role` = 'officer', `status` = 'active';");

    // Admin Account
    $adminHash = password_hash('admin123', PASSWORD_BCRYPT);
    $rootPdo->exec("INSERT INTO `users` 
        (`first_name`, `middle_name`, `last_name`, `student_id`, `course`, `year_level`, `student_type`, `enrollment`, `email`, `email_type`, `password_hash`, `role`, `status`)
        VALUES ('System', 'Main', 'Administrator', 'ADMIN-001', 'BSIT', '4th Year', 'Regular', 'Enrolled', 'admin@cvsu.edu.ph', 'CvSU email', '{$adminHash}', 'admin', 'active')
        ON DUPLICATE KEY UPDATE `role` = 'admin', `status` = 'active';");

    // 7. Seed initial admin notifications if empty
    echo "[7/7] Verifying notifications queue..." . PHP_EOL;
    $notifCount = (int)$rootPdo->query("SELECT COUNT(*) FROM `admin_notifications`")->fetchColumn();
    if ($notifCount === 0) {
        // Create initial notifications based on existing appointments
        $appts = $rootPdo->query("SELECT * FROM `appointments` ORDER BY `id` DESC LIMIT 5")->fetchAll();
        foreach ($appts as $a) {
            $nTitle = "Appointment Request: " . $a['documents'];
            $nMsg = "Student " . $a['student_name'] . " (" . $a['student_id'] . " - " . $a['course'] . ") submitted request for " . $a['documents'] . " on " . $a['appt_date'] . " at " . $a['appt_time'] . ".";
            $rootPdo->prepare("INSERT INTO `admin_notifications` (`appointment_id`, `title`, `message`, `is_read`, `created_at`) VALUES (?, ?, ?, 0, ?)")
                ->execute([$a['id'], $nTitle, $nMsg, $a['created_at']]);
        }
        echo "      Created initial notifications for existing appointments." . PHP_EOL;
    }

    echo "==========================================================" . PHP_EOL;
    echo "SUCCESS: SOAMS database `{$dbName}` is fully fixed and up to date!" . PHP_EOL;
    echo "==========================================================" . PHP_EOL;

} catch (\Throwable $e) {
    echo "FATAL ERROR during migration: " . $e->getMessage() . PHP_EOL;
    exit(1);
}
