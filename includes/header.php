<?php
require_once __DIR__ . '/config.php';
$title = $title ?? 'SOAMS';
$user = current_user();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | SOAMS</title>
<link rel="icon" type="image/png" href="assets/cvsu-logo.png">
<link rel="stylesheet" href="assets/style.css?v=<?= time() ?>">
<link rel="stylesheet" href="assets/css/app.css?v=<?= time() ?>">
<style>
/* Exact CvSU Logo Green Navigation Bar */
.nav {
    background: linear-gradient(135deg, #0b6623 0%, #116c31 50%, #15803d 100%) !important;
    position: sticky;
    top: 0;
    z-index: 1000;
    box-shadow: 0 4px 15px rgba(11, 102, 35, 0.25) !important;
    border-bottom: 3.5px solid #fbb034 !important;
}
.nav-inner {
    max-width: 1100px;
    margin: auto;
    padding: 14px 22px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 18px;
}
.brand, .brand span {
    color: #ffffff !important;
    font-size: 1.45rem;
    font-weight: 800;
    letter-spacing: 0.5px;
    text-shadow: 0 1px 3px rgba(0,0,0,0.25);
}
.nav-links a {
    color: #ffffff !important;
    font-weight: 600;
    text-decoration: none;
    padding: 6px 12px;
    border-radius: 6px;
    transition: all 0.2s ease;
}
.nav-links a:hover {
    background: rgba(255, 255, 255, 0.15) !important;
    color: #ffd700 !important;
}
.nav-cta {
    background: #fbb034 !important;
    color: #114618 !important;
    padding: 9px 20px !important;
    border-radius: 8px !important;
    font-weight: 800 !important;
    border: none !important;
    text-decoration: none !important;
    box-shadow: 0 3px 8px rgba(0, 0, 0, 0.2) !important;
    display: inline-block;
    transition: all 0.2s ease !important;
}
.nav-cta:hover {
    background: #f59e0b !important;
    transform: translateY(-1px);
}
</style>
</head>
<body>
<?php if (empty($hideNav)): ?>
<nav class="nav"><div class="nav-inner">
<a class="brand" href="dashboard.php" style="display:inline-flex;align-items:center;gap:12px;text-decoration:none;">
    <img src="assets/cvsu-logo.png" alt="CvSU Logo" style="height:42px;width:auto;object-fit:contain;vertical-align:middle;filter:drop-shadow(0 2px 4px rgba(0,0,0,0.2));">
    <span>SOAMS</span>
</a>
<div class="nav-links">
<?php if ($user): ?>
    <span style="color:#ffffff; font-weight:700; font-size:13.5px; display:inline-flex; align-items:center; gap:8px;">
        <span><?= e(trim($user['first_name'] . ' ' . $user['last_name'])) ?></span>
        <span style="background:rgba(255,255,255,0.22); color:#fef08a; font-size:11px; padding:3px 8px; border-radius:99px; border:1px solid rgba(255,255,255,0.3);">
            <?= in_array(strtolower($user['role'] ?? ''), ['officer','admin','staff','registrar'], true) ? '🏛️ Student Org Officer' : '👨‍🎓 Student' ?>
        </span>
    </span>
    <a href="logout.php" style="background:#fbb034; color:#114618 !important; padding:6px 14px; border-radius:6px; font-weight:800; text-decoration:none; margin-left:6px; font-size:13px; box-shadow:0 2px 6px rgba(0,0,0,0.2);">
        Log Out
    </a>
<?php else: ?>
    <a href="dashboard.php?tab=login" class="nav-cta" style="font-size:13px; padding:7px 16px;">
        🔐 Log In / Sign Up
    </a>
<?php endif; ?>
</div></div></nav>
<?php endif; ?>
<main>
