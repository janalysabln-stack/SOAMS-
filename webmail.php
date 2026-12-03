<?php
require_once __DIR__ . '/includes/config.php';

// 1. Strict Authentication Check: Must be logged in
$user = current_user();
if (!$user) {
    header('Location: login.php?msg=webmail_auth_required&role=officer');
    exit;
}

$role = strtolower($user['role'] ?? '');

// 2. Strict Authorization Check: ONLY Student Organization Officers and Admins can access and see
if (!in_array($role, ['officer', 'admin', 'staff'], true)) {
    $hideNav = true;
    $title = 'Access Restricted | SOAMS Webmail';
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
                The <b>SOAMS Official Webmail</b> (<code>soams@cvsu.edu.ph</code>) is strictly confidential and restricted to authorized <b>Student Organization Officers</b>. Your current account (<b><?= e(trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''))) ?></b>) is registered as a <b>Student</b>.
            </p>
            <div style="display: flex; justify-content: center; gap: 12px; flex-wrap: wrap;">
                <a href="dashboard.php" class="btn" style="background: #0b6623; color: #fff; padding: 10px 22px; text-decoration: none; border-radius: 8px; font-weight: 600;">Go to Dashboard</a>
                <a href="logout.php" class="btn" style="background: #e2e8f0; color: #334155; padding: 10px 22px; text-decoration: none; border-radius: 8px; font-weight: 600;">Log Out</a>
            </div>
        </div>
    </section>
    <?php
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

// 3. Status Verification: Account must be active and approved
if (($user['status'] ?? 'pending') !== 'active') {
    $hideNav = true;
    $title = 'Account Pending | SOAMS Webmail';
    require_once __DIR__ . '/includes/header.php';
    ?>
    <header class="page-head" style="background: linear-gradient(135deg, #b45309, #d97706); color: #fff; padding: 40px 0;">
        <div class="wrap" style="text-align: center;">
            <div style="font-size: 45px; margin-bottom: 8px;">⏳</div>
            <h1 style="color: #fff; margin-bottom: 6px;">Officer Account Pending Verification</h1>
            <p style="color: #fef3c7; font-size: 14.5px;">Your Student Org Officer account is awaiting approval</p>
        </div>
    </header>
    <section class="wrap sec" style="max-width: 600px; margin: 0 auto 60px; text-align: center;">
        <div class="card" style="padding: 35px 25px;">
            <p style="color: #475569; font-size: 15px;">Your officer registration is currently pending review by the Student Organization.</p>
            <a href="logout.php" class="btn btn-or" style="margin-top: 15px;">Log Out</a>
        </div>
    </section>
    <?php
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

// Handle Mailbox Actions
$actionMsg = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['action'])) {
    $act = $_POST['action'];
    $targetId = (int)($_POST['id'] ?? 0);

    if ($act === 'send_reply' && $targetId) {
        $replyText = trim($_POST['reply_message'] ?? '');
        if (!empty($replyText)) {
            $officerName = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
            if (empty($officerName)) $officerName = 'SOAMS Officer';

            $stmt = $pdo->prepare("UPDATE contact_messages SET reply_message = ?, replied_by = ?, replied_at = NOW(), replied = 1, is_read = 1 WHERE id = ?");
            $stmt->execute([$replyText, $officerName, $targetId]);

            // Fetch target message details
            $tStmt = $pdo->prepare("SELECT name, email FROM contact_messages WHERE id = ?");
            $tStmt->execute([$targetId]);
            $target = $tStmt->fetch();
            $tName = $target['name'] ?? 'Student';
            $tEmail = $target['email'] ?? '';

            if (!empty($tEmail)) {
                $subject = "Reply from CvSU SOAMS: Regarding your inquiry";
                $headers = "From: soams@cvsu.edu.ph\r\nReply-To: soams@cvsu.edu.ph\r\nX-Mailer: PHP/" . phpversion();
                $body = "Hello {$tName},\n\nThank you for reaching out to SOAMS (Cavite State University - Bacoor Campus).\n\n"
                      . "Officer {$officerName} replied to your inquiry:\n"
                      . "\"{$replyText}\"\n\n"
                      . "You may also log in to your SOAMS account at any time to view this reply and check your appointment milestones.\n\n"
                      . "Best regards,\nStudent Organization & Appointment Management System (SOAMS)\nCavite State University - Bacoor Campus\nsoams@cvsu.edu.ph";
                @mail($tEmail, $subject, $body, $headers);
            }

            $actionMsg = "Reply successfully saved and sent to {$tName} ({$tEmail})!";
        } else {
            $actionMsg = "Please enter a message before sending.";
        }
    } elseif ($act === 'mark_read' && $targetId) {
        $pdo->prepare("UPDATE contact_messages SET is_read = 1 WHERE id = ?")->execute([$targetId]);
        $actionMsg = "Message #{$targetId} marked as read.";
    } elseif ($act === 'mark_unread' && $targetId) {
        $pdo->prepare("UPDATE contact_messages SET is_read = 0 WHERE id = ?")->execute([$targetId]);
        $actionMsg = "Message #{$targetId} marked as unread.";
    } elseif ($act === 'mark_replied' && $targetId) {
        $pdo->prepare("UPDATE contact_messages SET replied = 1, is_read = 1 WHERE id = ?")->execute([$targetId]);
        $actionMsg = "Message #{$targetId} marked as replied.";
    } elseif ($act === 'delete' && $targetId) {
        $pdo->prepare("DELETE FROM contact_messages WHERE id = ?")->execute([$targetId]);
        $actionMsg = "Message #{$targetId} deleted successfully.";
    } elseif ($act === 'mark_notif_read' && $targetId) {
        $pdo->prepare("UPDATE admin_notifications SET is_read = 1 WHERE id = ?")->execute([$targetId]);
        $actionMsg = "Notification #{$targetId} marked as read.";
    } elseif ($act === 'mark_all_read') {
        $pdo->exec("UPDATE contact_messages SET is_read = 1");
        $pdo->exec("UPDATE admin_notifications SET is_read = 1");
        $actionMsg = "All inquiries and alerts marked as read.";
    }
}

// Fetch Messages and Notifications
$messages = $pdo->query("SELECT * FROM contact_messages ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
$notifs = $pdo->query("SELECT * FROM admin_notifications ORDER BY id DESC LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);

$unreadMsgCount = 0;
$unreadNotifCount = 0;
foreach ($messages as $m) {
    if (empty($m['is_read'])) $unreadMsgCount++;
}
foreach ($notifs as $n) {
    if (empty($n['is_read'])) $unreadNotifCount++;
}

$activeTab = $_GET['tab'] ?? 'inbox';
$validTabs = ['inbox', 'notifs', 'profile'];
if (!in_array($activeTab, $validTabs, true)) {
    $activeTab = 'inbox';
}

$hideNav = true;
$title = 'Webmail';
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
.webmail-shell {
    display: flex;
    min-height: 100vh;
}

/* ================= EXACT SIDEBAR MATCHING USER SCREENSHOT ================= */
.webmail-sidebar {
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
.webmail-main-area {
    flex: 1;
    min-width: 0;
    display: flex;
    flex-direction: column;
    background: #f8fafc;
}

/* UPPER SIDE BRANDING HEADER */
.webmail-topbar-banner {
    background: linear-gradient(135deg, #0b6623 0%, #116c31 55%, #15803d 100%);
    color: #ffffff;
    padding: 24px 32px;
    border-bottom: 4px solid #fbb034;
    box-shadow: 0 4px 20px rgba(11, 102, 35, 0.15);
}
.webmail-topbar-flex {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    flex-wrap: wrap;
}
.webmail-topbar-left {
    display: flex;
    align-items: center;
    gap: 16px;
}
.webmail-topbar-logo {
    height: 60px;
    width: auto;
    object-fit: contain;
    filter: drop-shadow(0 3px 6px rgba(0,0,0,0.3));
    background: #ffffff;
    border-radius: 50%;
    padding: 2px;
    border: 2px solid #fbb034;
}
.webmail-topbar-univ {
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 1.2px;
    text-transform: uppercase;
    color: #fde047;
    margin-bottom: 2px;
}
.webmail-topbar-title {
    font-size: 24px;
    font-weight: 900;
    color: #ffffff;
    margin: 0;
    letter-spacing: -0.2px;
}
.webmail-topbar-sub {
    font-size: 13px;
    color: #dcfce7;
    margin: 3px 0 0 0;
}

.webmail-topbar-right {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}
.webmail-user-pill {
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
.webmail-status-dot {
    width: 8px;
    height: 8px;
    background: #4ade80;
    border-radius: 50%;
    box-shadow: 0 0 0 2px rgba(74, 222, 128, 0.3);
}

/* Inner Body Views */
.webmail-view-body {
    padding: 30px 32px;
    max-width: 1200px;
    width: 100%;
    box-sizing: border-box;
    margin: 0 auto;
}
.webmail-tab-panel {
    display: none;
    animation: fadeInView 0.2s ease-in-out;
}
.webmail-tab-panel.active {
    display: block;
}
@keyframes fadeInView {
    from { opacity: 0; transform: translateY(4px); }
    to { opacity: 1; transform: translateY(0); }
}

/* Stat Cards */
.webmail-stat-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 16px;
    margin-bottom: 24px;
}
.webmail-kpi-card {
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
.webmail-kpi-card:hover {
    transform: translateY(-2px);
}
.webmail-kpi-val {
    font-size: 26px;
    font-weight: 900;
    color: #0f172a;
    line-height: 1.1;
    margin: 4px 0 0;
}
.webmail-kpi-lbl {
    font-size: 12px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

/* Message Item Cards */
.mail-card {
    background: #ffffff;
    border-radius: 12px;
    border: 1px solid #e2e8f0;
    padding: 18px 22px;
    margin-bottom: 14px;
    transition: all 0.2s ease;
    box-shadow: 0 2px 6px rgba(0,0,0,0.03);
}
.mail-card.unread {
    background: #f0fdf4;
    border-left: 5px solid #0b6623;
}
.mail-card:hover {
    box-shadow: 0 4px 15px rgba(0,0,0,0.07);
}
.mail-card-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 8px;
}
.mail-sender {
    font-weight: 800;
    font-size: 15px;
    color: #0f172a;
    display: flex;
    align-items: center;
    gap: 8px;
}
.mail-email {
    font-size: 13px;
    color: #0b6623;
    font-weight: 600;
}
.mail-time {
    font-size: 12px;
    color: #94a3b8;
    font-weight: 500;
}
.mail-body {
    font-size: 14.5px;
    color: #334155;
    line-height: 1.5;
    background: #f8fafc;
    padding: 12px 16px;
    border-radius: 8px;
    border: 1px solid #e2e8f0;
    margin: 10px 0;
    word-break: break-word;
}
.mail-actions {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    align-items: center;
    margin-top: 10px;
}
.btn-mail-action {
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    border: none;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    transition: all 0.15s;
}

@media (max-width: 860px) {
    .webmail-shell {
        flex-direction: column;
    }
    .webmail-sidebar {
        width: 100%;
        height: auto;
        position: relative;
    }
    .webmail-view-body {
        padding: 20px 16px;
    }
}
</style>

<div class="webmail-shell">

    <!-- ================= LEFT SIDEBAR (EXACT MATCH TO USER SCREENSHOT) ================= -->
    <aside class="webmail-sidebar">
        <!-- Sidebar Brand / Logo Top -->
        <a href="webmail.php" class="sidebar-brand-box">
            <div class="sidebar-logo-sq">
                <img src="assets/cvsu-logo.png" alt="CvSU Logo">
            </div>
            <div class="sidebar-brand-text">
                <span class="sidebar-brand-title">SOAMS Webmail</span>
                <span class="sidebar-brand-sub">CvSU Bacoor Campus</span>
            </div>
        </a>

        <!-- MENU SECTION -->
        <div class="nav-section-title">WEBMAIL MENU</div>
        <ul class="sidebar-nav-list">
            <li class="sidebar-nav-item <?= $activeTab === 'inbox' ? 'active' : '' ?>" id="item-inbox">
                <button type="button" onclick="selectWebmailTab('inbox')">
                    <svg viewBox="0 0 24 24"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
                    <span>soams@cvsu.edu.ph</span>
                    <?php if ($unreadMsgCount > 0): ?>
                        <span class="nav-badge-pill" style="background:#16a34a;"><?= $unreadMsgCount ?></span>
                    <?php endif; ?>
                </button>
            </li>
            <li class="sidebar-nav-item <?= $activeTab === 'notifs' ? 'active' : '' ?>" id="item-notifs">
                <button type="button" onclick="selectWebmailTab('notifs')">
                    <svg viewBox="0 0 24 24"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg>
                    <span>System Alerts</span>
                    <?php if ($unreadNotifCount > 0): ?>
                        <span class="nav-badge-pill" style="background:#2563eb;"><?= $unreadNotifCount ?></span>
                    <?php endif; ?>
                </button>
            </li>
        </ul>

        <!-- PORTALS SECTION -->
        <div class="nav-section-title">PORTALS</div>
        <ul class="sidebar-nav-list">
            <li class="sidebar-nav-item">
                <a href="admin.php">
                    <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                    <span>Admin Portal</span>
                </a>
            </li>
            <li class="sidebar-nav-item">
                <a href="dashboard.php">
                    <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg>
                    <span>Main Dashboard</span>
                </a>
            </li>
        </ul>

        <!-- TOOLS SECTION -->
        <div class="nav-section-title">TOOLS</div>
        <ul class="sidebar-nav-list">
            <li class="sidebar-nav-item">
                <form method="post" action="webmail.php" style="margin:0; width:100%;">
                    <input type="hidden" name="action" value="mark_all_read">
                    <button type="submit" style="width:100%; display:flex; align-items:center; gap:14px; padding:10px 14px; border-radius:10px; font-size:14px; font-weight:600; color:#475569; background:transparent; border:none; cursor:pointer;">
                        <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"></polyline></svg>
                        <span>Mark All Read</span>
                    </button>
                </form>
            </li>
        </ul>

        <!-- ACCOUNT SECTION -->
        <div class="nav-section-title">ACCOUNT</div>
        <ul class="sidebar-nav-list">
            <li class="sidebar-nav-item <?= $activeTab === 'profile' ? 'active' : '' ?>" id="item-profile">
                <button type="button" onclick="selectWebmailTab('profile')">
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
    <div class="webmail-main-area">

        <!-- ================= UPPER SIDE: CVSU BRANDING BANNER ================= -->
        <header class="webmail-topbar-banner">
            <div class="webmail-topbar-flex">
                <div class="webmail-topbar-left">
                    <img src="assets/cvsu-logo.png" alt="CvSU Seal" class="webmail-topbar-logo">
                    <div>
                        <div class="webmail-topbar-univ">Cavite State University &bull; Bacoor Campus</div>
                        <h1 class="webmail-topbar-title">SOAMS Webmail Portal</h1>
                        <p class="webmail-topbar-sub">Official Student Organization Communications & Inbox</p>
                    </div>
                </div>

                <div class="webmail-topbar-right">
                    <div class="webmail-user-pill">
                        <span class="webmail-status-dot"></span>
                        <span><?= e(trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''))) ?></span>
                        <span style="background:rgba(255,255,255,0.2); font-size:11px; padding:2px 8px; border-radius:99px;">
                            🏛️ Officer
                        </span>
                    </div>
                </div>
            </div>
        </header>

        <!-- MAIN BODY PANELS -->
        <main class="webmail-view-body">

            <!-- Alert Notice -->
            <?php if ($actionMsg): ?>
                <div class="card" style="margin-bottom: 20px; padding: 12px 18px; border-radius: 8px; font-weight: 600; font-size: 13.5px; background:#f0fdf4; color:#166534; border:1px solid #bbf7d0;">
                    ✓ <?= e($actionMsg) ?>
                </div>
            <?php endif; ?>

            <!-- Stat Grid -->
            <div class="webmail-stat-grid">
                <div class="webmail-kpi-card" style="border-left:4px solid #0b6623;" onclick="selectWebmailTab('inbox')">
                    <div>
                        <div class="webmail-kpi-lbl">Total Inquiries</div>
                        <div class="webmail-kpi-val"><?= count($messages) ?></div>
                    </div>
                    <div style="font-size:24px;">✉️</div>
                </div>
                <div class="webmail-kpi-card" style="border-left:4px solid #dc2626;" onclick="selectWebmailTab('inbox')">
                    <div>
                        <div class="webmail-kpi-lbl">Unread Inquiries</div>
                        <div class="webmail-kpi-val" style="color:<?= $unreadMsgCount > 0 ? '#dc2626' : '#1e293b' ?>;"><?= $unreadMsgCount ?></div>
                    </div>
                    <div style="font-size:24px;">📥</div>
                </div>
                <div class="webmail-kpi-card" style="border-left:4px solid #2563eb;" onclick="selectWebmailTab('notifs')">
                    <div>
                        <div class="webmail-kpi-lbl">System Alerts</div>
                        <div class="webmail-kpi-val" style="color:#2563eb;"><?= $unreadNotifCount ?></div>
                    </div>
                    <div style="font-size:24px;">🔔</div>
                </div>
                <div class="webmail-kpi-card" style="border-left:4px solid #f59e0b;" onclick="window.location.href='admin.php'">
                    <div>
                        <div class="webmail-kpi-lbl">Status</div>
                        <div class="webmail-kpi-val" style="font-size:17px; color:#92400e; padding-top:6px;">Student Org</div>
                    </div>
                    <div style="font-size:24px;">🏛️</div>
                </div>
            </div>

            <!-- ================= VIEW 1: INBOX ================= -->
            <div class="webmail-tab-panel <?= $activeTab === 'inbox' ? 'active' : '' ?>" id="view-inbox">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
                    <h3 style="margin:0; font-size:17px; color:#0b6623; font-weight:800;">
                        📥 Inquiries Received &bull; <code>soams@cvsu.edu.ph</code> (<?= count($messages) ?>)
                    </h3>
                    <form method="post" action="webmail.php?tab=inbox" style="margin:0;">
                        <input type="hidden" name="action" value="mark_all_read">
                        <button type="submit" class="btn btn-sm" style="background:#f1f5f9; color:#334155; border:1px solid #cbd5e1; padding:6px 14px; border-radius:6px; font-weight:700; cursor:pointer;">
                            ✓ Mark All as Read
                        </button>
                    </form>
                </div>

                <?php if (empty($messages)): ?>
                    <div style="background:#ffffff; border-radius:12px; padding:45px 20px; text-align:center; border:1px solid #e2e8f0; color:#64748b;">
                        <div style="font-size:45px; margin-bottom:10px;">📭</div>
                        <h3 style="color:#1e293b; margin:0 0 6px 0;">No Messages Yet</h3>
                        <p style="margin:0; font-size:14px;">Inquiries submitted through the Contact Us page will appear here.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($messages as $msg): ?>
                        <div class="mail-card <?= empty($msg['is_read']) ? 'unread' : '' ?>">
                            <div class="mail-card-header">
                                <div>
                                    <div class="mail-sender">
                                        <?php if (empty($msg['is_read'])): ?>
                                            <span style="display:inline-block; width:9px; height:9px; background:#0b6623; border-radius:50%;" title="New unread message"></span>
                                        <?php endif; ?>
                                        <span><?= e($msg['name']) ?></span>
                                        <?php if (!empty($msg['replied'])): ?>
                                            <span style="background:#ecfdf5; color:#065f46; border:1px solid #a7f3d0; padding:2px 7px; border-radius:6px; font-size:11px; font-weight:700;">✓ Replied</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="mail-email">
                                        📧 <?= e($msg['email']) ?>
                                    </div>
                                </div>
                                <div class="mail-time">
                                    🕒 <?= date('M d, Y h:i A', strtotime($msg['created_at'])) ?>
                                </div>
                            </div>

                            <div class="mail-body">
                                <?= nl2br(e($msg['message'])) ?>
                            </div>

                            <?php if (!empty($msg['reply_message'])): ?>
                                <div style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:8px; padding:12px 16px; margin:12px 0;">
                                    <div style="font-weight:700; color:#166534; font-size:13px; display:flex; justify-content:space-between; align-items:center; margin-bottom:4px; flex-wrap:wrap; gap:8px;">
                                        <span>💬 Officer Reply by <b><?= e($msg['replied_by'] ?: 'SOAMS Officer') ?></b>:</span>
                                        <span style="font-size:11.5px; color:#15803d; font-weight:normal;">🕒 <?= date('M d, Y h:i A', strtotime($msg['replied_at'])) ?></span>
                                    </div>
                                    <div style="font-size:13.5px; color:#1e293b; line-height:1.5;">
                                        <?= nl2br(e($msg['reply_message'])) ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <div class="mail-actions">
                                <button type="button" class="btn-mail-action" style="background:#0b6623; color:#ffffff; font-weight:700;" onclick="toggleReplyBox(<?= (int)$msg['id'] ?>)">
                                    💬 <?= !empty($msg['reply_message']) ? 'Edit / Send Another Reply' : 'Reply in Webmail' ?>
                                </button>

                                <a href="mailto:<?= urlencode($msg['email']) ?>?subject=<?= urlencode('Re: CvSU SOAMS Inquiry - ' . $msg['name']) ?>&body=<?= urlencode("Hello " . $msg['name'] . ",\n\nThank you for contacting SOAMS (Cavite State University - Bacoor Campus).\nRegarding your inquiry: \"" . $msg['message'] . "\"\n\n[Write your response here]\n\nBest regards,\nStudent Organization & Appointment Management System (SOAMS)\nCavite State University - Bacoor Campus\nsoams@cvsu.edu.ph") ?>" 
                                   class="btn-mail-action" style="background:#f1f5f9; color:#475569; border:1px solid #cbd5e1;" onclick="markReplied(<?= (int)$msg['id'] ?>)">
                                    📧 Open in Gmail App
                                </a>

                                <?php if (empty($msg['is_read'])): ?>
                                    <form method="post" action="webmail.php?tab=inbox" style="display:inline;">
                                        <input type="hidden" name="action" value="mark_read">
                                        <input type="hidden" name="id" value="<?= (int)$msg['id'] ?>">
                                        <button type="submit" class="btn-mail-action" style="background:#f1f5f9; color:#334155; border:1px solid #cbd5e1;">
                                            ✓ Mark Read
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <form method="post" action="webmail.php?tab=inbox" style="display:inline;">
                                        <input type="hidden" name="action" value="mark_unread">
                                        <input type="hidden" name="id" value="<?= (int)$msg['id'] ?>">
                                        <button type="submit" class="btn-mail-action" style="background:#f8fafc; color:#64748b; border:1px solid #e2e8f0;">
                                            Mark Unread
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <form method="post" action="webmail.php?tab=inbox" style="display:inline;" onsubmit="return confirm('Delete this inquiry?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$msg['id'] ?>">
                                    <button type="submit" class="btn-mail-action" style="background:#fff1f2; color:#be123c; border:1px solid #fecdd3;">
                                        🗑️ Delete
                                    </button>
                                </form>
                            </div>

                            <!-- In-Browser Reply Box (Collapsible) -->
                            <div id="reply-box-<?= (int)$msg['id'] ?>" style="display:none; background:#f8fafc; border:1.5px solid #cbd5e1; border-radius:10px; padding:16px; margin-top:14px; box-shadow:0 3px 10px rgba(0,0,0,0.03);">
                                <form method="post" action="webmail.php?tab=inbox">
                                    <input type="hidden" name="action" value="send_reply">
                                    <input type="hidden" name="id" value="<?= (int)$msg['id'] ?>">

                                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px; flex-wrap:wrap; gap:6px;">
                                        <label style="font-weight:700; font-size:13.5px; color:#0f172a;">
                                            Official Reply to <b><?= e($msg['name']) ?></b> (&lt;<?= e($msg['email']) ?>&gt;):
                                        </label>
                                        <span style="font-size:12px; color:#0b6623; font-weight:bold;">Sender: soams@cvsu.edu.ph</span>
                                    </div>

                                    <!-- Fast Response Templates -->
                                    <div style="display:flex; gap:6px; flex-wrap:wrap; margin-bottom:10px;">
                                        <span style="font-size:11px; font-weight:700; color:#64748b; line-height:24px;">Templates:</span>
                                        <button type="button" onclick="setReplyTemplate(<?= (int)$msg['id'] ?>, 'Hi <?= e(addslashes($msg['name'])) ?>, thank you for reaching out to SOAMS. Your appointment request has been reviewed. Please proceed to the Student Organization office on your scheduled date.')" style="font-size:11px; padding:3px 8px; border-radius:4px; border:1px solid #cbd5e1; background:#fff; cursor:pointer;">
                                            Schedule Confirmed
                                        </button>
                                        <button type="button" onclick="setReplyTemplate(<?= (int)$msg['id'] ?>, 'Hi <?= e(addslashes($msg['name'])) ?>, please remember to bring 1 valid Student ID and your Registration Form upon claiming your requested documents at the campus.')" style="font-size:11px; padding:3px 8px; border-radius:4px; border:1px solid #cbd5e1; background:#fff; cursor:pointer;">
                                            Requirements Reminder
                                        </button>
                                        <button type="button" onclick="setReplyTemplate(<?= (int)$msg['id'] ?>, 'Hi <?= e(addslashes($msg['name'])) ?>, we have received your inquiry and our Student Organization officers are currently verifying your records. We will assist you shortly.')" style="font-size:11px; padding:3px 8px; border-radius:4px; border:1px solid #cbd5e1; background:#fff; cursor:pointer;">
                                            Inquiry Under Review
                                        </button>
                                    </div>

                                    <textarea id="reply-textarea-<?= (int)$msg['id'] ?>" name="reply_message" rows="4" required style="width:100%; padding:10px 12px; border:1px solid #cbd5e1; border-radius:8px; font-size:13.5px; line-height:1.4; resize:vertical; font-family:inherit; box-sizing:border-box;" placeholder="Type your official SOAMS reply message here..."><?= e($msg['reply_message'] ?? '') ?></textarea>

                                    <div style="display:flex; justify-content:space-between; align-items:center; margin-top:10px; flex-wrap:wrap; gap:8px;">
                                        <div style="font-size:12px; color:#64748b;">
                                            Officer: <b><?= e(trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''))) ?></b> (<?= ucfirst($user['role'] ?? 'Officer') ?>)
                                        </div>
                                        <div style="display:flex; gap:8px;">
                                            <button type="button" class="btn btn-sm" style="background:#e2e8f0; color:#334155; padding:7px 14px; border-radius:6px; border:none; cursor:pointer; font-weight:600;" onclick="toggleReplyBox(<?= (int)$msg['id'] ?>)">
                                                Cancel
                                            </button>
                                            <button type="submit" class="btn btn-sm" style="background:#0b6623; color:#ffffff; padding:7px 18px; border-radius:6px; border:none; cursor:pointer; font-weight:800; display:inline-flex; align-items:center; gap:6px;">
                                                📨 Send Official Reply
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- ================= VIEW 2: SYSTEM ALERTS ================= -->
            <div class="webmail-tab-panel <?= $activeTab === 'notifs' ? 'active' : '' ?>" id="view-notifs">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
                    <h3 style="margin:0; font-size:17px; color:#0b6623; font-weight:800;">
                        🔔 Automated System Notifications & Alerts (<?= count($notifs) ?>)
                    </h3>
                    <a href="admin.php?tab=notifications" class="btn btn-sm" style="background:#0b6623; color:#fff; text-decoration:none; padding:6px 14px; border-radius:6px; font-weight:700;">
                        Open Admin Notifications &rarr;
                    </a>
                </div>

                <?php if (empty($notifs)): ?>
                    <div style="background:#ffffff; border-radius:12px; padding:45px 20px; text-align:center; border:1px solid #e2e8f0; color:#64748b;">
                        <div style="font-size:45px; margin-bottom:10px;">🔔</div>
                        <h3 style="color:#1e293b; margin:0 0 6px 0;">No Notifications Yet</h3>
                        <p style="margin:0; font-size:14px;">Appointment requests and account registrations will trigger alerts here.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($notifs as $n): ?>
                        <div class="mail-card <?= empty($n['is_read']) ? 'unread' : '' ?>" style="<?= empty($n['is_read']) ? 'border-left-color:#2563eb; background:#eff6ff;' : '' ?>">
                            <div class="mail-card-header">
                                <div>
                                    <div class="mail-sender" style="color:<?= empty($n['is_read']) ? '#1e40af' : '#334155' ?>;">
                                        <?= e($n['title']) ?>
                                    </div>
                                </div>
                                <div class="mail-time">
                                    🕒 <?= date('M d, Y h:i A', strtotime($n['created_at'])) ?>
                                </div>
                            </div>

                            <div class="mail-body" style="background:#ffffff;">
                                <?= nl2br(e($n['message'])) ?>
                            </div>

                            <div class="mail-actions">
                                <?php if (empty($n['is_read'])): ?>
                                    <form method="post" action="webmail.php?tab=notifs" style="display:inline;">
                                        <input type="hidden" name="action" value="mark_notif_read">
                                        <input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
                                        <button type="submit" class="btn-mail-action" style="background:#2563eb; color:#ffffff;">
                                            ✓ Mark Read
                                        </button>
                                    </form>
                                <?php endif; ?>
                                <a href="admin.php?tab=appointments" class="btn-mail-action" style="background:#f1f5f9; color:#334155; border:1px solid #cbd5e1;">
                                    View in Admin Management &rarr;
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- ================= VIEW 3: OFFICER PROFILE ================= -->
            <div class="webmail-tab-panel <?= $activeTab === 'profile' ? 'active' : '' ?>" id="view-profile">
                <div class="card" style="padding:28px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #e2e8f0; padding-bottom:14px; margin-bottom:20px;">
                        <div>
                            <h2 style="margin:0; font-size:20px; color:#0b6623;">Officer Account Credentials</h2>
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
function selectWebmailTab(tabId) {
    document.querySelectorAll('.webmail-tab-panel').forEach(panel => {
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

function markReplied(id) {
    const formData = new FormData();
    formData.append('action', 'mark_replied');
    formData.append('id', id);
    fetch('webmail.php', { method: 'POST', body: formData });
}

function toggleReplyBox(id) {
    const box = document.getElementById('reply-box-' + id);
    if (!box) return;
    if (box.style.display === 'none' || box.style.display === '') {
        box.style.display = 'block';
        const ta = document.getElementById('reply-textarea-' + id);
        if (ta) ta.focus();
    } else {
        box.style.display = 'none';
    }
}

function setReplyTemplate(id, text) {
    const ta = document.getElementById('reply-textarea-' + id);
    if (ta) {
        ta.value = text;
        ta.focus();
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const params = new URLSearchParams(window.location.search);
    const tab = params.get('tab');
    if (tab && document.getElementById('view-' + tab)) {
        selectWebmailTab(tab);
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
