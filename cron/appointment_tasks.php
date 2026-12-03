<?php
declare(strict_types=1);

/**
 * SOAMS Scheduled Maintenance & Reminder Tasks
 * Run via CLI: php cron/appointment_tasks.php
 * Or via Windows Task Scheduler using cron/appointment_tasks.bat
 */

$isCli = (php_sapi_name() === 'cli' || defined('STDIN'));
$cronSecret = 'soams_cron_secret_2026';

if (!$isCli) {
    $providedKey = $_GET['secret'] ?? '';
    if (!hash_equals($cronSecret, $providedKey)) {
        http_response_code(403);
        exit('Access Denied. CLI or valid secret token required.');
    }
}

require_once dirname(__DIR__) . '/app/bootstrap.php';

echo "[" . date('Y-m-d H:i:s') . "] Starting SOAMS Scheduled Tasks...\n";

$pdo = get_pdo();

// 1. Send reminders for tomorrow's appointments
$tomorrow = date('Y-m-d', strtotime('+1 day'));
$stmt = $pdo->prepare('SELECT a.*, u.email as student_email 
                       FROM appointments a 
                       LEFT JOIN users u ON a.user_id = u.id 
                       WHERE a.appt_date = ? AND a.status IN ("Approved", "Ready for Pickup")');
$stmt->execute([$tomorrow]);
$upcomingAppointments = $stmt->fetchAll();

echo "Found " . count($upcomingAppointments) . " appointments scheduled for tomorrow ({$tomorrow}).\n";

foreach ($upcomingAppointments as $appt) {
    $email = $appt['student_email'] ?: ($appt['email'] ?? '');
    if ($email) {
        $subject = "Reminder: Your SOAMS Appointment is Tomorrow";
        $body = "
        <div style='font-family:Arial,sans-serif;max-width:600px;margin:0 auto;padding:20px;border:1px solid #e2e8f0;'>
            <h2 style='color:#0f5132;'>CvSU Bacoor &middot; SOAMS</h2>
            <p>Dear <b>" . e($appt['student_name']) . "</b>,</p>
            <p>This is a reminder that you have an appointment tomorrow:</p>
            <ul>
                <li><b>Date:</b> " . e($appt['appt_date']) . "</li>
                <li><b>Time:</b> " . e($appt['appt_time']) . "</li>
                <li><b>Document:</b> " . e($appt['documents']) . "</li>
                <li><b>Status:</b> " . e($appt['status']) . "</li>
            </ul>
            <p>Please bring your valid student ID card.</p>
        </div>";
        Mailer::send($email, $appt['student_name'], $subject, $body);
        Notifications::logAppointmentEvent((int)$appt['id'], $appt['status'], "Tomorrow reminder sent to {$email}", 'Cron/Scheduler');
    }
}

// 2. Auto-cancel / mark overdue past pending appointments
$yesterday = date('Y-m-d', strtotime('-1 day'));
$updatePending = $pdo->prepare('UPDATE appointments SET status = "Cancelled", remarks = "Auto-cancelled: Date elapsed without appearance" WHERE appt_date <= ? AND status = "Pending"');
$updatePending->execute([$yesterday]);
$cancelledCount = $updatePending->rowCount();
if ($cancelledCount > 0) {
    echo "Marked {$cancelledCount} past pending appointment(s) as Cancelled.\n";
}

// 3. Automated Weekly Backup
$backupResult = Backup::createBackup();
if ($backupResult['success']) {
    echo "Automated database backup created: " . $backupResult['filename'] . " (" . $backupResult['size'] . " bytes)\n";
} else {
    echo "Automated backup warning: " . ($backupResult['error'] ?? 'Unknown error') . "\n";
}

echo "[" . date('Y-m-d H:i:s') . "] SOAMS Scheduled Tasks completed successfully.\n";
