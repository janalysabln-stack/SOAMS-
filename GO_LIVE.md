# Production Deployment & Go-Live Checklist
## Student Organization & Appointment Management System (SOAMS)
**Institution:** Cavite State University &middot; Bacoor Campus  

This document outlines the essential pre-flight requirements, security hardening steps, and deployment procedures required before launching SOAMS in a production environment.

---

## 1. Pre-Deployment Configuration Checklist

- [ ] **1. Change Default Administrator Credentials**
  - Update the default admin password (`admin123`) in the `users` table using a secure bcrypt hash:
    ```sql
    UPDATE users SET password_hash = '$2y$10$...' WHERE student_id = 'ADMIN-001';
    ```
- [ ] **2. Secure Database User & Password**
  - Never run production on `root` with a blank password.
  - Create a dedicated database user with least privilege:
    ```sql
    CREATE USER 'soams_user'@'localhost' IDENTIFIED BY 'StrongRandomPassword!2026';
    GRANT SELECT, INSERT, UPDATE, DELETE ON soams_fresh.* TO 'soams_user'@'localhost';
    FLUSH PRIVILEGES;
    ```
  - Place credentials in `app/config.local.php`.

- [ ] **3. Configure Production Error Reporting**
  - In `app/config.local.php` or `php.ini`, disable user-facing display of errors:
    ```ini
    display_errors = Off
    log_errors = On
    error_log = /var/log/php_errors.log
    ```

- [ ] **4. Enforce HTTPS / SSL Encryption**
  - Acquire and install an SSL certificate (e.g. Let's Encrypt or institutional certificate).
  - Uncomment HTTPS enforcement rules in `.htaccess`:
    ```apache
    RewriteEngine On
    RewriteCond %{HTTPS} off
    RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
    ```

- [ ] **5. Restrict Diagnostic Tools**
  - Delete or restrict access to `setup-check.php` and `test_connection.php` so external users cannot probe environment details.

---

## 2. Mail & Notification Configuration (SMTP)

Configure institutional SMTP credentials in `app/config.local.php`:
```php
return [
    'mail' => [
        'enabled' => true,
        'host' => 'smtp.gmail.com',
        'port' => 587,
        'encryption' => 'tls',
        'username' => 'soams@cvsu.edu.ph',
        'password' => 'your_google_app_password',
        'from_email' => 'soams@cvsu.edu.ph',
        'from_name' => 'CvSU Bacoor SOAMS Office',
    ],
];
```

---

## 3. Scheduled Maintenance (Task Scheduler / Cron)

Schedule the batch task to run daily at 06:00 AM:
```text
Task: Daily SOAMS Appointment Reminders & Backup
Trigger: Daily at 06:00 AM
Action: Start a program
Program/script: C:\xampp\htdocs\SOAMS_XAMPP_NEW\cron\appointment_tasks.bat
```

---

## 4. Disaster Recovery & Backup Protocol

1. **Daily Backup:** Automatically executed by `cron/appointment_tasks.php` and stored in `backups/`.
2. **Offsite Replication:** Configure routine sync of the `backups/` folder to a secure campus cloud repository or external drive.
3. **Restoration Procedure:**
   - In the event of server failure, import the latest `.sql` dump from `backups/` via phpMyAdmin or MySQL CLI:
     ```powershell
     mysql -u soams_user -p soams_fresh < backups/soams_backup_YYYY-MM-DD_HHMMSS.sql
     ```

---

## 5. Emergency Incident Contacts

| Role | Contact Person | Email | Office Phone |
|---|---|---|---|
| Campus Registrar | Office of the Registrar | registrar.bacoor@cvsu.edu.ph | (046) 476-5029 |
| IT System Administrator | Campus MIS Department | mis.bacoor@cvsu.edu.ph | (046) 476-5030 |
| SOAMS Project Lead | Development Team | soams@cvsu.edu.ph | - |
