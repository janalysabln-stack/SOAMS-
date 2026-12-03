-- MariaDB dump 10.19  Distrib 10.11.19-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: soams_fresh
-- ------------------------------------------------------
-- Server version	10.11.19-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `admin_notifications`
--

DROP TABLE IF EXISTS `admin_notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `admin_notifications` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `appointment_id` int(10) unsigned DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_notif_unread` (`is_read`,`created_at`),
  KEY `idx_notif_appointment` (`appointment_id`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admin_notifications`
--

LOCK TABLES `admin_notifications` WRITE;
/*!40000 ALTER TABLE `admin_notifications` DISABLE KEYS */;
INSERT INTO `admin_notifications` VALUES
(1,2,'Appointment Request: Certificate of Enrollment','Student Janna Alyssa N/A Balena (202511509 - BSCS) submitted request for Certificate of Enrollment on 2026-11-27 at 16:58:00.',1,'2026-11-27 08:53:34'),
(2,1,'Appointment Request: Others','Student Janna Alyssa N/A Balena (202511509 - BSCS) submitted request for Others on 2026-11-28 at 13:30:00.',1,'2026-11-25 14:32:22'),
(4,NULL,'New Account Pending Approval: Anna Mae Almosa','Student Org Officer Anna Mae Almosa (Student ID: 202511519, BSCS 2nd Year) registered and is awaiting verification.',1,'2026-11-28 09:39:49'),
(5,NULL,'New Account Pending Approval: Jenilo Ortega','Student Jenilo Ortega (Student ID: 202511637, BSCS 2nd Year) registered and is awaiting verification.',1,'2026-11-28 14:53:50'),
(6,3,'New Request: Certificate of Enrollment','Student Jenilo Ortega (202511637 - BSCS 2nd Year) requested an appointment on 2026-12-08 at 09:30 AM. Purpose: Kahit saan',1,'2026-11-28 15:04:24'),
(7,NULL,'✉️ New Email to soams@cvsu.edu.ph from Juan Test','Sender: Juan Test (juantest@cvsu.edu.ph)\nMessage: \"Testing SOAMS email notifications system\"',1,'2026-11-28 15:46:11'),
(8,NULL,'New Account Pending Approval: Eva Balena','Student Eva Balena (Student ID: 202310021, EDUC 1st Year) registered and is awaiting verification.',1,'2026-11-28 16:30:55'),
(9,NULL,'✉️ New Email to soams@cvsu.edu.ph from Eva','Sender: Eva (evabalena0228@gmail.com)\nMessage: \"Angas Ng website nyo\"',1,'2026-11-28 16:34:40'),
(10,NULL,'New Account Pending Approval: ramon colmenar','Student ramon colmenar (Student ID: 202511579, BSCS 4th Year) registered and is awaiting verification.',1,'2026-11-30 07:46:30'),
(11,4,'New Request: Certificate of Enrollment, COG (Certificate of Grades)','Student ramon colmenar (202511579 - BSCS 4th Year) requested an appointment on 2026-12-01 at 12:00 PM (Lunch Hour). Purpose: d ko alam',1,'2026-11-30 07:49:23'),
(12,NULL,'✉️ New Email to soams@cvsu.edu.ph from ramoncolmenar','Sender: ramoncolmenar (ramoncolmenar575@gmail.com)\nMessage: \"di ako pinapansin ng registar feeling famous\"',1,'2026-11-30 07:52:41'),
(13,NULL,'✉️ New Email to soams@cvsu.edu.ph from ramon colmenar','Sender: ramon colmenar (ramoncolmenar575@gmail.com)\nMessage: \"babagal nyo\"',1,'2026-11-30 07:54:02'),
(14,5,'New Request: Good Moral Certificate','Student ramon colmenar (202511579 - BSCS 4th Year) requested an appointment on 2027-01-04 at 10:00 AM. Purpose: signature',1,'2026-11-30 08:10:05'),
(15,6,'New Request: TOR (Transcript of Records)','Student ramon colmenar (202511579 - BSCS 4th Year) requested an appointment on 2026-12-01 at 01:30 PM. Purpose: wala lang',1,'2026-11-30 08:43:46'),
(16,7,'New Request: TOR (Transcript of Records)','Student ramon colmenar (202511579 - BSCS 4th Year) requested an appointment on 2026-12-01 at 01:30 PM. Purpose: wala lang',1,'2026-11-30 08:58:57'),
(17,8,'New Request: Diploma','Student ramon colmenar (202511579 - BSCS 4th Year) requested an appointment on 2026-12-10 at 04:30 PM. Purpose: notif',1,'2026-11-30 09:14:16'),
(18,9,'New Request: Diploma','Student ramon colmenar (202511579 - BSCS 4th Year) requested an appointment on 2026-12-15 at 02:30 PM. Purpose: hu',1,'2026-11-30 09:18:34'),
(19,10,'New Request: Diploma','Student ramon colmenar (202511579 - BSCS 4th Year) requested an appointment on 2026-12-01 at 11:30 AM. Purpose: wawa',1,'2026-11-30 09:22:13'),
(20,11,'New Request: COG (Certificate of Grades)','Student ramon colmenar (202511579 - BSCS 4th Year) requested an appointment on 2026-12-02 at 11:00 AM. Purpose: wlaawv',1,'2026-11-30 09:23:14');
/*!40000 ALTER TABLE `admin_notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `appointment_logs`
--

DROP TABLE IF EXISTS `appointment_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `appointment_logs` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `appointment_id` int(10) unsigned NOT NULL,
  `status` varchar(50) NOT NULL,
  `notes` text DEFAULT NULL,
  `changed_by` varchar(100) NOT NULL DEFAULT 'System',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_logs_appointment` (`appointment_id`)
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `appointment_logs`
--

LOCK TABLES `appointment_logs` WRITE;
/*!40000 ALTER TABLE `appointment_logs` DISABLE KEYS */;
INSERT INTO `appointment_logs` VALUES
(1,1,'Approved','Status updated by Officer (Janna Alyssa Balena): ','Janna Alyssa Balena','2026-11-28 13:57:43'),
(2,1,'Approved','Notification sent to janalysabln@gmail.com: ','Admin/System','2026-11-28 13:57:45'),
(3,1,'Pending','Status updated by Officer (Janna Alyssa Balena): ','Janna Alyssa Balena','2026-11-28 13:57:57'),
(4,1,'Pending','Notification sent to janalysabln@gmail.com: ','Admin/System','2026-11-28 13:57:59'),
(5,1,'Pending','Status updated by Officer (Janna Alyssa Balena): ','Janna Alyssa Balena','2026-11-28 13:59:39'),
(6,1,'Pending','Notification sent to janalysabln@gmail.com: ','Admin/System','2026-11-28 13:59:41'),
(7,1,'Pending','Status updated by Officer (Janna Alyssa Balena): ','Janna Alyssa Balena','2026-11-28 13:59:54'),
(8,1,'Pending','Notification sent to janalysabln@gmail.com: ','Admin/System','2026-11-28 13:59:56'),
(9,3,'Pending','Status updated by Officer (Janna Alyssa Balena): ','Janna Alyssa Balena','2026-11-28 15:09:57'),
(10,3,'Pending','Notification sent to jenilo.ortega@cvsu.edu.ph: ','Admin/System','2026-11-28 15:09:59'),
(11,3,'Approved','Status updated by Officer (Janna Alyssa Balena): ','Janna Alyssa Balena','2026-11-28 15:10:06'),
(12,3,'Approved','Notification sent to jenilo.ortega@cvsu.edu.ph: ','Admin/System','2026-11-28 15:10:08'),
(13,4,'Approved','Status updated by Officer (Janna Alyssa Balena): ','Janna Alyssa Balena','2026-11-30 07:50:45'),
(14,4,'Approved','Notification sent to ramoncolmenar575@gmail.com: ','Admin/System','2026-11-30 07:50:47'),
(15,9999,'Pending','Admin notification dispatched to janalysabln@gmail.com, officer@cvsu.edu.ph, admin@cvsu.edu.ph, annamaealmosa@gmail.com, soams@cvsu.edu.ph','System/EmailService','2026-11-30 08:40:40'),
(16,6,'Pending','Admin notification dispatched to janalysabln@gmail.com, officer@cvsu.edu.ph, admin@cvsu.edu.ph, annamaealmosa@gmail.com, soams@cvsu.edu.ph','System/EmailService','2026-11-30 09:00:58'),
(17,9999,'Pending','Admin notification dispatched to janalysabln@gmail.com, officer@cvsu.edu.ph, admin@cvsu.edu.ph, annamaealmosa@gmail.com, soams@cvsu.edu.ph','System/EmailService','2026-11-30 09:12:09'),
(18,8,'Pending','Admin notification dispatched to janalysabln@gmail.com, officer@cvsu.edu.ph, admin@cvsu.edu.ph, annamaealmosa@gmail.com, soams@cvsu.edu.ph','System/EmailService','2026-11-30 09:14:33'),
(19,9999,'Pending','Admin notification dispatched to janalysabln@gmail.com, officer@cvsu.edu.ph, admin@cvsu.edu.ph, annamaealmosa@gmail.com, soams@cvsu.edu.ph','System/EmailService','2026-11-30 09:16:15'),
(20,9999,'Pending','Admin notification dispatched to janalysabln@gmail.com, officer@cvsu.edu.ph, admin@cvsu.edu.ph, annamaealmosa@gmail.com, soams@cvsu.edu.ph','System/EmailService','2026-11-30 09:16:59'),
(21,9,'Pending','Admin notification dispatched to janalysabln@gmail.com, officer@cvsu.edu.ph, admin@cvsu.edu.ph, annamaealmosa@gmail.com, soams@cvsu.edu.ph','System/EmailService','2026-11-30 09:18:51'),
(22,9999,'Pending','Admin notification dispatched to janalysabln@gmail.com, officer@cvsu.edu.ph, admin@cvsu.edu.ph, annamaealmosa@gmail.com, soams@cvsu.edu.ph','System/EmailService','2026-11-30 09:20:48'),
(23,10,'Pending','Admin notification dispatched to janalysabln@gmail.com, officer@cvsu.edu.ph, admin@cvsu.edu.ph, annamaealmosa@gmail.com, soams@cvsu.edu.ph','System/EmailService','2026-11-30 09:22:39'),
(24,11,'Pending','Admin notification dispatched to janalysabln@gmail.com, officer@cvsu.edu.ph, admin@cvsu.edu.ph, annamaealmosa@gmail.com, soams@cvsu.edu.ph','System/EmailService','2026-11-30 09:23:38'),
(25,9999,'Pending','Admin notification dispatched to janalysabln@gmail.com, officer@cvsu.edu.ph, admin@cvsu.edu.ph, annamaealmosa@gmail.com, soams@cvsu.edu.ph','System/EmailService','2026-11-30 13:04:36');
/*!40000 ALTER TABLE `appointment_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `appointments`
--

DROP TABLE IF EXISTS `appointments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `appointments` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `student_id` varchar(50) DEFAULT NULL,
  `student_name` varchar(150) NOT NULL,
  `course` enum('BSCS','BSIT','HM','CRIMINOLOGY','EDUC') NOT NULL,
  `year_level` enum('1st Year','2nd Year','3rd Year','4th Year') NOT NULL,
  `documents` varchar(500) NOT NULL,
  `purpose` text NOT NULL,
  `appt_date` date NOT NULL,
  `appt_time` time NOT NULL,
  `status` enum('Pending','Approved','Ready for Pickup','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
  `remarks` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_appointments_student_id` (`student_id`),
  KEY `idx_appointments_date` (`appt_date`),
  KEY `fk_appointments_user` (`user_id`),
  CONSTRAINT `fk_appointments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `appointments`
--

LOCK TABLES `appointments` WRITE;
/*!40000 ALTER TABLE `appointments` DISABLE KEYS */;
INSERT INTO `appointments` VALUES
(1,1,'202511509','Janna Alyssa N/A Balena','BSCS','2nd Year','Others','purpose in applying work','2026-11-28','13:30:00','Pending','','2026-11-25 14:32:22','2026-11-28 13:57:57'),
(2,1,'202511509','Janna Alyssa N/A Balena','BSCS','2nd Year','Certificate of Enrollment','hinge','2026-11-27','16:58:00','Pending',NULL,'2026-11-27 08:53:34','2026-11-28 09:05:26'),
(3,10,'202511637','Jenilo Paborada Ortega','BSCS','2nd Year','Certificate of Enrollment','Kahit saan','2026-12-08','09:30:00','Approved','','2026-11-28 15:04:24','2026-11-28 15:10:06'),
(4,13,'202511579','ramon oros colmenar','BSCS','4th Year','Certificate of Enrollment, COG (Certificate of Grades)','d ko alam','2026-12-01','12:00:00','Approved','','2026-11-30 07:49:23','2026-11-30 07:50:45'),
(5,13,'202511579','ramon oros colmenar','BSCS','4th Year','Good Moral Certificate','signature','2027-01-04','10:00:00','Pending',NULL,'2026-11-30 08:10:05','2026-11-30 08:10:05'),
(6,13,'202511579','ramon oros colmenar','BSCS','4th Year','TOR (Transcript of Records)','wala lang','2026-12-01','13:30:00','Pending',NULL,'2026-11-30 08:43:46','2026-11-30 08:43:46'),
(7,13,'202511579','ramon oros colmenar','BSCS','4th Year','TOR (Transcript of Records)','wala lang','2026-12-01','13:30:00','Pending',NULL,'2026-11-30 08:58:57','2026-11-30 08:58:57'),
(8,13,'202511579','ramon oros colmenar','BSCS','4th Year','Diploma','notif','2026-12-10','16:30:00','Pending',NULL,'2026-11-30 09:14:16','2026-11-30 09:14:16'),
(9,13,'202511579','ramon oros colmenar','BSCS','4th Year','Diploma','hu','2026-12-15','14:30:00','Pending',NULL,'2026-11-30 09:18:34','2026-11-30 09:18:34'),
(10,13,'202511579','ramon oros colmenar','BSCS','4th Year','Diploma','wawa','2026-12-01','11:30:00','Pending',NULL,'2026-11-30 09:22:13','2026-11-30 09:22:13'),
(11,13,'202511579','ramon oros colmenar','BSCS','4th Year','COG (Certificate of Grades)','wlaawv','2026-12-02','11:00:00','Pending',NULL,'2026-11-30 09:23:14','2026-11-30 09:23:14');
/*!40000 ALTER TABLE `appointments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `contact_messages`
--

DROP TABLE IF EXISTS `contact_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `contact_messages` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `email` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `reply_message` text DEFAULT NULL,
  `replied_by` varchar(120) DEFAULT NULL,
  `replied_at` timestamp NULL DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `replied` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `contact_messages`
--

LOCK TABLES `contact_messages` WRITE;
/*!40000 ALTER TABLE `contact_messages` DISABLE KEYS */;
INSERT INTO `contact_messages` VALUES
(1,'Jenilo','jenilo.ortega@cvsu.edu.ph','Blehh🫢',NULL,NULL,NULL,1,1,'2026-11-28 15:17:28'),
(2,'Juan Test','juantest@cvsu.edu.ph','Testing SOAMS email notifications system',NULL,NULL,NULL,1,1,'2026-11-28 15:46:11'),
(3,'Eva','evabalena0228@gmail.com','Angas Ng website nyo',NULL,NULL,NULL,1,1,'2026-11-28 16:34:40'),
(4,'ramoncolmenar','ramoncolmenar575@gmail.com','di ako pinapansin ng registar feeling famous',NULL,NULL,NULL,1,1,'2026-11-30 07:52:41'),
(5,'ramon colmenar','ramoncolmenar575@gmail.com','babagal nyo','HAHAAH','Janna Alyssa Balena','2026-11-30 14:18:22',1,1,'2026-11-30 07:54:02');
/*!40000 ALTER TABLE `contact_messages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `email_logs`
--

DROP TABLE IF EXISTS `email_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `email_logs` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `recipient_email` varchar(150) NOT NULL,
  `recipient_name` varchar(120) DEFAULT NULL,
  `subject` varchar(255) NOT NULL,
  `status` enum('sent','failed','logged') NOT NULL DEFAULT 'logged',
  `error_info` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=56 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `email_logs`
--

LOCK TABLES `email_logs` WRITE;
/*!40000 ALTER TABLE `email_logs` DISABLE KEYS */;
INSERT INTO `email_logs` VALUES
(1,'janalysabln@gmail.com','Janna Alyssa Balena','🔔 [CvSU SOAMS] New Appointment: Juan Dela Cruz (November 30, 2026)','failed','Local PHP mail() returned false. To send live emails from XAMPP, configure Gmail SMTP or an Email API Key in Admin.','2026-11-30 08:40:32'),
(2,'officer@cvsu.edu.ph','CvSU Officer','🔔 [CvSU SOAMS] New Appointment: Juan Dela Cruz (November 30, 2026)','failed','Local PHP mail() returned false. To send live emails from XAMPP, configure Gmail SMTP or an Email API Key in Admin.','2026-11-30 08:40:34'),
(3,'admin@cvsu.edu.ph','System Administrator','🔔 [CvSU SOAMS] New Appointment: Juan Dela Cruz (November 30, 2026)','failed','Local PHP mail() returned false. To send live emails from XAMPP, configure Gmail SMTP or an Email API Key in Admin.','2026-11-30 08:40:36'),
(4,'annamaealmosa@gmail.com','Anna Mae Almosa','🔔 [CvSU SOAMS] New Appointment: Juan Dela Cruz (November 30, 2026)','failed','Local PHP mail() returned false. To send live emails from XAMPP, configure Gmail SMTP or an Email API Key in Admin.','2026-11-30 08:40:38'),
(5,'soams@cvsu.edu.ph','SOAMS Helpdesk','🔔 [CvSU SOAMS] New Appointment: Juan Dela Cruz (November 30, 2026)','failed','Local PHP mail() returned false. To send live emails from XAMPP, configure Gmail SMTP or an Email API Key in Admin.','2026-11-30 08:40:40'),
(6,'janalysabln@gmail.com','Janna Alyssa Balena','🔔 [CvSU SOAMS] New Appointment: ramon oros colmenar (December 01, 2026)','failed','Local PHP mail() returned false. To send live emails from XAMPP, configure Gmail SMTP or an Email API Key in Admin.','2026-11-30 09:00:50'),
(7,'officer@cvsu.edu.ph','CvSU Officer','🔔 [CvSU SOAMS] New Appointment: ramon oros colmenar (December 01, 2026)','failed','Local PHP mail() returned false. To send live emails from XAMPP, configure Gmail SMTP or an Email API Key in Admin.','2026-11-30 09:00:52'),
(8,'admin@cvsu.edu.ph','System Administrator','🔔 [CvSU SOAMS] New Appointment: ramon oros colmenar (December 01, 2026)','failed','Local PHP mail() returned false. To send live emails from XAMPP, configure Gmail SMTP or an Email API Key in Admin.','2026-11-30 09:00:54'),
(9,'annamaealmosa@gmail.com','Anna Mae Almosa','🔔 [CvSU SOAMS] New Appointment: ramon oros colmenar (December 01, 2026)','failed','Local PHP mail() returned false. To send live emails from XAMPP, configure Gmail SMTP or an Email API Key in Admin.','2026-11-30 09:00:56'),
(10,'soams@cvsu.edu.ph','SOAMS Helpdesk','🔔 [CvSU SOAMS] New Appointment: ramon oros colmenar (December 01, 2026)','failed','Local PHP mail() returned false. To send live emails from XAMPP, configure Gmail SMTP or an Email API Key in Admin.','2026-11-30 09:00:58'),
(11,'janalysabln@gmail.com','Janna Alyssa Balena','🔔 [CvSU SOAMS] New Appointment: Juan Dela Cruz (Test Booking) (December 01, 2026)','failed','Local PHP mail() returned false. To send live emails from XAMPP, configure Gmail SMTP or an Email API Key in Admin.','2026-11-30 09:12:01'),
(12,'officer@cvsu.edu.ph','CvSU Officer','🔔 [CvSU SOAMS] New Appointment: Juan Dela Cruz (Test Booking) (December 01, 2026)','failed','Local PHP mail() returned false. To send live emails from XAMPP, configure Gmail SMTP or an Email API Key in Admin.','2026-11-30 09:12:03'),
(13,'admin@cvsu.edu.ph','System Administrator','🔔 [CvSU SOAMS] New Appointment: Juan Dela Cruz (Test Booking) (December 01, 2026)','failed','Local PHP mail() returned false. To send live emails from XAMPP, configure Gmail SMTP or an Email API Key in Admin.','2026-11-30 09:12:05'),
(14,'annamaealmosa@gmail.com','Anna Mae Almosa','🔔 [CvSU SOAMS] New Appointment: Juan Dela Cruz (Test Booking) (December 01, 2026)','failed','Local PHP mail() returned false. To send live emails from XAMPP, configure Gmail SMTP or an Email API Key in Admin.','2026-11-30 09:12:07'),
(15,'soams@cvsu.edu.ph','SOAMS Helpdesk','🔔 [CvSU SOAMS] New Appointment: Juan Dela Cruz (Test Booking) (December 01, 2026)','failed','Local PHP mail() returned false. To send live emails from XAMPP, configure Gmail SMTP or an Email API Key in Admin.','2026-11-30 09:12:09'),
(16,'janalysabln@gmail.com','Janna Alyssa Balena','🔔 [CvSU SOAMS] New Appointment: ramon colmenar (December 10, 2026)','failed','SMTP Error: Could not authenticate.','2026-11-30 09:14:20'),
(17,'officer@cvsu.edu.ph','CvSU Officer','🔔 [CvSU SOAMS] New Appointment: ramon colmenar (December 10, 2026)','failed','SMTP Error: Could not authenticate.','2026-11-30 09:14:24'),
(18,'admin@cvsu.edu.ph','System Administrator','🔔 [CvSU SOAMS] New Appointment: ramon colmenar (December 10, 2026)','failed','SMTP Error: Could not authenticate.','2026-11-30 09:14:26'),
(19,'annamaealmosa@gmail.com','Anna Mae Almosa','🔔 [CvSU SOAMS] New Appointment: ramon colmenar (December 10, 2026)','failed','SMTP Error: Could not authenticate.','2026-11-30 09:14:29'),
(20,'soams@cvsu.edu.ph','SOAMS Helpdesk','🔔 [CvSU SOAMS] New Appointment: ramon colmenar (December 10, 2026)','failed','SMTP Error: Could not authenticate.','2026-11-30 09:14:33'),
(21,'janalysabln@gmail.com','Janna Alyssa Balena','🔔 [CvSU SOAMS] New Appointment: Juan Dela Cruz (Test Booking) (December 01, 2026)','failed','SMTP Error: Could not authenticate.','2026-11-30 09:16:03'),
(22,'officer@cvsu.edu.ph','CvSU Officer','🔔 [CvSU SOAMS] New Appointment: Juan Dela Cruz (Test Booking) (December 01, 2026)','failed','SMTP Error: Could not authenticate.','2026-11-30 09:16:06'),
(23,'admin@cvsu.edu.ph','System Administrator','🔔 [CvSU SOAMS] New Appointment: Juan Dela Cruz (Test Booking) (December 01, 2026)','failed','SMTP Error: Could not authenticate.','2026-11-30 09:16:09'),
(24,'annamaealmosa@gmail.com','Anna Mae Almosa','🔔 [CvSU SOAMS] New Appointment: Juan Dela Cruz (Test Booking) (December 01, 2026)','failed','SMTP Error: Could not authenticate.','2026-11-30 09:16:12'),
(25,'soams@cvsu.edu.ph','SOAMS Helpdesk','🔔 [CvSU SOAMS] New Appointment: Juan Dela Cruz (Test Booking) (December 01, 2026)','failed','SMTP Error: Could not authenticate.','2026-11-30 09:16:15'),
(26,'janalysabln@gmail.com','Janna Alyssa Balena','🔔 [CvSU SOAMS] New Appointment: Juan Dela Cruz (Test Booking) (December 01, 2026)','sent','Delivered via PHPMailer (smtp.gmail.com)','2026-11-30 09:16:39'),
(27,'officer@cvsu.edu.ph','CvSU Officer','🔔 [CvSU SOAMS] New Appointment: Juan Dela Cruz (Test Booking) (December 01, 2026)','sent','Delivered via PHPMailer (smtp.gmail.com)','2026-11-30 09:16:44'),
(28,'admin@cvsu.edu.ph','System Administrator','🔔 [CvSU SOAMS] New Appointment: Juan Dela Cruz (Test Booking) (December 01, 2026)','sent','Delivered via PHPMailer (smtp.gmail.com)','2026-11-30 09:16:49'),
(29,'annamaealmosa@gmail.com','Anna Mae Almosa','🔔 [CvSU SOAMS] New Appointment: Juan Dela Cruz (Test Booking) (December 01, 2026)','sent','Delivered via PHPMailer (smtp.gmail.com)','2026-11-30 09:16:54'),
(30,'soams@cvsu.edu.ph','SOAMS Helpdesk','🔔 [CvSU SOAMS] New Appointment: Juan Dela Cruz (Test Booking) (December 01, 2026)','sent','Delivered via PHPMailer (smtp.gmail.com)','2026-11-30 09:16:59'),
(31,'janalysabln@gmail.com','Janna Alyssa Balena','🔔 [CvSU SOAMS] New Appointment: ramon colmenar (December 15, 2026)','failed','SMTP Error: Could not authenticate.','2026-11-30 09:18:38'),
(32,'officer@cvsu.edu.ph','CvSU Officer','🔔 [CvSU SOAMS] New Appointment: ramon colmenar (December 15, 2026)','failed','SMTP Error: Could not authenticate.','2026-11-30 09:18:41'),
(33,'admin@cvsu.edu.ph','System Administrator','🔔 [CvSU SOAMS] New Appointment: ramon colmenar (December 15, 2026)','failed','SMTP Error: Could not authenticate.','2026-11-30 09:18:45'),
(34,'annamaealmosa@gmail.com','Anna Mae Almosa','🔔 [CvSU SOAMS] New Appointment: ramon colmenar (December 15, 2026)','failed','SMTP Error: Could not authenticate.','2026-11-30 09:18:48'),
(35,'soams@cvsu.edu.ph','SOAMS Helpdesk','🔔 [CvSU SOAMS] New Appointment: ramon colmenar (December 15, 2026)','failed','SMTP Error: Could not authenticate.','2026-11-30 09:18:51'),
(36,'janalysabln@gmail.com','Janna Alyssa Balena','🔔 [CvSU SOAMS] New Appointment: Juan Dela Cruz (Test Booking) (December 01, 2026)','failed','SMTP Error: Could not authenticate.','2026-11-30 09:20:35'),
(37,'officer@cvsu.edu.ph','CvSU Officer','🔔 [CvSU SOAMS] New Appointment: Juan Dela Cruz (Test Booking) (December 01, 2026)','failed','SMTP Error: Could not authenticate.','2026-11-30 09:20:39'),
(38,'admin@cvsu.edu.ph','System Administrator','🔔 [CvSU SOAMS] New Appointment: Juan Dela Cruz (Test Booking) (December 01, 2026)','failed','SMTP Error: Could not authenticate.','2026-11-30 09:20:42'),
(39,'annamaealmosa@gmail.com','Anna Mae Almosa','🔔 [CvSU SOAMS] New Appointment: Juan Dela Cruz (Test Booking) (December 01, 2026)','failed','SMTP Error: Could not authenticate.','2026-11-30 09:20:45'),
(40,'soams@cvsu.edu.ph','SOAMS Helpdesk','🔔 [CvSU SOAMS] New Appointment: Juan Dela Cruz (Test Booking) (December 01, 2026)','failed','SMTP Error: Could not authenticate.','2026-11-30 09:20:48'),
(41,'janalysabln@gmail.com','Janna Alyssa Balena','🔔 [CvSU SOAMS] New Appointment: ramon colmenar (December 01, 2026)','sent','Delivered via PHPMailer (smtp.gmail.com)','2026-11-30 09:22:18'),
(42,'officer@cvsu.edu.ph','CvSU Officer','🔔 [CvSU SOAMS] New Appointment: ramon colmenar (December 01, 2026)','sent','Delivered via PHPMailer (smtp.gmail.com)','2026-11-30 09:22:23'),
(43,'admin@cvsu.edu.ph','System Administrator','🔔 [CvSU SOAMS] New Appointment: ramon colmenar (December 01, 2026)','sent','Delivered via PHPMailer (smtp.gmail.com)','2026-11-30 09:22:28'),
(44,'annamaealmosa@gmail.com','Anna Mae Almosa','🔔 [CvSU SOAMS] New Appointment: ramon colmenar (December 01, 2026)','sent','Delivered via PHPMailer (smtp.gmail.com)','2026-11-30 09:22:34'),
(45,'soams@cvsu.edu.ph','SOAMS Helpdesk','🔔 [CvSU SOAMS] New Appointment: ramon colmenar (December 01, 2026)','sent','Delivered via PHPMailer (smtp.gmail.com)','2026-11-30 09:22:39'),
(46,'janalysabln@gmail.com','Janna Alyssa Balena','🔔 [CvSU SOAMS] New Appointment: ramon colmenar (December 02, 2026)','sent','Delivered via PHPMailer (smtp.gmail.com)','2026-11-30 09:23:19'),
(47,'officer@cvsu.edu.ph','CvSU Officer','🔔 [CvSU SOAMS] New Appointment: ramon colmenar (December 02, 2026)','sent','Delivered via PHPMailer (smtp.gmail.com)','2026-11-30 09:23:24'),
(48,'admin@cvsu.edu.ph','System Administrator','🔔 [CvSU SOAMS] New Appointment: ramon colmenar (December 02, 2026)','sent','Delivered via PHPMailer (smtp.gmail.com)','2026-11-30 09:23:29'),
(49,'annamaealmosa@gmail.com','Anna Mae Almosa','🔔 [CvSU SOAMS] New Appointment: ramon colmenar (December 02, 2026)','sent','Delivered via PHPMailer (smtp.gmail.com)','2026-11-30 09:23:33'),
(50,'soams@cvsu.edu.ph','SOAMS Helpdesk','🔔 [CvSU SOAMS] New Appointment: ramon colmenar (December 02, 2026)','sent','Delivered via PHPMailer (smtp.gmail.com)','2026-11-30 09:23:38'),
(51,'janalysabln@gmail.com','Janna Alyssa Balena','🔔 [CvSU SOAMS] New Appointment: Juan Dela Cruz (Test Booking) (December 01, 2026)','sent','Delivered via PHPMailer (smtp.gmail.com)','2026-11-30 13:04:12'),
(52,'officer@cvsu.edu.ph','CvSU Officer','🔔 [CvSU SOAMS] New Appointment: Juan Dela Cruz (Test Booking) (December 01, 2026)','sent','Delivered via PHPMailer (smtp.gmail.com)','2026-11-30 13:04:19'),
(53,'admin@cvsu.edu.ph','System Administrator','🔔 [CvSU SOAMS] New Appointment: Juan Dela Cruz (Test Booking) (December 01, 2026)','sent','Delivered via PHPMailer (smtp.gmail.com)','2026-11-30 13:04:25'),
(54,'annamaealmosa@gmail.com','Anna Mae Almosa','🔔 [CvSU SOAMS] New Appointment: Juan Dela Cruz (Test Booking) (December 01, 2026)','sent','Delivered via PHPMailer (smtp.gmail.com)','2026-11-30 13:04:31'),
(55,'soams@cvsu.edu.ph','SOAMS Helpdesk','🔔 [CvSU SOAMS] New Appointment: Juan Dela Cruz (Test Booking) (December 01, 2026)','sent','Delivered via PHPMailer (smtp.gmail.com)','2026-11-30 13:04:36');
/*!40000 ALTER TABLE `email_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `system_settings`
--

DROP TABLE IF EXISTS `system_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `system_settings` (
  `setting_key` varchar(64) NOT NULL,
  `setting_value` text NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `system_settings`
--

LOCK TABLES `system_settings` WRITE;
/*!40000 ALTER TABLE `system_settings` DISABLE KEYS */;
INSERT INTO `system_settings` VALUES
('announcement','Welcome to CvSU Bacoor SOAMS! Appointments are available Monday to Friday, 8:00 AM to 5:00 PM.','Public banner announcement','2026-11-28 09:05:26'),
('lunch_break_end','13:00','Lunch break end','2026-11-28 09:05:26'),
('lunch_break_start','12:00','Lunch break start','2026-11-28 09:05:26'),
('mail_api_key','ztwm tabk comk mdqr','API Key for Resend or Brevo email service','2026-11-30 09:16:16'),
('mail_enabled','1','Enable automated email notifications for appointments','2026-11-30 08:30:58'),
('mail_from_email','soams@cvsu.edu.ph','From Email Address','2026-11-30 08:30:58'),
('mail_from_name','CvSU Bacoor SOAMS Office','From Sender Name','2026-11-30 08:30:58'),
('mail_method','auto','Email sending method: auto, api_resend, api_brevo, smtp, native','2026-11-30 09:21:07'),
('max_appointments_per_slot','3','Maximum student appointments per 30-min slot','2026-11-28 09:05:26'),
('operating_hours_end','17:00','Office closing time','2026-11-28 09:05:26'),
('operating_hours_start','08:00','Office opening time','2026-11-28 09:05:26'),
('smtp_encryption','tls','SMTP Encryption (tls or ssl)','2026-11-30 08:30:58'),
('smtp_host','smtp.gmail.com','SMTP Server Host','2026-11-30 08:30:58'),
('smtp_password','ztwm tabk comk mdqr','SMTP Password / 16-character Google App Password','2026-11-30 09:13:03'),
('smtp_port','587','SMTP Port (587 for TLS, 465 for SSL)','2026-11-30 08:30:58'),
('smtp_secure','tls',NULL,'2026-11-30 15:46:15'),
('smtp_username','janalysabln@gmail.com','SMTP Username / Gmail Address','2026-11-30 09:21:30');
/*!40000 ALTER TABLE `system_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `first_name` varchar(60) NOT NULL,
  `middle_name` varchar(60) DEFAULT NULL,
  `last_name` varchar(60) NOT NULL,
  `student_id` varchar(50) DEFAULT NULL,
  `course` enum('BSCS','BSIT','HM','CRIMINOLOGY','EDUC') NOT NULL,
  `year_level` enum('1st Year','2nd Year','3rd Year','4th Year') NOT NULL,
  `student_type` enum('Regular','Irregular') NOT NULL,
  `enrollment` enum('Enrolled','Not enrolled') NOT NULL,
  `email` varchar(150) NOT NULL,
  `email_type` enum('Personal email','CvSU email') NOT NULL,
  `password_hash` varchar(255) DEFAULT NULL,
  `role` enum('student','officer','faculty','admin','staff','registrar') NOT NULL DEFAULT 'student',
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_student_id` (`student_id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES
(1,'Janna Alyssa','N/A','Balena','202511509','BSIT','4th Year','Irregular','Enrolled','janalysabln@gmail.com','Personal email','$2y$10$e7ljdj3yEQ.fPsVC4O5MMObwPJsf9DVGY.TxshLLH9tmRggXpLSXq','officer','active','2026-11-25 14:30:39','2026-11-30 15:46:15'),
(2,'Danaya Mae','Beltran','Rosillo','202511613','BSCS','2nd Year','Regular','Enrolled','haha@cvsu.edu.ph','CvSU email',NULL,'student','active','2026-11-27 06:30:06','2026-11-28 14:57:31'),
(3,'CvSU','Org','Officer','OFFICER-001','BSCS','3rd Year','Regular','Enrolled','officer@cvsu.edu.ph','CvSU email','$2y$10$e7ljdj3yEQ.fPsVC4O5MMObwPJsf9DVGY.TxshLLH9tmRggXpLSXq','officer','active','2026-11-28 09:05:26','2026-11-30 15:46:15'),
(5,'System','Main','Administrator','ADMIN-001','BSIT','4th Year','Regular','Enrolled','admin@cvsu.edu.ph','CvSU email','$2y$10$e7ljdj3yEQ.fPsVC4O5MMObwPJsf9DVGY.TxshLLH9tmRggXpLSXq','admin','active','2026-11-28 09:05:26','2026-11-30 15:46:15'),
(7,'Anna Mae','Boslon','Almosa','202511519','BSCS','4th Year','Regular','Enrolled','annamaealmosa@gmail.com','Personal email','$2y$10$e7ljdj3yEQ.fPsVC4O5MMObwPJsf9DVGY.TxshLLH9tmRggXpLSXq','officer','active','2026-11-28 09:39:49','2026-11-30 15:46:15'),
(8,'Prof. Adviser','Faculty','Teacher','FACULTY-001','BSCS','4th Year','Regular','Enrolled','faculty@cvsu.edu.ph','CvSU email',NULL,'faculty','active','2026-11-28 09:53:26','2026-11-28 09:53:26'),
(10,'Jenilo','Paborada','Ortega','202511637','BSCS','2nd Year','Regular','Enrolled','jenilo.ortega@cvsu.edu.ph','CvSU email',NULL,'student','active','2026-11-28 14:53:50','2026-11-28 14:57:21'),
(11,'SOAMS','Official','Helpdesk','SOAMS-OFFICIAL','BSCS','4th Year','Regular','Enrolled','soams@cvsu.edu.ph','CvSU email','$2y$10$e7ljdj3yEQ.fPsVC4O5MMObwPJsf9DVGY.TxshLLH9tmRggXpLSXq','officer','active','2026-11-28 15:28:56','2026-11-30 15:46:15'),
(12,'Eva',NULL,'Balena','202310021','EDUC','1st Year','Irregular','Not enrolled','evabalena0228@gmail.com','Personal email',NULL,'student','active','2026-11-28 16:30:55','2026-11-28 16:33:02'),
(13,'ramon','oros','colmenar','202511579','BSCS','4th Year','Regular','Enrolled','ramoncolmenar575@gmail.com','Personal email',NULL,'student','active','2026-11-30 07:46:30','2026-11-30 07:48:00');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'soams_fresh'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-01 11:54:41
