-- =====================================================================
-- SOAMS (Student Organization & Appointment Management System)
-- Cavite State University - Bacoor Campus
-- Production Database Schema & Seed Data
-- Database: soams_fresh
-- Compatible with XAMPP MySQL 8.x / MariaDB 10.x
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `soams_fresh`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `soams_fresh`;

SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- Table: users
-- Stores Student, Student Org Officer, and Faculty Teacher accounts
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `first_name` VARCHAR(60) NOT NULL,
    `middle_name` VARCHAR(60) NULL,
    `last_name` VARCHAR(60) NOT NULL,
    `student_id` VARCHAR(50) NOT NULL,
    `course` ENUM('BSCS','BSIT','HM','CRIMINOLOGY','EDUC') NOT NULL,
    `year_level` ENUM('1st Year','2nd Year','3rd Year','4th Year') NOT NULL,
    `student_type` ENUM('Regular','Irregular') NOT NULL DEFAULT 'Regular',
    `enrollment` ENUM('Enrolled','Not enrolled') NOT NULL DEFAULT 'Enrolled',
    `email` VARCHAR(150) NOT NULL,
    `email_type` ENUM('Personal email','CvSU email') NOT NULL DEFAULT 'CvSU email',
    `password_hash` VARCHAR(255) NULL,
    `role` ENUM('student','officer','faculty','admin','staff','registrar') NOT NULL DEFAULT 'student',
    `status` ENUM('pending','active','rejected','suspended') NOT NULL DEFAULT 'pending',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_users_student_id` (`student_id`),
    UNIQUE KEY `uq_users_email` (`email`),
    INDEX `idx_users_role` (`role`),
    INDEX `idx_users_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Table: appointments
-- Stores document request appointments
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `appointments` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NULL,
    `student_id` VARCHAR(50) NOT NULL,
    `student_name` VARCHAR(150) NOT NULL,
    `course` ENUM('BSCS','BSIT','HM','CRIMINOLOGY','EDUC') NOT NULL,
    `year_level` ENUM('1st Year','2nd Year','3rd Year','4th Year') NOT NULL,
    `documents` VARCHAR(500) NOT NULL,
    `purpose` TEXT NOT NULL,
    `appt_date` DATE NOT NULL,
    `appt_time` TIME NOT NULL,
    `status` ENUM('Pending','Approved','Ready for Pickup','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
    `remarks` VARCHAR(255) NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_appointments_student_id` (`student_id`),
    INDEX `idx_appointments_date` (`appt_date`),
    INDEX `idx_appointments_status` (`status`),
    CONSTRAINT `fk_appointments_user` FOREIGN KEY (`user_id`)
      REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Table: admin_notifications
-- Real-time notification queue for Student Org Officers & Faculty
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admin_notifications` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `appointment_id` INT UNSIGNED NULL,
    `title` VARCHAR(255) NOT NULL,
    `message` TEXT NOT NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_notif_unread` (`is_read`, `created_at`),
    INDEX `idx_notif_appointment` (`appointment_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Table: appointment_logs
-- Audit trail for status changes and notifications
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `appointment_logs` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `appointment_id` INT UNSIGNED NOT NULL,
    `status` VARCHAR(50) NOT NULL,
    `notes` TEXT NULL,
    `changed_by` VARCHAR(100) NOT NULL DEFAULT 'System',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_logs_appointment` (`appointment_id`),
    CONSTRAINT `fk_logs_appointment` FOREIGN KEY (`appointment_id`)
      REFERENCES `appointments` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Table: contact_messages
-- Messages sent via Contact Us form & Webmail
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `contact_messages` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(120) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `message` TEXT NOT NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `replied` TINYINT(1) NOT NULL DEFAULT 0,
    `reply_message` TEXT NULL,
    `replied_by` VARCHAR(100) NULL,
    `replied_at` TIMESTAMP NULL,
    `status` ENUM('unread','read','replied') NOT NULL DEFAULT 'unread',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Table: email_logs
-- Real-time email and API delivery audit logs
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `email_logs` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `recipient_email` VARCHAR(150) NOT NULL,
    `recipient_name` VARCHAR(150) NULL,
    `subject` VARCHAR(255) NOT NULL,
    `status` VARCHAR(50) NOT NULL DEFAULT 'sent',
    `error_info` TEXT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_email_logs_date` (`created_at`),
    INDEX `idx_email_logs_recipient` (`recipient_email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Table: system_settings
-- Configurable business hours, email configurations and limits
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `system_settings` (
    `setting_key` VARCHAR(64) PRIMARY KEY,
    `setting_value` TEXT NOT NULL,
    `description` VARCHAR(255) NULL,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Initial Seed Data
-- ---------------------------------------------------------------------
INSERT INTO `system_settings` (`setting_key`, `setting_value`, `description`) VALUES
('operating_hours_start', '08:00', 'Office opening time'),
('operating_hours_end', '17:00', 'Office closing time'),
('lunch_break_start', '12:00', 'Lunch break start'),
('lunch_break_end', '13:00', 'Lunch break end'),
('max_appointments_per_slot', '3', 'Maximum student appointments per 30-min slot'),
('mail_method', 'auto', 'Email delivery transport mode'),
('smtp_host', 'smtp.gmail.com', 'Gmail SMTP Host'),
('smtp_port', '587', 'Gmail SMTP Port'),
('smtp_secure', 'tls', 'Gmail SMTP Encryption'),
('announcement', 'Welcome to CvSU Bacoor SOAMS! Appointments are available Monday to Friday, 8:00 AM to 5:00 PM.', 'Public banner announcement')
ON DUPLICATE KEY UPDATE `setting_value` = VALUES(`setting_value`);

-- Officer Accounts
INSERT INTO `users` (`first_name`, `middle_name`, `last_name`, `student_id`, `course`, `year_level`, `student_type`, `enrollment`, `email`, `email_type`, `role`, `status`)
VALUES 
('Janna Alyssa', '', 'Balena', '202511509', 'BSIT', '4th Year', 'Regular', 'Enrolled', 'janalysabln@gmail.com', 'CvSU email', 'officer', 'active'),
('Anna Mae', '', 'Almosa', '202511510', 'BSCS', '4th Year', 'Regular', 'Enrolled', 'annamaealmosa@gmail.com', 'CvSU email', 'officer', 'active'),
('SOAMS', 'Official', 'Helpdesk', 'SOAMS-OFFICIAL', 'BSCS', '4th Year', 'Regular', 'Enrolled', 'soams@cvsu.edu.ph', 'CvSU email', 'officer', 'active'),
('CvSU', 'Org', 'Officer', 'OFFICER-001', 'BSCS', '3rd Year', 'Regular', 'Enrolled', 'officer@cvsu.edu.ph', 'CvSU email', 'officer', 'active')
ON DUPLICATE KEY UPDATE `role` = VALUES(`role`), `status` = 'active';

-- System Administrator Account (password: admin123)
INSERT INTO `users` (`first_name`, `middle_name`, `last_name`, `student_id`, `course`, `year_level`, `student_type`, `enrollment`, `email`, `email_type`, `password_hash`, `role`, `status`)
VALUES ('System', 'Main', 'Administrator', 'ADMIN-001', 'BSIT', '4th Year', 'Regular', 'Enrolled', 'admin@cvsu.edu.ph', 'CvSU email', '$2y$10$wN9iY2rGqG0mKzYQv6J64eMh5B8l0aO7N8/c9qQeFqjZJ6sP3eM4G', 'admin', 'active')
ON DUPLICATE KEY UPDATE `role` = 'admin', `status` = 'active';

SET FOREIGN_KEY_CHECKS = 1;
