<?php
require_once __DIR__ . '/../includes/config.php';

try {
    // 1. Add is_read and replied to contact_messages if not exists
    $cols = $pdo->query("SHOW COLUMNS FROM contact_messages LIKE 'is_read'")->fetchAll();
    if (empty($cols)) {
        $pdo->exec("ALTER TABLE contact_messages ADD COLUMN is_read TINYINT(1) NOT NULL DEFAULT 0 AFTER message");
        echo "Added is_read to contact_messages.\n";
    }

    $colsReplied = $pdo->query("SHOW COLUMNS FROM contact_messages LIKE 'replied'")->fetchAll();
    if (empty($colsReplied)) {
        $pdo->exec("ALTER TABLE contact_messages ADD COLUMN replied TINYINT(1) NOT NULL DEFAULT 0 AFTER is_read");
        echo "Added replied to contact_messages.\n";
    }

    // 2. Check if soams@cvsu.edu.ph exists in users
    $stmt = $pdo->prepare("SELECT id FROM users WHERE LOWER(email) = 'soams@cvsu.edu.ph'");
    $stmt->execute();
    $existing = $stmt->fetch();

    $pwdHash = password_hash('admin123', PASSWORD_DEFAULT);

    if ($existing) {
        $upd = $pdo->prepare("UPDATE users SET 
            first_name = 'SOAMS',
            middle_name = 'Official',
            last_name = 'Helpdesk',
            role = 'officer',
            status = 'active',
            password_hash = ?,
            course = 'BSCS',
            year_level = '4th Year',
            student_type = 'Regular',
            enrollment = 'Enrolled',
            email_type = 'CvSU email',
            updated_at = NOW()
            WHERE id = ?");
        $upd->execute([$pwdHash, $existing['id']]);
        echo "Updated existing soams@cvsu.edu.ph account.\n";
    } else {
        $ins = $pdo->prepare("INSERT INTO users 
            (first_name, middle_name, last_name, student_id, course, year_level, student_type, enrollment, email, email_type, password_hash, role, status, created_at, updated_at)
            VALUES 
            ('SOAMS', 'Official', 'Helpdesk', 'SOAMS-OFFICIAL', 'BSCS', '4th Year', 'Regular', 'Enrolled', 'soams@cvsu.edu.ph', 'CvSU email', ?, 'officer', 'active', NOW(), NOW())");
        $ins->execute([$pwdHash]);
        echo "Created new soams@cvsu.edu.ph account.\n";
    }

    // Verify account
    $chk = $pdo->query("SELECT id, first_name, last_name, email, role, status FROM users WHERE email = 'soams@cvsu.edu.ph'")->fetch(PDO::FETCH_ASSOC);
    print_r($chk);

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
