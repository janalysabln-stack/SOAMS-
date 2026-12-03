<?php
require_once __DIR__ . '/includes/config.php';
$user = current_user(); $msg = ''; $err = false;
$DOCS = ['Certificate of Enrollment','Good Moral Certificate','TOR (Transcript of Records)','Diploma','COG (Certificate of Grades)','Others'];
$AVAILABLE_TIMES = [
    '08:00' => '08:00 AM',
    '08:30' => '08:30 AM',
    '09:00' => '09:00 AM',
    '09:30' => '09:30 AM',
    '10:00' => '10:00 AM',
    '10:30' => '10:30 AM',
    '11:00' => '11:00 AM',
    '11:30' => '11:30 AM',
    '12:00' => '12:00 PM (Lunch Hour)',
    '12:30' => '12:30 PM (Lunch Hour)',
    '13:00' => '01:00 PM',
    '13:30' => '01:30 PM',
    '14:00' => '02:00 PM',
    '14:30' => '02:30 PM',
    '15:00' => '03:00 PM',
    '15:30' => '03:30 PM',
    '16:00' => '04:00 PM',
    '16:30' => '04:30 PM',
    '17:00' => '05:00 PM',
];
$f = ['studentId'=>$user['student_id'] ?? '', 'studentName'=>$user ? trim($user['first_name'].' '.$user['middle_name'].' '.$user['last_name']) : '', 'course'=>$user['course'] ?? '', 'yearLevel'=>$user['year_level'] ?? '', 'purpose'=>'', 'date'=>'', 'time'=>''];
$checked = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['studentId','studentName','course','yearLevel','purpose','date','time'] as $key) $f[$key] = trim($_POST[$key] ?? '');
    $checked = array_values(array_intersect($_POST['docs'] ?? [], $DOCS));
    $sidStmt = $pdo->prepare('SELECT * FROM users WHERE student_id = ? OR email = ? LIMIT 1');
    $sidStmt->execute([$f['studentId'], $f['studentId']]);
    $student = $sidStmt->fetch();
    if (!$student) { $msg = 'Student ID or Email was not found. Please register first.'; $err = true; }
    elseif (($student['status'] ?? 'active') === 'pending') { $msg = 'Your student account is currently PENDING APPROVAL. Student Organization officers are reviewing your registration.'; $err = true; }
    elseif (!$checked) { $msg = 'Select at least one document.'; $err = true; }
    elseif ($f['studentName'] !== trim($student['first_name'].' '.$student['middle_name'].' '.$student['last_name']) || $f['course'] !== $student['course'] || $f['yearLevel'] !== $student['year_level']) { $msg = 'Student name, program, or year level does not match the registered account details.'; $err = true; }
    elseif ($f['purpose'] === '' || !in_array($f['course'], COURSES, true) || !in_array($f['yearLevel'], YEARS, true)) { $msg = 'Please complete all fields.'; $err = true; }
    elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['date']) || $f['date'] <= date('Y-m-d')) {
        $msg = 'Same-day and past bookings are not allowed. Please choose a date at least 1 day in advance.';
        $err = true;
    }
    elseif ((int)date('N', strtotime($f['date'])) >= 6) {
        $msg = 'Appointments are only allowed from Monday to Friday. CvSU offices are closed on weekends.';
        $err = true;
    }
    elseif (!preg_match('/^\d{2}:\d{2}$/', $f['time']) || $f['time'] < '08:00' || $f['time'] > '17:00') {
        $msg = 'Please choose a valid time during office hours (08:00 AM to 05:00 PM).';
        $err = true;
    }
    else {
        $stmt = $pdo->prepare('INSERT INTO appointments (user_id,student_id,student_name,course,year_level,documents,purpose,appt_date,appt_time) VALUES (?,?,?,?,?,?,?,?,?)');
        $stmt->execute([$student['id'], $student['student_id'], trim($student['first_name'].' '.$student['middle_name'].' '.$student['last_name']), $student['course'], $student['year_level'], implode(', ', $checked), $f['purpose'], $f['date'], $f['time']]);
        $newApptId = (int)$pdo->lastInsertId();

        // Dispatch alert notification and real-time email to Student Organization Officers & Admins
        try {
            $formattedTime = $AVAILABLE_TIMES[$f['time']] ?? $f['time'];
            $docsList = implode(', ', $checked);
            $studentFullName = trim($student['first_name'].' '.$student['last_name']);
            $notifTitle = "New Request: " . $docsList;
            $notifMsg = "Student " . $studentFullName . " (" . $student['student_id'] . " - " . $student['course'] . " " . $student['year_level'] . ") requested an appointment on " . $f['date'] . " at " . $formattedTime . ". Purpose: " . $f['purpose'];
            
            $notifStmt = $pdo->prepare('INSERT INTO admin_notifications (appointment_id, title, message) VALUES (?, ?, ?)');
            $notifStmt->execute([$newApptId, $notifTitle, $notifMsg]);

            // Real-time email dispatch to admin users' inbox
            require_once __DIR__ . '/app/db.php';
            require_once __DIR__ . '/app/mailer.php';
            require_once __DIR__ . '/app/notifications.php';
            Notifications::notifyAdminsNewAppointment([
                'id' => $newApptId,
                'student_name' => $studentFullName,
                'student_id' => $student['student_id'],
                'course' => $student['course'],
                'year_level' => $student['year_level'],
                'documents' => $docsList,
                'purpose' => $f['purpose'],
                'appt_date' => $f['date'],
                'appt_time' => $f['time'],
            ]);
        } catch (\Throwable $t) {
            error_log("Admin notification error: " . $t->getMessage());
        }

        $msg = 'Appointment request submitted successfully. Student Organization has been notified.';
        $f = ['studentId'=>'','studentName'=>'','course'=>'','yearLevel'=>'','purpose'=>'','date'=>'','time'=>'']; $checked = [];
    }
}
$title = 'Appointment'; require 'includes/header.php';
?>
<header class="page-head"><div class="wrap"><h1>Appointment Request</h1><p>Request a document and choose your schedule.</p></div></header>
<form class="form" method="post"><div class="fgrid">
<div><label>Student ID</label><input name="studentId" value="<?= e($f['studentId']) ?>" required></div>
<div><label>Student name</label><input name="studentName" value="<?= e($f['studentName']) ?>" required></div>
<div><label>Program</label><select name="course" required><option value="">Select program</option><?php foreach(COURSES as $c): ?><option value="<?= e($c) ?>" <?= $f['course']===$c?'selected':'' ?>><?= e($c) ?></option><?php endforeach; ?></select></div>
<div><label>Year level</label><select name="yearLevel" required><option value="">Select year level</option><?php foreach(YEARS as $y): ?><option value="<?= e($y) ?>" <?= $f['yearLevel']===$y?'selected':'' ?>><?= e($y) ?></option><?php endforeach; ?></select></div>
<div class="full"><label>Document requested</label><div class="docs"><?php foreach($DOCS as $d): ?><label><input type="checkbox" name="docs[]" value="<?= e($d) ?>" <?= in_array($d,$checked,true)?'checked':'' ?>><?= e($d) ?></label><?php endforeach; ?></div></div>
<div class="full"><label>Purpose of request</label><textarea name="purpose" rows="3" required><?= e($f['purpose']) ?></textarea></div>
<div>
  <label for="apptDate">Appointment date</label>
  <input type="date" id="apptDate" name="date" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= e($f['date']) ?>" required onchange="validateAppointmentDate(this)">
  <small style="color:#64748b;font-size:12px;display:block;margin-top:4px;">Monday to Friday only (No same-day booking)</small>
</div>
<div>
  <label for="apptTime">Appointment time</label>
  <select id="apptTime" name="time" required>
    <option value="">Select time (8:00 AM - 5:00 PM)</option>
    <?php foreach ($AVAILABLE_TIMES as $tVal => $tLbl): ?>
      <option value="<?= e($tVal) ?>" <?= $f['time'] === $tVal ? 'selected' : '' ?>><?= e($tLbl) ?></option>
    <?php endforeach; ?>
  </select>
  <small style="color:#64748b;font-size:12px;display:block;margin-top:4px;">Availability: 8:00 AM to 5:00 PM only</small>
</div>
</div><button class="btn">Submit Request</button><?php if($msg): ?><div class="msg <?= $err?'err':'' ?>"><?= e($msg) ?></div><?php endif; ?></form>

<script>
function validateAppointmentDate(input) {
    if (!input.value) return;
    const parts = input.value.split('-');
    if (parts.length !== 3) return;
    
    // Parse selected year, month (0-indexed), day
    const selected = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
    const dayOfWeek = selected.getDay(); // 0 = Sunday, 6 = Saturday

    const now = new Date();
    const today = new Date(now.getFullYear(), now.getMonth(), now.getDate());

    // Check same day or past
    if (selected <= today) {
        alert('Same-day and past bookings are not allowed. Please choose a future date (at least 1 day in advance).');
        input.value = '';
        return;
    }

    // Check weekends (Saturday or Sunday)
    if (dayOfWeek === 0 || dayOfWeek === 6) {
        alert('Appointments are only available from Monday to Friday. CvSU offices are closed on weekends.');
        input.value = '';
        return;
    }
}
</script>
<?php require 'includes/footer.php'; ?>
