<?php
declare(strict_types=1);

/**
 * Appointment Notification & Audit Logger for SOAMS
 */

class Notifications {
    /**
     * Resilient database PDO retriever
     */
    public static function getPdo(): \PDO {
        global $pdo;
        if ($pdo instanceof \PDO) {
            return $pdo;
        }
        if (function_exists('get_pdo')) {
            return get_pdo();
        }
        if (class_exists('Database')) {
            return Database::getInstance();
        }
        if (file_exists(__DIR__ . '/db.php')) {
            require_once __DIR__ . '/db.php';
            return Database::getInstance();
        }
        if (file_exists(dirname(__DIR__) . '/includes/config.php')) {
            require_once dirname(__DIR__) . '/includes/config.php';
            global $pdo;
            if ($pdo instanceof \PDO) {
                return $pdo;
            }
        }
        throw new \RuntimeException('Database PDO connection not available.');
    }

    /**
     * Log status change and optionally email student
     */
    public static function logAppointmentEvent(
        int $appointmentId,
        string $status,
        string $note = '',
        string $changedBy = 'System'
    ): void {
        try {
            $pdo = self::getPdo();
            $check = $pdo->query("SHOW TABLES LIKE 'appointment_logs'")->fetch();
            if ($check) {
                $stmt = $pdo->prepare('INSERT INTO appointment_logs (appointment_id, status, notes, changed_by) VALUES (?, ?, ?, ?)');
                $stmt->execute([$appointmentId, $status, $note, $changedBy]);
            }
        } catch (\Throwable $e) {
            error_log("Notification log error: " . $e->getMessage());
        }
    }

    /**
     * Send real-time email notification to all Admin & Student Org Officer users
     * whenever a student books an appointment.
     */
    public static function notifyAdminsNewAppointment(array $appt): array {
        $results = ['success' => false, 'sent' => 0, 'recipients' => [], 'errors' => []];

        try {
            $pdo = self::getPdo();

            // 1. Fetch all active officers and admins
            $stmt = $pdo->query("SELECT id, first_name, last_name, email, role FROM users WHERE role IN ('officer', 'admin', 'staff') AND status = 'active'");
            $admins = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            if (empty($admins)) {
                return $results;
            }

            // 2. Prepare appointment details
            $studentName = trim($appt['student_name'] ?? 'Student');
            $studentId = trim($appt['student_id'] ?? 'N/A');
            $course = trim($appt['course'] ?? '');
            $yearLevel = trim($appt['year_level'] ?? '');
            $documents = trim($appt['documents'] ?? 'Documents');
            $purpose = trim($appt['purpose'] ?? 'General inquiry');
            $rawDate = $appt['appt_date'] ?? date('Y-m-d');
            $rawTime = $appt['appt_time'] ?? '09:00';
            
            $formattedDate = date('F d, Y', strtotime($rawDate));
            $formattedTime = date('h:i A', strtotime($rawTime));

            $subject = "🔔 [CvSU SOAMS] New Appointment: {$studentName} ({$formattedDate})";

            // Determine admin portal URL dynamically (works on XAMPP subfolder, LAN, and public tunnels)
            $adminUrl = 'http://localhost/SOAMS_XAMPP_NEW/admin.php';
            if (!empty($_SERVER['HTTP_HOST'])) {
                $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ? 'https' : 'http';
                $basePath = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
                $adminUrl = "{$proto}://{$_SERVER['HTTP_HOST']}{$basePath}/admin.php";
            }

            // 3. Craft CvSU Branded HTML Email
            $html = "
            <!DOCTYPE html>
            <html>
            <head>
                <meta charset='utf-8'>
                <title>New Appointment Notification</title>
            </head>
            <body style='margin:0;padding:20px;background-color:#f4f7f4;font-family:Arial,Helvetica,sans-serif;color:#1e293b;'>
                <div style='max-width:620px;margin:0 auto;background:#ffffff;border-radius:12px;overflow:hidden;box-shadow:0 6px 20px rgba(0,0,0,0.06);border:1px solid #e2e8f0;'>
                    
                    <!-- Header Banner -->
                    <div style='background:linear-gradient(135deg, #0b6623 0%, #116c31 50%, #15803d 100%);padding:25px;text-align:center;color:#ffffff;border-bottom:4px solid #fbb034;'>
                        <div style='font-size:12px;font-weight:bold;letter-spacing:1px;text-transform:uppercase;color:#fde047;margin-bottom:4px;'>Cavite State University &bull; Bacoor Campus</div>
                        <h1 style='margin:0;font-size:22px;color:#ffffff;'>SOAMS Admin Notification</h1>
                        <p style='margin:6px 0 0 0;font-size:13.5px;color:#edf5ed;'>Student Organization & Appointment Management System</p>
                    </div>

                    <!-- Main Body -->
                    <div style='padding:28px 24px;'>
                        <div style='background:#f0fdf4;border-left:4px solid #16a34a;padding:12px 16px;border-radius:4px;margin-bottom:22px;'>
                            <strong style='color:#166534;font-size:15px;display:block;'>📌 New Appointment Booked by Student</strong>
                            <span style='color:#15803d;font-size:13px;'>A student has submitted an appointment request for document evaluation and processing.</span>
                        </div>

                        <!-- Details Grid / Table -->
                        <table style='width:100%;border-collapse:collapse;margin-bottom:24px;font-size:14px;'>
                            <tr style='border-bottom:1px solid #f1f5f9;'>
                                <td style='padding:10px 8px;color:#64748b;font-weight:bold;width:35%;'>Student Name:</td>
                                <td style='padding:10px 8px;color:#0f172a;font-weight:bold;'>{$studentName}</td>
                            </tr>
                            <tr style='border-bottom:1px solid #f1f5f9;'>
                                <td style='padding:10px 8px;color:#64748b;font-weight:bold;'>Student ID:</td>
                                <td style='padding:10px 8px;color:#0f172a;'><code>{$studentId}</code></td>
                            </tr>
                            <tr style='border-bottom:1px solid #f1f5f9;'>
                                <td style='padding:10px 8px;color:#64748b;font-weight:bold;'>Program & Year:</td>
                                <td style='padding:10px 8px;color:#0f172a;'>{$course} - {$yearLevel}</td>
                            </tr>
                            <tr style='border-bottom:1px solid #f1f5f9;'>
                                <td style='padding:10px 8px;color:#64748b;font-weight:bold;'>Document(s):</td>
                                <td style='padding:10px 8px;color:#0b6623;font-weight:bold;'>{$documents}</td>
                            </tr>
                            <tr style='border-bottom:1px solid #f1f5f9;background:#f8fafc;'>
                                <td style='padding:12px 8px;color:#0f172a;font-weight:bold;'>Scheduled Date:</td>
                                <td style='padding:12px 8px;color:#1e40af;font-weight:bold;font-size:15px;'>🗓️ {$formattedDate}</td>
                            </tr>
                            <tr style='border-bottom:1px solid #f1f5f9;background:#f8fafc;'>
                                <td style='padding:12px 8px;color:#0f172a;font-weight:bold;'>Scheduled Time:</td>
                                <td style='padding:12px 8px;color:#1e40af;font-weight:bold;font-size:15px;'>🕒 {$formattedTime}</td>
                            </tr>
                            <tr>
                                <td style='padding:10px 8px;color:#64748b;font-weight:bold;vertical-align:top;'>Purpose:</td>
                                <td style='padding:10px 8px;color:#334155;line-height:1.4;'>{$purpose}</td>
                            </tr>
                        </table>

                        <!-- CTA Button -->
                        <div style='text-align:center;margin:30px 0 15px 0;'>
                            <a href='{$adminUrl}' style='display:inline-block;background:#0b6623;color:#ffffff;text-decoration:none;font-weight:bold;font-size:14.5px;padding:12px 28px;border-radius:8px;box-shadow:0 4px 12px rgba(11,102,35,0.25);'>
                                🛡️ Open SOAMS Admin Portal
                            </a>
                        </div>
                    </div>

                    <!-- Footer -->
                    <div style='background:#f8fafc;padding:16px 20px;text-align:center;font-size:12px;color:#94a3b8;border-top:1px solid #e2e8f0;'>
                        This is an automated notification from CvSU Bacoor SOAMS.<br>
                        Cavite State University &ndash; Bacoor Campus, Cavite.
                    </div>
                </div>
            </body>
            </html>";

            // 4. Dispatch email to each admin/officer
            require_once __DIR__ . '/mailer.php';
            foreach ($admins as $adm) {
                $admEmail = trim($adm['email'] ?? '');
                $admName = trim(($adm['first_name'] ?? '') . ' ' . ($adm['last_name'] ?? '')) ?: 'Admin Officer';

                if (!empty($admEmail) && filter_var($admEmail, FILTER_VALIDATE_EMAIL)) {
                    $sendRes = \Mailer::sendDetailed($admEmail, $admName, $subject, $html);
                    if ($sendRes['success']) {
                        $results['sent']++;
                    } else {
                        $results['errors'][] = "Failed to {$admEmail}: " . ($sendRes['error'] ?? 'Unknown error');
                    }
                    $results['recipients'][] = $admEmail;
                }
            }

            $results['success'] = ($results['sent'] > 0);

            // Log event
            if (!empty($appt['id'])) {
                self::logAppointmentEvent(
                    (int)$appt['id'],
                    'Pending',
                    "Admin notification dispatched to " . implode(', ', $results['recipients']),
                    'System/EmailService'
                );
            }

        } catch (\Throwable $e) {
            $results['errors'][] = $e->getMessage();
            error_log("notifyAdminsNewAppointment error: " . $e->getMessage());
        }

        return $results;
    }

    /**
     * Send email notification to student about their appointment status update
     */
    public static function notifyStatusUpdate(array $appointment, string $newStatus, string $remarks = ''): void {
        $studentEmail = $appointment['email'] ?? '';
        $studentName = $appointment['student_name'] ?? 'Student';
        if (empty($studentEmail)) {
            try {
                $pdo = self::getPdo();
                $stmt = $pdo->prepare('SELECT email FROM users WHERE student_id = ? LIMIT 1');
                $stmt->execute([$appointment['student_id']]);
                $studentEmail = $stmt->fetchColumn() ?: '';
            } catch (\Throwable $e) {
                return;
            }
        }

        if (empty($studentEmail)) return;

        require_once __DIR__ . '/mailer.php';
        $subject = "SOAMS Update: Your Appointment is {$newStatus}";
        $html = "
        <div style='font-family:Arial,sans-serif;max-width:600px;margin:0 auto;padding:20px;border:1px solid #e2e8f0;border-radius:8px;'>
            <h2 style='color:#0f5132;'>CvSU Bacoor &middot; SOAMS</h2>
            <p>Hello <b>" . htmlspecialchars($studentName, ENT_QUOTES, 'UTF-8') . "</b>,</p>
            <p>Your appointment request for <b>" . htmlspecialchars($appointment['documents'], ENT_QUOTES, 'UTF-8') . "</b> has been updated to:</p>
            <div style='font-size:18px;font-weight:bold;color:#1e3a8a;padding:10px 15px;background:#eff6ff;border-left:4px solid #3b82f6;margin:15px 0;'>
                " . htmlspecialchars($newStatus, ENT_QUOTES, 'UTF-8') . "
            </div>
            <p><b>Date:</b> " . htmlspecialchars($appointment['appt_date'], ENT_QUOTES, 'UTF-8') . "<br>
            <b>Time:</b> " . htmlspecialchars($appointment['appt_time'], ENT_QUOTES, 'UTF-8') . "<br>
            <b>Remarks:</b> " . htmlspecialchars($remarks ?: 'None', ENT_QUOTES, 'UTF-8') . "</p>
            <p style='color:#64748b;font-size:13px;margin-top:25px;'>Please present your valid Student ID when claiming your documents at the Registrar/Student Services office.</p>
        </div>";

        \Mailer::send($studentEmail, $studentName, $subject, $html);
        self::logAppointmentEvent((int)$appointment['id'], $newStatus, "Notification sent to {$studentEmail}: {$remarks}", 'Admin/System');
    }
}
