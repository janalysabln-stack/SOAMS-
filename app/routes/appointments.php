<?php
declare(strict_types=1);

/**
 * Route: Appointments API
 */

function handle_appointment_routes(string $action): void {
    $pdo = get_pdo();

    switch ($action) {
        case 'list_appointments':
            $isAdmin = Auth::isAdmin();
            $status = trim($_GET['status'] ?? '');
            $date = trim($_GET['date'] ?? '');
            $search = trim($_GET['search'] ?? '');

            $sql = 'SELECT a.*, u.email as student_email FROM appointments a 
                    LEFT JOIN users u ON a.user_id = u.id ';
            $params = [];
            $where = [];

            if (!$isAdmin) {
                $user = Auth::user();
                if (!$user) {
                    json_error('Unauthorized. Please log in.', 401);
                }
                $where[] = 'a.student_id = ?';
                $params[] = $user['student_id'];
            }

            if ($status !== '') {
                $where[] = 'a.status = ?';
                $params[] = $status;
            }

            if ($date !== '') {
                $where[] = 'a.appt_date = ?';
                $params[] = $date;
            }

            if ($search !== '') {
                $where[] = '(a.student_id LIKE ? OR a.student_name LIKE ? OR a.documents LIKE ?)';
                $params[] = "%{$search}%";
                $params[] = "%{$search}%";
                $params[] = "%{$search}%";
            }

            if (!empty($where)) {
                $sql .= ' WHERE ' . implode(' AND ', $where);
            }

            $sql .= ' ORDER BY a.appt_date DESC, a.appt_time DESC LIMIT 100';

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $appointments = $stmt->fetchAll();

            json_success(['appointments' => $appointments, 'count' => count($appointments)]);
            break;

        case 'book_appointment':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                json_error('POST method required', 405);
            }
            $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            $studentId = trim($input['studentId'] ?? '');
            $studentName = trim($input['studentName'] ?? '');
            $course = trim($input['course'] ?? '');
            $yearLevel = trim($input['yearLevel'] ?? '');
            $docs = $input['docs'] ?? [];
            if (is_string($docs)) {
                $docs = array_filter(array_map('trim', explode(',', $docs)));
            }
            $purpose = trim($input['purpose'] ?? '');
            $date = trim($input['date'] ?? '');
            $time = trim($input['time'] ?? '');

            if (!$studentId || !$studentName || !$course || !$yearLevel || empty($docs) || !$purpose || !$date || !$time) {
                json_error('All fields and at least one requested document are required.');
            }

            // Date & Schedule Validations: No same-day and Monday to Friday only
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date <= date('Y-m-d')) {
                json_error('Same-day and past bookings are not allowed. Please choose a future date (at least 1 day in advance).');
            }
            if ((int)date('N', strtotime($date)) >= 6) {
                json_error('Appointments are only available from Monday to Friday. CvSU offices are closed on weekends.');
            }
            if ($time < '08:00' || $time > '17:00') {
                json_error('Please select an appointment time during office hours (08:00 AM to 05:00 PM).');
            }

            // Check student
            $stCheck = $pdo->prepare('SELECT id, email FROM users WHERE student_id = ? LIMIT 1');
            $stCheck->execute([$studentId]);
            $student = $stCheck->fetch();

            $userId = $student ? (int)$student['id'] : null;

            $insert = $pdo->prepare('INSERT INTO appointments 
                (user_id, student_id, student_name, course, year_level, documents, purpose, appt_date, appt_time, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, "Pending")');
            
            $docList = implode(', ', (array)$docs);
            $insert->execute([$userId, $studentId, $studentName, $course, $yearLevel, $docList, $purpose, $date, $time]);
            $apptId = (int)$pdo->lastInsertId();

            Notifications::logAppointmentEvent($apptId, 'Pending', 'Appointment request submitted by student', $studentName);

            // Dispatch real-time email notification to Admin Users
            Notifications::notifyAdminsNewAppointment([
                'id' => $apptId,
                'student_name' => $studentName,
                'student_id' => $studentId,
                'course' => $course,
                'year_level' => $yearLevel,
                'documents' => $docList,
                'purpose' => $purpose,
                'appt_date' => $date,
                'appt_time' => $time,
            ]);

            json_success([
                'appointment_id' => $apptId,
                'status' => 'Pending',
                'message' => 'Appointment request submitted successfully!'
            ]);
            break;

        case 'update_status':
            if (!Auth::isAdmin()) {
                json_error('Unauthorized. Administrator or Registrar permission required.', 403);
            }
            $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            $id = (int)($input['id'] ?? 0);
            $newStatus = trim($input['status'] ?? '');
            $remarks = trim($input['remarks'] ?? '');

            $validStatuses = ['Pending', 'Approved', 'Ready for Pickup', 'Completed', 'Cancelled'];
            if (!$id || !in_array($newStatus, $validStatuses, true)) {
                json_error('Invalid appointment ID or status.');
            }

            // Find appointment
            $stmt = $pdo->prepare('SELECT * FROM appointments WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            $appt = $stmt->fetch();
            if (!$appt) {
                json_error('Appointment not found.', 404);
            }

            $update = $pdo->prepare('UPDATE appointments SET status = ? WHERE id = ?');
            $update->execute([$newStatus, $id]);

            Notifications::notifyStatusUpdate($appt, $newStatus, $remarks);

            json_success([
                'id' => $id,
                'status' => $newStatus,
                'message' => "Appointment #{$id} status updated to {$newStatus}."
            ]);
            break;

        case 'cancel_appointment':
            $user = Auth::user();
            if (!$user) {
                json_error('Unauthorized. Log in to cancel appointment.', 401);
            }
            $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
            $id = (int)($input['id'] ?? 0);
            
            $stmt = $pdo->prepare('SELECT * FROM appointments WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            $appt = $stmt->fetch();
            if (!$appt) {
                json_error('Appointment not found.', 404);
            }

            // Ensure appointment belongs to user or user is admin
            if ($appt['student_id'] !== $user['student_id'] && !Auth::isAdmin()) {
                json_error('You do not have permission to cancel this appointment.', 403);
            }

            $update = $pdo->prepare('UPDATE appointments SET status = "Cancelled" WHERE id = ?');
            $update->execute([$id]);

            Notifications::logAppointmentEvent($id, 'Cancelled', 'Cancelled by student or admin', $user['student_id']);

            json_success(['message' => 'Appointment successfully cancelled.']);
            break;

        default:
            json_error("Unknown appointment action: {$action}", 404);
    }
}
