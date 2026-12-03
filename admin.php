<?php
declare(strict_types=1);

/**
 * SOAMS Student Organization & Faculty Management Portal
 * Allows Student Org Officers, Faculty Teachers, and Administrators to:
 * 1. Verify and Approve new Student, Officer, and Faculty registrations.
 * 2. Receive notifications when students set/request appointments.
 * 3. Evaluate and manage appointment requests (Approve, Ready for Pickup, Complete, Cancel).
 * 4. Communicate remarks and instructions back to students.
 * 5. Export CSV reports and manage system backups.
 */

$hideNav = true; // Use modern sidebar dashboard shell
require_once __DIR__ . '/app/bootstrap.php';

// 1. Authentication Check: Must be logged in
if (!Auth::check()) {
    header('Location: login.php?msg=admin_auth_required');
    exit;
}

$user = Auth::user();
$role = strtolower($user['role'] ?? '');

// 2. Strict Authorization Check: ONLY Student Organization Officers and Administrators are permitted
if (!in_array($role, ['officer', 'admin', 'staff'], true)) {
    $title = 'Access Denied | SOAMS';
    require_once __DIR__ . '/includes/header.php';
    ?>
    <header class="page-head" style="background: linear-gradient(135deg, #7f1d1d, #991b1b); color: #fff; padding: 40px 0;">
        <div class="wrap" style="text-align: center;">
            <div style="font-size: 45px; margin-bottom: 8px;">🔒</div>
            <h1 style="color: #fff; margin-bottom: 6px;">Access Restricted</h1>
            <p style="color: #fecaca; font-size: 14.5px;">Student Organization Officer Authorization Required</p>
        </div>
    </header>
    <section class="wrap sec" style="max-width: 650px; margin: 0 auto 60px;">
        <div class="card" style="text-align: center; padding: 35px 25px; border-radius: 12px; box-shadow: 0 5px 25px rgba(0,0,0,0.06); border-top: 4px solid #ef4444;">
            <h2 style="color: #991b1b; margin-bottom: 12px;">Student Organization Access Only</h2>
            <p style="color: #475569; font-size: 15px; line-height: 1.6; margin-bottom: 24px;">
                The Admin Management Portal is strictly restricted to authorized <b>Student Organization Officers</b>. Your current account (<b><?= e(trim($user['first_name'] . ' ' . $user['last_name'])) ?></b>) is registered as a <b>Student</b>.
            </p>
            <div style="display: flex; justify-content: center; gap: 12px; flex-wrap: wrap;">
                <a href="dashboard.php" class="btn" style="background: #0b6623; color: #fff; padding: 10px 22px; text-decoration: none; border-radius: 8px; font-weight: 600;">Go to Student Dashboard</a>
                <a href="logout.php" class="btn" style="background: #e2e8f0; color: #334155; padding: 10px 22px; text-decoration: none; border-radius: 8px; font-weight: 600;">Log Out</a>
            </div>
        </div>
    </section>
    <?php
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$pdo = get_pdo();
$msg = '';
$msgType = 'success';

// Handle Action Requests
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = $_POST['form_action'] ?? '';

    if ($action === 'update_status') {
        $apptId = (int)($_POST['appointment_id'] ?? 0);
        $newStatus = trim($_POST['new_status'] ?? '');
        $remarks = trim($_POST['remarks'] ?? '');

        if ($apptId && in_array($newStatus, ['Pending', 'Approved', 'Ready for Pickup', 'Completed', 'Cancelled'], true)) {
            $stmt = $pdo->prepare('SELECT * FROM appointments WHERE id = ? LIMIT 1');
            $stmt->execute([$apptId]);
            $appt = $stmt->fetch();
            if ($appt) {
                $upd = $pdo->prepare('UPDATE appointments SET status = ?, remarks = ? WHERE id = ?');
                $upd->execute([$newStatus, $remarks, $apptId]);

                $updaterName = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
                $updaterRole = ucfirst($user['role'] ?? 'Officer');
                Notifications::logAppointmentEvent($apptId, $newStatus, "Status updated by {$updaterRole} ({$updaterName}): {$remarks}", $updaterName);
                Notifications::notifyStatusUpdate($appt, $newStatus, $remarks);

                $msg = "Appointment #{$apptId} successfully updated to {$newStatus}.";
            }
        }
    } elseif ($action === 'approve_user') {
        $targetUid = (int)($_POST['target_user_id'] ?? 0);
        if ($targetUid) {
            $uStmt = $pdo->prepare('SELECT first_name, last_name, role FROM users WHERE id = ?');
            $uStmt->execute([$targetUid]);
            $tUser = $uStmt->fetch();

            $pdo->prepare("UPDATE users SET status = 'active' WHERE id = ?")->execute([$targetUid]);
            $uName = $tUser ? trim($tUser['first_name'] . ' ' . $tUser['last_name']) : "User #{$targetUid}";
            $msg = "Account for {$uName} has been APPROVED and ACTIVATED! They can now log in.";
        }
    } elseif ($action === 'reject_user') {
        $targetUid = (int)($_POST['target_user_id'] ?? 0);
        if ($targetUid) {
            $pdo->prepare("UPDATE users SET status = 'rejected' WHERE id = ?")->execute([$targetUid]);
            $msg = "Registration request #{$targetUid} has been rejected.";
            $msgType = 'danger';
        }
    } elseif ($action === 'mark_all_read') {
        $pdo->exec('UPDATE admin_notifications SET is_read = 1 WHERE is_read = 0');
        $msg = 'All notifications marked as read.';
    } elseif ($action === 'mark_notif_read') {
        $nid = (int)($_POST['notif_id'] ?? 0);
        if ($nid) {
            $pdo->prepare('UPDATE admin_notifications SET is_read = 1 WHERE id = ?')->execute([$nid]);
        }
    } elseif ($action === 'mark_msg_read') {
        $mid = (int)($_POST['msg_id'] ?? 0);
        if ($mid) {
            $pdo->prepare('UPDATE contact_messages SET is_read = 1 WHERE id = ?')->execute([$mid]);
            $msg = "Message #{$mid} marked as read.";
        }
    } elseif ($action === 'delete_msg') {
        $mid = (int)($_POST['msg_id'] ?? 0);
        if ($mid) {
            $pdo->prepare('DELETE FROM contact_messages WHERE id = ?')->execute([$mid]);
            $msg = "Message #{$mid} deleted successfully.";
        }
    } elseif ($action === 'create_backup') {
        $res = Backup::createBackup();
        if ($res['success']) {
            $msg = "Database backup created: {$res['filename']} ({$res['size']} bytes).";
        } else {
            $msg = "Backup error: " . ($res['error'] ?? 'Unknown');
            $msgType = 'danger';
        }
    } elseif ($action === 'test_admin_email') {
        require_once __DIR__ . '/app/notifications.php';
        $testResult = Notifications::notifyAdminsNewAppointment([
            'id' => 9999,
            'student_name' => 'Juan Dela Cruz (Test Booking)',
            'student_id' => '2025-TEST-01',
            'course' => 'BSCS',
            'year_level' => '3rd Year',
            'documents' => 'Certificate of Enrollment (Test)',
            'purpose' => 'Verification of Real-time Admin Email Alert API connection',
            'appt_date' => '2026-12-01',
            'appt_time' => '09:30',
        ]);

        if ($testResult['success']) {
            $recipList = implode(', ', $testResult['recipients']);
            $msg = "✅ Test appointment email alert dispatched to: {$recipList}! Please check your email inbox.";
            $msgType = 'success';
        } else {
            $errDetail = !empty($testResult['errors']) ? implode(' | ', $testResult['errors']) : 'Local environment logged the email.';
            $recipList = !empty($testResult['recipients']) ? implode(', ', $testResult['recipients']) : 'Admin users';
            $msg = "ℹ️ Test email processed for {$recipList}. Result: {$errDetail}. Check the Email Logs panel below.";
            $msgType = 'warning';
        }
    } elseif ($action === 'save_mail_settings') {
        $keys = ['mail_enabled', 'mail_method', 'mail_api_key', 'smtp_host', 'smtp_port', 'smtp_encryption', 'smtp_username', 'smtp_password', 'mail_from_email', 'mail_from_name'];
        $upd = $pdo->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        foreach ($keys as $k) {
            if (isset($_POST[$k])) {
                $upd->execute([$k, trim((string)$_POST[$k])]);
            }
        }
        $msg = "Email notification & API connection settings updated successfully!";
        $msgType = 'success';
    }
}

// Notifications Query
$unreadCount = 0;
$notifications = [];
try {
    $unreadCount = (int)$pdo->query('SELECT COUNT(*) FROM admin_notifications WHERE is_read = 0')->fetchColumn();
    $notifStmt = $pdo->query('SELECT * FROM admin_notifications ORDER BY created_at DESC LIMIT 20');
    $notifications = $notifStmt->fetchAll();
} catch (\Throwable $t) {}

// Pending Accounts Query
$pendingUsers = [];
try {
    $puStmt = $pdo->query("SELECT * FROM users WHERE status = 'pending' ORDER BY created_at DESC");
    $pendingUsers = $puStmt->fetchAll();
} catch (\Throwable $t) {}
$pendingUsersCount = count($pendingUsers);

// Contact Messages Query (soams@cvsu.edu.ph)
$contactMsgs = [];
$unreadMsgCount = 0;
try {
    $contactMsgs = $pdo->query('SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT 20')->fetchAll(PDO::FETCH_ASSOC);
    $unreadMsgCount = (int)$pdo->query('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0')->fetchColumn();
} catch (\Throwable $t) {}
$totalMsgCount = count($contactMsgs);

// Email & Notification Recipients & Logs Query
$adminRecipients = [];
$emailLogs = [];
$mailSettings = [];
try {
    $adminRecipients = $pdo->query("SELECT first_name, last_name, email, role FROM users WHERE role IN ('officer', 'admin') AND status = 'active'")->fetchAll(PDO::FETCH_ASSOC);
    $emailLogs = $pdo->query("SELECT * FROM email_logs ORDER BY id DESC LIMIT 15")->fetchAll(PDO::FETCH_ASSOC);
    $mailSettings = $pdo->query("SELECT setting_key, setting_value FROM system_settings WHERE setting_key LIKE 'mail_%' OR setting_key LIKE 'smtp_%'")->fetchAll(PDO::FETCH_KEY_PAIR);
} catch (\Throwable $t) {}

// Filters for Appointments
$filterStatus = trim($_GET['status'] ?? '');
$filterProgram = trim($_GET['program'] ?? '');
$filterSearch = trim($_GET['search'] ?? '');
$filterDate = trim($_GET['date'] ?? '');

$sql = 'SELECT * FROM appointments WHERE 1=1';
$params = [];

if ($filterStatus) {
    $sql .= ' AND status = ?';
    $params[] = $filterStatus;
}
if ($filterProgram) {
    $sql .= ' AND course = ?';
    $params[] = $filterProgram;
}
if ($filterDate) {
    $sql .= ' AND appt_date = ?';
    $params[] = $filterDate;
}
if ($filterSearch) {
    $sql .= ' AND (student_id LIKE ? OR student_name LIKE ? OR documents LIKE ?)';
    $params[] = "%{$filterSearch}%";
    $params[] = "%{$filterSearch}%";
    $params[] = "%{$filterSearch}%";
}

$sql .= ' ORDER BY appt_date DESC, appt_time DESC LIMIT 150';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$appointments = $stmt->fetchAll();

// Metrics
$metrics = [
    'unread_notifs' => $unreadCount,
    'pending_approvals' => $pendingUsersCount,
    'total' => (int)$pdo->query('SELECT COUNT(*) FROM appointments')->fetchColumn(),
    'pending' => (int)$pdo->query('SELECT COUNT(*) FROM appointments WHERE status = "Pending"')->fetchColumn(),
    'approved' => (int)$pdo->query('SELECT COUNT(*) FROM appointments WHERE status = "Approved"')->fetchColumn(),
    'ready' => (int)$pdo->query('SELECT COUNT(*) FROM appointments WHERE status = "Ready for Pickup"')->fetchColumn(),
    'today' => (int)$pdo->query('SELECT COUNT(*) FROM appointments WHERE appt_date = CURDATE() AND status != "Cancelled"')->fetchColumn(),
];

$activeTab = $_GET['tab'] ?? ($filterStatus || $filterProgram || $filterSearch || $filterDate ? 'appointments' : 'overview');
$validTabs = ['overview', 'appointments', 'approvals', 'email', 'notifications', 'messages', 'profile'];
if (!in_array($activeTab, $validTabs, true)) {
    $activeTab = 'overview';
}

$title = 'Admin Portal';
require_once __DIR__ . '/includes/header.php';
?>

<style>
/* Reset and Dashboard App Shell */
body {
    background: #f1f5f9;
    margin: 0;
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
    color: #1e293b;
}
.admin-shell {
    display: flex;
    min-height: 100vh;
}

/* ================= EXACT SIDEBAR MATCHING USER SCREENSHOT ================= */
.admin-sidebar {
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

/* EXACT ACTIVE ITEM: Dark Green Solid Pill with Drop Shadow */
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

/* Badge count */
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
.admin-main-area {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
    background: #f8fafc;
}

/* UPPER SIDE BRANDING HEADER */
.admin-topbar-banner {
    background: linear-gradient(135deg, #0b6623 0%, #116c31 55%, #15803d 100%);
    color: #ffffff;
    padding: 24px 32px;
    border-bottom: 4px solid #fbb034;
    box-shadow: 0 4px 20px rgba(11, 102, 35, 0.15);
}
.admin-topbar-flex {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    flex-wrap: wrap;
}
.admin-topbar-left {
    display: flex;
    align-items: center;
    gap: 16px;
}
.admin-topbar-logo {
    height: 60px;
    width: auto;
    object-fit: contain;
    filter: drop-shadow(0 3px 6px rgba(0,0,0,0.3));
    background: #ffffff;
    border-radius: 50%;
    padding: 2px;
    border: 2px solid #fbb034;
}
.admin-topbar-univ {
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 1.2px;
    text-transform: uppercase;
    color: #fde047;
    margin-bottom: 2px;
}
.admin-topbar-title {
    font-size: 24px;
    font-weight: 900;
    color: #ffffff;
    margin: 0;
    letter-spacing: -0.2px;
}
.admin-topbar-sub {
    font-size: 13px;
    color: #dcfce7;
    margin: 3px 0 0 0;
}

.admin-topbar-right {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}
.admin-user-pill {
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
.admin-status-dot {
    width: 8px;
    height: 8px;
    background: #4ade80;
    border-radius: 50%;
    box-shadow: 0 0 0 2px rgba(74, 222, 128, 0.3);
}

/* Inner Body Views */
.admin-view-body {
    padding: 30px 32px;
    max-width: 1200px;
    width: 100%;
    box-sizing: border-box;
    margin: 0 auto;
}
.admin-tab-panel {
    display: none;
    animation: fadeInView 0.2s ease-in-out;
}
.admin-tab-panel.active {
    display: block;
}
@keyframes fadeInView {
    from { opacity: 0; transform: translateY(4px); }
    to { opacity: 1; transform: translateY(0); }
}

/* KPI Cards */
.admin-stat-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 16px;
    margin-bottom: 24px;
}
.admin-kpi-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 18px 20px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    box-shadow: 0 2px 8px rgba(0,0,0,0.03);
    cursor: pointer;
    transition: transform 0.2s ease;
}
.admin-kpi-card:hover {
    transform: translateY(-2px);
}
.admin-kpi-val {
    font-size: 26px;
    font-weight: 900;
    color: #0f172a;
    line-height: 1.1;
    margin: 4px 0 0;
}
.admin-kpi-lbl {
    font-size: 12px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

@media (max-width: 860px) {
    .admin-shell {
        flex-direction: column;
    }
    .admin-sidebar {
        width: 100%;
        height: auto;
        position: relative;
    }
    .admin-view-body {
        padding: 20px 16px;
    }
}
</style>

<div class="admin-shell">

    <!-- ================= LEFT SIDEBAR (EXACT MATCH TO USER SCREENSHOT) ================= -->
    <aside class="admin-sidebar">
        <!-- Sidebar Brand / Logo Top -->
        <a href="admin.php" class="sidebar-brand-box">
            <div class="sidebar-logo-sq">
                <img src="assets/cvsu-logo.png" alt="CvSU Logo">
            </div>
            <div class="sidebar-brand-text">
                <span class="sidebar-brand-title">SOAMS Admin</span>
                <span class="sidebar-brand-sub">CvSU Bacoor Campus</span>
            </div>
        </a>

        <!-- MENU SECTION -->
        <div class="nav-section-title">ADMIN MENU</div>
        <ul class="sidebar-nav-list">
            <li class="sidebar-nav-item <?= $activeTab === 'overview' ? 'active' : '' ?>" id="item-overview">
                <button type="button" onclick="selectAdminTab('overview')">
                    <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
                    <span>Dashboard</span>
                </button>
            </li>
            <li class="sidebar-nav-item <?= $activeTab === 'appointments' ? 'active' : '' ?>" id="item-appointments">
                <button type="button" onclick="selectAdminTab('appointments')">
                    <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                    <span>Appointments</span>
                    <?php if ($metrics['pending'] > 0): ?>
                        <span class="nav-badge-pill" style="background:#2563eb;"><?= $metrics['pending'] ?></span>
                    <?php endif; ?>
                </button>
            </li>
            <li class="sidebar-nav-item <?= $activeTab === 'approvals' ? 'active' : '' ?>" id="item-approvals">
                <button type="button" onclick="selectAdminTab('approvals')">
                    <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                    <span>User Approvals</span>
                    <?php if ($pendingUsersCount > 0): ?>
                        <span class="nav-badge-pill" style="background:#f59e0b;"><?= $pendingUsersCount ?></span>
                    <?php endif; ?>
                </button>
            </li>
            <li class="sidebar-nav-item <?= $activeTab === 'email' ? 'active' : '' ?>" id="item-email">
                <button type="button" onclick="selectAdminTab('email')">
                    <svg viewBox="0 0 24 24"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>
                    <span>Email & API Alerts</span>
                </button>
            </li>
            <li class="sidebar-nav-item <?= $activeTab === 'notifications' ? 'active' : '' ?>" id="item-notifications">
                <button type="button" onclick="selectAdminTab('notifications')">
                    <svg viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
                    <span>Notifications</span>
                    <?php if ($unreadCount > 0): ?>
                        <span class="nav-badge-pill"><?= $unreadCount ?></span>
                    <?php endif; ?>
                </button>
            </li>
        </ul>

        <!-- COMMUNICATION SECTION -->
        <div class="nav-section-title">COMMUNICATION</div>
        <ul class="sidebar-nav-list">
            <li class="sidebar-nav-item <?= $activeTab === 'messages' ? 'active' : '' ?>" id="item-messages">
                <button type="button" onclick="selectAdminTab('messages')">
                    <svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
                    <span>soams@cvsu.edu.ph</span>
                    <?php if ($unreadMsgCount > 0): ?>
                        <span class="nav-badge-pill" style="background:#16a34a;"><?= $unreadMsgCount ?></span>
                    <?php endif; ?>
                </button>
            </li>
            <li class="sidebar-nav-item">
                <a href="webmail.php">
                    <svg viewBox="0 0 24 24"><polyline points="22 12 16 12 14 15 10 15 8 12 2 12"></polyline><path d="M5.45 5.11L2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"></path></svg>
                    <span>Open Full Webmail</span>
                </a>
            </li>
        </ul>

        <!-- SYSTEM TOOLS SECTION -->
        <div class="nav-section-title">SYSTEM TOOLS</div>
        <ul class="sidebar-nav-list">
            <li class="sidebar-nav-item">
                <a href="api.php?action=export_csv">
                    <svg viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                    <span>Export CSV</span>
                </a>
            </li>
            <li class="sidebar-nav-item">
                <form method="post" action="admin.php" style="margin:0; width:100%;" onsubmit="return confirm('Generate fresh database backup now?');">
                    <input type="hidden" name="form_action" value="create_backup">
                    <button type="submit" style="width:100%; display:flex; align-items:center; gap:14px; padding:10px 14px; border-radius:10px; font-size:14px; font-weight:600; color:#475569; background:transparent; border:none; cursor:pointer;">
                        <svg viewBox="0 0 24 24"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                        <span>Backup Database</span>
                    </button>
                </form>
            </li>
            <li class="sidebar-nav-item">
                <a href="dashboard.php">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"></circle><polygon points="12 8 8 12 12 16 12 8"></polygon></svg>
                    <span>Student Portal View</span>
                </a>
            </li>
        </ul>

        <!-- ACCOUNT SECTION -->
        <div class="nav-section-title">ACCOUNT</div>
        <ul class="sidebar-nav-list">
            <li class="sidebar-nav-item <?= $activeTab === 'profile' ? 'active' : '' ?>" id="item-profile">
                <button type="button" onclick="selectAdminTab('profile')">
                    <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                    <span>Officer Profile</span>
                </button>
            </li>
            <li class="sidebar-nav-item">
                <a href="logout.php">
                    <svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                    <span>Log Out</span>
                </a>
            </li>
        </ul>
    </aside>

    <!-- ================= RIGHT MAIN CONTENT AREA ================= -->
    <div class="admin-main-area">

        <!-- ================= UPPER SIDE: CVSU BRANDING BANNER ================= -->
        <header class="admin-topbar-banner">
            <div class="admin-topbar-flex">
                <div class="admin-topbar-left">
                    <img src="assets/cvsu-logo.png" alt="CvSU Seal" class="admin-topbar-logo">
                    <div>
                        <div class="admin-topbar-univ">Cavite State University &bull; Bacoor Campus</div>
                        <h1 class="admin-topbar-title">SOAMS Admin Portal</h1>
                        <p class="admin-topbar-sub">Student Organization & Appointment Management System</p>
                    </div>
                </div>

                <div class="admin-topbar-right">
                    <div class="admin-user-pill">
                        <span class="admin-status-dot"></span>
                        <span><?= e(trim($user['first_name'] . ' ' . $user['last_name'])) ?></span>
                        <span style="background:rgba(255,255,255,0.2); font-size:11px; padding:2px 8px; border-radius:99px;">
                            🏛️ Officer
                        </span>
                    </div>
                </div>
            </div>
        </header>

        <!-- MAIN ADMIN BODY PANELS -->
        <main class="admin-view-body">

            <!-- Alert Notice -->
            <?php if ($msg): ?>
                <div class="card" style="margin-bottom: 20px; padding: 12px 18px; border-radius: 8px; font-weight: 600; font-size: 13.5px; <?= $msgType === 'danger' ? 'background:#fef2f2; color:#991b1b; border:1px solid #fecaca;' : ($msgType === 'warning' ? 'background:#fffbeb; color:#92400e; border:1px solid #fde68a;' : 'background:#f0fdf4; color:#166534; border:1px solid #bbf7d0;') ?>">
                    <?= e($msg) ?>
                </div>
            <?php endif; ?>


            <!-- ================= VIEW 1: OVERVIEW & DASHBOARD ================= -->
            <div class="admin-tab-panel <?= $activeTab === 'overview' ? 'active' : '' ?>" id="view-overview">
                <!-- KPI Stat Cards -->
                <div class="admin-stat-grid">
                    <div class="admin-kpi-card" style="border-left:4px solid #2563eb;" onclick="selectAdminTab('appointments')">
                        <div>
                            <div class="admin-kpi-lbl">Total Appointments</div>
                            <div class="admin-kpi-val"><?= $metrics['total'] ?></div>
                        </div>
                        <div style="font-size:24px;">📑</div>
                    </div>
                    <div class="admin-kpi-card" style="border-left:4px solid #d97706;" onclick="selectAdminTab('appointments')">
                        <div>
                            <div class="admin-kpi-lbl">Pending Review</div>
                            <div class="admin-kpi-val" style="color:#d97706;"><?= $metrics['pending'] ?></div>
                        </div>
                        <div style="font-size:24px;">⏳</div>
                    </div>
                    <div class="admin-kpi-card" style="border-left:4px solid #16a34a;" onclick="selectAdminTab('appointments')">
                        <div>
                            <div class="admin-kpi-lbl">Approved Requests</div>
                            <div class="admin-kpi-val" style="color:#16a34a;"><?= $metrics['approved'] ?></div>
                        </div>
                        <div style="font-size:24px;">✅</div>
                    </div>
                    <div class="admin-kpi-card" style="border-left:4px solid #7c3aed;" onclick="selectAdminTab('appointments')">
                        <div>
                            <div class="admin-kpi-lbl">Ready for Pickup</div>
                            <div class="admin-kpi-val" style="color:#7c3aed;"><?= $metrics['ready'] ?></div>
                        </div>
                        <div style="font-size:24px;">📦</div>
                    </div>
                    <div class="admin-kpi-card" style="border-left:4px solid #059669;" onclick="selectAdminTab('appointments')">
                        <div>
                            <div class="admin-kpi-lbl">Today's Schedule</div>
                            <div class="admin-kpi-val" style="color:#059669;"><?= $metrics['today'] ?></div>
                        </div>
                        <div style="font-size:24px;">🗓️</div>
                    </div>
                    <div class="admin-kpi-card" style="border-left:4px solid #f59e0b;" onclick="selectAdminTab('approvals')">
                        <div>
                            <div class="admin-kpi-lbl">Pending Approvals</div>
                            <div class="admin-kpi-val" style="color:#d97706;"><?= $pendingUsersCount ?></div>
                        </div>
                        <div style="font-size:24px;">👥</div>
                    </div>
                </div>

                <!-- Action Queues Grid -->
                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(320px, 1fr)); gap:20px;">
                    <!-- Pending Approvals Widget -->
                    <div class="card" style="padding:22px;">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; border-bottom:1px solid #e2e8f0; padding-bottom:10px;">
                            <h3 style="margin:0; font-size:16px; color:#0b6623; font-weight:800;">👥 Pending User Registrations</h3>
                            <button type="button" onclick="selectAdminTab('approvals')" style="background:none; border:none; color:#0b6623; font-weight:700; font-size:12.5px; cursor:pointer;">View All &rarr;</button>
                        </div>
                        <?php if (!empty($pendingUsers)): ?>
                            <div style="display:flex; flex-direction:column; gap:10px;">
                                <?php foreach (array_slice($pendingUsers, 0, 5) as $pu): ?>
                                    <div style="display:flex; justify-content:space-between; align-items:center; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:10px 12px; font-size:13px;">
                                        <div>
                                            <b><?= e(trim($pu['first_name'] . ' ' . $pu['last_name'])) ?></b>
                                            <div style="color:#64748b; font-size:11.5px;"><?= e($pu['course']) ?> - <?= e($pu['student_id']) ?></div>
                                        </div>
                                        <form method="post" action="admin.php" style="margin:0;">
                                            <input type="hidden" name="form_action" value="approve_user">
                                            <input type="hidden" name="target_user_id" value="<?= (int)$pu['id'] ?>">
                                            <button type="submit" class="btn btn-sm" style="background:#16a34a; color:#fff; border:none; padding:4px 10px; font-size:11.5px; border-radius:4px; cursor:pointer; font-weight:700;">Approve</button>
                                        </form>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p style="color:#64748b; font-size:13px; text-align:center; padding:15px; margin:0;">All user accounts are approved and verified!</p>
                        <?php endif; ?>
                    </div>

                    <!-- Recent Notifications Widget -->
                    <div class="card" style="padding:22px;">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; border-bottom:1px solid #e2e8f0; padding-bottom:10px;">
                            <h3 style="margin:0; font-size:16px; color:#0b6623; font-weight:800;">🔔 Live Notifications</h3>
                            <button type="button" onclick="selectAdminTab('notifications')" style="background:none; border:none; color:#0b6623; font-weight:700; font-size:12.5px; cursor:pointer;">View All &rarr;</button>
                        </div>
                        <?php if (!empty($notifications)): ?>
                            <div style="display:flex; flex-direction:column; gap:8px;">
                                <?php foreach (array_slice($notifications, 0, 4) as $n): ?>
                                    <div style="background:<?= empty($n['is_read']) ? '#f0fdf4' : '#f8fafc' ?>; border:1px solid <?= empty($n['is_read']) ? '#bbf7d0' : '#e2e8f0' ?>; border-radius:8px; padding:10px 12px; font-size:12.5px;">
                                        <strong style="color:#0f172a; display:block;"><?= e($n['title']) ?></strong>
                                        <span style="color:#64748b; font-size:11px;"><?= date('M d, h:i A', strtotime($n['created_at'])) ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p style="color:#64748b; font-size:13px; text-align:center; padding:15px; margin:0;">No recent notifications.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>


            <!-- ================= VIEW 2: APPOINTMENTS MANAGEMENT ================= -->
            <div class="admin-tab-panel <?= $activeTab === 'appointments' ? 'active' : '' ?>" id="view-appointments">
                <!-- Filters Toolbar -->
                <div class="card" style="padding:18px 22px; margin-bottom:20px;">
                    <form method="get" action="admin.php" style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                        <input type="hidden" name="tab" value="appointments">
                        <input type="text" name="search" placeholder="Search Student ID, Name, Document..." value="<?= e($filterSearch) ?>" style="flex:1; min-width:200px; padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px;">
                        <select name="status" style="padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px;">
                            <option value="">All Statuses</option>
                            <?php foreach (['Pending','Approved','Ready for Pickup','Completed','Cancelled'] as $st): ?>
                                <option value="<?= e($st) ?>" <?= $filterStatus===$st?'selected':'' ?>><?= e($st) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select name="program" style="padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px;">
                            <option value="">All Programs</option>
                            <?php foreach (COURSES as $c): ?>
                                <option value="<?= e($c) ?>" <?= $filterProgram===$c?'selected':'' ?>><?= e($c) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="date" name="date" value="<?= e($filterDate) ?>" style="padding:8px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:13px;">
                        <button type="submit" class="btn" style="background:#0b6623; color:#fff; font-weight:700; padding:8px 16px; border:none; border-radius:6px; cursor:pointer;">
                            Filter
                        </button>
                        <?php if ($filterStatus || $filterProgram || $filterSearch || $filterDate): ?>
                            <a href="admin.php?tab=appointments" class="btn" style="background:#e2e8f0; color:#334155; text-decoration:none; padding:8px 14px; border-radius:6px; font-size:13px;">Reset</a>
                        <?php endif; ?>
                    </form>
                </div>

                <!-- Table -->
                <div class="card" style="padding:22px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px;">
                        <h3 style="margin:0; font-size:16px; color:#0b6623; font-weight:800;">📋 Student Appointments Evaluation (<?= count($appointments) ?>)</h3>
                        <a href="api.php?action=export_csv" class="btn btn-sm" style="background:#2563eb; color:#fff; text-decoration:none; padding:6px 14px; border-radius:6px; font-size:12px; font-weight:700;">
                            📥 Export CSV
                        </a>
                    </div>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Ref #</th>
                                    <th>Student ID</th>
                                    <th>Student Name</th>
                                    <th>Program & Year</th>
                                    <th>Document(s)</th>
                                    <th>Schedule</th>
                                    <th>Status</th>
                                    <th>Officer Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($appointments as $a): ?>
                                    <tr>
                                        <td><b>#<?= (int)$a['id'] ?></b></td>
                                        <td><code><?= e($a['student_id']) ?></code></td>
                                        <td><b><?= e($a['student_name']) ?></b></td>
                                        <td><?= e($a['course']) ?> - <?= e($a['year_level']) ?></td>
                                        <td><small><b><?= e($a['documents']) ?></b></small></td>
                                        <td>
                                            <?= date('M d, Y', strtotime($a['appt_date'])) ?><br>
                                            <small style="color:#64748b;"><?= date('h:i A', strtotime($a['appt_time'])) ?></small>
                                        </td>
                                        <td>
                                            <?php 
                                                $s = strtolower($a['status']);
                                                $sc = '#2563eb';
                                                if ($s === 'approved') $sc = '#16a34a';
                                                elseif ($s === 'ready for pickup') $sc = '#7c3aed';
                                                elseif ($s === 'cancelled') $sc = '#dc2626';
                                                elseif ($s === 'completed') $sc = '#059669';
                                            ?>
                                            <span style="display:inline-block; padding:3px 8px; border-radius:4px; font-size:11px; font-weight:bold; background:#f1f5f9; color:<?= $sc ?>;">
                                                <?= e($a['status']) ?>
                                            </span>
                                            <?php if (!empty($a['remarks'])): ?>
                                                <br><small style="color:#64748b; font-style:italic;">Note: "<?= e($a['remarks']) ?>"</small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <form method="post" action="admin.php?tab=appointments" style="display:flex; flex-direction:column; gap:4px; min-width:140px;">
                                                <input type="hidden" name="form_action" value="update_status">
                                                <input type="hidden" name="appointment_id" value="<?= (int)$a['id'] ?>">
                                                <select name="new_status" style="font-size:11.5px; padding:4px; border:1px solid #cbd5e1; border-radius:4px;">
                                                    <?php foreach (['Pending','Approved','Ready for Pickup','Completed','Cancelled'] as $st): ?>
                                                        <option value="<?= e($st) ?>" <?= $a['status']===$st?'selected':'' ?>><?= e($st) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <input type="text" name="remarks" placeholder="Add pickup note..." value="<?= e($a['remarks'] ?? '') ?>" style="font-size:11px; padding:4px 6px; border:1px solid #cbd5e1; border-radius:4px;">
                                                <button type="submit" class="btn btn-sm" style="background:#0b6623; color:#fff; border:none; padding:4px 8px; font-size:11px; font-weight:700; cursor:pointer; border-radius:4px;">Update Status</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($appointments)): ?>
                                    <tr>
                                        <td colspan="8" style="text-align:center; padding:35px; color:#64748b;">No appointment records found matching your filters.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>


            <!-- ================= VIEW 3: USER APPROVALS ================= -->
            <div class="admin-tab-panel <?= $activeTab === 'approvals' ? 'active' : '' ?>" id="view-approvals">
                <div class="card" style="padding:24px;">
                    <h3 style="margin:0 0 14px 0; font-size:17px; color:#0b6623; font-weight:800;">
                        👥 Pending Account Registrations Verification (<?= $pendingUsersCount ?>)
                    </h3>
                    <p style="color:#64748b; font-size:13px; margin:0 0 20px 0;">Verify student and officer registrations before allowing portal log in:</p>

                    <?php if (!empty($pendingUsers)): ?>
                        <div class="table-wrap">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Student ID</th>
                                        <th>Full Name</th>
                                        <th>Role</th>
                                        <th>Program & Year</th>
                                        <th>Email</th>
                                        <th>Registered At</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($pendingUsers as $pu): ?>
                                        <tr>
                                            <td><code><?= e($pu['student_id']) ?></code></td>
                                            <td><b><?= e(trim($pu['first_name'] . ' ' . $pu['last_name'])) ?></b></td>
                                            <td><span style="background:#dcfce7; color:#166534; font-size:11px; padding:3px 8px; border-radius:4px; font-weight:bold;"><?= ucfirst($pu['role']) ?></span></td>
                                            <td><?= e($pu['course']) ?> - <?= e($pu['year_level']) ?></td>
                                            <td><small><?= e($pu['email']) ?></small></td>
                                            <td><small style="color:#64748b;"><?= date('M d, Y', strtotime($pu['created_at'])) ?></small></td>
                                            <td>
                                                <div style="display:flex; gap:6px;">
                                                    <form method="post" action="admin.php?tab=approvals" style="display:inline;">
                                                        <input type="hidden" name="form_action" value="approve_user">
                                                        <input type="hidden" name="target_user_id" value="<?= (int)$pu['id'] ?>">
                                                        <button type="submit" class="btn btn-sm" style="background:#16a34a; color:#fff; border:none; padding:5px 10px; font-size:11.5px; border-radius:4px; cursor:pointer; font-weight:700;">✓ Approve</button>
                                                    </form>
                                                    <form method="post" action="admin.php?tab=approvals" style="display:inline;" onsubmit="return confirm('Reject this registration?');">
                                                        <input type="hidden" name="form_action" value="reject_user">
                                                        <input type="hidden" name="target_user_id" value="<?= (int)$pu['id'] ?>">
                                                        <button type="submit" class="btn btn-sm" style="background:#dc2626; color:#fff; border:none; padding:5px 10px; font-size:11.5px; border-radius:4px; cursor:pointer; font-weight:700;">✕ Reject</button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div style="text-align:center; padding:35px 20px; color:#64748b;">
                            <div style="font-size:36px; margin-bottom:8px;">✅</div>
                            <p style="margin:0; font-size:14px;">All accounts are verified and up to date! No pending registrations waiting for review.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>


            <!-- ================= VIEW 4: EMAIL & API ALERTS ================= -->
            <div class="admin-tab-panel <?= $activeTab === 'email' ? 'active' : '' ?>" id="view-email">
                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(320px, 1fr)); gap:22px; margin-bottom:24px;">
                    <!-- Active Recipients & Instant Test Button -->
                    <div class="card" style="padding:22px;">
                        <h3 style="margin:0 0 10px 0; font-size:16px; color:#0b6623; font-weight:800; display:flex; align-items:center; gap:8px;">
                            <span>👥</span> Active Notification Recipients (<?= count($adminRecipients) ?>)
                        </h3>
                        <p style="font-size:12.5px; color:#64748b; margin:0 0 12px 0;">
                            When any student books an appointment, an email alert is automatically dispatched to:
                        </p>
                        <div style="display:flex; flex-direction:column; gap:6px; max-height:180px; overflow-y:auto; margin-bottom:18px;">
                            <?php foreach ($adminRecipients as $ar): ?>
                                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:8px 12px; font-size:12.5px; display:flex; justify-content:space-between; align-items:center;">
                                    <div>
                                        <b><?= e(trim($ar['first_name'] . ' ' . $ar['last_name'])) ?></b>
                                        <div style="color:#0b6623; font-size:11.5px;"><?= e($ar['email']) ?></div>
                                    </div>
                                    <span style="background:#ecfdf5; color:#065f46; font-size:11px; font-weight:bold; padding:2px 6px; border-radius:4px;">
                                        <?= ucfirst($ar['role']) ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <form method="post" action="admin.php?tab=email">
                            <input type="hidden" name="form_action" value="test_admin_email">
                            <button type="submit" class="btn" style="background:#0b6623; color:#fff; width:100%; padding:10px; font-weight:800; border-radius:6px; border:none; cursor:pointer; font-size:13.5px; box-shadow:0 3px 10px rgba(11,102,35,0.25);">
                                📨 Send Test Real-Time Alert to Admins Now
                            </button>
                            <small style="color:#64748b; font-size:11px; display:block; text-align:center; margin-top:5px;">Dispatches a sample notification to verify your connection.</small>
                        </form>
                    </div>

                    <!-- Connection Configuration -->
                    <div class="card" style="padding:22px;">
                        <h3 style="margin:0 0 10px 0; font-size:16px; color:#0b6623; font-weight:800; display:flex; align-items:center; gap:8px;">
                            <span>⚙️</span> Email Connection Mode & API Key
                        </h3>
                        <form method="post" action="admin.php?tab=email">
                            <input type="hidden" name="form_action" value="save_mail_settings">

                            <div style="margin-bottom:12px;">
                                <label style="font-size:12px; font-weight:bold; color:#475569; display:block; margin-bottom:3px;">Connection Method</label>
                                <select name="mail_method" style="width:100%; padding:7px 10px; border:1px solid #cbd5e1; border-radius:6px; font-size:12.5px;">
                                    <option value="auto" <?= ($mailSettings['mail_method'] ?? 'auto') === 'auto' ? 'selected' : '' ?>>Auto (API / SMTP with fallbacks)</option>
                                    <option value="smtp" <?= ($mailSettings['mail_method'] ?? '') === 'smtp' ? 'selected' : '' ?>>Gmail SMTP (with App Password)</option>
                                    <option value="api_resend" <?= ($mailSettings['mail_method'] ?? '') === 'api_resend' ? 'selected' : '' ?>>Resend REST API (Recommended)</option>
                                    <option value="api_brevo" <?= ($mailSettings['mail_method'] ?? '') === 'api_brevo' ? 'selected' : '' ?>>Brevo REST API</option>
                                </select>
                            </div>

                            <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px; margin-bottom:12px;">
                                <div>
                                    <label style="font-size:12px; font-weight:bold; color:#475569; display:block; margin-bottom:3px;">Gmail Username</label>
                                    <input type="text" name="smtp_username" value="<?= e($mailSettings['smtp_username'] ?? '') ?>" placeholder="your-email@gmail.com" style="width:100%; padding:7px 8px; border:1px solid #cbd5e1; border-radius:6px; font-size:12px; box-sizing:border-box;">
                                </div>
                                <div>
                                    <label style="font-size:12px; font-weight:bold; color:#475569; display:block; margin-bottom:3px;">16-char App Password</label>
                                    <input type="password" name="smtp_password" value="<?= e($mailSettings['smtp_password'] ?? '') ?>" placeholder="Google App Password" style="width:100%; padding:7px 8px; border:1px solid #cbd5e1; border-radius:6px; font-size:12px; box-sizing:border-box;">
                                </div>
                            </div>

                            <div style="margin-bottom:16px;">
                                <label style="font-size:12px; font-weight:bold; color:#475569; display:block; margin-bottom:3px;">API Key (If using Resend / Brevo)</label>
                                <input type="password" name="mail_api_key" value="<?= e($mailSettings['mail_api_key'] ?? '') ?>" placeholder="e.g. re_xxxx or xkeysib-xxxx" style="width:100%; padding:7px 10px; border:1px solid #cbd5e1; border-radius:6px; font-size:12px; box-sizing:border-box;">
                            </div>

                            <button type="submit" class="btn" style="background:#0f5132; color:#fff; width:100%; padding:9px; font-weight:700; border:none; border-radius:6px; cursor:pointer;">
                                💾 Save Email Settings
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Recent Logs Table -->
                <div class="card" style="padding:22px;">
                    <h3 style="margin:0 0 12px 0; font-size:15px; color:#0b6623; font-weight:800;">📋 Dispatched Email Delivery Audit Logs</h3>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Recipient</th>
                                    <th>Subject</th>
                                    <th>Status</th>
                                    <th>Transport / Error Info</th>
                                    <th>Timestamp</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($emailLogs as $el): ?>
                                    <tr>
                                        <td><b><?= e($el['recipient_email']) ?></b></td>
                                        <td><?= e($el['subject']) ?></td>
                                        <td>
                                            <span style="display:inline-block; padding:2px 6px; border-radius:4px; font-weight:bold; font-size:11px; <?= $el['status']==='sent' ? 'background:#ecfdf5;color:#065f46;' : 'background:#fef2f2;color:#991b1b;' ?>">
                                                <?= ucfirst($el['status']) ?>
                                            </span>
                                        </td>
                                        <td><small style="color:#64748b;"><?= e($el['error_info'] ?: 'Delivered') ?></small></td>
                                        <td><small style="color:#64748b;"><?= date('M d, h:i A', strtotime($el['created_at'])) ?></small></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>


            <!-- ================= VIEW 5: NOTIFICATIONS ================= -->
            <div class="admin-tab-panel <?= $activeTab === 'notifications' ? 'active' : '' ?>" id="view-notifications">
                <div class="card" style="padding:24px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; border-bottom:1px solid #e2e8f0; padding-bottom:12px;">
                        <h3 style="margin:0; font-size:17px; color:#0b6623; font-weight:800;">🔔 Live System Notifications (<?= count($notifications) ?>)</h3>
                        <form method="post" action="admin.php?tab=notifications" style="margin:0;">
                            <input type="hidden" name="form_action" value="mark_all_read">
                            <button type="submit" class="btn btn-sm" style="background:#f1f5f9; color:#334155; border:1px solid #cbd5e1; padding:5px 12px; border-radius:6px; cursor:pointer; font-weight:600;">
                                ✓ Mark All as Read
                            </button>
                        </form>
                    </div>

                    <div style="display:flex; flex-direction:column; gap:10px;">
                        <?php foreach ($notifications as $n): ?>
                            <div style="background:<?= empty($n['is_read']) ? '#f0fdf4' : '#f8fafc' ?>; border:1px solid <?= empty($n['is_read']) ? '#bbf7d0' : '#e2e8f0' ?>; border-radius:8px; padding:12px 16px; display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap;">
                                <div>
                                    <strong style="font-size:14px; color:#0f172a; display:block;"><?= e($n['title']) ?></strong>
                                    <div style="font-size:13px; color:#475569; margin:2px 0;"><?= nl2br(e($n['message'])) ?></div>
                                    <small style="color:#94a3b8;"><?= date('M d, Y h:i A', strtotime($n['created_at'])) ?></small>
                                </div>
                                <?php if (empty($n['is_read'])): ?>
                                    <form method="post" action="admin.php?tab=notifications" style="margin:0;">
                                        <input type="hidden" name="form_action" value="mark_notif_read">
                                        <input type="hidden" name="notif_id" value="<?= (int)$n['id'] ?>">
                                        <button type="submit" class="btn btn-sm" style="background:#e2e8f0; color:#334155; border:none; padding:4px 8px; font-size:11px; border-radius:4px; cursor:pointer;">✓ Read</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                        <?php if (empty($notifications)): ?>
                            <p style="text-align:center; padding:30px; color:#64748b; margin:0;">No notifications in system.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>


            <!-- ================= VIEW 6: MESSAGES & INQUIRIES ================= -->
            <div class="admin-tab-panel <?= $activeTab === 'messages' ? 'active' : '' ?>" id="view-messages">
                <div class="card" style="padding:24px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; border-bottom:1px solid #e2e8f0; padding-bottom:12px; flex-wrap:wrap; gap:8px;">
                        <div>
                            <h3 style="margin:0; font-size:17px; color:#0b6623; font-weight:800;">✉️ Inquiries Sent to soams@cvsu.edu.ph (<?= count($contactMsgs) ?>)</h3>
                            <p style="margin:2px 0 0; color:#64748b; font-size:12.5px;">Manage student questions and helpdesk requests</p>
                        </div>
                        <a href="webmail.php" class="btn btn-sm" style="background:#0b6623; color:#fff; text-decoration:none; padding:7px 14px; border-radius:6px; font-weight:700;">
                            🚀 Open Full Webmail
                        </a>
                    </div>

                    <div style="display:flex; flex-direction:column; gap:12px;">
                        <?php foreach ($contactMsgs as $cm): ?>
                            <div style="padding:14px; border-radius:8px; border:1px solid <?= empty($cm['is_read']) ? '#bbf7d0' : '#e2e8f0' ?>; background:<?= empty($cm['is_read']) ? '#f0fdf4' : '#f8fafc' ?>;">
                                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px; flex-wrap:wrap; gap:6px;">
                                    <div>
                                        <strong style="font-size:14px; color:#0f172a;"><?= e($cm['name']) ?></strong>
                                        <span style="font-size:12.5px; color:#0b6623; font-weight:600;">&lt;<?= e($cm['email']) ?>&gt;</span>
                                    </div>
                                    <div style="display:flex; gap:6px; align-items:center;">
                                        <small style="color:#64748b;"><?= date('M d, Y h:i A', strtotime($cm['created_at'])) ?></small>
                                        <form method="post" action="admin.php?tab=messages" style="margin:0;" onsubmit="return confirm('Delete this message?');">
                                            <input type="hidden" name="form_action" value="delete_msg">
                                            <input type="hidden" name="msg_id" value="<?= (int)$cm['id'] ?>">
                                            <button type="submit" style="background:#fee2e2; color:#991b1b; border:1px solid #fecaca; border-radius:4px; padding:2px 6px; font-size:11px; cursor:pointer;">🗑️</button>
                                        </form>
                                    </div>
                                </div>
                                <div style="background:#fff; border:1px solid #e2e8f0; border-radius:6px; padding:10px 12px; font-size:13.5px; color:#334155; line-height:1.5;">
                                    <?= nl2br(e($cm['message'])) ?>
                                </div>
                                <?php if (!empty($cm['reply_message'])): ?>
                                    <div style="margin-top:6px; font-size:12.5px; color:#166534; background:#f0fdf4; padding:6px 10px; border-radius:6px; border:1px solid #bbf7d0;">
                                        💬 <b>Replied by <?= e($cm['replied_by']) ?>:</b> <?= nl2br(e($cm['reply_message'])) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                        <?php if (empty($contactMsgs)): ?>
                            <p style="text-align:center; padding:30px; color:#64748b; margin:0;">No messages received yet.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>


            <!-- ================= VIEW 7: OFFICER PROFILE ================= -->
            <div class="admin-tab-panel <?= $activeTab === 'profile' ? 'active' : '' ?>" id="view-profile">
                <div class="card" style="padding:28px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #e2e8f0; padding-bottom:14px; margin-bottom:20px;">
                        <div>
                            <h2 style="margin:0; font-size:20px; color:#0b6623;">Officer Credentials & Account Details</h2>
                            <p style="margin:2px 0 0; font-size:13px; color:#64748b;">CvSU Bacoor Student Organization Officer</p>
                        </div>
                        <span style="background:#ecfdf5; color:#065f46; border:1px solid #a7f3d0; padding:4px 12px; border-radius:99px; font-size:12px; font-weight:800;">
                            Active
                        </span>
                    </div>

                    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:18px; font-size:14px;">
                        <div>
                            <span style="color:#64748b; font-size:12px; display:block;">Full Name:</span>
                            <b><?= e(trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''))) ?></b>
                        </div>
                        <div>
                            <span style="color:#64748b; font-size:12px; display:block;">Role:</span>
                            <b>Student Organization Officer</b>
                        </div>
                        <div>
                            <span style="color:#64748b; font-size:12px; display:block;">Officer Email:</span>
                            <b><?= e($user['email'] ?? '') ?></b>
                        </div>
                        <div>
                            <span style="color:#64748b; font-size:12px; display:block;">ID / Ref:</span>
                            <code><?= e($user['student_id'] ?: 'N/A') ?></code>
                        </div>
                    </div>
                </div>
            </div>

        </main>
    </div>
</div>

<script>
// Sidebar Switch Controller for Admin Portal
function selectAdminTab(tabId) {
    document.querySelectorAll('.admin-tab-panel').forEach(panel => {
        panel.classList.remove('active');
    });

    document.querySelectorAll('.sidebar-nav-item').forEach(item => {
        item.classList.remove('active');
    });

    const targetPanel = document.getElementById('view-' + tabId);
    const targetItem = document.getElementById('item-' + tabId);

    if (targetPanel && targetItem) {
        targetPanel.classList.add('active');
        targetItem.classList.add('active');
        window.history.replaceState(null, null, '?tab=' + tabId);
    }
}

// On page load
document.addEventListener('DOMContentLoaded', function() {
    const params = new URLSearchParams(window.location.search);
    const tab = params.get('tab');
    if (tab && document.getElementById('view-' + tab)) {
        selectAdminTab(tab);
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
