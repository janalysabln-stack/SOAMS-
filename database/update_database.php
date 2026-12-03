<?php
declare(strict_types=1);

/**
 * SOAMS Live Database Updater & Synchronizer
 * Executes all required schema additions, table creation, and seeds.
 */

header('Content-Type: text/plain; charset=utf-8');

require_once __DIR__ . '/../includes/config.php';

try {
    echo "====================================================\n";
    echo "SOAMS DATABASE UPDATE & MIGRATION STARTED\n";
    echo "Target Database: soams_fresh\n";
    echo "====================================================\n\n";

    // 1. Table: email_logs
    echo "[1/6] Ensuring `email_logs` table exists...\n";
    $pdo->exec("CREATE TABLE IF NOT EXISTS `email_logs` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `recipient_email` VARCHAR(150) NOT NULL,
        `recipient_name` VARCHAR(150) NULL,
        `subject` VARCHAR(255) NOT NULL,
        `status` VARCHAR(50) NOT NULL DEFAULT 'sent',
        `error_info` TEXT NULL,
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX `idx_email_logs_date` (`created_at`),
        INDEX `idx_email_logs_recipient` (`recipient_email`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    echo "      ✓ Table `email_logs` is ready.\n";

    // 2. Table: contact_messages schema upgrade
    echo "[2/6] Verifying and upgrading `contact_messages` columns...\n";
    $cmCols = [];
    $stmt = $pdo->query("DESCRIBE `contact_messages`");
    while ($r = $stmt->fetch()) {
        $cmCols[$r['Field']] = true;
    }

    if (!isset($cmCols['is_read'])) {
        $pdo->exec("ALTER TABLE `contact_messages` ADD COLUMN `is_read` TINYINT(1) NOT NULL DEFAULT 0 AFTER `message`;");
        echo "      + Added column `is_read`\n";
    }
    if (!isset($cmCols['replied'])) {
        $pdo->exec("ALTER TABLE `contact_messages` ADD COLUMN `replied` TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_read`;");
        echo "      + Added column `replied`\n";
    }
    if (!isset($cmCols['reply_message'])) {
        $pdo->exec("ALTER TABLE `contact_messages` ADD COLUMN `reply_message` TEXT NULL AFTER `replied`;");
        echo "      + Added column `reply_message`\n";
    }
    if (!isset($cmCols['replied_by'])) {
        $pdo->exec("ALTER TABLE `contact_messages` ADD COLUMN `replied_by` VARCHAR(100) NULL AFTER `reply_message`;");
        echo "      + Added column `replied_by`\n";
    }
    if (!isset($cmCols['replied_at'])) {
        $pdo->exec("ALTER TABLE `contact_messages` ADD COLUMN `replied_at` TIMESTAMP NULL AFTER `replied_by`;");
        echo "      + Added column `replied_at`\n";
    }
    echo "      ✓ Table `contact_messages` is up to date.\n";

    // 3. Table: appointments schema upgrade
    echo "[3/6] Verifying `appointments` table...\n";
    $apptCols = [];
    $stmt = $pdo->query("DESCRIBE `appointments`");
    while ($r = $stmt->fetch()) {
        $apptCols[$r['Field']] = true;
    }
    if (!isset($apptCols['remarks'])) {
        $pdo->exec("ALTER TABLE `appointments` ADD COLUMN `remarks` VARCHAR(255) NULL AFTER `status`;");
        echo "      + Added column `remarks`\n";
    }
    echo "      ✓ Table `appointments` is up to date.\n";

    // 4. Table: users schema upgrade
    echo "[4/6] Verifying `users` table...\n";
    $userCols = [];
    $stmt = $pdo->query("DESCRIBE `users`");
    while ($r = $stmt->fetch()) {
        $userCols[$r['Field']] = true;
    }
    if (!isset($userCols['password_hash'])) {
        $pdo->exec("ALTER TABLE `users` ADD COLUMN `password_hash` VARCHAR(255) NULL AFTER `email_type`;");
        echo "      + Added column `password_hash`\n";
    }
    echo "      ✓ Table `users` is up to date.\n";

    // 5. Seed / Synchronize Officer Accounts
    echo "[5/6] Ensuring verified Student Org Officer accounts exist...\n";
    $pwdHash = password_hash('admin123', PASSWORD_DEFAULT);

    $officers = [
        [
            'first_name' => 'Janna Alyssa',
            'middle_name' => '',
            'last_name' => 'Balena',
            'student_id' => '202511509',
            'course' => 'BSIT',
            'year_level' => '4th Year',
            'email' => 'janalysabln@gmail.com',
            'role' => 'officer',
            'status' => 'active'
        ],
        [
            'first_name' => 'Anna Mae',
            'middle_name' => '',
            'last_name' => 'Almosa',
            'student_id' => '202511510',
            'course' => 'BSCS',
            'year_level' => '4th Year',
            'email' => 'annamaealmosa@gmail.com',
            'role' => 'officer',
            'status' => 'active'
        ],
        [
            'first_name' => 'SOAMS',
            'middle_name' => 'Official',
            'last_name' => 'Helpdesk',
            'student_id' => 'SOAMS-OFFICIAL',
            'course' => 'BSCS',
            'year_level' => '4th Year',
            'email' => 'soams@cvsu.edu.ph',
            'role' => 'officer',
            'status' => 'active'
        ],
        [
            'first_name' => 'CvSU',
            'middle_name' => 'Org',
            'last_name' => 'Officer',
            'student_id' => 'OFFICER-001',
            'course' => 'BSCS',
            'year_level' => '3rd Year',
            'email' => 'officer@cvsu.edu.ph',
            'role' => 'officer',
            'status' => 'active'
        ],
        [
            'first_name' => 'System',
            'middle_name' => 'Main',
            'last_name' => 'Administrator',
            'student_id' => 'ADMIN-001',
            'course' => 'BSIT',
            'year_level' => '4th Year',
            'email' => 'admin@cvsu.edu.ph',
            'role' => 'admin',
            'status' => 'active'
        ]
    ];

    foreach ($officers as $off) {
        $chk = $pdo->prepare("SELECT id FROM `users` WHERE LOWER(email) = LOWER(?) OR student_id = ?");
        $chk->execute([$off['email'], $off['student_id']]);
        $row = $chk->fetch();

        if ($row) {
            $upd = $pdo->prepare("UPDATE `users` SET 
                `first_name` = ?, `last_name` = ?, `course` = ?, `year_level` = ?,
                `role` = ?, `status` = 'active', `password_hash` = ?
                WHERE `id` = ?");
            $upd->execute([
                $off['first_name'], $off['last_name'], $off['course'], $off['year_level'],
                $off['role'], $pwdHash, $row['id']
            ]);
            echo "      ✓ Updated officer: {$off['email']}\n";
        } else {
            $ins = $pdo->prepare("INSERT INTO `users` 
                (`first_name`, `middle_name`, `last_name`, `student_id`, `course`, `year_level`, `email`, `role`, `status`, `password_hash`)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active', ?)");
            $ins->execute([
                $off['first_name'], $off['middle_name'], $off['last_name'], $off['student_id'],
                $off['course'], $off['year_level'], $off['email'], $off['role'], $pwdHash
            ]);
            echo "      + Created officer: {$off['email']}\n";
        }
    }

    // 6. System Settings default
    echo "[6/6] Verifying system settings & email dispatch configs...\n";
    $settings = [
        'operating_hours_start' => '08:00',
        'operating_hours_end' => '17:00',
        'lunch_break_start' => '12:00',
        'lunch_break_end' => '13:00',
        'max_appointments_per_slot' => '3',
        'mail_method' => 'auto',
        'smtp_host' => 'smtp.gmail.com',
        'smtp_port' => '587',
        'smtp_secure' => 'tls',
        'announcement' => 'Welcome to CvSU Bacoor SOAMS! Appointments are available Monday to Friday, 8:00 AM to 5:00 PM.'
    ];

    $insSet = $pdo->prepare("INSERT INTO `system_settings` (`setting_key`, `setting_value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`)");
    foreach ($settings as $k => $v) {
        $insSet->execute([$k, $v]);
    }
    echo "      ✓ System settings synchronized.\n";

    echo "\n====================================================\n";
    echo "DATABASE UPDATE COMPLETE AND FULLY HEALTHY!\n";
    echo "====================================================\n";

} catch (\Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    http_response_code(500);
}
