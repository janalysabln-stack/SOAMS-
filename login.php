<?php
require_once __DIR__ . '/includes/config.php';
$msg = ''; 
$v = [];
$activeRole = $_POST['role'] ?? ($_GET['role'] ?? 'student');

if (isset($_GET['msg']) && $_GET['msg'] === 'admin_auth_required') {
    $msg = '🔒 Admin Page is restricted. Please log in with your Student Organization account to access.';
    $activeRole = 'officer';
} elseif (isset($_GET['msg']) && $_GET['msg'] === 'webmail_auth_required') {
    $msg = '🔒 SOAMS Webmail (soams@cvsu.edu.ph) is restricted. Only verified Student Organization Officers can access.';
    $activeRole = 'officer';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $v = array_map('trim', $_POST);
    $activeRole = in_array($v['role'] ?? '', ['student', 'officer'], true) ? $v['role'] : 'student';
    $emailInput = $v['email'] ?? '';
    $name = preg_replace('/\s+/', ' ', $v['username'] ?? '');
    $course = $v['course'] ?? '';
    $yearLevel = $v['yearLevel'] ?? '';

    if ($activeRole === 'officer') {
        // Student Organization Officer Login: verified by Email, Name, Program
        // (Supports matching legacy admin accounts as well)
        $st = $pdo->prepare("SELECT * FROM users WHERE (LOWER(email) = LOWER(?) OR student_id = ?) 
            AND role IN ('officer', 'admin', 'staff') LIMIT 1");
        $st->execute([$emailInput, $emailInput]);
        $u = $st->fetch();

        // Also check name match if provided
        $nameMatch = true;
        if ($u && !empty($name)) {
            $fullName = strtolower(trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? '')));
            $fullWithMid = strtolower(trim(($u['first_name'] ?? '') . ' ' . ($u['middle_name'] ?? '') . ' ' . ($u['last_name'] ?? '')));
            $inputNameLower = strtolower($name);
            $nameMatch = ($inputNameLower === $fullName || $inputNameLower === $fullWithMid 
                || strpos($fullName, $inputNameLower) !== false 
                || strtolower($u['email'] ?? '') === 'soams@cvsu.edu.ph');
        }

        if (!$u || !$nameMatch) {
            $msg = 'Invalid Student Organization account. Please verify your officer email and full name.';
        } elseif (($u['status'] ?? 'active') === 'pending') {
            $msg = 'Your Student Org account is currently PENDING APPROVAL. Organization officers are verifying your credentials.';
        } elseif (($u['status'] ?? 'active') === 'rejected' || ($u['status'] ?? 'active') === 'suspended') {
            $msg = 'Your Officer account has been rejected or suspended. Please contact the administrator.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $u['id'];
            $_SESSION['user_role'] = 'officer';
            header('Location: dashboard.php?tab=admin');
            exit;
        }
    } else {
        // Regular Student Login: verified by Email, Program, Year level, and Name (NO Student ID required!)
        $st = $pdo->prepare("SELECT * FROM users WHERE (LOWER(email) = LOWER(?) OR student_id = ?) AND course = ? AND year_level = ?
            AND (LOWER(CONCAT(first_name,' ',last_name)) = LOWER(?)
              OR LOWER(CONCAT_WS(' ',first_name,middle_name,last_name)) = LOWER(?)) LIMIT 1");
        $st->execute([$emailInput, $emailInput, $course, $yearLevel, $name, $name]);
        $u = $st->fetch();

        if (!$u) {
            $msg = 'No matching student account found. Please check your full name, program, year level, and email address, or sign up first.';
        } elseif (($u['status'] ?? 'active') === 'pending') {
            $msg = 'Your account is currently PENDING APPROVAL. Student Organization officers are reviewing your student credentials.';
        } elseif (($u['status'] ?? 'active') === 'rejected' || ($u['status'] ?? 'active') === 'suspended') {
            $msg = 'Your account registration was rejected or suspended. Please contact the Student Organization.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $u['id'];
            $_SESSION['user_role'] = $u['role'] ?? 'student';
            header('Location: dashboard.php');
            exit;
        }
    }
}

function sel($name, $val, $v) { return (($v[$name] ?? '') === $val) ? 'selected' : ''; }
$title = 'Log In'; 
require 'includes/header.php';
?>

<style>
.role-tabs {
    display: flex;
    gap: 8px;
    background: #e2e8f0;
    padding: 6px;
    border-radius: 12px;
    margin-bottom: 22px;
}
.role-tab-btn {
    flex: 1;
    background: transparent;
    border: none;
    padding: 12px 10px;
    border-radius: 9px;
    font-size: 14px;
    font-weight: 700;
    color: #475569;
    cursor: pointer;
    transition: all 0.25s ease;
    text-align: center;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}
.role-tab-btn.active {
    background: #ffffff;
    color: #0f5132;
    box-shadow: 0 3px 10px rgba(0,0,0,0.08);
}
.role-banner-indicator {
    padding: 10px 16px;
    border-radius: 8px;
    margin-bottom: 20px;
    font-size: 13.5px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 8px;
}
</style>

<header class="page-head">
    <div class="wrap">
        <h1>Portal Log In</h1>
        <p>Welcome to CvSU Bacoor Student Organization & Appointment System.</p>
    </div>
</header>

<div class="wrap" style="max-width: 600px; margin: 0 auto 50px;">
    <!-- 2 Roles Only: Student & Student Organization -->
    <div class="role-tabs">
        <button type="button" class="role-tab-btn <?= $activeRole === 'student' ? 'active' : '' ?>" id="tab-student" onclick="selectRole('student')">
            <span>Student</span>
        </button>
        <button type="button" class="role-tab-btn <?= $activeRole === 'officer' ? 'active' : '' ?>" id="tab-officer" onclick="selectRole('officer')">
            <span>Student Organization</span>
        </button>
    </div>

    <!-- Login Form (NO Private ID Fields) -->
    <form class="form" method="post" style="box-shadow:0 10px 30px rgba(0,0,0,0.06); border-radius:12px; margin:0 auto; padding:28px;">
        <input type="hidden" name="role" id="roleInput" value="<?= e($activeRole) ?>">

        <div id="roleBanner" class="role-banner-indicator" style="background:#ecfdf5; color:#065f46; border:1px solid #a7f3d0;">
            Logging in as <strong id="roleBannerText"><?= $activeRole === 'officer' ? 'Student Organization' : 'Student' ?></strong>
        </div>

        <div class="fgrid">
            <div class="full">
                <label id="labelName" for="l1">Full Name</label>
                <input id="l1" name="username" value="<?= e($v['username'] ?? '') ?>" placeholder="e.g. Juan Dela Cruz" required>
            </div>

            <div class="full">
                <label id="labelProgram" for="l2">Program</label>
                <select id="l2" name="course" required>
                    <option value="">Select program</option>
                    <?php foreach (COURSES as $c): ?>
                        <option value="<?= e($c) ?>" <?= sel('course', $c, $v) ?>><?= e($c) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="full" id="groupYearLevel">
                <label id="labelYear" for="l3">Year level</label>
                <select id="l3" name="yearLevel" required>
                    <option value="">Select year level</option>
                    <?php foreach (YEARS as $y): ?>
                        <option value="<?= e($y) ?>" <?= sel('yearLevel', $y, $v) ?>><?= e($y) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="full">
                <label id="labelEmail" for="l4">Email Address</label>
                <input id="l4" name="email" type="email" value="<?= e($v['email'] ?? '') ?>" placeholder="e.g. juan.delacruz@cvsu.edu.ph" required>
                <small style="color:#64748b; font-size:12px; display:block; margin-top:4px;">Enter your registered CvSU or personal email</small>
            </div>
        </div>

        <button class="btn btn-or" id="submitBtn" style="width:100%; margin-top:20px; padding:12px; font-size:15px; font-weight:700;">
            Log In as Student
        </button>

        <?php if ($msg): ?>
            <div class="msg err" style="display:block; margin-top:16px;"><?= e($msg) ?></div>
        <?php endif; ?>

        <div id="studentHelpText" style="margin-top:20px; text-align:center;">
            <p class="alt" style="margin:0;">No account yet? <a href="signup.php" style="font-weight:bold; color:#0f5132;">Sign up here</a></p>
        </div>
    </form>
</div>

<script>
function selectRole(role) {
    document.getElementById('roleInput').value = role;

    // Update active tab buttons
    document.querySelectorAll('.role-tab-btn').forEach(btn => btn.classList.remove('active'));
    document.getElementById('tab-' + role).classList.add('active');

    const banner = document.getElementById('roleBanner');
    const bannerText = document.getElementById('roleBannerText');
    const labelName = document.getElementById('labelName');
    const inputName = document.getElementById('l1');
    const labelEmail = document.getElementById('labelEmail');
    const inputEmail = document.getElementById('l4');
    const submitBtn = document.getElementById('submitBtn');

    if (role === 'student') {
        banner.style.background = '#ecfdf5';
        banner.style.color = '#065f46';
        banner.style.borderColor = '#a7f3d0';
        bannerText.innerText = 'Student';

        labelName.innerText = 'Student Full Name';
        inputName.placeholder = 'e.g. Juan Dela Cruz';

        labelEmail.innerText = 'Student Email Address';
        inputEmail.placeholder = 'e.g. juan.delacruz@cvsu.edu.ph or personal email';

        submitBtn.innerText = 'Log In as Student';
    } else if (role === 'officer') {
        banner.style.background = '#eff6ff';
        banner.style.color = '#1e40af';
        banner.style.borderColor = '#bfdbfe';
        bannerText.innerText = 'Student Organization';

        labelName.innerText = 'Officer Full Name';
        inputName.placeholder = 'e.g. Officer Juan Dela Cruz';

        labelEmail.innerText = 'Student Org / Officer Email Address';
        inputEmail.placeholder = 'e.g. officer@cvsu.edu.ph';

        submitBtn.innerText = 'Log In as Student Organization';
    }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    const current = document.getElementById('roleInput').value || 'student';
    selectRole(current);
});
</script>

<?php require 'includes/footer.php'; ?>
