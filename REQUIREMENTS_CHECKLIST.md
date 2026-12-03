# Requirements Checklist & Verification Matrix
## Student Organization & Appointment Management System (SOAMS)
**Institution:** Cavite State University - Bacoor Campus  
**Version:** 2.0.0  

---

## 1. Functional Requirements (FR)

| ID | Feature / Requirement | Description | Status | Verification Path |
|---|---|---|:---:|---|
| **FR-01** | Student Account Registration | Allows students to sign up with First Name, Middle Name, Last Name, Student ID, Course, Year Level, Enrollment Status, and Email. | ✅ Pass | `signup.php` |
| **FR-02** | CvSU Email Validation | Validates that official institutional emails end with `@cvsu.edu.ph`. | ✅ Pass | `signup.php`, `app/auth.php` |
| **FR-03** | Dual Authentication Support | Allows login using Student ID / Name or password-authenticated credentials. | ✅ Pass | `login.php`, `app/routes/auth.php` |
| **FR-04** | Registrar Administrator Login | Staff can log in with administrator role to manage records. | ✅ Pass | `login.php` &rarr; `admin.php` |
| **FR-05** | Document Selection | Enables selection of single or multiple documents: Certificate of Enrollment, Good Moral, TOR, Diploma, Certificate of Grades, and Others. | ✅ Pass | `appointment.php` |
| **FR-06** | Appointment Date & Time Selection | Restricts booking to current date or future dates; enforces operational office hours. | ✅ Pass | `appointment.php`, `app/routes/schedules.php` |
| **FR-07** | Slot Concurrency Limit | Enforces maximum appointments per 30-minute interval (default: 3 students/slot). | ✅ Pass | `app/routes/schedules.php` |
| **FR-08** | Real-Time Request Tracking | Students can view their appointments and statuses on their profile dashboard. | ✅ Pass | `profile.php`, `api.php?action=my_appointments` |
| **FR-09** | Quick Status Lookup | Quick modal or search on home page to track request using Student ID. | ✅ Pass | `index.php`, `app/routes/account.php` |
| **FR-10** | Status Lifecycle Management | Registrar staff can transition status: `Pending` &rarr; `Approved` &rarr; `Ready for Pickup` &rarr; `Completed` or `Cancelled`. | ✅ Pass | `admin.php`, `app/routes/appointments.php` |
| **FR-11** | Status Remarks / Pick-up Notes | Staff can attach notes (e.g., "Bring 1 valid ID and 1 documentary stamp"). | ✅ Pass | `admin.php`, `app/routes/appointments.php` |
| **FR-12** | Event Audit Logging | All status updates and modifications are recorded in `appointment_logs`. | ✅ Pass | `app/notifications.php`, `appointment_logs` table |
| **FR-13** | Email Notifications | Dispatches notifications to students when appointment status changes. | ✅ Pass | `app/notifications.php`, `app/mailer.php` |
| **FR-14** | Automated Upcoming Reminders | Batch CRON task identifies appointments scheduled for tomorrow and sends alerts. | ✅ Pass | `cron/appointment_tasks.php` |
| **FR-15** | Overdue Request Handling | Auto-cancels past unresolved pending appointments. | ✅ Pass | `cron/appointment_tasks.php` |
| **FR-16** | Contact Us Submission | Students and guests can submit inquiries directly to administration. | ✅ Pass | `contact.php`, `app/routes/misc.php` |
| **FR-17** | Analytics & Reporting Dashboard | Displays total appointments, status breakdown, and volume by academic course. | ✅ Pass | `admin.php`, `app/routes/reports.php` |
| **FR-18** | CSV Export Capability | Exports filtered appointment records to downloadable CSV spreadsheets. | ✅ Pass | `admin.php`, `api.php?action=export_csv` |
| **FR-19** | Full Database Backup Generation | Creates SQL dump backups of the active database on-demand or via schedule. | ✅ Pass | `admin.php`, `app/backup.php` |
| **FR-20** | Environment Diagnostics | Browser-based inspector verifying PHP version, extensions, database, and tables. | ✅ Pass | `setup-check.php` |

---

## 2. Non-Functional Requirements (NFR)

| ID | Quality Attribute | Specification | Status | Verification Method |
|---|---|---|:---:|---|
| **NFR-01** | SQL Injection Defense | 100% prepared statement parameter binding via PDO. No string concatenations. | ✅ Pass | Code review across all `app/` and root files |
| **NFR-02** | Cross-Site Scripting (XSS) | All dynamic outputs sanitized via `e()` (`htmlspecialchars` with `ENT_QUOTES`). | ✅ Pass | Code inspection of all `.php` view templates |
| **NFR-03** | CSRF Protection | Session-based CSRF tokens validated for sensitive state-changing operations. | ✅ Pass | `app/helpers.php` (`csrf_token`, `csrf_verify`) |
| **NFR-04** | Access Control & Protection | Sensitive folders (`app/`, `database/`, `cron/`) blocked by Apache `.htaccess`. | ✅ Pass | `.htaccess` rule inspection in each directory |
| **NFR-05** | Responsive UI Design | Layout seamlessly adapts to mobile screens, tablets, and desktop workstations. | ✅ Pass | CSS Media Queries in `assets/css/app.css` |
| **NFR-06** | Browser Compatibility | Works across Google Chrome, Microsoft Edge, Mozilla Firefox, and Apple Safari. | ✅ Pass | Modern standard HTML5 / CSS3 / ES6 compliance |
| **NFR-07** | Performance | API endpoints resolve within `< 150ms` on typical local development machines. | ✅ Pass | Benchmark testing on `api.php` |
| **NFR-08** | Backup & Recovery | SQL database dumps stored under `backups/` directory with timestamps. | ✅ Pass | Executed via `app/backup.php` |

---

## 3. QA Testing & Verification Checklist

- [x] Apache & MySQL running in XAMPP
- [x] Database `soams_fresh` created with tables (`users`, `appointments`, `appointment_logs`, `contact_messages`, `system_settings`)
- [x] Seed data initialized including default Administrator account (`admin` / `admin123`)
- [x] Student registration with validation tested
- [x] Document request appointment submission tested
- [x] Real-time tracking of requests tested
- [x] Admin dashboard status updates (`Approved`, `Ready for Pickup`, `Completed`) tested
- [x] CSV report generation tested
- [x] SQL database backup generation tested
- [x] `setup-check.php` reports all green checks
