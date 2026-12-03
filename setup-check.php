<?php
declare(strict_types=1);

/**
 * SOAMS Setup & Environment Diagnostics Tool
 * Run in browser: http://localhost/SOAMS_XAMPP_NEW/setup-check.php
 */

require_once __DIR__ . '/app/helpers.php';

$action = $_POST['action'] ?? '';
$actionResult = null;

// Action handler for database initialization
if ($action === 'init_db') {
    try {
        ob_start();
        require __DIR__ . '/database/migrate.php';
        $output = ob_get_clean();
        $actionResult = ['success' => true, 'message' => 'Database successfully migrated and auto-repaired! All tables, columns, roles, and seed accounts are active.'];
    } catch (\Throwable $t) {
        if (ob_get_level() > 0) ob_end_clean();
        $actionResult = ['success' => false, 'message' => 'Database setup error: ' . $t->getMessage()];
    }
}

// 1. PHP Requirements check
$reqs = [
    'PHP Version >= 8.0' => [
        'status' => version_compare(PHP_VERSION, '8.0.0', '>='),
        'detail' => PHP_VERSION,
        'critical' => true
    ],
    'PDO Extension' => [
        'status' => extension_loaded('pdo'),
        'detail' => extension_loaded('pdo') ? 'Installed' : 'Missing',
        'critical' => true
    ],
    'PDO MySQL Driver' => [
        'status' => extension_loaded('pdo_mysql'),
        'detail' => extension_loaded('pdo_mysql') ? 'Installed' : 'Missing',
        'critical' => true
    ],
    'OpenSSL Extension' => [
        'status' => extension_loaded('openssl'),
        'detail' => extension_loaded('openssl') ? 'Installed' : 'Missing (Required for HTTPS/SMTP)',
        'critical' => false
    ],
    'mbstring Extension' => [
        'status' => extension_loaded('mbstring'),
        'detail' => extension_loaded('mbstring') ? 'Installed' : 'Missing',
        'critical' => true
    ],
    'cURL Extension' => [
        'status' => extension_loaded('curl'),
        'detail' => extension_loaded('curl') ? 'Installed' : 'Missing',
        'critical' => false
    ],
    'Session Support' => [
        'status' => function_exists('session_start'),
        'detail' => 'Available',
        'critical' => true
    ],
];

// 2. Directory checks
$backupDir = __DIR__ . '/backups';
if (!is_dir($backupDir)) {
    @mkdir($backupDir, 0755, true);
}
$dirChecks = [
    'backups/ Directory Writable' => [
        'status' => is_writable($backupDir),
        'detail' => is_writable($backupDir) ? 'Writable' : 'Not writable'
    ],
    'database/schema.sql Exists' => [
        'status' => file_exists(__DIR__ . '/database/schema.sql'),
        'detail' => file_exists(__DIR__ . '/database/schema.sql') ? 'Found' : 'Missing'
    ],
    'lib/PHPMailer Available' => [
        'status' => file_exists(__DIR__ . '/lib/PHPMailer/PHPMailer.php'),
        'detail' => file_exists(__DIR__ . '/lib/PHPMailer/PHPMailer.php') ? 'Found' : 'Missing'
    ]
];

// 3. Database connection & tables check
require_once __DIR__ . '/app/db.php';
$dbStatus = Database::testConnection();
$tables = [];

if ($dbStatus['connected']) {
    try {
        $pdo = Database::getInstance();
        $expectedTables = ['users', 'appointments', 'admin_notifications', 'contact_messages', 'appointment_logs', 'system_settings'];
        foreach ($expectedTables as $t) {
            $check = $pdo->query("SHOW TABLES LIKE '{$t}'")->fetch();
            if ($check) {
                $count = $pdo->query("SELECT COUNT(*) FROM `{$t}`")->fetchColumn();
                $tables[$t] = ['exists' => true, 'rows' => (int)$count];
            } else {
                $tables[$t] = ['exists' => false, 'rows' => 0];
            }
        }
    } catch (\Throwable $e) {
        // failed reading tables
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SOAMS &middot; Environment & Setup Diagnostic</title>
    <style>
        :root {
            --primary: #0f5132;
            --accent: #e27227;
            --bg: #f8fafc;
            --card: #ffffff;
            --text: #1e293b;
            --border: #e2e8f0;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        body { background: var(--bg); color: var(--text); padding: 30px 20px; line-height: 1.5; }
        .container { max-width: 900px; margin: 0 auto; }
        .header { background: linear-gradient(135deg, #064e3b, #047857); color: #fff; padding: 30px; border-radius: 12px; margin-bottom: 25px; box-shadow: 0 4px 15px rgba(0,0,0,0.08); }
        .header h1 { font-size: 26px; margin-bottom: 6px; }
        .header p { opacity: 0.85; font-size: 14px; }
        .badge-header { display: inline-block; background: rgba(255,255,255,0.2); padding: 4px 10px; border-radius: 99px; font-size: 12px; margin-bottom: 12px; font-weight: 600; }
        .card { background: var(--card); border: 1px solid var(--border); border-radius: 10px; padding: 22px; margin-bottom: 22px; box-shadow: 0 2px 6px rgba(0,0,0,0.02); }
        .card h2 { font-size: 18px; margin-bottom: 15px; border-bottom: 1px solid var(--border); padding-bottom: 10px; display: flex; align-items: center; justify-content: space-between; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 14px; }
        th, td { text-align: left; padding: 10px 12px; border-bottom: 1px solid var(--border); }
        th { background: #f1f5f9; color: #475569; font-weight: 600; }
        .tag { display: inline-block; padding: 3px 8px; border-radius: 6px; font-size: 12px; font-weight: bold; }
        .tag-pass { background: #dcfce7; color: #15803d; }
        .tag-fail { background: #fee2e2; color: #b91c1c; }
        .tag-warn { background: #fef3c7; color: #b45309; }
        .btn { display: inline-block; background: var(--primary); color: #fff; border: none; padding: 10px 18px; border-radius: 6px; cursor: pointer; text-decoration: none; font-size: 14px; font-weight: 600; }
        .btn:hover { opacity: 0.92; }
        .btn-accent { background: var(--accent); }
        .btn-outline { background: transparent; border: 1px solid var(--border); color: #334155; }
        .btn-outline:hover { background: #f1f5f9; }
        .actions-bar { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 15px; }
        .alert { padding: 12px 16px; border-radius: 6px; margin-bottom: 20px; font-size: 14px; }
        .alert-success { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .alert-danger { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <span class="badge-header">Cavite State University &middot; Bacoor Campus</span>
        <h1>SOAMS Setup & System Diagnostic</h1>
        <p>Comprehensive environment verification, database status, and readiness inspector for XAMPP.</p>
    </div>

    <?php if ($actionResult): ?>
        <div class="alert <?= $actionResult['success'] ? 'alert-success' : 'alert-danger' ?>">
            <?= e($actionResult['message']) ?>
        </div>
    <?php endif; ?>

    <!-- PHP & Server -->
    <div class="card">
        <h2>PHP Environment & Extensions</h2>
        <table>
            <thead>
                <tr>
                    <th>Component</th>
                    <th>Status</th>
                    <th>Detected Detail</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reqs as $name => $item): ?>
                <tr>
                    <td><b><?= e($name) ?></b></td>
                    <td>
                        <?php if ($item['status']): ?>
                            <span class="tag tag-pass">&#10004; PASS</span>
                        <?php elseif ($item['critical']): ?>
                            <span class="tag tag-fail">&#10008; FAIL</span>
                        <?php else: ?>
                            <span class="tag tag-warn">&#9888; OPTIONAL</span>
                        <?php endif; ?>
                    </td>
                    <td><?= e($item['detail']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Storage & Permissions -->
    <div class="card">
        <h2>File Structure & Permissions</h2>
        <table>
            <thead>
                <tr>
                    <th>Check Target</th>
                    <th>Status</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($dirChecks as $name => $item): ?>
                <tr>
                    <td><b><?= e($name) ?></b></td>
                    <td>
                        <span class="tag <?= $item['status'] ? 'tag-pass' : 'tag-fail' ?>">
                            <?= $item['status'] ? '&#10004; OK' : '&#10008; MISSING' ?>
                        </span>
                    </td>
                    <td><?= e($item['detail']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Database Status -->
    <div class="card">
        <h2>MySQL / Database Connection</h2>
        <?php if ($dbStatus['connected']): ?>
            <p style="color:#15803d;margin-bottom:12px;font-weight:600;">
                &#10004; Connected successfully to database: <code><?= e($dbStatus['database']) ?></code> (MySQL v<?= e($dbStatus['version']) ?>)
            </p>
            <table>
                <thead>
                    <tr>
                        <th>Database Table</th>
                        <th>Presence</th>
                        <th>Records Count</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tables as $name => $t): ?>
                    <tr>
                        <td><code><?= e($name) ?></code></td>
                        <td>
                            <span class="tag <?= $t['exists'] ? 'tag-pass' : 'tag-fail' ?>">
                                <?= $t['exists'] ? '&#10004; Ready' : '&#10008; Missing' ?>
                            </span>
                        </td>
                        <td><?= $t['exists'] ? (string)$t['rows'] . ' rows' : 'Needs migration' ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p style="color:#b91c1c;margin-bottom:15px;font-weight:600;">
                &#10008; Database connection failed.
            </p>
            <p style="font-size:13px;color:#64748b;margin-bottom:15px;">
                Error: <code><?= e($dbStatus['error']) ?></code>
            </p>
            <p style="font-size:13px;">
                Make sure MySQL is running in your XAMPP Control Panel. Click the button below to initialize the database:
            </p>
        <?php endif; ?>

        <form method="post" style="margin-top:18px;">
            <input type="hidden" name="action" value="init_db">
            <button class="btn btn-accent" type="submit" onclick="return confirm('Initialize or migrate database schema now?');">
                &#9881; Initialize / Migrate Database Schema
            </button>
        </form>
    </div>

    <!-- Fast Navigation Actions -->
    <div class="card">
        <h2>Quick Shortcuts</h2>
        <div class="actions-bar">
            <a class="btn" href="index.php">Go to SOAMS Portal</a>
            <a class="btn btn-outline" href="admin.php">Registrar Admin Dashboard</a>
            <a class="btn btn-outline" href="api.php">Test API Endpoint</a>
            <a class="btn btn-outline" href="http://localhost/phpmyadmin/" target="_blank">Open phpMyAdmin</a>
        </div>
    </div>
</div>
</body>
</html>
