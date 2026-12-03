<?php
require_once __DIR__ . '/includes/config.php';
$msg = ''; 
$msgType = 'err';
$successSubmitted = false;
$v = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($_POST as $key => $value) $v[$key] = is_string($value) ? trim($value) : $value;
    $regRole = in_array($v['role'] ?? '', ['student', 'officer'], true) ? $v['role'] : 'student';

    $firstName = $v['firstName'] ?? '';
    $lastName = $v['lastName'] ?? '';
    $middleName = $v['middleName'] ?: null;
    $studentId = $v['studentId'] ?? '';
    $email = $v['email'] ?? '';
    $emailType = $v['emailType'] ?? 'Personal email';
    $course = $v['course'] ?? '';
    $yearLevel = $v['yearLevel'] ?? '';
    $studentType = $v['studentType'] ?? 'Regular';
    $enrollment = $v['enrollment'] ?? 'Enrolled';

    $valid = ($firstName !== '') && ($lastName !== '') && ($studentId !== '')
        && in_array($course, COURSES, true)
        && in_array($yearLevel, YEARS, true)
        && filter_var($email, FILTER_VALIDATE_EMAIL)
        && ($emailType !== 'CvSU email' || preg_match('/@cvsu\.edu\.ph$/i', $email));

    if (!$valid) {
        $msg = ($emailType === 'CvSU email' && !preg_match('/@cvsu\.edu\.ph$/i', $email))
            ? 'A CvSU email must end with @cvsu.edu.ph.' : 'Please complete all required fields properly.';
    } else {
        $check = $pdo->prepare('SELECT id FROM users WHERE student_id = ? OR email = ? LIMIT 1');
        $check->execute([$studentId, $email]);
        if ($check->fetch()) {
            $msg = 'This Student ID or Email is already registered. Please log in or check your details.';
        } else {
            // Insert with status = 'pending' (NEEDS VERIFICATION BY STUDENT ORG)
            $insert = $pdo->prepare('INSERT INTO users 
                (first_name, middle_name, last_name, student_id, course, year_level, student_type, enrollment, email, email_type, role, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "pending")');
            
            $insert->execute([$firstName, $middleName, $lastName, $studentId, $course, $yearLevel, $studentType, $enrollment, $email, $emailType, $regRole]);
            $newUserId = (int)$pdo->lastInsertId();

            // Notify Student Organization Officers in Notification Center
            try {
                $roleLabel = ($regRole === 'officer') ? 'Student Org Officer' : 'Student';
                $notifTitle = "New Account Pending Approval: {$firstName} {$lastName}";
                $notifMsg = "{$roleLabel} {$firstName} {$lastName} (Student ID: {$studentId}, {$course} {$yearLevel}) registered and is awaiting verification.";
                $pdo->prepare('INSERT INTO admin_notifications (title, message) VALUES (?, ?)')
                    ->execute([$notifTitle, $notifMsg]);
            } catch (\Throwable $t) {}

            $successSubmitted = true;
        }
    }
}

function sel($name, $val, $v) { return (($v[$name] ?? '') === $val) ? 'selected' : ''; }
$title = 'Sign Up'; 
require 'includes/header.php';
?>

<header class="page-head">
    <div class="wrap">
        <h1>Create Account</h1>
        <p>Join the CvSU Bacoor Student Organization & Appointment System.</p>
    </div>
</header>

<div class="wrap" style="max-width: 720px; margin: 0 auto 50px;">
<?php if ($successSubmitted): ?>
    <div class="card" style="padding:35px 25px; text-align:center; border-radius:12px; border-top:5px solid #f59e0b; box-shadow:0 10px 30px rgba(0,0,0,0.06);">
        <div style="font-size:45px; margin-bottom:12px;">⏳</div>
        <h2 style="color:#0f5132; margin-bottom:10px;">Registration Submitted Successfully!</h2>
        <p style="color:#1e293b; font-size:16px; font-weight:600; margin-bottom:14px;">Your account is currently <span style="background:#fef3c7; color:#92400e; padding:3px 10px; border-radius:99px;">Pending Approval</span></p>
        <p style="color:#64748b; font-size:14px; max-width:550px; margin:0 auto 25px; line-height:1.6;">
            To ensure the security and legitimacy of our campus portal, Student Organization Officers review all new registrations before activating accounts. You will be able to log in once your credentials have been verified.
        </p>
        <div style="display:flex; justify-content:center; gap:12px;">
            <a href="login.php" class="btn btn-or" style="padding:10px 24px; text-decoration:none;">Go to Log In</a>
            <a href="dashboard.php" class="btn" style="background:#e2e8f0; color:#334155; padding:10px 24px; text-decoration:none;">Return to Dashboard</a>
        </div>
    </div>
<?php else: ?>
    <form class="form" method="post" style="box-shadow:0 10px 30px rgba(0,0,0,0.06); border-radius:12px; padding:28px;">
        <!-- 2 Roles Only: Student or Student Organization -->
        <div style="background:#f8fafc; border:1px solid #e2e8f0; padding:16px; border-radius:10px; margin-bottom:22px;">
            <label style="font-size:14px; color:#0f5132; margin-bottom:10px; display:block; font-weight:700;">Select Account Role:</label>
            <div style="display:flex; gap:20px; flex-wrap:wrap;">
                <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-weight:600; font-size:14.5px;">
                    <input type="radio" name="role" value="student" <?= (!isset($v['role']) || $v['role']==='student')?'checked':'' ?>> 
                    👨‍🎓 Student (Book Appointments)
                </label>
                <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-weight:600; font-size:14.5px;">
                    <input type="radio" name="role" value="officer" <?= (isset($v['role']) && $v['role']==='officer')?'checked':'' ?>> 
                    🏛️ Student Organization (Manage Appointments)
                </label>
            </div>
            <small style="color:#64748b; font-size:12px; display:block; margin-top:8px;">All new accounts will undergo verification by Student Organization Officers before activation.</small>
        </div>

        <div class="fgrid">
            <div><label>First name</label><input name="firstName" value="<?= e($v['firstName'] ?? '') ?>" required></div>
            <div><label>Middle name (Optional)</label><input name="middleName" value="<?= e($v['middleName'] ?? '') ?>"></div>
            <div><label>Last name</label><input name="lastName" value="<?= e($v['lastName'] ?? '') ?>" required></div>
            <div>
                <label id="lblId">Student ID</label>
                <input id="inId" name="studentId" value="<?= e($v['studentId'] ?? '') ?>" placeholder="e.g. 2023-10021" required>
                <small style="color:#64748b; font-size:11.5px; display:block; margin-top:3px;">Used strictly by Student Org for student identity verification</small>
            </div>

            <div><label>Email</label><input name="email" type="email" value="<?= e($v['email'] ?? '') ?>" required></div>
            <div>
                <label>Email type</label>
                <select name="emailType" required>
                    <option value="">Select email type</option>
                    <option <?= sel('emailType','Personal email',$v) ?>>Personal email</option>
                    <option <?= sel('emailType','CvSU email',$v) ?>>CvSU email</option>
                </select>
            </div>

            <div>
                <label id="lblCourse">Program</label>
                <select name="course" required>
                    <option value="">Select program</option>
                    <?php foreach(COURSES as $c): ?>
                        <option value="<?= e($c) ?>" <?= sel('course',$c,$v) ?>><?= e($c) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label>Year level</label>
                <select name="yearLevel" required>
                    <option value="">Select year level</option>
                    <?php foreach(YEARS as $y): ?>
                        <option value="<?= e($y) ?>" <?= sel('yearLevel',$y,$v) ?>><?= e($y) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label>Student type</label>
                <select name="studentType" required>
                    <option value="">Select type</option>
                    <option <?= sel('studentType','Regular',$v) ?>>Regular</option>
                    <option <?= sel('studentType','Irregular',$v) ?>>Irregular</option>
                </select>
            </div>

            <div>
                <label>Enrollment status</label>
                <select name="enrollment" required>
                    <option value="">Select status</option>
                    <option <?= sel('enrollment','Enrolled',$v) ?>>Enrolled</option>
                    <option <?= sel('enrollment','Not enrolled',$v) ?>>Not enrolled</option>
                </select>
            </div>
        </div>

        <button class="btn btn-or" style="width:100%; margin-top:22px; padding:12px; font-size:15px; font-weight:700;">Submit Account Registration</button>
        <?php if($msg): ?><div class="msg err" style="margin-top:16px;"><?= e($msg) ?></div><?php endif; ?>
        <p class="alt" style="text-align:center; margin-top:16px;">Already have an approved account? <a href="login.php" style="font-weight:bold; color:#0f5132;">Log in</a></p>
    </form>
<?php endif; ?>
</div>

<?php require 'includes/footer.php'; ?>
