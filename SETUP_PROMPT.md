# Setup & Migration Guide
## Student Organization & Appointment Management System (SOAMS)
**Institution:** Cavite State University &middot; Bacoor Campus  

This document provides step-by-step setup, configuration, and troubleshooting instructions for deploying SOAMS on a local XAMPP environment.

---

## 1. Quick Setup Steps

### Step 1: Confirm Directory Placement
Verify that this project is located in your XAMPP web root directory:
```text
C:\xampp\htdocs\SOAMS_XAMPP_NEW
```

### Step 2: Start XAMPP Services
1. Open the **XAMPP Control Panel** (Run as Administrator).
2. Start **Apache** &rarr; Verify status changes to **Running** (Green, port 80/443).
3. Start **MySQL** &rarr; Verify status changes to **Running** (Green, port 3306).

### Step 3: Run Interactive Environment Setup Check
Open your web browser and navigate to:
```text
http://localhost/SOAMS_XAMPP_NEW/setup-check.php
```
- Review the status table.
- Click the button: **"⚙️ Initialize / Migrate Database Schema"**.
- The script automatically executes `database/schema.sql`, creating the `soams_fresh` database and all required tables.

---

## 2. Configuration Details

The default configuration file is located at:
```text
app/config.php
```

### Database Settings
```php
$dbConfig = [
    'host' => '127.0.0.1',
    'port' => 3306,
    'database' => 'soams_fresh',
    'fallback_database' => 'soams',
    'username' => 'root',
    'password' => '',
    'charset' => 'utf8mb4',
];
```

### Custom Local Overrides (Optional)
If your local MySQL uses a custom password or port (e.g. 3307), do not modify `config.php` directly. Instead:
1. Copy `app/config.local.example.php` to `app/config.local.php`.
2. Update the credentials in `app/config.local.php`. This file is git-ignored and preserves your local settings.

---

## 3. Administrator & Student Access

### Registrar / Admin Console
- **URL:** `http://localhost/SOAMS_XAMPP_NEW/admin.php` (or login at `login.php`)
- **Username / Student ID:** `admin` (or `ADMIN-001`)
- **Password:** `admin123`

### Student Portal
- **Landing Page:** `http://localhost/SOAMS_XAMPP_NEW/index.php`
- **Sign Up:** `http://localhost/SOAMS_XAMPP_NEW/signup.php`
- **Book Appointment:** `http://localhost/SOAMS_XAMPP_NEW/appointment.php`
- **Profile & History:** `http://localhost/SOAMS_XAMPP_NEW/profile.php`

---

## 4. Troubleshooting Common Issues

### Issue A: MySQL Connection Refused / Port Conflict
- **Cause:** Another MySQL instance (or MariaDB service) is occupying port 3306.
- **Solution:** 
  1. Open XAMPP Control Panel &rarr; Config &rarr; `my.ini`.
  2. If MySQL runs on port 3307, create `app/config.local.php` and set `'port' => 3307`.

### Issue B: "Database connection failed"
- **Solution:** 
  1. Ensure MySQL is running in XAMPP.
  2. Open `http://localhost/SOAMS_XAMPP_NEW/setup-check.php` to verify exact connection parameters.
  3. Ensure `database/schema.sql` has been imported.

### Issue C: Permission Denied on `backups/` Directory
- **Solution:**
  1. Ensure the `backups/` folder exists under `SOAMS_XAMPP_NEW\`.
  2. In Windows, right-click `backups/` &rarr; Properties &rarr; Security &rarr; Ensure Users have Modify/Write permissions.
