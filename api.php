<?php
declare(strict_types=1);

/**
 * SOAMS Unified REST API Router
 * Dispatches AJAX / JSON client requests to application route modules.
 */

require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/routes/auth.php';
require_once __DIR__ . '/app/routes/appointments.php';
require_once __DIR__ . '/app/routes/account.php';
require_once __DIR__ . '/app/routes/schedules.php';
require_once __DIR__ . '/app/routes/reports.php';
require_once __DIR__ . '/app/routes/backups.php';
require_once __DIR__ . '/app/routes/misc.php';

$action = trim($_GET['action'] ?? $_POST['action'] ?? '');

if ($action === '') {
    json_response([
        'status' => 'online',
        'system' => 'SOAMS API Gateway',
        'institution' => 'Cavite State University - Bacoor Campus',
        'version' => APP_VERSION,
        'documentation' => 'docs/Technical_Documentation.md',
    ]);
}

// Action Dispatch Map
$authActions = ['login', 'logout', 'current_user'];
$appointmentActions = ['list_appointments', 'book_appointment', 'update_status', 'cancel_appointment'];
$accountActions = ['get_profile', 'my_appointments', 'track_by_student_id'];
$scheduleActions = ['check_availability', 'calendar_overview'];
$reportActions = ['statistics', 'export_csv'];
$backupActions = ['list', 'create', 'download'];
$miscActions = ['send_contact', 'system_info'];

try {
    if (in_array($action, $authActions, true)) {
        handle_auth_routes($action);
    } elseif (in_array($action, $appointmentActions, true)) {
        handle_appointment_routes($action);
    } elseif (in_array($action, $accountActions, true)) {
        handle_account_routes($action);
    } elseif (in_array($action, $scheduleActions, true)) {
        handle_schedule_routes($action);
    } elseif (in_array($action, $reportActions, true)) {
        handle_report_routes($action);
    } elseif (in_array($action, $backupActions, true)) {
        handle_backup_routes($action);
    } elseif (in_array($action, $miscActions, true)) {
        handle_misc_routes($action);
    } else {
        json_error("Endpoint action '{$action}' not recognized.", 404);
    }
} catch (\Throwable $e) {
    json_error('Internal Server Error: ' . $e->getMessage(), 500);
}
