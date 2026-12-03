# Student Organization & Appointment Management System (SOAMS)
### Cavite State University &middot; Bacoor Campus

![PHP](https://img.shields.io/badge/PHP-8.0%2B-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.0%2B%20%2F%20MariaDB-4479A1?logo=mysql&logoColor=white)
![XAMPP](https://img.shields.io/badge/Environment-XAMPP-FB7A24?logo=apache&logoColor=white)
![Status](https://img.shields.io/badge/Build-Production--Ready-10b981)

---

## 📌 Project Overview

**SOAMS** (Student Organization and Appointment Management System) is an enterprise-grade appointment booking and academic document request management system designed specifically for **Cavite State University - Bacoor Campus**.

It streamlines the workflow between university students and the campus registrar/student services office:
- Students can schedule appointments online for documents (Certificate of Enrollment, Good Moral, Transcript of Records, Diploma, Certificate of Grades), avoiding crowded waiting lines.
- Students can monitor their request status in real-time (`Pending` &rarr; `Approved` &rarr; `Ready for Pickup` &rarr; `Completed`).
- Registrar and administration staff have a centralized administrative management panel (`admin.php`) to evaluate requests, manage daily capacity, update statuses, dispatch alerts, and export statistics.
- Automated scheduled tasks handle reminders and periodic database backups.

---

## 📂 Project Architecture & Directory Structure

```text
SOAMS_XAMPP_NEW/
├── .gitignore                      # Git exclusion rules for backups, logs, and local configs
├── .htaccess                       # Security headers, directory browsing denial & access rules
├── api.php                         # Unified REST API Gateway & Route Dispatcher
├── index.php                       # Modern landing portal & quick tracking interface
├── admin.php                       # Registrar & staff administrative console
├── appointment.php                 # Direct document request & schedule booking form
├── profile.php                     # Student profile & appointment history tracker
├── login.php                       # Unified login (Student ID or Admin credentials)
├── signup.php                      # Student registration with CvSU email validation
├── logout.php                      # Secure session clearance & redirect
├── about.php                       # Campus background & system objective
├── contact.php                     # Contact form & directory
├── setup-check.php                 # Interactive setup, diagnostic & migration dashboard
├── GO_LIVE.md                      # Production deployment & hardening checklist
├── README.md                       # Main documentation & reference (this file)
├── REQUIREMENTS_CHECKLIST.md       # Comprehensive requirements specification & QA matrix
├── SETUP_PROMPT.md                 # Fast setup prompts & configuration notes
├── app/                            # Application business logic & secure modules
│   ├── .htaccess                   # Blocks direct browser execution of PHP source files
│   ├── bootstrap.php               # Environment bootstrap & core initialization
│   ├── config.php                  # Application and database configuration
│   ├── config.local.example.php    # Local configuration override template
│   ├── db.php                      # PDO singleton connection wrapper with fallback
│   ├── auth.php                    # Authentication, session security & role check
│   ├── helpers.php                 # XSS sanitation, CSRF tokens, JSON responses
│   ├── notifications.php           # Status change logger & email notification dispatcher
│   ├── mailer.php                  # PHPMailer / SMTP / mail() wrapper
│   ├── settings.php                # System configuration & options manager
│   ├── backup.php                  # Database export, backup and restore engine
│   └── routes/                     # Modular API route controllers
│       ├── account.php             # Profile & student appointment tracking
│       ├── appointments.php        # Appointment booking, cancellation & updates
│       ├── auth.php                # Authentication & session verification
│       ├── backups.php             # SQL backup generation and download
│       ├── misc.php                # Contact messages & system health status
│       ├── reports.php             # Registrar reports & CSV streaming
│       └── schedules.php           # Calendar availability & slot capacity check
├── assets/                         # Front-end styling & scripts
│   ├── css/
│   │   └── app.css                 # Polished modern CSS styling & component library
│   ├── js/
│   │   └── app.js                  # Asynchronous client-side controller & slot loader
│   └── style.css                   # Classic compatibility styling
├── cron/                           # Scheduled background tasks
│   ├── .htaccess                   # HTTP web access denial
│   ├── appointment_tasks.php       # Reminders, status cleanup & automated weekly backup
│   └── appointment_tasks.bat       # Windows Task Scheduler batch runner
├── database/                       # Database scripts & schema
│   ├── .htaccess                   # Direct SQL download prevention
│   └── schema.sql                  # Complete production SQL DDL & initial seed data
├── docs/                           # Architectural & technical design documentation
│   ├── .htaccess                   # Documentation read permissions
│   ├── System_Design_Document.md   # Architectural diagrams, Mermaid DFD & ERD
│   └── Technical_Documentation.md  # Detailed technical specifications & data dictionary
└── lib/                            # Third-party dependencies
    └── PHPMailer/                  # PHPMailer SMTP client library
```

---

## 🚀 Quick Start Guide (XAMPP on Windows)

### 1. Requirements
- Windows 10/11
- XAMPP with **PHP 8.0 or higher** and **MySQL / MariaDB**

### 2. Location
Ensure this folder is placed at:
```text
C:\xampp\htdocs\SOAMS_XAMPP_NEW
```

### 3. Start Apache & MySQL
1. Launch **XAMPP Control Panel** as Administrator.
2. Click **Start** for **Apache** and **MySQL**. Both should display green.

### 4. Database Setup & Initialization
You have two easy options:

#### Option A: One-Click Browser Initialization (Recommended)
1. Open your browser and navigate to:
   ```text
   http://localhost/SOAMS_XAMPP_NEW/setup-check.php
   ```
2. Click the **"Initialize / Migrate Database Schema"** button. This automatically creates the `soams_fresh` database and all required tables with seed data.

#### Option B: phpMyAdmin Manual Import
1. Navigate to: `http://localhost/phpmyadmin/`
2. Click **Import** in the top navigation.
3. Select `C:\xampp\htdocs\SOAMS_XAMPP_NEW\database\schema.sql`.
4. Click **Go** at the bottom to execute the migration.

### 5. Accessing the Application
- **Student Portal (Landing Page):**
  `http://localhost/SOAMS_XAMPP_NEW/index.php`
- **Schedule Appointment:**
  `http://localhost/SOAMS_XAMPP_NEW/appointment.php`
- **Registrar Administrative Panel:**
  `http://localhost/SOAMS_XAMPP_NEW/admin.php`
- **Setup & Diagnostics Inspector:**
  `http://localhost/SOAMS_XAMPP_NEW/setup-check.php`

---

## 🔑 Default Credentials

### Administrator / Registrar Staff
- **Username / Student ID:** `admin` (or `ADMIN-001`)
- **Password:** `admin123`
- **Role:** Administrator (full access to `admin.php`, reports, status changes, backups)

### Student Test Account
- Students can register an account at `signup.php` or log in directly at `login.php`.

---

## ⏰ Scheduled Tasks (CRON)

SOAMS includes an automated task script (`cron/appointment_tasks.php`) that:
1. Dispatches appointment reminder emails to students whose appointments are tomorrow.
2. Flags expired pending appointments.
3. Generates a fresh database backup in `backups/`.

### Running Manually via Command Line:
```powershell
php C:\xampp\htdocs\SOAMS_XAMPP_NEW\cron\appointment_tasks.php
```

### Scheduling with Windows Task Scheduler:
Run `cron/appointment_tasks.bat` daily via Windows Task Scheduler.

---

## 🛡️ Security Features
- **PDO Prepared Statements:** Complete mitigation against SQL injection.
- **XSS Prevention:** All dynamic data is escaped via `e()` before HTML rendering.
- **CSRF Protection:** Tokens generated and validated for sensitive actions.
- **Folder Protection:** `.htaccess` blocks public web access to `app/`, `database/`, and `cron/`.

---

## 📞 Support & Institution Details
- **Campus:** Cavite State University &ndash; Bacoor Campus
- **System:** Student Organization and Appointment Management System (SOAMS)
- **Email:** `soams@cvsu.edu.ph`
