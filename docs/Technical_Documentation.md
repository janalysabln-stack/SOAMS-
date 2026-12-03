# Technical Documentation
## Student Organization & Appointment Management System (SOAMS)
**Institution:** Cavite State University - Bacoor Campus  
**Target Environment:** XAMPP (Apache + MySQL/MariaDB + PHP 8.x)  
**Version:** 2.0.0  

---

## 1. Directory Structure

```text
SOAMS_XAMPP_NEW/
├── .gitignore                      # Git exclusion rules
├── .htaccess                       # Apache rewrite & security headers
├── api.php                         # Unified REST API gateway & router
├── index.php                       # Modern landing page & public portal
├── admin.php                       # Registrar & staff administrative console
├── appointment.php                 # Direct appointment booking page
├── profile.php                     # Student profile & request tracking
├── login.php                       # Student & Admin authentication page
├── signup.php                      # Student registration form
├── logout.php                      # Session clearance & logout
├── about.php                       # System & institutional background
├── contact.php                     # Contact form & directory
├── setup-check.php                 # Comprehensive diagnostic dashboard
├── GO_LIVE.md                      # Production deployment & hardening guide
├── README.md                       # Complete project overview & setup guide
├── REQUIREMENTS_CHECKLIST.md       # Requirements validation & QA matrix
├── SETUP_PROMPT.md                 # Fast setup prompts & configuration notes
├── app/                            # Backend core & application logic
│   ├── .htaccess                   # Denies direct web access to source files
│   ├── bootstrap.php               # Environment bootstrapper & session init
│   ├── config.php                  # Central database & app configuration
│   ├── config.local.example.php    # Local credentials override template
│   ├── db.php                      # PDO Singleton connection & helpers
│   ├── auth.php                    # Authentication & authorization checks
│   ├── helpers.php                 # Sanitization, CSRF, response utilities
│   ├── notifications.php           # Status change & audit event logger
│   ├── mailer.php                  # SMTP / PHPMailer / Native mail handler
│   ├── settings.php                # Business hours & document configuration
│   ├── backup.php                  # Database backup and restore utilities
│   └── routes/                     # Modular API route controllers
│       ├── account.php             # Profile & student appointment tracking
│       ├── appointments.php        # Booking, listing, status modifications
│       ├── auth.php                # Login, logout, session verification
│       ├── backups.php             # Database dump creation & download
│       ├── misc.php                # Contact form & health status
│       ├── reports.php             # Registrar analytics & CSV exporter
│       └── schedules.php           # Calendar availability & capacity check
├── assets/                         # Static front-end assets
│   ├── css/
│   │   └── app.css                 # Modern responsive styling & UI components
│   ├── js/
│   │   └── app.js                  # Asynchronous client-side controller
│   └── style.css                   # Classic compatibility stylesheet
├── cron/                           # Scheduled tasks & maintenance
│   ├── .htaccess                   # HTTP web access denial
│   ├── appointment_tasks.php       # Reminders, status cleanup, backup job
│   └── appointment_tasks.bat       # Windows Task Scheduler batch runner
├── database/                       # Database schemas and migrations
│   ├── .htaccess                   # Direct SQL download prevention
│   └── schema.sql                  # Complete DDL & initial seed data
├── docs/                           # System design & technical specifications
│   ├── .htaccess                   # Allows documentation reads
│   ├── System_Design_Document.md   # Architectural diagrams, DFD, ERD
│   └── Technical_Documentation.md  # Technical specifications (this file)
└── lib/                            # Third-party utilities
    └── PHPMailer/                  # PHPMailer SMTP client library
```

---

## 2. Database Dictionary

Database: `soams_fresh` (Character set: `utf8mb4`, Collation: `utf8mb4_unicode_ci`)

### Table: `users`
Stores student accounts and registrar/admin staff.

| Column | Data Type | Nullable | Default | Description |
|---|---|---|---|---|
| `id` | INT UNSIGNED | No | AUTO_INCREMENT | Primary Key |
| `first_name` | VARCHAR(60) | No | | Student / Staff first name |
| `middle_name` | VARCHAR(60) | Yes | NULL | Middle name (optional) |
| `last_name` | VARCHAR(60) | No | | Student / Staff surname |
| `student_id` | VARCHAR(30) | No | | Unique Student ID (or Staff ID) |
| `course` | ENUM | No | | BSCS, BSIT, HM, CRIMINOLOGY, EDUC |
| `year_level` | ENUM | No | | 1st Year, 2nd Year, 3rd Year, 4th Year |
| `student_type` | ENUM | No | 'Regular' | Regular, Irregular |
| `enrollment` | ENUM | No | 'Enrolled' | Enrolled, Not enrolled |
| `email` | VARCHAR(150) | No | | Unique email address |
| `email_type` | ENUM | No | 'CvSU email' | Personal email, CvSU email |
| `password_hash` | VARCHAR(255) | Yes | NULL | Bcrypt hash for password login |
| `role` | ENUM | No | 'student' | student, admin, staff, registrar |
| `status` | ENUM | No | 'active' | active, suspended |
| `created_at` | TIMESTAMP | No | CURRENT_TIMESTAMP | Record creation timestamp |
| `updated_at` | TIMESTAMP | No | CURRENT_TIMESTAMP | Auto-updating modification timestamp |

### Table: `appointments`
Tracks document requests, scheduling, and processing statuses.

| Column | Data Type | Nullable | Default | Description |
|---|---|---|---|---|
| `id` | INT UNSIGNED | No | AUTO_INCREMENT | Primary Key |
| `user_id` | INT UNSIGNED | Yes | NULL | Foreign Key referencing `users(id)` |
| `student_id` | VARCHAR(30) | No | | Student identification number |
| `student_name` | VARCHAR(150) | No | | Full student name |
| `course` | ENUM | No | | Course / Program |
| `year_level` | ENUM | No | | Academic year level |
| `documents` | VARCHAR(500) | No | | Comma-separated list of documents |
| `purpose` | TEXT | No | | Reason for document request |
| `appt_date` | DATE | No | | Appointment schedule date |
| `appt_time` | TIME | No | | Appointment schedule time |
| `status` | ENUM | No | 'Pending' | Pending, Approved, Ready for Pickup, Completed, Cancelled |
| `remarks` | VARCHAR(255) | Yes | NULL | Staff notes or pick-up instructions |
| `created_at` | TIMESTAMP | No | CURRENT_TIMESTAMP | Submission timestamp |
| `updated_at` | TIMESTAMP | No | CURRENT_TIMESTAMP | Auto-updating timestamp |

---

## 3. REST API Specification

Base URL: `http://localhost/SOAMS_XAMPP_NEW/api.php`

### 3.1 Authentication Endpoints

#### `POST /api.php?action=login`
Authenticates a student or administrator.
- **Request Parameters:**
  - `studentId` (string, required): Student ID or username.
  - `username` (string, optional): Full name fallback.
  - `password` (string, optional): Password for admin/registered accounts.
- **Response (200 OK):**
```json
{
  "success": true,
  "message": "Login successful",
  "user": {
    "id": 1,
    "student_id": "2023-10021",
    "name": "Juan Dela Cruz",
    "role": "student",
    "redirect": "profile.php"
  }
}
```

#### `GET /api.php?action=current_user`
Retrieves current session user state.

---

### 3.2 Appointment Endpoints

#### `GET /api.php?action=list_appointments`
Fetches appointment records. (Students see only their records; Admins see all).
- **Query Filters:** `status`, `date`, `search`

#### `POST /api.php?action=book_appointment`
Submits a new appointment document request.
- **Request Body (JSON or Form):**
  - `studentId` (string)
  - `studentName` (string)
  - `course` (string)
  - `yearLevel` (string)
  - `docs` (array or comma-delimited string)
  - `purpose` (string)
  - `date` (YYYY-MM-DD)
  - `time` (HH:MM)

#### `POST /api.php?action=update_status` *(Admin Only)*
Updates the lifecycle status of an appointment.
- **Parameters:** `id`, `status`, `remarks`

---

### 3.3 Availability & Schedules

#### `GET /api.php?action=check_availability&date=YYYY-MM-DD`
Calculates remaining slot capacity for every 30-minute block on the chosen date.

---

### 3.4 Reports & Backups

#### `GET /api.php?action=statistics` *(Admin Only)*
Returns counts by status, course distribution, and total volume.

#### `GET /api.php?action=export_csv` *(Admin Only)*
Streams a downloadable CSV spreadsheet of filtered appointment records.

#### `POST /api.php?action=create` *(via Backups Router - Admin Only)*
Generates a complete SQL dump of the database into the `backups/` directory.

---

## 4. Security Architecture

1. **Prepared Statements:** 100% of SQL statements pass through PDO parameter binding, preventing SQL injection vulnerabilities.
2. **Output Sanitization:** All dynamic user values in HTML are filtered through `e()` (`htmlspecialchars` with `ENT_QUOTES`).
3. **Session Hardening:** Cookies enforced with `HttpOnly` and `SameSite` flags. Session identifiers regenerated via `session_regenerate_id(true)` upon privilege changes.
4. **Directory Isolation:** Core PHP logic in `app/`, database dumps in `database/`, and cron runners in `cron/` are protected by `.htaccess` rules preventing direct HTTP file access.
