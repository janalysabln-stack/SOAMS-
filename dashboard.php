<?php
$hideNav = true; // Use sleek sidebar dashboard layout matching user mockup
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/app/db.php';
require_once __DIR__ . '/app/mailer.php';
require_once __DIR__ . '/app/notifications.php';

$user = current_user();
$isOfficer = ($user && in_array(strtolower($user['role'] ?? ''), ['officer', 'admin', 'staff', 'registrar'], true));
$userId = (int)($user['id'] ?? 0);
$studentId = $user['student_id'] ?? '';
$userEmail = strtolower(trim($user['email'] ?? ''));

$msg = '';
$msgType = 'success';
$DOCS = ['Certificate of Enrollment','Good Moral Certificate','TOR (Transcript of Records)','Diploma','COG (Certificate of Grades)','Others'];
$AVAILABLE_TIMES = [
    '08:00' => '08:00 AM', '08:30' => '08:30 AM', '09:00' => '09:00 AM', '09:30' => '09:30 AM',
    '10:00' => '10:00 AM', '10:30' => '10:30 AM', '11:00' => '11:00 AM', '11:30' => '11:30 AM',
    '12:00' => '12:00 PM (Lunch Hour)', '12:30' => '12:30 PM (Lunch Hour)',
    '13:00' => '01:00 PM', '13:30' => '01:30 PM', '14:00' => '02:00 PM', '14:30' => '02:30 PM',
    '15:00' => '03:00 PM', '15:30' => '03:30 PM', '16:00' => '04:00 PM', '16:30' => '04:30 PM',
    '17:00' => '05:00 PM',
];

// Query messages
if (isset($_GET['msg'])) {
    $m = $_GET['msg'];
    if ($m === 'appt_success') $msg = 'Appointment request submitted successfully! Student Org Officers have been alerted.';
    elseif ($m === 'contact_success') $msg = 'Inquiry sent directly to soams@cvsu.edu.ph. Officers will reply shortly.';
    elseif ($m === 'status_updated') $msg = 'Appointment milestone updated successfully.';
    elseif ($m === 'user_approved') $msg = 'Student account approved and activated!';
    elseif ($m === 'user_rejected') { $msg = 'Registration has been rejected.'; $msgType = 'danger'; }
    elseif ($m === 'reply_sent') $msg = 'Officer response saved and sent to student.';
    elseif ($m === 'login_required') { $msg = 'Please log in to access this service.'; $msgType = 'warning'; }
    elseif ($m === 'logged_out') $msg = 'You have been safely logged out.';
    elseif ($m === 'registered') $msg = 'Registration submitted! Awaiting Student Org verification.';
}

// ================= FORM POST HANDLERS =================
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = $_POST['dashboard_action'] ?? '';

    // 1. Log In inside Dashboard
    if ($action === 'login_submit') {
        $regRole = trim($_POST['role'] ?? 'student');
        $name = trim($_POST['username'] ?? '');
        $course = trim($_POST['course'] ?? '');
        $yearLevel = trim($_POST['yearLevel'] ?? '');
        $emailInput = trim($_POST['email'] ?? '');

        if ($regRole === 'officer') {
            $st = $pdo->prepare("SELECT * FROM users WHERE (LOWER(email) = LOWER(?) OR student_id = ?) AND role IN ('officer', 'admin', 'staff', 'registrar') LIMIT 1");
            $st->execute([$emailInput, $emailInput]);
            $u = $st->fetch();

            if (!$u) {
                $msg = 'Invalid Student Organization account. Please verify your officer credentials.';
                $msgType = 'danger';
            } elseif (($u['status'] ?? 'active') === 'pending') {
                $msg = 'Your Officer account is currently PENDING APPROVAL.';
                $msgType = 'warning';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $u['id'];
                $_SESSION['user_role'] = 'officer';
                header('Location: dashboard.php?tab=admin');
                exit;
            }
        } else {
            $st = $pdo->prepare("SELECT * FROM users WHERE (LOWER(email) = LOWER(?) OR student_id = ?) AND course = ? AND year_level = ?
                AND (LOWER(CONCAT(first_name,' ',last_name)) = LOWER(?)
                  OR LOWER(CONCAT_WS(' ',first_name,middle_name,last_name)) = LOWER(?)) LIMIT 1");
            $st->execute([$emailInput, $emailInput, $course, $yearLevel, $name, $name]);
            $u = $st->fetch();

            if (!$u) {
                $msg = 'No matching student account found. Please check your details or sign up.';
                $msgType = 'danger';
            } elseif (($u['status'] ?? 'active') === 'pending') {
                $msg = 'Your account is currently PENDING APPROVAL by the Student Organization.';
                $msgType = 'warning';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $u['id'];
                $_SESSION['user_role'] = $u['role'] ?? 'student';
                header('Location: dashboard.php?tab=home');
                exit;
            }
        }
    }

    // 2. Sign Up inside Dashboard
    elseif ($action === 'signup_submit') {
        $regRole = in_array($_POST['role'] ?? '', ['student', 'officer'], true) ? $_POST['role'] : 'student';
        $firstName = trim($_POST['firstName'] ?? '');
        $lastName = trim($_POST['lastName'] ?? '');
        $middleName = trim($_POST['middleName'] ?? '') ?: null;
        $sId = trim($_POST['studentId'] ?? '');
        $em = trim($_POST['email'] ?? '');
        $crs = trim($_POST['course'] ?? '');
        $yr = trim($_POST['yearLevel'] ?? '');

        if ($firstName === '' || $lastName === '' || $sId === '' || !filter_var($em, FILTER_VALIDATE_EMAIL)) {
            $msg = 'Please complete all required fields with a valid email.';
            $msgType = 'danger';
        } else {
            $chk = $pdo->prepare('SELECT id FROM users WHERE student_id = ? OR email = ? LIMIT 1');
            $chk->execute([$sId, $em]);
            if ($chk->fetch()) {
                $msg = 'This Student ID or Email is already registered. Please log in.';
                $msgType = 'warning';
            } else {
                $ins = $pdo->prepare('INSERT INTO users (first_name, middle_name, last_name, student_id, course, year_level, email, role, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, "pending")');
                $ins->execute([$firstName, $middleName, $lastName, $sId, $crs, $yr, $em, $regRole]);
                
                try {
                    $pdo->prepare('INSERT INTO admin_notifications (title, message) VALUES (?, ?)')
                        ->execute(["New Account Pending Approval: {$firstName} {$lastName}", "Student ID: {$sId}, {$crs} {$yr} registered."]);
                } catch (\Throwable $t) {}

                header('Location: dashboard.php?tab=login&msg=registered');
                exit;
            }
        }
    }

    // 3. Book Appointment
    elseif ($action === 'book_appointment') {
        if (!$user) {
            header('Location: dashboard.php?tab=login&msg=login_required');
            exit;
        }

        $p_date = trim($_POST['date'] ?? '');
        $p_time = trim($_POST['time'] ?? '');
        $p_purpose = trim($_POST['purpose'] ?? '');
        $checkedDocs = array_values(array_intersect($_POST['docs'] ?? [], $DOCS));

        if (empty($checkedDocs)) {
            $msg = 'Please select at least one document.';
            $msgType = 'danger';
        } elseif ($p_purpose === '') {
            $msg = 'Please state the purpose of your appointment.';
            $msgType = 'danger';
        } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $p_date) || $p_date <= date('Y-m-d')) {
            $msg = 'Appointments must be booked at least 1 day in advance.';
            $msgType = 'danger';
        } elseif ((int)date('N', strtotime($p_date)) >= 6) {
            $msg = 'Appointments are only allowed from Monday to Friday.';
            $msgType = 'danger';
        } else {
            $fullName = trim($user['first_name'] . ' ' . ($user['middle_name'] ? $user['middle_name'] . ' ' : '') . $user['last_name']);
            $docsList = implode(', ', $checkedDocs);

            $insStmt = $pdo->prepare('INSERT INTO appointments (user_id, student_id, student_name, course, year_level, documents, purpose, appt_date, appt_time, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, "Pending")');
            $insStmt->execute([$user['id'], $user['student_id'], $fullName, $user['course'], $user['year_level'], $docsList, $p_purpose, $p_date, $p_time]);
            $newApptId = (int)$pdo->lastInsertId();

            try {
                $formattedTime = $AVAILABLE_TIMES[$p_time] ?? $p_time;
                $pdo->prepare('INSERT INTO admin_notifications (appointment_id, title, message) VALUES (?, ?, ?)')
                    ->execute([$newApptId, "New Request: " . $docsList, "Student {$fullName} ({$user['student_id']}) requested an appointment on {$p_date} at {$formattedTime}."]);

                Notifications::notifyAdminsNewAppointment([
                    'id' => $newApptId,
                    'student_name' => $fullName,
                    'student_id' => $user['student_id'],
                    'course' => $user['course'],
                    'year_level' => $user['year_level'],
                    'documents' => $docsList,
                    'purpose' => $p_purpose,
                    'appt_date' => $p_date,
                    'appt_time' => $p_time,
                ]);
            } catch (\Throwable $t) {}

            header('Location: dashboard.php?tab=appointment&msg=appt_success');
            exit;
        }
    }

    // 4. Send Contact Inquiry
    elseif ($action === 'send_contact') {
        $c_name = trim($_POST['name'] ?? '');
        $c_email = trim($_POST['email'] ?? '');
        $c_msg = trim($_POST['message'] ?? '');

        if ($c_name === '' || !filter_var($c_email, FILTER_VALIDATE_EMAIL) || $c_msg === '') {
            $msg = 'Please fill in all contact fields with a valid email.';
            $msgType = 'danger';
        } else {
            $pdo->prepare('INSERT INTO contact_messages (name, email, message, is_read, created_at) VALUES (?, ?, ?, 0, NOW())')
                ->execute([$c_name, $c_email, $c_msg]);

            try {
                $pdo->prepare('INSERT INTO admin_notifications (title, message, is_read, created_at) VALUES (?, ?, 0, NOW())')
                    ->execute(["✉️ New Email from {$c_name}", "Sender: {$c_name} ({$c_email})"]);
            } catch (\Throwable $t) {}

            header('Location: dashboard.php?tab=contact&msg=contact_success');
            exit;
        }
    }

    // 5. Officer: Update Status
    elseif ($action === 'officer_update_status' && $isOfficer) {
        $aid = (int)($_POST['appointment_id'] ?? 0);
        $nStatus = trim($_POST['new_status'] ?? '');
        $nRemarks = trim($_POST['remarks'] ?? '');

        if ($aid && in_array($nStatus, ['Pending', 'Approved', 'Ready for Pickup', 'Completed', 'Cancelled'], true)) {
            $st = $pdo->prepare('SELECT * FROM appointments WHERE id = ? LIMIT 1');
            $st->execute([$aid]);
            $appt = $st->fetch();
            if ($appt) {
                $pdo->prepare('UPDATE appointments SET status = ?, remarks = ? WHERE id = ?')->execute([$nStatus, $nRemarks, $aid]);
                $updater = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
                Notifications::logAppointmentEvent($aid, $nStatus, "Updated by {$updater}: {$nRemarks}", $updater);
                Notifications::notifyStatusUpdate($appt, $nStatus, $nRemarks);
                header('Location: dashboard.php?tab=admin&msg=status_updated');
                exit;
            }
        }
    }

    // 6. Officer: Approve/Reject User
    elseif (($action === 'officer_approve_user' || $action === 'officer_reject_user') && $isOfficer) {
        $tUid = (int)($_POST['target_user_id'] ?? 0);
        if ($tUid) {
            $newSt = ($action === 'officer_approve_user') ? 'active' : 'rejected';
            $pdo->prepare('UPDATE users SET status = ? WHERE id = ?')->execute([$newSt, $tUid]);
            header('Location: dashboard.php?tab=admin&msg=' . ($newSt === 'active' ? 'user_approved' : 'user_rejected'));
            exit;
        }
    }

    // 7. Officer: Reply Webmail
    elseif ($action === 'officer_reply_msg' && $isOfficer) {
        $mid = (int)($_POST['msg_id'] ?? 0);
        $repText = trim($_POST['reply_text'] ?? '');
        if ($mid && $repText !== '') {
            $repName = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?: 'SOAMS Officer';
            $pdo->prepare('UPDATE contact_messages SET reply_message = ?, replied_by = ?, replied_at = NOW(), replied = 1, is_read = 1 WHERE id = ?')
                ->execute([$repText, $repName, $mid]);
            header('Location: dashboard.php?tab=webmail&msg=reply_sent');
            exit;
        }
    }
}

// ================= DATA FETCHING =================
$myAppointments = [];
$totalMy = 0; $pendingMy = 0; $approvedMy = 0; $readyMy = 0;
$latestAppt = null;

if ($user) {
    $apptStmt = $pdo->prepare('SELECT * FROM appointments WHERE user_id = ? OR student_id = ? ORDER BY appt_date DESC, appt_time DESC');
    $apptStmt->execute([$userId, $studentId]);
    $myAppointments = $apptStmt->fetchAll(PDO::FETCH_ASSOC);

    $totalMy = count($myAppointments);
    foreach ($myAppointments as $a) {
        $s = strtolower($a['status'] ?? '');
        if ($s === 'pending') $pendingMy++;
        elseif ($s === 'approved') $approvedMy++;
        elseif ($s === 'ready for pickup') $readyMy++;
    }
    $latestAppt = $myAppointments[0] ?? null;
}

$myInquiries = [];
if ($user) {
    $inqStmt = $pdo->prepare('SELECT * FROM contact_messages WHERE LOWER(email) = ? ORDER BY id DESC LIMIT 5');
    $inqStmt->execute([$userEmail]);
    $myInquiries = $inqStmt->fetchAll(PDO::FETCH_ASSOC);
}

$officerAppointments = [];
$pendingUsers = [];
$webmailMessages = [];
$systemStats = ['total_appts' => 0, 'pending_appts' => 0, 'pending_users' => 0, 'unread_inquiries' => 0];

if ($isOfficer) {
    try {
        $systemStats['total_appts'] = (int)$pdo->query('SELECT COUNT(*) FROM appointments')->fetchColumn();
        $systemStats['pending_appts'] = (int)$pdo->query("SELECT COUNT(*) FROM appointments WHERE status = 'Pending'")->fetchColumn();
        $systemStats['pending_users'] = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE status = 'pending'")->fetchColumn();
        $systemStats['unread_inquiries'] = (int)$pdo->query("SELECT COUNT(*) FROM contact_messages WHERE is_read = 0")->fetchColumn();

        $officerAppointments = $pdo->query('SELECT * FROM appointments ORDER BY id DESC LIMIT 20')->fetchAll(PDO::FETCH_ASSOC);
        $pendingUsers = $pdo->query("SELECT * FROM users WHERE status = 'pending' ORDER BY id DESC LIMIT 10")->fetchAll(PDO::FETCH_ASSOC);
        $webmailMessages = $pdo->query('SELECT * FROM contact_messages ORDER BY id DESC LIMIT 15')->fetchAll(PDO::FETCH_ASSOC);
    } catch (\Throwable $t) {}
}

$activeTab = $_GET['tab'] ?? ($user ? 'home' : 'home');
if ($activeTab === 'admin' && $isOfficer) {
    header('Location: admin.php');
    exit;
}
if ($activeTab === 'webmail' && $isOfficer) {
    header('Location: webmail.php');
    exit;
}
$validTabs = ['home', 'about', 'appointment', 'contact', 'profile', 'login', 'signup'];
if (!in_array($activeTab, $validTabs, true)) {
    $activeTab = 'home';
}

$title = 'Dashboard';
require 'includes/header.php';
?>

<style>
/* Reset and Dashboard App Shell */
body {
    background: #f1f5f9;
    margin: 0;
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
    color: #1e293b;
}
.dash-layout {
    display: flex;
    min-height: 100vh;
}

/* ================= EXACT SIDEBAR MATCHING USER SCREENSHOT ================= */
.dash-sidebar {
    width: 260px;
    background: #ffffff;
    border-right: 1px solid #e2e8f0;
    display: flex;
    flex-direction: column;
    flex-shrink: 0;
    position: sticky;
    top: 0;
    height: 100vh;
    box-sizing: border-box;
    padding: 24px 16px 20px 16px;
    overflow-y: auto;
    z-index: 100;
}
.sidebar-brand-box {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 0 8px 24px 8px;
    border-bottom: 1px solid #f1f5f9;
    margin-bottom: 16px;
    text-decoration: none;
}
.sidebar-logo-sq {
    width: 42px;
    height: 42px;
    border-radius: 10px;
    background: #0b6623;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 10px rgba(11, 102, 35, 0.25);
    flex-shrink: 0;
}
.sidebar-logo-sq img {
    height: 32px;
    width: 32px;
    object-fit: contain;
}
.sidebar-brand-text {
    display: flex;
    flex-direction: column;
}
.sidebar-brand-title {
    font-size: 17px;
    font-weight: 800;
    color: #0f172a;
    letter-spacing: -0.2px;
}
.sidebar-brand-sub {
    font-size: 11px;
    color: #64748b;
    font-weight: 600;
}

/* Section Header (MENU, FINANCIAL, TOOLS style) */
.nav-section-title {
    font-size: 11px;
    font-weight: 800;
    color: #94a3b8;
    letter-spacing: 0.8px;
    text-transform: uppercase;
    padding: 14px 12px 6px 12px;
    margin: 0;
}

/* Sidebar Nav Items */
.sidebar-nav-list {
    display: flex;
    flex-direction: column;
    gap: 4px;
    list-style: none;
    padding: 0;
    margin: 0 0 10px 0;
}
.sidebar-nav-item button,
.sidebar-nav-item a {
    width: 100%;
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 10px 14px;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 600;
    color: #475569;
    text-decoration: none;
    background: transparent;
    border: none;
    cursor: pointer;
    text-align: left;
    transition: all 0.15s ease-in-out;
    box-sizing: border-box;
}
.sidebar-nav-item button:hover,
.sidebar-nav-item a:hover {
    background: #f8fafc;
    color: #0b6623;
}
.sidebar-nav-item svg {
    width: 18px;
    height: 18px;
    stroke: currentColor;
    stroke-width: 2;
    fill: none;
    stroke-linecap: round;
    stroke-linejoin: round;
    flex-shrink: 0;
}

/* EXACT ACTIVE ITEM FROM SCREENSHOT: Dark Green Solid Pill with Drop Shadow */
.sidebar-nav-item.active button,
.sidebar-nav-item.active a {
    background: #0b6623 !important;
    color: #ffffff !important;
    box-shadow: 0 4px 12px rgba(11, 102, 35, 0.28) !important;
    font-weight: 700 !important;
}
.sidebar-nav-item.active svg {
    stroke: #ffffff !important;
}

/* Officer Notification Badge */
.nav-badge-pill {
    margin-left: auto;
    background: #ef4444;
    color: #ffffff;
    font-size: 10.5px;
    font-weight: 800;
    padding: 2px 7px;
    border-radius: 99px;
}

/* ================= MAIN CONTENT AREA ================= */
.dash-content {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
    background: #f8fafc;
}

/* UPPER SIDE BRANDING HEADER */
.dash-topbar-banner {
    background: linear-gradient(135deg, #0b6623 0%, #116c31 55%, #15803d 100%);
    color: #ffffff;
    padding: 24px 32px;
    border-bottom: 4px solid #fbb034;
    box-shadow: 0 4px 20px rgba(11, 102, 35, 0.15);
}
.dash-topbar-flex {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    flex-wrap: wrap;
}
.dash-topbar-left {
    display: flex;
    align-items: center;
    gap: 16px;
}
.dash-topbar-logo {
    height: 60px;
    width: auto;
    object-fit: contain;
    filter: drop-shadow(0 3px 6px rgba(0,0,0,0.3));
    background: #ffffff;
    border-radius: 50%;
    padding: 2px;
    border: 2px solid #fbb034;
}
.dash-topbar-univ {
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 1.2px;
    text-transform: uppercase;
    color: #fde047;
    margin-bottom: 2px;
}
.dash-topbar-title {
    font-size: 24px;
    font-weight: 900;
    color: #ffffff;
    margin: 0;
    letter-spacing: -0.2px;
}
.dash-topbar-sub {
    font-size: 13px;
    color: #dcfce7;
    margin: 3px 0 0 0;
}

.dash-topbar-right {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}
.dash-user-pill {
    background: rgba(255, 255, 255, 0.18);
    border: 1px solid rgba(255, 255, 255, 0.3);
    padding: 6px 14px;
    border-radius: 99px;
    font-size: 12.5px;
    font-weight: 700;
    color: #ffffff;
    display: flex;
    align-items: center;
    gap: 8px;
}
.dash-status-dot {
    width: 8px;
    height: 8px;
    background: #4ade80;
    border-radius: 50%;
    box-shadow: 0 0 0 2px rgba(74, 222, 128, 0.3);
}

/* Inner Body Views */
.dash-main-body {
    padding: 30px 32px;
    max-width: 1150px;
    width: 100%;
    box-sizing: border-box;
    margin: 0 auto;
}
.tab-view-panel {
    display: none;
    animation: fadeInView 0.2s ease-in-out;
}
.tab-view-panel.active {
    display: block;
}
@keyframes fadeInView {
    from { opacity: 0; transform: translateY(4px); }
    to { opacity: 1; transform: translateY(0); }
}

/* Stat Cards */
.dash-stat-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 16px;
    margin-bottom: 24px;
}
.dash-kpi-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 18px 20px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    box-shadow: 0 2px 8px rgba(0,0,0,0.03);
}
.dash-kpi-val {
    font-size: 26px;
    font-weight: 900;
    color: #0f172a;
    line-height: 1.1;
    margin: 4px 0 0;
}
.dash-kpi-lbl {
    font-size: 12px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

/* Stepper Tracker */
.stepper-box {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 22px;
    margin-bottom: 24px;
}
.dash-stepper {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 10px;
    margin: 18px 0 10px 0;
}
.dash-step-item {
    text-align: center;
}
.dash-step-bubble {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: #e2e8f0;
    color: #64748b;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 6px auto;
    font-size: 13px;
    font-weight: 800;
}
.dash-step-item.active .dash-step-bubble {
    background: #0b6623;
    color: #fff;
    box-shadow: 0 0 0 4px rgba(11, 102, 35, 0.18);
}
.dash-step-item.completed .dash-step-bubble {
    background: #16a34a;
    color: #fff;
}
.dash-step-label {
    font-size: 11.5px;
    font-weight: 700;
    color: #64748b;
}
.dash-step-item.active .dash-step-label {
    color: #0b6623;
}
.dash-step-item.completed .dash-step-label {
    color: #16a34a;
}

/* Mobile responsive */
@media (max-width: 860px) {
    .dash-layout {
        flex-direction: column;
    }
    .dash-sidebar {
        width: 100%;
        height: auto;
        position: relative;
    }
    .dash-main-body {
        padding: 20px 16px;
    }
}
</style>

<div class="dash-layout">

    <!-- ================= LEFT SIDEBAR (EXACT MATCH TO USER SCREENSHOT) ================= -->
    <aside class="dash-sidebar">
        <!-- Sidebar Brand / Logo Top -->
        <a href="dashboard.php" class="sidebar-brand-box">
            <div class="sidebar-logo-sq">
                <img src="assets/cvsu-logo.png" alt="CvSU Logo">
            </div>
            <div class="sidebar-brand-text">
                <span class="sidebar-brand-title">SOAMS</span>
                <span class="sidebar-brand-sub">CvSU Bacoor Campus</span>
            </div>
        </a>

        <!-- MENU SECTION -->
        <div class="nav-section-title">MENU</div>
        <ul class="sidebar-nav-list">
            <li class="sidebar-nav-item <?= $activeTab === 'home' ? 'active' : '' ?>" id="item-home">
                <button type="button" onclick="selectNavTab('home')">
                    <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
                    <span>Home</span>
                </button>
            </li>
            <li class="sidebar-nav-item <?= $activeTab === 'about' ? 'active' : '' ?>" id="item-about">
                <button type="button" onclick="selectNavTab('about')">
                    <svg viewBox="0 0 24 24"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect><line x1="8" y1="21" x2="16" y2="21"></line><line x1="12" y1="17" x2="12" y2="21"></line></svg>
                    <span>About SOAMS</span>
                </button>
            </li>
            <li class="sidebar-nav-item <?= $activeTab === 'appointment' ? 'active' : '' ?>" id="item-appointment">
                <button type="button" onclick="selectNavTab('appointment')">
                    <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                    <span>Appointment</span>
                </button>
            </li>
            <li class="sidebar-nav-item <?= $activeTab === 'contact' ? 'active' : '' ?>" id="item-contact">
                <button type="button" onclick="selectNavTab('contact')">
                    <svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
                    <span>Contact Us</span>
                </button>
            </li>
        </ul>

        <!-- STUDENT ORGANIZATION ONLY SECTION (STRICTLY HIDDEN FROM STUDENTS/GUESTS) -->
        <?php if ($isOfficer): ?>
            <div class="nav-section-title">STUDENT ORGANIZATION</div>
            <ul class="sidebar-nav-list">
                <li class="sidebar-nav-item <?= $activeTab === 'admin' ? 'active' : '' ?>" id="item-admin">
                    <a href="admin.php">
                        <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                        <span>Admin Portal</span>
                        <?php if ($systemStats['pending_appts'] + $systemStats['pending_users'] > 0): ?>
                            <span class="nav-badge-pill"><?= $systemStats['pending_appts'] + $systemStats['pending_users'] ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li class="sidebar-nav-item <?= $activeTab === 'webmail' ? 'active' : '' ?>" id="item-webmail">
                    <a href="webmail.php">
                        <svg viewBox="0 0 24 24"><polyline points="22 12 16 12 14 15 10 15 8 12 2 12"></polyline><path d="M5.45 5.11L2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"></path></svg>
                        <span>Webmail</span>
                        <?php if ($systemStats['unread_inquiries'] > 0): ?>
                            <span class="nav-badge-pill" style="background:#16a34a;"><?= $systemStats['unread_inquiries'] ?></span>
                        <?php endif; ?>
                    </a>
                </li>
            </ul>
        <?php endif; ?>

        <!-- ACCOUNT / AUTH SECTION -->
        <div class="nav-section-title">ACCOUNT</div>
        <ul class="sidebar-nav-list">
            <?php if ($user): ?>
                <li class="sidebar-nav-item <?= $activeTab === 'profile' ? 'active' : '' ?>" id="item-profile">
                    <button type="button" onclick="selectNavTab('profile')">
                        <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                        <span>My Profile</span>
                    </button>
                </li>
                <li class="sidebar-nav-item">
                    <a href="logout.php">
                        <svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                        <span>Log Out</span>
                    </a>
                </li>
            <?php else: ?>
                <li class="sidebar-nav-item <?= $activeTab === 'login' ? 'active' : '' ?>" id="item-login">
                    <button type="button" onclick="selectNavTab('login')">
                        <svg viewBox="0 0 24 24"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path><polyline points="10 17 15 12 10 7"></polyline><line x1="15" y1="12" x2="3" y2="12"></line></svg>
                        <span>Log In</span>
                    </button>
                </li>
                <li class="sidebar-nav-item <?= $activeTab === 'signup' ? 'active' : '' ?>" id="item-signup">
                    <button type="button" onclick="selectNavTab('signup')">
                        <svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="8.5" cy="7" r="4"></circle><line x1="20" y1="8" x2="20" y2="14"></line><line x1="23" y1="11" x2="17" y2="11"></line></svg>
                        <span>Sign Up</span>
                    </button>
                </li>
            <?php endif; ?>
        </ul>
    </aside>

    <!-- ================= RIGHT MAIN CONTENT AREA ================= -->
    <div class="dash-content">

        <!-- ================= UPPER SIDE: CVSU BRANDING BANNER ================= -->
        <header class="dash-topbar-banner">
            <div class="dash-topbar-flex">
                <div class="dash-topbar-left">
                    <img src="assets/cvsu-logo.png" alt="CvSU Seal" class="dash-topbar-logo">
                    <div>
                        <div class="dash-topbar-univ">Cavite State University &bull; Bacoor Campus</div>
                        <h1 class="dash-topbar-title">SOAMS</h1>
                        <p class="dash-topbar-sub">Student Organization & Appointment Management System</p>
                    </div>
                </div>

                <div class="dash-topbar-right">
                    <?php if ($user): ?>
                        <div class="dash-user-pill">
                            <span class="dash-status-dot"></span>
                            <span><?= e(trim($user['first_name'] . ' ' . $user['last_name'])) ?></span>
                            <span style="background:rgba(255,255,255,0.2); font-size:11px; padding:2px 8px; border-radius:99px;">
                                <?= $isOfficer ? '🏛️ Officer' : '👨‍🎓 Student' ?>
                            </span>
                        </div>
                    <?php else: ?>
                        <button type="button" onclick="selectNavTab('login')" class="btn" style="background:#fbb034; color:#114618; font-weight:800; padding:8px 18px; border-radius:8px; border:none; cursor:pointer; font-size:13px;">
                            🔐 Log In to Portal
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </header>

        <!-- DASHBOARD MAIN BODY -->
        <main class="dash-main-body">

            <!-- Alert Notice -->
            <?php if ($msg): ?>
                <div class="card" style="margin-bottom: 20px; padding: 12px 18px; border-radius: 8px; font-weight: 600; font-size: 13.5px; <?= $msgType === 'danger' ? 'background:#fef2f2; color:#991b1b; border:1px solid #fecaca;' : ($msgType === 'warning' ? 'background:#fffbeb; color:#92400e; border:1px solid #fde68a;' : 'background:#f0fdf4; color:#166534; border:1px solid #bbf7d0;') ?>">
                    <?= e($msg) ?>
                </div>
            <?php endif; ?>


            <!-- ================= VIEW 1: HOME ================= -->
            <div class="tab-view-panel <?= $activeTab === 'home' ? 'active' : '' ?>" id="view-home">
                <!-- Welcome Banner -->
                <div class="card" style="background:linear-gradient(135deg, #ffffff, #f8fafc); border-left:5px solid #0b6623; padding:24px 28px; margin-bottom:24px; border-radius:12px;">
                    <span style="background:#0b6623; color:#fff; font-size:11px; font-weight:800; padding:3px 10px; border-radius:99px; text-transform:uppercase;">
                        Student Organization & Appointment Portal
                    </span>
                    <h2 style="color:#0f172a; margin:8px 0 6px 0; font-size:22px;">Your Documents, Your Schedule, <span style="color:#0b6623;">Your Convenience.</span></h2>
                    <p style="color:#475569; font-size:14px; margin:0 0 16px 0; line-height:1.6; max-width:800px;">
                        Request official academic credentials, choose your preferred campus appointment schedule, and monitor real-time milestone progress right from your personal SOAMS account.
                    </p>
                    <div style="display:flex; gap:10px; flex-wrap:wrap;">
                        <button type="button" onclick="selectNavTab('appointment')" class="btn" style="background:#0b6623; color:#fff; font-weight:700; padding:9px 18px; border-radius:6px; border:none; cursor:pointer;">
                            📅 Book Appointment Now
                        </button>
                        <button type="button" onclick="selectNavTab('about')" class="btn" style="background:#ffffff; color:#334155; font-weight:600; padding:9px 18px; border-radius:6px; border:1px solid #cbd5e1; cursor:pointer;">
                            Learn About Services
                        </button>
                    </div>
                </div>

                <!-- KPI Metric Stat Cards -->
                <div class="dash-stat-grid">
                    <div class="dash-kpi-card" style="border-left:4px solid #2563eb;">
                        <div>
                            <div class="dash-kpi-lbl">Total Appointments</div>
                            <div class="dash-kpi-val"><?= $user ? $totalMy : $systemStats['total_appts'] ?></div>
                        </div>
                        <div style="font-size:24px;">📑</div>
                    </div>
                    <div class="dash-kpi-card" style="border-left:4px solid #d97706;">
                        <div>
                            <div class="dash-kpi-lbl">Pending Review</div>
                            <div class="dash-kpi-val" style="color:#d97706;"><?= $user ? $pendingMy : $systemStats['pending_appts'] ?></div>
                        </div>
                        <div style="font-size:24px;">⏳</div>
                    </div>
                    <div class="dash-kpi-card" style="border-left:4px solid #16a34a;">
                        <div>
                            <div class="dash-kpi-lbl">Approved Requests</div>
                            <div class="dash-kpi-val" style="color:#16a34a;"><?= $user ? $approvedMy : 'Active' ?></div>
                        </div>
                        <div style="font-size:24px;">✅</div>
                    </div>
                    <div class="dash-kpi-card" style="border-left:4px solid #7c3aed;">
                        <div>
                            <div class="dash-kpi-lbl">Ready for Pickup</div>
                            <div class="dash-kpi-val" style="color:#7c3aed;"><?= $user ? $readyMy : '0' ?></div>
                        </div>
                        <div style="font-size:24px;">📦</div>
                    </div>
                </div>

                <!-- Quick ID Tracker -->
                <div class="card" style="border-top:3px solid #fbb034; padding:22px; margin-bottom:24px;">
                    <h3 style="color:#0f5132; margin:0 0 6px 0; font-size:16px;">🔍 Quick Status Lookup</h3>
                    <p style="color:#64748b; font-size:13px; margin:0 0 14px 0;">Check the live progress of any document request using your Student ID:</p>
                    <form id="dash-quick-tracker" onsubmit="trackStudentRequest(event)" style="display:flex; gap:10px; flex-wrap:wrap;">
                        <input type="text" id="track-id-input" placeholder="Enter Student ID (e.g. 202511509)" required style="flex:1; min-width:240px; padding:10px 14px; border:1px solid #cbd5e1; border-radius:6px; font-size:13.5px;">
                        <button type="submit" class="btn" style="background:#0b6623; color:#fff; font-weight:700; padding:10px 20px; border-radius:6px; border:none; cursor:pointer;">Track Request</button>
                    </form>
                    <div id="dash-track-results" style="display:none; margin-top:16px;"></div>
                </div>
            </div>


            <!-- ================= VIEW 2: ABOUT SOAMS ================= -->
            <div class="tab-view-panel <?= $activeTab === 'about' ? 'active' : '' ?>" id="view-about">
                <div class="card" style="padding:28px; margin-bottom:24px;">
                    <div style="display:flex; align-items:center; gap:14px; margin-bottom:18px; border-bottom:1px solid #e2e8f0; padding-bottom:14px;">
                        <img src="assets/cvsu-logo.png" alt="CvSU Logo" style="height:48px; width:auto;">
                        <div>
                            <h2 style="margin:0; font-size:20px; color:#0b6623;">About SOAMS</h2>
                            <p style="margin:2px 0 0; color:#64748b; font-size:13px;">Cavite State University &bull; Bacoor Campus</p>
                        </div>
                    </div>

                    <p style="color:#334155; font-size:14.5px; line-height:1.7; margin-bottom:16px;">
                        The <b>Student Organization and Appointment Management System (SOAMS)</b> is a centralized web platform designed specifically for Cavite State University &ndash; Bacoor Campus. It streamlines academic document requests, eliminates congested queues, and empowers students to schedule appointments with automated notifications.
                    </p>

                    <h3 style="color:#0b6623; font-size:16px; margin:20px 0 12px 0;">📋 Supported Academic Document Services:</h3>
                    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(230px, 1fr)); gap:14px; margin-bottom:24px;">
                        <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:14px;">
                            <strong style="color:#0f172a; display:block; margin-bottom:4px;">1. Certificate of Enrollment (COR)</strong>
                            <span style="font-size:12.5px; color:#64748b;">Proof of current semester registration. Processing: 1-2 business days.</span>
                        </div>
                        <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:14px;">
                            <strong style="color:#0f172a; display:block; margin-bottom:4px;">2. Good Moral Certificate</strong>
                            <span style="font-size:12.5px; color:#64748b;">Issued by Student Affairs / Guidance for scholarship or transfer.</span>
                        </div>
                        <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:14px;">
                            <strong style="color:#0f172a; display:block; margin-bottom:4px;">3. Transcript of Records (TOR)</strong>
                            <span style="font-size:12.5px; color:#64748b;">Comprehensive grade records across all enrolled collegiate semesters.</span>
                        </div>
                        <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:14px;">
                            <strong style="color:#0f172a; display:block; margin-bottom:4px;">4. Diploma & Grade Certifications</strong>
                            <span style="font-size:12.5px; color:#64748b;">Official graduation documents signed by registrar officers.</span>
                        </div>
                    </div>

                    <div style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:8px; padding:16px;">
                        <h4 style="margin:0 0 6px 0; color:#166534; font-size:14px;">🏛️ Office Schedule & Requirements:</h4>
                        <p style="margin:0; font-size:13px; color:#15803d; line-height:1.5;">
                            Monday to Friday (8:00 AM &ndash; 5:00 PM). Please present your valid Student ID when claiming your documents at the Registrar/Student Services office.
                        </p>
                    </div>
                </div>
            </div>


            <!-- ================= VIEW 3: APPOINTMENT ================= -->
            <div class="tab-view-panel <?= $activeTab === 'appointment' ? 'active' : '' ?>" id="view-appointment">
                <?php if ($user): ?>
                    <!-- Milestone Progress Stepper -->
                    <?php if ($latestAppt): ?>
                        <?php
                            $st = strtolower($latestAppt['status'] ?? 'pending');
                            $s2 = in_array($st, ['approved', 'ready for pickup', 'completed'], true);
                            $s3 = in_array($st, ['approved', 'ready for pickup', 'completed'], true);
                            $s4 = in_array($st, ['ready for pickup', 'completed'], true);
                        ?>
                        <div class="stepper-box">
                            <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #e2e8f0; padding-bottom:12px; margin-bottom:16px; flex-wrap:wrap; gap:8px;">
                                <h3 style="margin:0; font-size:16px; color:#0b6623; font-weight:800;">
                                    📍 Latest Request Progress: #<?= (int)$latestAppt['id'] ?>
                                </h3>
                                <span style="font-size:12px; color:#64748b; background:#f1f5f9; padding:3px 8px; border-radius:4px;">
                                    Status: <b><?= e($latestAppt['status']) ?></b>
                                </span>
                            </div>

                            <div class="dash-stepper">
                                <div class="dash-step-item completed">
                                    <div class="dash-step-bubble">✓</div>
                                    <div class="dash-step-label">1. Submitted</div>
                                </div>
                                <div class="dash-step-item <?= $s2 ? 'completed' : ($st === 'pending' ? 'active' : '') ?>">
                                    <div class="dash-step-bubble"><?= $s2 ? '✓' : '2' ?></div>
                                    <div class="dash-step-label">2. Verification</div>
                                </div>
                                <div class="dash-step-item <?= $s3 ? 'completed' : ($st === 'approved' ? 'active' : '') ?>">
                                    <div class="dash-step-bubble"><?= $s3 ? '✓' : '3' ?></div>
                                    <div class="dash-step-label">3. Approved</div>
                                </div>
                                <div class="dash-step-item <?= $s4 ? 'completed' : ($st === 'ready for pickup' ? 'active' : '') ?>">
                                    <div class="dash-step-bubble"><?= $s4 ? '✓' : '4' ?></div>
                                    <div class="dash-step-label">4. Ready for Pickup</div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Appointment Booking Form -->
                    <div class="card" style="padding:26px; margin-bottom:24px;">
                        <h3 style="margin:0 0 4px 0; font-size:18px; color:#0b6623; font-weight:800;">📅 Request a Document & Pick Your Schedule</h3>
                        <p style="margin:0 0 20px 0; font-size:13px; color:#64748b;">Complete the details below to submit your appointment request to the Student Organization:</p>

                        <form method="post" action="dashboard.php">
                            <input type="hidden" name="dashboard_action" value="book_appointment">

                            <div class="fgrid">
                                <div>
                                    <label>Student ID Number</label>
                                    <input value="<?= e($user['student_id'] ?: 'N/A') ?>" readonly style="background:#f1f5f9; color:#475569;">
                                </div>
                                <div>
                                    <label>Student Full Name</label>
                                    <input value="<?= e(trim($user['first_name'] . ' ' . $user['last_name'])) ?>" readonly style="background:#f1f5f9; color:#475569;">
                                </div>
                                <div>
                                    <label>Program / Course</label>
                                    <input value="<?= e($user['course']) ?>" readonly style="background:#f1f5f9; color:#475569;">
                                </div>
                                <div>
                                    <label>Year Level</label>
                                    <input value="<?= e($user['year_level']) ?>" readonly style="background:#f1f5f9; color:#475569;">
                                </div>

                                <div class="full">
                                    <label>Select Document(s) Requested</label>
                                    <div class="docs" style="display:flex; flex-wrap:wrap; gap:12px; margin-top:6px;">
                                        <?php foreach ($DOCS as $d): ?>
                                            <label style="display:inline-flex; align-items:center; gap:6px; font-size:13.5px; background:#f8fafc; padding:6px 12px; border:1px solid #cbd5e1; border-radius:6px; cursor:pointer;">
                                                <input type="checkbox" name="docs[]" value="<?= e($d) ?>"> <?= e($d) ?>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>

                                <div class="full">
                                    <label>Purpose of Request</label>
                                    <textarea name="purpose" rows="2" placeholder="e.g. For scholarship evaluation, internship, or employment" required style="width:100%; padding:10px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px;"></textarea>
                                </div>

                                <div>
                                    <label>Appointment Date (Monday to Friday)</label>
                                    <input type="date" name="date" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" required style="padding:9px; border:1px solid #cbd5e1; border-radius:6px;">
                                </div>

                                <div>
                                    <label>Appointment Time Slot (8:00 AM &ndash; 5:00 PM)</label>
                                    <select name="time" required style="padding:9px; border:1px solid #cbd5e1; border-radius:6px;">
                                        <option value="">Select time slot</option>
                                        <?php foreach ($AVAILABLE_TIMES as $code => $label): ?>
                                            <option value="<?= e($code) ?>"><?= e($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div style="margin-top:20px; text-align:right;">
                                <button type="submit" class="btn" style="background:#0b6623; color:#fff; font-weight:800; padding:11px 26px; border-radius:8px; border:none; cursor:pointer; font-size:14px; box-shadow:0 3px 10px rgba(11,102,35,0.25);">
                                    Submit Appointment Request &rarr;
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- History Table -->
                    <div class="card" style="padding:24px;">
                        <h3 style="margin:0 0 14px 0; font-size:16px; color:#0b6623; font-weight:800;">📋 Your Appointments History (<?= count($myAppointments) ?>)</h3>
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Documents</th>
                                        <th>Schedule Date</th>
                                        <th>Schedule Time</th>
                                        <th>Status</th>
                                        <th>Officer Remarks</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($myAppointments as $a): ?>
                                        <tr>
                                            <td><b><?= e($a['documents']) ?></b></td>
                                            <td><?= date('M d, Y', strtotime($a['appt_date'])) ?></td>
                                            <td><?= date('h:i A', strtotime($a['appt_time'])) ?></td>
                                            <td>
                                                <span style="display:inline-block; padding:3px 8px; border-radius:4px; font-size:11px; font-weight:bold; background:#f1f5f9; color:#0b6623;">
                                                    <?= e($a['status']) ?>
                                                </span>
                                            </td>
                                            <td><small style="color:#64748b;"><?= e($a['remarks'] ?: 'None') ?></small></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($myAppointments)): ?>
                                        <tr>
                                            <td colspan="5" style="text-align:center; padding:30px; color:#64748b;">No appointment requests submitted yet.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="card" style="text-align:center; padding:45px 20px;">
                        <div style="font-size:42px; margin-bottom:10px;">🔐</div>
                        <h3 style="color:#0f172a; margin:0 0 8px 0; font-size:18px;">Log In to Book & Track Appointments</h3>
                        <p style="color:#64748b; font-size:14px; max-width:500px; margin:0 auto 20px auto; line-height:1.5;">
                            Please log in with your verified student account to submit requests and view real-time appointment milestone updates.
                        </p>
                        <button type="button" onclick="selectNavTab('login')" class="btn" style="background:#0b6623; color:#fff; font-weight:700; padding:11px 24px; border-radius:8px; border:none; cursor:pointer;">
                            Go to Student Log In &rarr;
                        </button>
                    </div>
                <?php endif; ?>
            </div>


            <!-- ================= VIEW 4: CONTACT ================= -->
            <div class="tab-view-panel <?= $activeTab === 'contact' ? 'active' : '' ?>" id="view-contact">
                <div style="display:grid; grid-template-columns:1fr 1.2fr; gap:24px;">
                    <div class="card" style="padding:24px;">
                        <h3 style="color:#0b6623; margin:0 0 14px 0; font-size:18px; font-weight:800;">Get in Touch</h3>
                        <p style="font-size:13.5px; color:#475569; line-height:1.6; margin-bottom:16px;">
                            Have questions regarding document requirements or appointment pickups? Contact the SOAMS Helpdesk directly:
                        </p>
                        <div style="display:flex; flex-direction:column; gap:12px; font-size:13.5px;">
                            <div>
                                <b>Official Email:</b><br>
                                <a href="mailto:soams@cvsu.edu.ph" style="color:#0b6623; font-weight:700;">soams@cvsu.edu.ph</a>
                            </div>
                            <div>
                                <b>Campus Location:</b><br>
                                <a href="https://www.google.com/maps/search/?api=1&query=Cavite+State+University+Bacoor+Campus+Soldiers+Hills+IV+Molino+VI+Bacoor+Cavite" target="_blank" rel="noopener noreferrer" style="color:#0b6623; font-weight:700; text-decoration:underline;">
                                    Cavite State University &ndash; Bacoor Campus, Cavite
                                </a>
                            </div>
                            <div>
                                <b>Office Hours:</b><br>
                                Monday to Friday: 8:00 AM &ndash; 5:00 PM
                            </div>
                            <div>
                                <b>Follow Us:</b><br>
                                <a href="https://www.facebook.com/CvSUBacoorCityCampus/" target="_blank" rel="noopener noreferrer" style="color:#0b6623; font-weight:700; text-decoration:underline;">
                                    Cavite State University
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="card" style="padding:24px;">
                        <h3 style="color:#0b6623; margin:0 0 6px 0; font-size:18px; font-weight:800;">Send a Message to soams@cvsu.edu.ph</h3>
                        <p style="color:#64748b; font-size:13px; margin:0 0 16px 0;">Student Organization officers will receive and reply to your inquiry:</p>

                        <form method="post" action="dashboard.php">
                            <input type="hidden" name="dashboard_action" value="send_contact">
                            <div style="margin-bottom:12px;">
                                <label style="font-size:12.5px; font-weight:700; color:#334155; display:block; margin-bottom:4px;">Full Name</label>
                                <input type="text" name="name" value="<?= e($user ? trim($user['first_name'] . ' ' . $user['last_name']) : '') ?>" placeholder="e.g. Juan Dela Cruz" required style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:6px; box-sizing:border-box;">
                            </div>
                            <div style="margin-bottom:12px;">
                                <label style="font-size:12.5px; font-weight:700; color:#334155; display:block; margin-bottom:4px;">Email Address</label>
                                <input type="email" name="email" value="<?= e($user['email'] ?? '') ?>" placeholder="e.g. student@gmail.com" required style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:6px; box-sizing:border-box;">
                            </div>
                            <div style="margin-bottom:16px;">
                                <label style="font-size:12.5px; font-weight:700; color:#334155; display:block; margin-bottom:4px;">Message</label>
                                <textarea name="message" rows="4" placeholder="How can the SOAMS office assist you?" required style="width:100%; padding:10px 12px; border:1px solid #cbd5e1; border-radius:6px; box-sizing:border-box; font-size:13px;"></textarea>
                            </div>
                            <button type="submit" class="btn" style="background:#0b6623; color:#fff; font-weight:800; padding:10px 22px; border-radius:6px; border:none; cursor:pointer; font-size:13.5px;">
                                Send Message
                            </button>
                        </form>
                    </div>
                </div>
            </div>


            <!-- ================= VIEW 5: LOG IN ================= -->
            <div class="tab-view-panel <?= $activeTab === 'login' ? 'active' : '' ?>" id="view-login">
                <div class="card" style="max-width:580px; margin:0 auto; padding:30px;">
                    <h2 style="margin:0 0 6px 0; font-size:22px; color:#0b6623; text-align:center;">Portal Log In</h2>
                    <p style="margin:0 0 24px 0; font-size:13.5px; color:#64748b; text-align:center;">Select your account type to access the system</p>

                    <!-- Role Selector -->
                    <div style="display:flex; gap:8px; background:#e2e8f0; padding:6px; border-radius:10px; margin-bottom:20px;">
                        <button type="button" id="login-role-student" onclick="setLoginRole('student')" style="flex:1; padding:10px; border:none; border-radius:8px; font-weight:700; cursor:pointer; background:#ffffff; color:#0b6623; box-shadow:0 2px 6px rgba(0,0,0,0.1);">
                            Student
                        </button>
                        <button type="button" id="login-role-officer" onclick="setLoginRole('officer')" style="flex:1; padding:10px; border:none; border-radius:8px; font-weight:700; cursor:pointer; background:transparent; color:#64748b;">
                            Student Organization
                        </button>
                    </div>

                    <form method="post" action="dashboard.php">
                        <input type="hidden" name="dashboard_action" value="login_submit">
                        <input type="hidden" name="role" id="dash-login-role" value="student">

                        <div id="dash-role-banner" style="background:#ecfdf5; color:#065f46; border:1px solid #a7f3d0; padding:10px 14px; border-radius:8px; font-size:13.5px; font-weight:600; margin-bottom:18px;">
                            Logging in as <strong id="dash-role-text">Student</strong>
                        </div>

                        <div style="margin-bottom:14px;">
                            <label id="lbl-login-name" style="font-size:13px; font-weight:700; display:block; margin-bottom:4px;">Full Name</label>
                            <input type="text" name="username" placeholder="e.g. Juan Dela Cruz" required style="width:100%; padding:10px 12px; border:1px solid #cbd5e1; border-radius:6px; box-sizing:border-box;">
                        </div>

                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:14px;">
                            <div>
                                <label style="font-size:13px; font-weight:700; display:block; margin-bottom:4px;">Program</label>
                                <select name="course" required style="width:100%; padding:10px 12px; border:1px solid #cbd5e1; border-radius:6px; box-sizing:border-box;">
                                    <?php foreach (COURSES as $c): ?>
                                        <option value="<?= e($c) ?>"><?= e($c) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label style="font-size:13px; font-weight:700; display:block; margin-bottom:4px;">Year Level</label>
                                <select name="yearLevel" required style="width:100%; padding:10px 12px; border:1px solid #cbd5e1; border-radius:6px; box-sizing:border-box;">
                                    <?php foreach (YEARS as $y): ?>
                                        <option value="<?= e($y) ?>"><?= e($y) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div style="margin-bottom:20px;">
                            <label id="lbl-login-email" style="font-size:13px; font-weight:700; display:block; margin-bottom:4px;">Email Address</label>
                            <input type="email" name="email" placeholder="e.g. student@gmail.com" required style="width:100%; padding:10px 12px; border:1px solid #cbd5e1; border-radius:6px; box-sizing:border-box;">
                        </div>

                        <button type="submit" id="btn-login-submit" class="btn" style="background:#0b6623; color:#fff; width:100%; padding:12px; font-weight:800; border-radius:8px; border:none; cursor:pointer; font-size:14.5px;">
                            Log In as Student
                        </button>
                    </form>

                    <div style="text-align:center; margin-top:18px; font-size:13px; color:#64748b;">
                        Don't have an account yet? <a href="javascript:void(0)" onclick="selectNavTab('signup')" style="color:#0b6623; font-weight:700;">Sign up here</a>
                    </div>
                </div>
            </div>


            <!-- ================= VIEW 6: SIGN UP ================= -->
            <div class="tab-view-panel <?= $activeTab === 'signup' ? 'active' : '' ?>" id="view-signup">
                <div class="card" style="max-width:640px; margin:0 auto; padding:30px;">
                    <h2 style="margin:0 0 6px 0; font-size:22px; color:#0b6623; text-align:center;">Create Account</h2>
                    <p style="margin:0 0 24px 0; font-size:13.5px; color:#64748b; text-align:center;">Register your student or officer account for CvSU Bacoor SOAMS</p>

                    <form method="post" action="dashboard.php">
                        <input type="hidden" name="dashboard_action" value="signup_submit">

                        <div style="background:#f8fafc; border:1px solid #e2e8f0; padding:12px; border-radius:8px; margin-bottom:18px; display:flex; gap:20px;">
                            <label style="cursor:pointer; font-weight:600; font-size:13.5px; display:flex; align-items:center; gap:6px;">
                                <input type="radio" name="role" value="student" checked> Student
                            </label>
                            <label style="cursor:pointer; font-weight:600; font-size:13.5px; display:flex; align-items:center; gap:6px;">
                                <input type="radio" name="role" value="officer"> Student Organization Officer
                            </label>
                        </div>

                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:14px;">
                            <div>
                                <label style="font-size:13px; font-weight:700; display:block; margin-bottom:4px;">First Name</label>
                                <input type="text" name="firstName" required style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:6px; box-sizing:border-box;">
                            </div>
                            <div>
                                <label style="font-size:13px; font-weight:700; display:block; margin-bottom:4px;">Last Name</label>
                                <input type="text" name="lastName" required style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:6px; box-sizing:border-box;">
                            </div>
                        </div>

                        <div style="margin-bottom:14px;">
                            <label style="font-size:13px; font-weight:700; display:block; margin-bottom:4px;">Student ID Number</label>
                            <input type="text" name="studentId" placeholder="e.g. 202511509" required style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:6px; box-sizing:border-box;">
                        </div>

                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:14px;">
                            <div>
                                <label style="font-size:13px; font-weight:700; display:block; margin-bottom:4px;">Program</label>
                                <select name="course" required style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:6px; box-sizing:border-box;">
                                    <?php foreach (COURSES as $c): ?>
                                        <option value="<?= e($c) ?>"><?= e($c) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label style="font-size:13px; font-weight:700; display:block; margin-bottom:4px;">Year Level</label>
                                <select name="yearLevel" required style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:6px; box-sizing:border-box;">
                                    <?php foreach (YEARS as $y): ?>
                                        <option value="<?= e($y) ?>"><?= e($y) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div style="margin-bottom:20px;">
                            <label style="font-size:13px; font-weight:700; display:block; margin-bottom:4px;">Email Address</label>
                            <input type="email" name="email" placeholder="e.g. yourname@gmail.com" required style="width:100%; padding:9px 12px; border:1px solid #cbd5e1; border-radius:6px; box-sizing:border-box;">
                        </div>

                        <button type="submit" class="btn" style="background:#0b6623; color:#fff; width:100%; padding:12px; font-weight:800; border-radius:8px; border:none; cursor:pointer; font-size:14.5px;">
                            Submit Registration &rarr;
                        </button>
                    </form>

                    <div style="text-align:center; margin-top:18px; font-size:13px; color:#64748b;">
                        Already registered? <a href="javascript:void(0)" onclick="selectNavTab('login')" style="color:#0b6623; font-weight:700;">Log in here</a>
                    </div>
                </div>
            </div>


            <!-- ================= VIEW 7: MY PROFILE ================= -->
            <?php if ($user): ?>
                <div class="tab-view-panel <?= $activeTab === 'profile' ? 'active' : '' ?>" id="view-profile">
                    <div class="card" style="padding:28px;">
                        <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #e2e8f0; padding-bottom:14px; margin-bottom:20px;">
                            <div>
                                <h2 style="margin:0; font-size:20px; color:#0b6623;">Account Information</h2>
                                <p style="margin:2px 0 0; font-size:13px; color:#64748b;">Verified credentials for CvSU Bacoor SOAMS</p>
                            </div>
                            <span style="background:#ecfdf5; color:#065f46; border:1px solid #a7f3d0; padding:4px 12px; border-radius:99px; font-size:12px; font-weight:800;">
                                Active
                            </span>
                        </div>

                        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:18px; font-size:14px;">
                            <div>
                                <span style="color:#64748b; font-size:12px; display:block;">Full Name:</span>
                                <b><?= e(trim($user['first_name'] . ' ' . ($user['middle_name'] ? $user['middle_name'] . ' ' : '') . $user['last_name'])) ?></b>
                            </div>
                            <div>
                                <span style="color:#64748b; font-size:12px; display:block;">Student ID:</span>
                                <code><?= e($user['student_id'] ?: 'N/A') ?></code>
                            </div>
                            <div>
                                <span style="color:#64748b; font-size:12px; display:block;">Program / Course:</span>
                                <b><?= e($user['course']) ?></b>
                            </div>
                            <div>
                                <span style="color:#64748b; font-size:12px; display:block;">Year Level:</span>
                                <b><?= e($user['year_level']) ?></b>
                            </div>
                            <div>
                                <span style="color:#64748b; font-size:12px; display:block;">Registered Email:</span>
                                <b><?= e($user['email']) ?></b>
                            </div>
                            <div>
                                <span style="color:#64748b; font-size:12px; display:block;">Account Role:</span>
                                <b><?= $isOfficer ? 'Student Organization Officer' : 'Student' ?></b>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>


            <!-- ================= VIEW 8: ADMIN PORTAL (OFFICER ONLY) ================= -->
            <?php if ($isOfficer): ?>
                <div class="tab-view-panel <?= $activeTab === 'admin' ? 'active' : '' ?>" id="view-admin">
                    <div class="card" style="background:linear-gradient(135deg, #1e3a8a, #1e40af); color:#fff; border-radius:12px; padding:20px 24px; margin-bottom:24px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
                        <div>
                            <span style="background:rgba(255,255,255,0.2); font-size:11px; font-weight:800; padding:2px 8px; border-radius:4px; text-transform:uppercase;">Student Organization Access Active</span>
                            <h3 style="color:#fff; margin:4px 0 2px; font-size:18px;">🛡️ SOAMS Admin Management Portal</h3>
                            <p style="margin:0; font-size:12.5px; color:#dbeafe;">Review student appointments, update milestones, verify registrations, and audit email notifications.</p>
                        </div>
                        <div>
                            <a href="admin.php" class="btn btn-sm" style="background:#fbb034; color:#114618; font-weight:800; text-decoration:none; padding:8px 16px; border-radius:6px;">
                                Open Full Admin Page &rarr;
                            </a>
                        </div>
                    </div>

                    <!-- Pending User Registrations -->
                    <?php if (!empty($pendingUsers)): ?>
                        <div class="card" style="margin-bottom:24px; padding:20px; border-top:3px solid #d97706;">
                            <h3 style="margin:0 0 12px 0; font-size:15px; color:#92400e; font-weight:800;">
                                👥 Pending Account Approvals (<?= count($pendingUsers) ?>)
                            </h3>
                            <div class="table-wrap">
                                <table>
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Name</th>
                                            <th>Role</th>
                                            <th>Program</th>
                                            <th>Email</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($pendingUsers as $pu): ?>
                                            <tr>
                                                <td><code><?= e($pu['student_id']) ?></code></td>
                                                <td><b><?= e(trim($pu['first_name'] . ' ' . $pu['last_name'])) ?></b></td>
                                                <td><span style="background:#dcfce7; color:#166534; font-size:11px; padding:2px 6px; border-radius:4px; font-weight:bold;"><?= ucfirst($pu['role']) ?></span></td>
                                                <td><?= e($pu['course']) ?> - <?= e($pu['year_level']) ?></td>
                                                <td><small><?= e($pu['email']) ?></small></td>
                                                <td>
                                                    <div style="display:flex; gap:6px;">
                                                        <form method="post" action="dashboard.php" style="display:inline;">
                                                            <input type="hidden" name="dashboard_action" value="officer_approve_user">
                                                            <input type="hidden" name="target_user_id" value="<?= (int)$pu['id'] ?>">
                                                            <button type="submit" class="btn btn-sm" style="background:#16a34a; color:#fff; border:none; padding:4px 8px; font-size:11px; cursor:pointer; border-radius:4px;">✓ Approve</button>
                                                        </form>
                                                        <form method="post" action="dashboard.php" style="display:inline;" onsubmit="return confirm('Reject this account?');">
                                                            <input type="hidden" name="dashboard_action" value="officer_reject_user">
                                                            <input type="hidden" name="target_user_id" value="<?= (int)$pu['id'] ?>">
                                                            <button type="submit" class="btn btn-sm" style="background:#dc2626; color:#fff; border:none; padding:4px 8px; font-size:11px; cursor:pointer; border-radius:4px;">✕</button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Appointments Table -->
                    <div class="card" style="padding:22px;">
                        <h3 style="margin:0 0 14px 0; font-size:16px; color:#0b6623; font-weight:800;">📋 Student Appointments Evaluation & Processing</h3>
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Ref #</th>
                                        <th>Student</th>
                                        <th>Program</th>
                                        <th>Documents</th>
                                        <th>Schedule</th>
                                        <th>Status</th>
                                        <th>Officer Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($officerAppointments as $oa): ?>
                                        <tr>
                                            <td><b>#<?= (int)$oa['id'] ?></b></td>
                                            <td>
                                                <b><?= e($oa['student_name']) ?></b><br>
                                                <small><code><?= e($oa['student_id']) ?></code></small>
                                            </td>
                                            <td><?= e($oa['course']) ?> - <?= e($oa['year_level']) ?></td>
                                            <td><small><b><?= e($oa['documents']) ?></b></small></td>
                                            <td>
                                                <?= date('M d, Y', strtotime($oa['appt_date'])) ?><br>
                                                <small style="color:#64748b;"><?= date('h:i A', strtotime($oa['appt_time'])) ?></small>
                                            </td>
                                            <td>
                                                <span style="display:inline-block; padding:2px 6px; border-radius:4px; font-size:11px; font-weight:bold; background:#f1f5f9; color:#1e40af;">
                                                    <?= e($oa['status']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <form method="post" action="dashboard.php" style="display:flex; flex-direction:column; gap:4px; min-width:130px;">
                                                    <input type="hidden" name="dashboard_action" value="officer_update_status">
                                                    <input type="hidden" name="appointment_id" value="<?= (int)$oa['id'] ?>">
                                                    <select name="new_status" style="font-size:11.5px; padding:3px; border:1px solid #cbd5e1; border-radius:4px;">
                                                        <?php foreach (['Pending','Approved','Ready for Pickup','Completed','Cancelled'] as $st): ?>
                                                            <option value="<?= e($st) ?>" <?= $oa['status']===$st?'selected':'' ?>><?= e($st) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <input type="text" name="remarks" placeholder="Pickup note..." value="<?= e($oa['remarks'] ?? '') ?>" style="font-size:10.5px; padding:3px 5px; border:1px solid #cbd5e1; border-radius:4px;">
                                                    <button type="submit" class="btn btn-sm" style="background:#0b6623; color:#fff; border:none; padding:3px 6px; font-size:11px; font-weight:bold; cursor:pointer; border-radius:4px;">Update</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endif; ?>


            <!-- ================= VIEW 9: WEBMAIL (OFFICER ONLY) ================= -->
            <?php if ($isOfficer): ?>
                <div class="tab-view-panel <?= $activeTab === 'webmail' ? 'active' : '' ?>" id="view-webmail">
                    <div class="card" style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:12px; padding:20px 24px; margin-bottom:24px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
                        <div>
                            <span style="background:#0b6623; color:#fff; font-size:11px; font-weight:800; padding:2px 8px; border-radius:4px;">Official SOAMS Webmail</span>
                            <h3 style="color:#065f46; margin:4px 0 2px; font-size:18px;">✉️ Inquiries Sent to soams@cvsu.edu.ph</h3>
                            <p style="margin:0; font-size:12.5px; color:#15803d;">Read student inquiries and reply directly. Replies are rendered on the student's dashboard.</p>
                        </div>
                        <div>
                            <a href="webmail.php" class="btn btn-sm" style="background:#0b6623; color:#fff; font-weight:800; text-decoration:none; padding:8px 16px; border-radius:6px;">
                                Open Full Webmail &rarr;
                            </a>
                        </div>
                    </div>

                    <div style="display:flex; flex-direction:column; gap:12px;">
                        <?php foreach ($webmailMessages as $wm): ?>
                            <div class="card" style="margin:0; padding:18px; border-left:4px solid <?= empty($wm['is_read']) ? '#0b6623' : '#cbd5e1' ?>;">
                                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px; flex-wrap:wrap; gap:8px;">
                                    <div>
                                        <strong style="font-size:14.5px; color:#0f172a;"><?= e($wm['name']) ?></strong>
                                        <span style="font-size:13px; color:#0b6623; font-weight:600;">&lt;<?= e($wm['email']) ?>&gt;</span>
                                    </div>
                                    <div style="font-size:12px; color:#64748b;">
                                        🕒 <?= date('M d, Y h:i A', strtotime($wm['created_at'])) ?>
                                    </div>
                                </div>

                                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:12px; font-size:13.5px; color:#334155; line-height:1.5; margin-bottom:12px;">
                                    <?= nl2br(e($wm['message'])) ?>
                                </div>

                                <?php if (!empty($wm['reply_message'])): ?>
                                    <div style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:6px; padding:10px 14px; font-size:13px; color:#166534; margin-bottom:12px;">
                                        💬 <b>Replied by <?= e($wm['replied_by']) ?>:</b> <?= nl2br(e($wm['reply_message'])) ?>
                                        <small style="display:block; color:#15803d; font-size:11px; margin-top:3px;">Sent: <?= date('M d, Y h:i A', strtotime($wm['replied_at'])) ?></small>
                                    </div>
                                <?php endif; ?>

                                <!-- In-browser reply composer -->
                                <form method="post" action="dashboard.php" style="display:flex; gap:8px; align-items:center;">
                                    <input type="hidden" name="dashboard_action" value="officer_reply_msg">
                                    <input type="hidden" name="msg_id" value="<?= (int)$wm['id'] ?>">
                                    <input type="text" name="reply_text" placeholder="Type quick officer reply to <?= e($wm['name']) ?>..." required style="flex:1; padding:7px 10px; border:1px solid #cbd5e1; border-radius:6px; font-size:12.5px;">
                                    <button type="submit" class="btn btn-sm" style="background:#0b6623; color:#fff; font-weight:700; padding:7px 14px; border:none; cursor:pointer; border-radius:6px;">
                                        Reply
                                    </button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

        </main>
    </div>
</div>

<script>
// Sidebar Tab Selection Handler
function selectNavTab(tabId) {
    // Hide all view panels
    document.querySelectorAll('.tab-view-panel').forEach(panel => {
        panel.classList.remove('active');
    });

    // Remove active class from all sidebar items
    document.querySelectorAll('.sidebar-nav-item').forEach(item => {
        item.classList.remove('active');
    });

    // Activate selected panel and sidebar item
    const targetPanel = document.getElementById('view-' + tabId);
    const targetItem = document.getElementById('item-' + tabId);

    if (targetPanel && targetItem) {
        targetPanel.classList.add('active');
        targetItem.classList.add('active');
        window.history.replaceState(null, null, '?tab=' + tabId);
    }
}

// Student vs Officer Login Toggle inside Dashboard
function setLoginRole(role) {
    document.getElementById('dash-login-role').value = role;
    const btnStudent = document.getElementById('login-role-student');
    const btnOfficer = document.getElementById('login-role-officer');
    const banner = document.getElementById('dash-role-banner');
    const bannerText = document.getElementById('dash-role-text');
    const submitBtn = document.getElementById('btn-login-submit');

    if (role === 'student') {
        btnStudent.style.background = '#ffffff';
        btnStudent.style.color = '#0b6623';
        btnStudent.style.boxShadow = '0 2px 6px rgba(0,0,0,0.1)';

        btnOfficer.style.background = 'transparent';
        btnOfficer.style.color = '#64748b';
        btnOfficer.style.boxShadow = 'none';

        banner.style.background = '#ecfdf5';
        banner.style.color = '#065f46';
        banner.style.borderColor = '#a7f3d0';
        bannerText.innerText = 'Student';

        submitBtn.innerText = 'Log In as Student';
    } else {
        btnOfficer.style.background = '#ffffff';
        btnOfficer.style.color = '#1e40af';
        btnOfficer.style.boxShadow = '0 2px 6px rgba(0,0,0,0.1)';

        btnStudent.style.background = 'transparent';
        btnStudent.style.color = '#64748b';
        btnStudent.style.boxShadow = 'none';

        banner.style.background = '#eff6ff';
        banner.style.color = '#1e40af';
        banner.style.borderColor = '#bfdbfe';
        bannerText.innerText = 'Student Organization Officer';

        submitBtn.innerText = 'Log In as Student Organization';
    }
}

// Quick Student ID Tracker
function trackStudentRequest(e) {
    e.preventDefault();
    const sid = document.getElementById('track-id-input').value.trim();
    const resBox = document.getElementById('dash-track-results');
    if (!sid) return;

    resBox.style.display = 'block';
    resBox.innerHTML = '<div style="padding:10px; color:#64748b; font-size:13px;">Searching appointments for ID <b>' + sid + '</b>...</div>';

    fetch('api.php?action=track_request&student_id=' + encodeURIComponent(sid))
        .then(r => r.json())
        .then(data => {
            if (data.success && data.appointments && data.appointments.length > 0) {
                let html = '<div style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:8px; padding:14px;">';
                html += '<strong style="color:#166534; font-size:14px; display:block; margin-bottom:8px;">✓ Found ' + data.appointments.length + ' Appointment(s) for ' + data.appointments[0].student_name + ':</strong>';
                data.appointments.forEach(a => {
                    html += '<div style="background:#fff; border:1px solid #cbd5e1; border-radius:6px; padding:10px; margin-bottom:6px; font-size:13px;">';
                    html += '<b>' + a.documents + '</b> &bull; Scheduled: <b>' + a.appt_date + ' (' + a.appt_time + ')</b> &bull; Status: <span style="color:#0b6623; font-weight:bold;">' + a.status + '</span>';
                    if (a.remarks) html += '<br><small style="color:#64748b;">Note: "' + a.remarks + '"</small>';
                    html += '</div>';
                });
                html += '</div>';
                resBox.innerHTML = html;
            } else {
                resBox.innerHTML = '<div style="background:#fef2f2; border:1px solid #fecaca; color:#991b1b; padding:10px; border-radius:6px; font-size:13px;">No active appointments found for Student ID <b>' + sid + '</b>.</div>';
            }
        })
        .catch(err => {
            resBox.innerHTML = '<div style="background:#fef2f2; border:1px solid #fecaca; color:#991b1b; padding:10px; border-radius:6px; font-size:13px;">Error connecting to tracking service.</div>';
        });
}

// On Page Load
document.addEventListener('DOMContentLoaded', function() {
    const params = new URLSearchParams(window.location.search);
    const tab = params.get('tab');
    if (tab && document.getElementById('view-' + tab)) {
        selectNavTab(tab);
    }
});
</script>

<?php require 'includes/footer.php'; ?>
