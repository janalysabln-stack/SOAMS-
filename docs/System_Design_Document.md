# System Design Document (SDD)
## Student Organization & Appointment Management System (SOAMS)
**Institution:** Cavite State University - Bacoor Campus  
**Version:** 2.0.0  
**Target Environment:** XAMPP (Apache + MySQL/MariaDB + PHP 8.x)  

---

## 1. System Overview & Executive Summary

The **Student Organization & Appointment Management System (SOAMS)** is a web-based management platform engineered to automate and digitize academic document request workflows, student appointment scheduling, tracking, and registrar operations at **Cavite State University - Bacoor Campus**.

### Core Objectives:
1. **Eliminate Manual Queues:** Replace in-person registrar line queues with structured appointment time slots.
2. **Transparent Document Tracking:** Enable students to track document lifecycle milestones from submission to pickup.
3. **Optimized Administrative Processing:** Provide registrar staff with a consolidated dashboard to approve, prepare, and complete student requests.
4. **Data Integrity & Auditability:** Retain comprehensive audit logs of all status transitions, notifications, and scheduled backups.

---

## 2. System Architecture

SOAMS utilizes a modular 3-tier architectural model designed for high cohesion, low coupling, and straightforward local/server deployment within XAMPP.

```mermaid
flowchart TD
    subgraph ClientLayer ["Client Layer (Browser)"]
        UI_Student["Student Web Portal (HTML5 / CSS3 / ES6)"]
        UI_Admin["Registrar / Admin Console (DataTables / Analytics)"]
        UI_Diag["Setup Diagnostic Inspector (setup-check.php)"]
    end

    subgraph PresentationRouting ["Presentation & Routing Layer"]
        Apache["Apache Web Server (.htaccess Security Headers)"]
        WebEntry["Web Pages (index, appointment, profile, admin)"]
        APIGateway["REST API Gateway (api.php)"]
    end

    subgraph ApplicationCore ["Application Business Logic (app/)"]
        AuthModule["Auth & Session Guard (app/auth.php)"]
        ApptService["Appointment Engine (app/routes/appointments.php)"]
        ScheduleService["Availability & Slot Engine (app/routes/schedules.php)"]
        NotificationService["Notification & Dispatcher (app/notifications.php)"]
        BackupService["Backup & Restore Utility (app/backup.php)"]
    end

    subgraph PersistenceLayer ["Persistence & Storage Layer"]
        DBHandler["PDO Singleton Database Layer (app/db.php)"]
        MySQL[("MySQL / MariaDB: soams_fresh")]
        FileStorage[("Local Storage: backups/*.sql")]
    end

    UI_Student --> Apache
    UI_Admin --> Apache
    UI_Diag --> Apache
    Apache --> WebEntry
    Apache --> APIGateway
    WebEntry --> ApplicationCore
    APIGateway --> ApplicationCore
    ApplicationCore --> DBHandler
    DBHandler --> MySQL
    BackupService --> FileStorage
```

---

## 3. Data Flow Diagrams (DFD)

### 3.1 Context Diagram (Level 0 DFD)

```mermaid
flowchart LR
    Student(["Student"])
    Admin(["Registrar / Admin"])
    System(["SOAMS System Core"])
    EmailService(["Notification / Mailer"])

    Student -- "1. Registration / Log In Details\n2. Appointment Request" --> System
    System -- "3. Appointment Status & Real-time Tracking" --> Student

    Admin -- "4. Status Updates (Approve, Ready, Complete)\n5. Slot & System Configuration" --> System
    System -- "6. Reports, Statistics, CSV Exports" --> Admin

    System -- "7. Email Alerts & Tomorrow Reminders" --> EmailService
    EmailService -- "8. Delivery to Student Inbox" --> Student
```

### 3.2 Level 1 DFD: Appointment Processing

```mermaid
flowchart TD
    S(["Student"])
    P1["1.0 Validate Student Credentials"]
    P2["2.0 Slot Availability Verification"]
    P3["3.0 Save Appointment Request"]
    P4["4.0 Registrar Status Evaluation"]
    P5["5.0 Notification Dispatch & Audit Log"]
    D1[("Users Store")]
    D2[("Appointments Store")]
    D3[("Audit & Notification Logs")]

    S -->|Student ID & Details| P1
    P1 <-->|Verify ID & Course| D1
    P1 -->|Authenticated Session| P2
    P2 <-->|Check Date & Slot Capacity| D2
    P2 -->|Select Valid Slot| P3
    P3 -->|Write Pending Request| D2
    P3 -->|Log Creation| D3
    
    A(["Registrar Staff"]) -->|Review & Change Status| P4
    P4 <-->|Fetch Appointment Data| D2
    P4 -->|Update Status (Approved/Ready)| D2
    P4 -->|Trigger Event| P5
    P5 -->|Record Audit Event| D3
    P5 -->|Send Email Alert| S
```

---

## 4. Entity-Relationship Diagram (ERD)

The database schema is structured in 3NF (Third Normal Form) to avoid data redundancy and maintain referential integrity.

```mermaid
erDiagram
    USERS ||--o{ APPOINTMENTS : places
    APPOINTMENTS ||--o{ APPOINTMENT_LOGS : records
    
    USERS {
        int id PK
        string first_name
        string middle_name
        string last_name
        string student_id UK
        enum course
        enum year_level
        enum student_type
        enum enrollment
        string email UK
        enum email_type
        string password_hash
        enum role
        enum status
        timestamp created_at
        timestamp updated_at
    }

    APPOINTMENTS {
        int id PK
        int user_id FK
        string student_id
        string student_name
        enum course
        enum year_level
        string documents
        text purpose
        date appt_date
        time appt_time
        enum status
        string remarks
        timestamp created_at
        timestamp updated_at
    }

    APPOINTMENT_LOGS {
        int id PK
        int appointment_id FK
        string status
        text notes
        string changed_by
        timestamp created_at
    }

    CONTACT_MESSAGES {
        int id PK
        string name
        string email
        text message
        enum status
        timestamp created_at
    }

    SYSTEM_SETTINGS {
        string setting_key PK
        text setting_value
        string description
        timestamp updated_at
    }
```

---

## 5. Use Case Specifications

```mermaid
flowchart LR
    subgraph Actors
        Stud(["Student"])
        Reg(["Registrar / Admin"])
        Cron(["Cron Scheduler"])
    end

    subgraph UseCases ["SOAMS Use Cases"]
        UC1("Register Student Account")
        UC2("Log In (Student ID / Password)")
        UC3("Check Available Slots")
        UC4("Book Document Appointment")
        UC5("Track Appointment Progress")
        UC6("Manage Appointments & Statuses")
        UC7("Generate Statistics & CSV Export")
        UC8("Database Backup & Disaster Recovery")
        UC9("Execute Scheduled Maintenance & Reminders")
    end

    Stud --> UC1
    Stud --> UC2
    Stud --> UC3
    Stud --> UC4
    Stud --> UC5

    Reg --> UC2
    Reg --> UC6
    Reg --> UC7
    Reg --> UC8

    Cron --> UC9
```

---

## 6. Sequence Diagrams

### 6.1 Appointment Booking Sequence

```mermaid
sequenceDiagram
    autonumber
    actor Student
    participant Browser
    participant API as api.php (Router)
    participant Service as Appointment Route
    participant DB as MySQL Database

    Student->>Browser: Selects Date, Time & Documents
    Browser->>API: POST /api.php?action=book_appointment
    API->>Service: handle_appointment_routes('book_appointment')
    Service->>DB: Check Student ID & Active Profile
    DB-->>Service: Valid Student Record
    Service->>DB: Check slot capacity (max 3 appointments)
    DB-->>Service: Capacity Available
    Service->>DB: INSERT INTO appointments (status = 'Pending')
    DB-->>Service: appointment_id: 1042
    Service->>DB: INSERT INTO appointment_logs (Status = 'Pending')
    Service-->>API: json_success(appointment_id)
    API-->>Browser: HTTP 200 { success: true }
    Browser-->>Student: Display Booking Confirmation & Reference ID
```

### 6.2 Status Lifecycle Sequence (Pending to Ready for Pickup)

```mermaid
sequenceDiagram
    autonumber
    actor Registrar
    participant AdminUI as Registrar Portal
    participant API as api.php
    participant Notification as Notification Engine
    participant DB as MySQL Database
    actor Student

    Registrar->>AdminUI: Updates Status -> "Ready for Pickup"
    AdminUI->>API: POST /api.php?action=update_status { id: 1042, status: 'Ready for Pickup' }
    API->>DB: UPDATE appointments SET status = 'Ready for Pickup'
    API->>Notification: notifyStatusUpdate(appointment, remarks)
    Notification->>DB: INSERT INTO appointment_logs
    Notification->>Student: Dispatch Email: "Document Ready for Claiming"
    API-->>AdminUI: { success: true, message: 'Status updated' }
    AdminUI-->>Registrar: Visual feedback: Badge updated
```

---

## 7. State Machine: Appointment Lifecycle

```mermaid
stateDiagram-v2
    [*] --> Pending: Student Submits Request
    Pending --> Approved: Registrar Reviews & Approves
    Pending --> Cancelled: Cancelled by Student / Date Expired
    Approved --> ReadyForPickup: Document Prepared & Printed
    Approved --> Cancelled: Student Requests Cancellation
    ReadyForPickup --> Completed: Student Claims Document at Office
    ReadyForPickup --> Cancelled: Unclaimed past retention policy
    Completed --> [*]
    Cancelled --> [*]
```

---

## 8. Non-Functional System Requirements

1. **Response Time:** API responses within `< 150ms` on standard XAMPP local instances.
2. **Reliability & Availability:** Scheduled batch jobs for daily automated backups.
3. **Cross-Browser Compatibility:** Responsive layout compatible with modern browsers (Chrome, Edge, Firefox, Safari, Mobile Web).
4. **Security Hardening:** SQL injection protection via PDO Prepared Statements; XSS mitigation via output escaping; Session fixation mitigation via `session_regenerate_id()`.
