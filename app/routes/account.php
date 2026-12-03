<?php
declare(strict_types=1);

/**
 * Route: Student Account & Profile API
 */

function handle_account_routes(string $action): void {
    $pdo = get_pdo();
    $user = Auth::user();

    if (!$user && $action !== 'track_by_student_id') {
        json_error('Unauthorized. Please log in.', 401);
    }

    switch ($action) {
        case 'get_profile':
            json_success(['user' => $user]);
            break;

        case 'my_appointments':
            $stmt = $pdo->prepare('SELECT * FROM appointments WHERE student_id = ? ORDER BY appt_date DESC, appt_time DESC');
            $stmt->execute([$user['student_id']]);
            $appointments = $stmt->fetchAll();
            json_success(['appointments' => $appointments]);
            break;

        case 'track_by_student_id':
            $studentId = trim($_GET['student_id'] ?? '');
            if (!$studentId) {
                json_error('Student ID is required');
            }
            $stmt = $pdo->prepare('SELECT id, student_id, student_name, course, documents, appt_date, appt_time, status, created_at 
                                   FROM appointments WHERE student_id = ? ORDER BY created_at DESC LIMIT 10');
            $stmt->execute([$studentId]);
            $results = $stmt->fetchAll();
            json_success(['results' => $results, 'count' => count($results)]);
            break;

        default:
            json_error("Unknown account action: {$action}", 404);
    }
}
