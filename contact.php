<?php
require_once __DIR__ . '/includes/config.php';
$msg = ''; $err = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? ''); 
    $email = trim($_POST['email'] ?? ''); 
    $message = trim($_POST['message'] ?? '');

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $message === '') {
        $msg = 'Please fill in all fields with a valid email.'; 
        $err = true;
    } else {
        // 1. Insert into contact_messages
        $stmt = $pdo->prepare('INSERT INTO contact_messages (name, email, message, is_read, created_at) VALUES (?, ?, ?, 0, NOW())');
        $stmt->execute([$name, $email, $message]);
        $msgId = $pdo->lastInsertId();

        // 2. Insert alert into admin_notifications for SOAMS Officers & Admins
        try {
            $msgPreview = mb_substr($message, 0, 80);
            if (mb_strlen($message) > 80) $msgPreview .= '...';

            $nStmt = $pdo->prepare('INSERT INTO admin_notifications (title, message, is_read, created_at) VALUES (?, ?, 0, NOW())');
            $nStmt->execute([
                "✉️ New Email to soams@cvsu.edu.ph from {$name}",
                "Sender: {$name} ({$email})\nMessage: \"{$msgPreview}\""
            ]);
        } catch (Exception $e) {
            // Silently ignore notification error if any
        }

        $msg = 'Thank you! Your message has been sent directly to soams@cvsu.edu.ph. Our Student Organization officers will review and reply shortly.';
    }
}
$title = 'Contact Us'; 
require 'includes/header.php';
?>
<header class="page-head"><div class="wrap"><h1>Contact Us</h1><p>We are here to help. Reach out to the SOAMS CvSU Helpdesk.</p></div></header>
<div class="wrap" style="width:100%"><div class="pgrid">
  <div class="card cinfo">
    <h3>Get in touch</h3>
    <p>&#128222; <b>Phone No.:</b> 0900 000 0000</p>
    <p>&#9993; <b>Official Email:</b> <a href="mailto:soams@cvsu.edu.ph" style="color:#0b6623; font-weight:700;">soams@cvsu.edu.ph</a></p>
    <p>&#128205; <b>Address:</b> <a href="https://www.google.com/maps/search/?api=1&query=Cavite+State+University+Bacoor+Campus+Soldiers+Hills+IV+Molino+VI+Bacoor+Cavite" target="_blank" rel="noopener noreferrer" style="color:#0b6623; font-weight:700;">Cavite State University &ndash; Bacoor Campus, Cavite</a></p>
    <p>Follow Us: <a href="https://www.facebook.com/CvSUBacoorCityCampus/" target="_blank" rel="noopener noreferrer"><b>Cavite State University</b></a></p>
    
    <?php if ($user && in_array(strtolower($user['role'] ?? ''), ['officer', 'admin', 'staff'], true)): ?>
    <div style="margin-top:25px; padding:15px; background:#f0fdf4; border:1px solid #bbf7d0; border-radius:10px;">
        <div style="font-weight:700; color:#166534; font-size:14px; margin-bottom:6px; display:flex; align-items:center; gap:6px;">
            <span>🛡️</span> SOAMS Officer Portal
        </div>
        <p style="font-size:13px; color:#15803d; margin:0 0 10px 0; line-height:1.4;">
            You are logged in as an Officer. You can view all incoming messages, inquiries, and notifications sent to <b>soams@cvsu.edu.ph</b> in real time.
        </p>
        <a href="webmail.php" class="btn" style="background:#0b6623; color:#ffffff; font-size:13px; padding:8px 14px; text-decoration:none; border-radius:6px; font-weight:700; display:inline-flex; align-items:center; gap:6px;">
            <span>✉️</span> Open SOAMS Webmail
        </a>
    </div>
    <?php endif; ?>
  </div>

  <form class="card" method="post"><div class="fgrid">
    <div><label for="n">Your Full Name</label><input id="n" name="name" placeholder="e.g. Juan Dela Cruz" required></div>
    <div><label for="e">Your Email Address</label><input id="e" name="email" type="email" placeholder="e.g. juan@cvsu.edu.ph" required></div>
    <div class="full"><label for="m">Message / Inquiry</label><textarea id="m" name="message" rows="5" placeholder="Write your inquiry or concern here..." required></textarea></div></div>
    <button class="btn btn-or" style="margin-top:20px; font-weight:800;">Send Message to soams@cvsu.edu.ph</button>
    <?php if ($msg): ?><div class="msg <?= $err ? 'err' : '' ?>" style="display:block"><?= e($msg) ?></div><?php endif; ?>
  </form>
</div></div>
<?php require 'includes/footer.php'; ?>
