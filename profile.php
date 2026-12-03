<?php
require_once __DIR__ . '/includes/config.php';
$user = current_user();
if (!$user) { header('Location: login.php'); exit; }
$stmt = $pdo->prepare('SELECT * FROM appointments WHERE user_id = ? OR student_id = ? ORDER BY created_at DESC');
$stmt->execute([$user['id'], $user['student_id']]); 
$appointments = $stmt->fetchAll();
$title = 'My Profile'; require 'includes/header.php';
?>
<header class="page-head">
    <div class="wrap">
        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
            <div>
                <h1>My Profile</h1>
                <p><?= e($user['first_name'].' '.$user['last_name']) ?> &middot; <?= ucfirst($user['role'] ?? 'Student') ?></p>
            </div>
            <div>
                <a href="dashboard.php" class="btn" style="background:#fbb034; color:#114618; font-weight:800; padding:8px 16px; border-radius:8px; text-decoration:none; font-size:13.5px; display:inline-flex; align-items:center; gap:6px; box-shadow:0 2px 8px rgba(0,0,0,0.2);">
                    📊 Go to Dashboard &rarr;
                </a>
            </div>
        </div>
    </div>
</header>
<section class="wrap sec">

<?php if (in_array(strtolower($user['role'] ?? ''), ['officer', 'admin', 'staff', 'registrar'], true)): ?>
    <div class="card" style="background: linear-gradient(135deg, #0b6623, #15803d); color: #fff; padding: 24px; border-radius: 12px; margin-bottom: 25px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:15px; box-shadow:0 8px 24px rgba(11,102,35,0.25);">
        <div>
            <span style="background:rgba(255,255,255,0.2); color:#fff; padding:4px 12px; border-radius:99px; font-size:12px; font-weight:700; display:inline-block; margin-bottom:6px;">ADMINISTRATOR ACCESS ACTIVE</span>
            <h2 style="color:#fff; margin:0 0 6px; font-size:22px;">🛡️ SOAMS Admin Management Page</h2>
            <p style="color:#edf5ed; font-size:14px; margin:0; max-width:650px;">You are logged in as an Officer/Admin. Access the Admin Portal to check student appointment requests, evaluate submissions, and verify new account registrations.</p>
        </div>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <a href="webmail.php" class="btn" style="background:#ffffff; color:#0b6623; font-weight:800; padding:12px 20px; border-radius:8px; text-decoration:none; box-shadow:0 3px 10px rgba(0,0,0,0.15); font-size:14px; display:inline-flex; align-items:center; gap:6px;">
                ✉️ SOAMS Webmail
            </a>
            <a href="admin.php" class="btn" style="background:#fbb034; color:#114618; font-weight:800; padding:12px 24px; border-radius:8px; text-decoration:none; box-shadow:0 3px 10px rgba(0,0,0,0.2); font-size:15px; display:inline-flex; align-items:center; gap:8px;">
                Open Admin Page &rarr;
            </a>
        </div>
    </div>
<?php endif; ?>

<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px; border-bottom:1px solid #e2e8f0; padding-bottom:10px;">
        <h2 style="margin:0; font-size:18px; color:#0b6623;">Account Information</h2>
        <span style="background:<?= in_array(strtolower($user['role'] ?? ''), ['officer','admin']) ? '#e0e7ff;color:#3730a3;' : '#dcfce7;color:#166534;' ?>; padding:4px 10px; border-radius:6px; font-size:12px; font-weight:700;">
            <?= in_array(strtolower($user['role'] ?? ''), ['officer','admin']) ? 'Student Organization Officer' : 'Student' ?>
        </span>
    </div>
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:15px; font-size:14.5px;">
        <p><b>Name:</b> <?= e(trim($user['first_name'].' '.($user['middle_name'] ? $user['middle_name'].' ' : '').$user['last_name'])) ?></p>
        <p><b>Email:</b> <?= e($user['email']) ?></p>
        <p><b>Program:</b> <?= e($user['course']) ?></p>
        <p><b>Year Level:</b> <?= e($user['year_level']) ?></p>
        <p><b>Student ID:</b> <code><?= e($user['student_id'] ?: 'N/A') ?></code></p>
        <p><b>Account Status:</b> 
            <?php 
                $st = strtolower($user['status'] ?? 'pending');
                if ($st === 'active') {
                    echo '<span style="color:#16a34a; font-weight:bold;">Active</span>';
                } elseif ($st === 'pending') {
                    echo '<span style="color:#d97706; font-weight:bold;">Pending Approval</span>';
                } elseif ($st === 'rejected') {
                    echo '<span style="color:#dc2626; font-weight:bold;">Rejected</span>';
                } else {
                    echo '<span style="color:#64748b; font-weight:bold;">' . ucfirst(e($st)) . '</span>';
                }
            ?>
        </p>
    </div>
</div>

<br>

<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px; border-bottom:1px solid #e2e8f0; padding-bottom:10px;">
        <h2 style="margin:0; font-size:18px; color:#0b6623;">Appointment Requests History</h2>
        <a href="appointment.php" class="btn btn-sm" style="background:#0b6623; color:#fff; text-decoration:none; padding:6px 14px; border-radius:6px; font-weight:600; font-size:13px;">+ New Appointment</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Documents Requested</th>
                    <th>Schedule Date</th>
                    <th>Schedule Time</th>
                    <th>Status</th>
                    <th>Officer Remarks</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($appointments as $a): ?>
                    <tr>
                        <td><b><?= e($a['documents']) ?></b></td>
                        <td><?= e($a['appt_date']) ?></td>
                        <td><?= e($a['appt_time']) ?></td>
                        <td>
                            <?php 
                                $stColor = '#2563eb';
                                if ($a['status'] === 'Approved') $stColor = '#16a34a';
                                elseif ($a['status'] === 'Ready for Pickup') $stColor = '#7c3aed';
                                elseif ($a['status'] === 'Cancelled') $stColor = '#dc2626';
                                elseif ($a['status'] === 'Completed') $stColor = '#059669';
                            ?>
                            <span style="display:inline-block; padding:3px 8px; border-radius:4px; font-size:11px; font-weight:bold; background:#f1f5f9; color:<?= $stColor ?>;">
                                <?= e($a['status']) ?>
                            </span>
                        </td>
                        <td><small style="color:#64748b;"><?= e($a['remarks'] ?: 'None') ?></small></td>
                    </tr>
                <?php endforeach; ?>
                <?php if(!$appointments): ?>
                    <tr><td colspan="5" style="text-align:center; padding:25px; color:#64748b;">No appointment requests yet. Click "+ New Appointment" to book your document request.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
// Check if current user has submitted any contact inquiries
$userInquiries = [];
try {
    $inqStmt = $pdo->prepare("SELECT * FROM contact_messages WHERE LOWER(email) = LOWER(?) ORDER BY id DESC");
    $inqStmt->execute([$user['email'] ?? '']);
    $userInquiries = $inqStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (\Throwable $t) {}
?>
<?php if (!empty($userInquiries)): ?>
    <br>
    <div class="card">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px; border-bottom:1px solid #e2e8f0; padding-bottom:10px;">
            <h2 style="margin:0; font-size:18px; color:#0b6623;">📬 Your Inquiries & SOAMS Helpdesk Responses</h2>
            <span style="font-size:12px; color:#64748b; font-weight:600;"><?= count($userInquiries) ?> Inquiries</span>
        </div>
        <div style="display:flex; flex-direction:column; gap:12px;">
            <?php foreach ($userInquiries as $inq): ?>
                <div style="border:1px solid #e2e8f0; border-radius:10px; padding:15px; background:#f8fafc;">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px; flex-wrap:wrap; gap:6px;">
                        <span style="font-size:12px; color:#64748b;">🕒 Submitted: <b><?= date('M d, Y h:i A', strtotime($inq['created_at'])) ?></b></span>
                        <?php if (!empty($inq['replied'])): ?>
                            <span style="background:#ecfdf5; color:#065f46; border:1px solid #a7f3d0; padding:3px 9px; border-radius:6px; font-size:11.5px; font-weight:700;">✓ Replied by SOAMS</span>
                        <?php else: ?>
                            <span style="background:#fef3c7; color:#92400e; border:1px solid #fde68a; padding:3px 9px; border-radius:6px; font-size:11.5px; font-weight:700;">⏳ Awaiting Officer Reply</span>
                        <?php endif; ?>
                    </div>
                    <div style="font-size:14px; color:#1e293b; background:#fff; padding:12px 14px; border-radius:8px; border:1px solid #e2e8f0; line-height:1.5;">
                        <span style="color:#64748b; font-size:12px; font-weight:700; display:block; margin-bottom:2px;">YOUR INQUIRY / MESSAGE:</span>
                        <?= nl2br(e($inq['message'])) ?>
                    </div>
                    <?php if (!empty($inq['reply_message'])): ?>
                        <div style="margin-top:12px; background:#f0fdf4; border:1.5px solid #bbf7d0; border-radius:8px; padding:12px 16px;">
                            <div style="font-size:13px; font-weight:700; color:#166534; margin-bottom:6px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:6px;">
                                <span>💬 Official Reply from <b><?= e($inq['replied_by'] ?: 'SOAMS Officer') ?></b>:</span>
                                <span style="font-size:11.5px; color:#15803d; font-weight:normal;">🕒 <?= date('M d, Y h:i A', strtotime($inq['replied_at'])) ?></span>
                            </div>
                            <div style="font-size:14px; color:#0f172a; line-height:1.5;">
                                <?= nl2br(e($inq['reply_message'])) ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>
</section>
<?php require 'includes/footer.php'; ?>
