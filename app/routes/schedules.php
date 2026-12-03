<?php
declare(strict_types=1);

/**
 * Route: Schedules & Calendar Availability API
 */

function handle_schedule_routes(string $action): void {
    $pdo = get_pdo();

    switch ($action) {
        case 'check_availability':
            $date = trim($_GET['date'] ?? '');
            if (!$date || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                json_error('Valid date (YYYY-MM-DD) is required');
            }

            // Check if weekend
            $dayOfWeek = date('N', strtotime($date));
            if ($dayOfWeek >= 6) {
                json_success([
                    'available' => false,
                    'reason' => 'Closed on weekends. CvSU offices operate Monday to Friday.',
                    'slots' => []
                ]);
            }

            // Query booked counts for this date
            $stmt = $pdo->prepare('SELECT appt_time, COUNT(*) as booked FROM appointments 
                                   WHERE appt_date = ? AND status != "Cancelled" 
                                   GROUP BY appt_time');
            $stmt->execute([$date]);
            $bookedSlots = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

            // Time slots from 8am to 4pm (excluding 12pm lunch)
            $availableTimes = [
                '08:00', '08:30', '09:00', '09:30', '10:00', '10:30', '11:00', '11:30',
                '13:00', '13:30', '14:00', '14:30', '15:00', '15:30', '16:00', '16:30'
            ];

            $maxPerSlot = (int)Settings::get('max_appointments_per_slot', 3);
            $slotDetails = [];

            foreach ($availableTimes as $time) {
                $count = (int)($bookedSlots[$time] ?? 0);
                $remaining = max(0, $maxPerSlot - $count);
                $slotDetails[] = [
                    'time' => $time,
                    'formatted' => date('h:i A', strtotime($time)),
                    'booked' => $count,
                    'remaining' => $remaining,
                    'is_available' => $remaining > 0
                ];
            }

            json_success([
                'date' => $date,
                'available' => true,
                'slots' => $slotDetails
            ]);
            break;

        case 'calendar_overview':
            $month = trim($_GET['month'] ?? date('Y-m'));
            $stmt = $pdo->prepare('SELECT appt_date, COUNT(*) as total, 
                                   SUM(CASE WHEN status="Pending" THEN 1 ELSE 0 END) as pending,
                                   SUM(CASE WHEN status="Approved" THEN 1 ELSE 0 END) as approved,
                                   SUM(CASE WHEN status="Ready for Pickup" THEN 1 ELSE 0 END) as ready
                                   FROM appointments 
                                   WHERE appt_date LIKE ? AND status != "Cancelled"
                                   GROUP BY appt_date');
            $stmt->execute(["{$month}%"]);
            $calendar = $stmt->fetchAll();
            json_success(['month' => $month, 'days' => $calendar]);
            break;

        default:
            json_error("Unknown schedule action: {$action}", 404);
    }
}
