<?php
declare(strict_types=1);

/**
 * Route: Reports & Statistics API
 */

function handle_report_routes(string $action): void {
    if (!Auth::isAdmin()) {
        json_error('Administrator privileges required.', 403);
    }

    $pdo = get_pdo();

    switch ($action) {
        case 'statistics':
            $stats = [];
            $stats['total_users'] = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
            $stats['total_appointments'] = (int)$pdo->query('SELECT COUNT(*) FROM appointments')->fetchColumn();
            
            // Status counts
            $stmt = $pdo->query('SELECT status, COUNT(*) as count FROM appointments GROUP BY status');
            $stats['by_status'] = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

            // By Course
            $courseStmt = $pdo->query('SELECT course, COUNT(*) as count FROM appointments GROUP BY course');
            $stats['by_course'] = $courseStmt->fetchAll(PDO::FETCH_KEY_PAIR);

            // Today's appointments
            $today = date('Y-m-d');
            $todayStmt = $pdo->prepare('SELECT COUNT(*) FROM appointments WHERE appt_date = ? AND status != "Cancelled"');
            $todayStmt->execute([$today]);
            $stats['today_count'] = (int)$todayStmt->fetchColumn();

            json_success(['stats' => $stats]);
            break;

        case 'export_csv':
            $status = trim($_GET['status'] ?? '');
            $from = trim($_GET['from'] ?? '');
            $to = trim($_GET['to'] ?? '');

            $sql = 'SELECT a.id, a.student_id, a.student_name, a.course, a.year_level, a.documents, a.purpose, a.appt_date, a.appt_time, a.status, a.created_at 
                    FROM appointments a';
            $where = [];
            $params = [];

            if ($status) {
                $where[] = 'a.status = ?';
                $params[] = $status;
            }
            if ($from) {
                $where[] = 'a.appt_date >= ?';
                $params[] = $from;
            }
            if ($to) {
                $where[] = 'a.appt_date <= ?';
                $params[] = $to;
            }

            if ($where) {
                $sql .= ' WHERE ' . implode(' AND ', $where);
            }
            $sql .= ' ORDER BY a.appt_date DESC, a.appt_time DESC';

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll();

            $filename = 'soams_appointments_' . date('Y-m-d_His') . '.csv';

            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'Student ID', 'Student Name', 'Program', 'Year Level', 'Documents', 'Purpose', 'Date', 'Time', 'Status', 'Created At']);
            foreach ($rows as $row) {
                fputcsv($out, array_values($row));
            }
            fclose($out);
            exit;

        default:
            json_error("Unknown report action: {$action}", 404);
    }
}
