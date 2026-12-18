-- MySQL dump 10.13  Distrib 8.0.32, for Win64 (x86_64)
--
-- Host: localhost    Database: aptech_erp
-- ------------------------------------------------------
-- Server version	8.0.32

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `access_applications`
--

DROP TABLE IF EXISTS `access_applications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `access_applications` (
  `id` int NOT NULL AUTO_INCREMENT,
  `full_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `employee_id` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unit` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `designation` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `department` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci,
  `profile_photo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('pending','approved','rejected') COLLATE utf8mb4_unicode_ci DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `access_applications`
--

LOCK TABLES `access_applications` WRITE;
/*!40000 ALTER TABLE `access_applications` DISABLE KEYS */;
INSERT INTO `access_applications` VALUES (1,'tast1','test@testing.com','2314','Factory 1','executive','MIS','Testing','uploads/profiles/6976d8c5c45f2.png','approved','2026-01-26 03:00:21','2026-01-26 05:10:16'),(2,'Test1','test1@example.com','1025','Factory 1','Officer','MIS','Test','uploads/profiles/6977600416e24.png','approved','2026-01-26 12:37:24','2026-01-26 06:39:44'),(3,'User 2','test@example.com','1026','Factory 1','Officer','MIS','Test',NULL,'approved','2026-01-30 11:50:30','2026-01-30 06:12:53'),(4,'Test Applicant','test.applicant@example.com','EMP123','Factory 1','Worker','Production','New hire',NULL,'approved','2026-01-30 11:58:49','2026-01-30 06:03:03'),(5,'Rubel Ahmed','rubel.mis@aptechdesingsltd.com','097050476','Factory 1','Asst. Manager','MIS','Data Monitoring and Data Entry',NULL,'approved','2026-10-26 10:56:58','2026-10-26 04:57:59');
/*!40000 ALTER TABLE `access_applications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `accounts`
--

DROP TABLE IF EXISTS `accounts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `accounts` (
  `account_id` int NOT NULL AUTO_INCREMENT,
  `account_code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `parent_id` int DEFAULT NULL,
  `account_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_group` tinyint(1) DEFAULT '0',
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `opening_balance` decimal(15,2) DEFAULT '0.00',
  PRIMARY KEY (`account_id`),
  UNIQUE KEY `account_code` (`account_code`),
  KEY `fk_account_parent` (`parent_id`),
  CONSTRAINT `fk_account_parent` FOREIGN KEY (`parent_id`) REFERENCES `accounts` (`account_id`)
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `accounts`
--

LOCK TABLES `accounts` WRITE;
/*!40000 ALTER TABLE `accounts` DISABLE KEYS */;
INSERT INTO `accounts` VALUES (1,'1000',NULL,'Assets','Asset',1,'active',NULL,'2026-01-29 18:06:40','2026-01-29 18:06:40',0.00),(2,'2000',NULL,'Liabilities','Liability',1,'active',NULL,'2026-01-29 18:06:40','2026-01-29 18:06:40',0.00),(3,'3000',NULL,'Income','Revenue',1,'active',NULL,'2026-01-29 18:06:40','2026-01-29 18:06:40',0.00),(4,'4000',NULL,'Expenses','Expense',1,'active',NULL,'2026-01-29 18:06:40','2026-01-29 18:06:40',0.00),(13,'1100',1,'Current Assets','Asset',1,'active',NULL,'2026-01-29 18:09:19','2026-01-29 18:09:19',0.00),(14,'1200',1,'Fixed Assets','Asset',1,'active',NULL,'2026-01-29 18:09:19','2026-01-29 18:09:19',0.00),(15,'2100',2,'Current Liabilities','Liability',1,'active',NULL,'2026-01-29 18:09:19','2026-01-29 18:09:19',0.00),(16,'4100',4,'Direct Expenses','Expense',1,'active',NULL,'2026-01-29 18:09:19','2026-01-29 18:09:19',0.00),(17,'4200',4,'Indirect Expenses','Expense',1,'active',NULL,'2026-01-29 18:09:19','2026-01-29 18:09:19',0.00),(18,'1110',13,'Cash-in-hand','Asset',1,'active',NULL,'2026-01-29 18:09:19','2026-01-29 18:09:19',0.00),(19,'1120',13,'Bank Accounts','Asset',1,'active',NULL,'2026-01-29 18:09:19','2026-01-29 18:09:19',0.00),(20,'4210',17,'Office Rent','Expense',0,'active',NULL,'2026-01-29 12:42:16','2026-01-29 18:42:16',0.00),(21,'1111',18,'Petty Cash','Asset',0,'active',NULL,'2026-01-29 12:50:35','2026-01-29 18:50:35',0.00),(22,'1005',18,'Petty Cash','Asset',0,'active',NULL,'2026-01-29 12:58:23','2026-01-29 18:58:23',0.00);
/*!40000 ALTER TABLE `accounts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `accounts_payable`
--

DROP TABLE IF EXISTS `accounts_payable`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `accounts_payable` (
  `payable_id` int NOT NULL AUTO_INCREMENT,
  `vendor_id` int DEFAULT NULL,
  `po_id` int DEFAULT NULL,
  `voucher_id` int DEFAULT NULL,
  `control_account_id` int DEFAULT NULL COMMENT 'liability account; null = supplier payables',
  `bill_number` varchar(50) NOT NULL,
  `bill_date` date DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `total_amount` decimal(15,2) DEFAULT NULL,
  `paid_amount` decimal(15,2) DEFAULT '0.00',
  `due_amount` decimal(15,2) GENERATED ALWAYS AS ((`total_amount` - `paid_amount`)) STORED,
  `payment_date` date DEFAULT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `bank_account_id` int DEFAULT NULL,
  `notes` text,
  `status` enum('pending','partial','paid','overdue') DEFAULT 'pending',
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`payable_id`),
  UNIQUE KEY `bill_number` (`bill_number`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `accounts_payable`
--

LOCK TABLES `accounts_payable` WRITE;
/*!40000 ALTER TABLE `accounts_payable` DISABLE KEYS */;
INSERT INTO `accounts_payable` (`payable_id`, `vendor_id`, `po_id`, `bill_number`, `bill_date`, `due_date`, `total_amount`, `paid_amount`, `payment_date`, `payment_method`, `bank_account_id`, `notes`, `status`, `created_by`, `updated_by`, `created_at`, `updated_at`) VALUES (1,1,NULL,'BIL-YRN-9812','2026-07-02','2026-08-02',64000.00,0.00,NULL,NULL,NULL,NULL,'pending',NULL,NULL,'2026-08-11 03:23:42','2026-08-11 03:23:42'),(2,1,NULL,'BIL-ACC-1102','2026-06-20','2026-07-20',18500.00,18500.00,NULL,NULL,NULL,NULL,'paid',NULL,NULL,'2026-08-11 03:23:42','2026-08-11 03:23:42'),(3,1,NULL,'BIL-FAB-3341','2026-07-12','2026-08-12',42000.00,20000.00,NULL,NULL,NULL,NULL,'partial',NULL,NULL,'2026-08-11 03:23:42','2026-08-11 03:23:42');
/*!40000 ALTER TABLE `accounts_payable` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `accounts_receivable`
--

DROP TABLE IF EXISTS `accounts_receivable`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `accounts_receivable` (
  `receivable_id` int NOT NULL AUTO_INCREMENT,
  `buyer_id` int DEFAULT NULL,
  `customer_id` int DEFAULT NULL,
  `invoice_number` varchar(50) NOT NULL,
  `invoice_date` date DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `amount` decimal(15,2) DEFAULT NULL,
  `tax_amount` decimal(15,2) DEFAULT '0.00',
  `total_amount` decimal(15,2) DEFAULT NULL,
  `payment_amount` decimal(15,2) DEFAULT '0.00',
  `paid_amount` decimal(15,2) DEFAULT '0.00',
  `due_amount` decimal(15,2) GENERATED ALWAYS AS ((`total_amount` - `paid_amount`)) STORED,
  `payment_date` date DEFAULT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `bank_account_id` int DEFAULT NULL,
  `reference_number` varchar(50) DEFAULT NULL,
  `reference_type` varchar(50) DEFAULT NULL,
  `reference_id` int DEFAULT NULL,
  `category` varchar(50) DEFAULT NULL,
  `payment_terms` text,
  `description` text,
  `notes` text,
  `status` enum('pending','partial','paid','overdue') DEFAULT 'pending',
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL,
  `received_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`receivable_id`),
  UNIQUE KEY `invoice_number` (`invoice_number`),
  KEY `buyer_id` (`buyer_id`),
  CONSTRAINT `accounts_receivable_ibfk_1` FOREIGN KEY (`buyer_id`) REFERENCES `buyers` (`buyer_id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `accounts_receivable`
--

LOCK TABLES `accounts_receivable` WRITE;
/*!40000 ALTER TABLE `accounts_receivable` DISABLE KEYS */;
INSERT INTO `accounts_receivable` (`receivable_id`, `buyer_id`, `invoice_number`, `invoice_date`, `due_date`, `amount`, `tax_amount`, `total_amount`, `payment_amount`, `paid_amount`, `payment_date`, `payment_method`, `bank_account_id`, `reference_number`, `reference_type`, `reference_id`, `category`, `payment_terms`, `description`, `notes`, `status`, `created_by`, `updated_by`, `received_by`, `created_at`, `updated_at`) VALUES (1,7,'INV-2026-001','2026-07-01','2026-07-31',125000.00,0.00,125000.00,0.00,50000.00,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'partial',NULL,NULL,NULL,'2026-08-11 03:23:42','2026-08-11 03:23:42'),(2,7,'INV-2026-002','2026-07-10','2026-08-10',84000.00,0.00,84000.00,0.00,0.00,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'pending',NULL,NULL,NULL,'2026-08-11 03:23:42','2026-08-11 03:23:42'),(3,7,'INV-2026-003','2026-06-15','2026-07-15',62000.00,0.00,62000.00,0.00,62000.00,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'paid',NULL,NULL,NULL,'2026-08-11 03:23:42','2026-08-11 03:23:42');
/*!40000 ALTER TABLE `accounts_receivable` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `attendance`
--

DROP TABLE IF EXISTS `attendance`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `attendance` (
  `id` int NOT NULL AUTO_INCREMENT,
  `employee_id` int NOT NULL,
  `department_id` int DEFAULT NULL,
  `date` date NOT NULL,
  `check_in` time DEFAULT NULL,
  `check_out` time DEFAULT NULL,
  `late_minutes` int DEFAULT '0',
  `overtime_hours` decimal(5,2) DEFAULT '0.00',
  `status` enum('Present','Absent','Leave','Late','Holiday') COLLATE utf8mb4_unicode_ci DEFAULT 'Present',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_date` (`date`),
  KEY `idx_employee` (`employee_id`),
  KEY `idx_department` (`department_id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `attendance`
--

LOCK TABLES `attendance` WRITE;
/*!40000 ALTER TABLE `attendance` DISABLE KEYS */;
INSERT INTO `attendance` VALUES (1,1,3,'2026-10-30','08:00:00','17:00:00',0,0.00,'Present','',NULL,'2026-10-30 04:13:54','2026-10-30 10:13:54'),(2,1,3,'2026-10-30','08:00:00','17:00:00',0,0.00,'Present','',1,'2026-10-30 04:17:22','2026-10-30 10:17:22'),(3,1,NULL,'2026-10-25','08:05:00','17:15:00',0,0.00,'Present',NULL,NULL,'2026-10-30 10:17:23','2026-10-30 10:17:23'),(4,1,3,'2026-10-30','08:00:00','17:00:00',0,0.00,'Present','',1,'2026-10-30 04:19:37','2026-10-30 10:19:37'),(5,1,NULL,'2026-10-25','08:05:00','17:15:00',0,0.00,'Present',NULL,NULL,'2026-10-30 10:19:38','2026-10-30 10:19:38'),(6,1,3,'2026-10-30','08:00:00','17:00:00',0,0.00,'Present','',1,'2026-10-30 04:30:31','2026-10-30 10:30:31'),(7,1,NULL,'2026-10-25','08:05:00','17:15:00',0,0.00,'Present',NULL,NULL,'2026-10-30 10:30:31','2026-10-30 10:30:31'),(8,1,3,'2026-10-30','08:00:00','17:00:00',0,0.00,'Present','',1,'2026-10-30 04:31:04','2026-10-30 10:31:04'),(9,1,NULL,'2026-10-25','08:05:00','17:15:00',0,0.00,'Present',NULL,NULL,'2026-10-30 10:31:05','2026-10-30 10:31:05');
/*!40000 ALTER TABLE `attendance` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `attendance_records`
--

DROP TABLE IF EXISTS `attendance_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `attendance_records` (
  `attendance_id` int NOT NULL AUTO_INCREMENT,
  `employee_id` int DEFAULT NULL,
  `attendance_date` date NOT NULL,
  `check_in_time` time DEFAULT NULL,
  `check_out_time` time DEFAULT NULL,
  `attendance_status` enum('present','absent','late','half_day','leave') DEFAULT 'present',
  `remarks` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`attendance_id`),
  UNIQUE KEY `unique_attendance` (`employee_id`,`attendance_date`),
  CONSTRAINT `attendance_records_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`employee_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `attendance_records`
--

LOCK TABLES `attendance_records` WRITE;
/*!40000 ALTER TABLE `attendance_records` DISABLE KEYS */;
/*!40000 ALTER TABLE `attendance_records` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `attendance_transfers`
--

DROP TABLE IF EXISTS `attendance_transfers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `attendance_transfers` (
  `transfer_id` int NOT NULL AUTO_INCREMENT,
  `source_date` date NOT NULL,
  `target_date` date NOT NULL,
  `department_id` int DEFAULT NULL,
  `status` enum('completed','pending') DEFAULT 'completed',
  `transferred_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`transfer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `attendance_transfers`
--

LOCK TABLES `attendance_transfers` WRITE;
/*!40000 ALTER TABLE `attendance_transfers` DISABLE KEYS */;
/*!40000 ALTER TABLE `attendance_transfers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_logs` (
  `log_id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `action` varchar(50) NOT NULL,
  `entity_type` varchar(50) DEFAULT NULL,
  `entity_id` int DEFAULT NULL,
  `description` text,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text,
  `timestamp` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`log_id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_timestamp` (`timestamp`),
  KEY `idx_entity` (`entity_type`,`entity_id`),
  CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bank_information`
--

DROP TABLE IF EXISTS `bank_information`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bank_information` (
  `bank_id` int NOT NULL AUTO_INCREMENT,
  `bank_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `account_number` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `branch_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `swift_code` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `contact_person` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('Active','Inactive') COLLATE utf8mb4_unicode_ci DEFAULT 'Active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`bank_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bank_information`
--

LOCK TABLES `bank_information` WRITE;
/*!40000 ALTER TABLE `bank_information` DISABLE KEYS */;
INSERT INTO `bank_information` VALUES (1,'Standard Chartered Bank','1020304050601','Gulshan-2 Branch, Dhaka','SCBLBDDX',NULL,NULL,NULL,NULL,'Active','2026-08-11 03:23:35','2026-08-11 03:23:35'),(2,'Islami Bank Bangladesh Ltd','2050123456789','Motijheel Corporate Branch','IBBLBDDH',NULL,NULL,NULL,NULL,'Active','2026-08-11 03:23:35','2026-08-11 03:23:35'),(3,'Eastern Bank PLC','1011040892301','Uttara Branch, Dhaka','EBLNDDH',NULL,NULL,NULL,NULL,'Active','2026-08-11 03:23:35','2026-08-11 03:23:35'),(4,'HSBC Bangladesh','001098234001','Management Office, Gulshan','HSBCBDDH',NULL,NULL,NULL,NULL,'Active','2026-08-11 03:23:35','2026-08-11 03:23:35');
/*!40000 ALTER TABLE `bank_information` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bom`
--

DROP TABLE IF EXISTS `bom`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bom` (
  `bom_id` int NOT NULL AUTO_INCREMENT,
  `bom_code` varchar(50) DEFAULT NULL,
  `style_id` int NOT NULL,
  `bom_version` varchar(20) DEFAULT NULL,
  `description` text,
  `status` enum('draft','approved','obsolete') DEFAULT 'draft',
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`bom_id`),
  UNIQUE KEY `bom_code` (`bom_code`),
  KEY `style_id` (`style_id`),
  CONSTRAINT `bom_ibfk_1` FOREIGN KEY (`style_id`) REFERENCES `styles` (`style_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bom`
--

LOCK TABLES `bom` WRITE;
/*!40000 ALTER TABLE `bom` DISABLE KEYS */;
/*!40000 ALTER TABLE `bom` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bom_components`
--

DROP TABLE IF EXISTS `bom_components`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bom_components` (
  `component_id` int NOT NULL AUTO_INCREMENT,
  `bom_id` int NOT NULL,
  `item_name` varchar(200) NOT NULL,
  `item_code` varchar(50) DEFAULT NULL,
  `material_name` varchar(200) DEFAULT NULL,
  `material_code` varchar(50) DEFAULT NULL,
  `quantity` decimal(10,3) DEFAULT NULL,
  `unit` varchar(20) DEFAULT NULL,
  `unit_price` decimal(10,2) DEFAULT NULL,
  `unit_cost` decimal(10,2) DEFAULT NULL,
  `total_price` decimal(12,2) DEFAULT NULL,
  `total_cost` decimal(12,2) DEFAULT NULL,
  `supplier` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`component_id`),
  KEY `bom_id` (`bom_id`),
  CONSTRAINT `bom_components_boms_fk` FOREIGN KEY (`bom_id`) REFERENCES `boms` (`bom_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bom_components`
--

LOCK TABLES `bom_components` WRITE;
/*!40000 ALTER TABLE `bom_components` DISABLE KEYS */;
/*!40000 ALTER TABLE `bom_components` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `btb_lc_bills`
--

DROP TABLE IF EXISTS `btb_lc_bills`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `btb_lc_bills` (
  `bill_id` int NOT NULL AUTO_INCREMENT,
  `lc_id` int NOT NULL,
  `bill_no` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'supplier invoice / bank bill reference; the payable''s bill number',
  `bill_amount` decimal(15,2) NOT NULL,
  `rate` decimal(15,6) NOT NULL DEFAULT '1.000000' COMMENT 'base currency per unit of the L/C currency, at acceptance',
  `base_amount` decimal(15,2) DEFAULT NULL COMMENT 'bill_amount x rate: the payable',
  `fx_difference` decimal(15,2) NOT NULL DEFAULT '0.00' COMMENT 'exchange loss (+) / gain (-) on its payments',
  `docs_received_date` date NOT NULL,
  `status` enum('received','accepted','refused') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'received',
  `acceptance_date` date DEFAULT NULL,
  `maturity_date` date DEFAULT NULL,
  `debit_account_id` int DEFAULT NULL COMMENT 'inventory or expense account the bill is booked to',
  `payable_id` int DEFAULT NULL COMMENT 'accounts_payable row posted on acceptance',
  `refuse_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `accepted_by` int DEFAULT NULL,
  PRIMARY KEY (`bill_id`),
  UNIQUE KEY `uq_btb_bill_no` (`bill_no`),
  KEY `idx_btb_bill_lc` (`lc_id`),
  KEY `idx_btb_bill_maturity` (`status`,`maturity_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `btb_lc_bookings`
--

DROP TABLE IF EXISTS `btb_lc_bookings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `btb_lc_bookings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `lc_id` int NOT NULL,
  `booking_id` int NOT NULL COMMENT 'material_bookings.booking_id',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_btb_booking` (`lc_id`,`booking_id`),
  KEY `idx_btb_booking` (`booking_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `boms`
--

DROP TABLE IF EXISTS `boms`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `boms` (
  `bom_id` int NOT NULL AUTO_INCREMENT,
  `bom_code` varchar(50) DEFAULT NULL,
  `style_id` int NOT NULL,
  `version` varchar(50) DEFAULT '1.0',
  `status` enum('draft','approved','obsolete') DEFAULT 'draft',
  `remarks` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`bom_id`),
  UNIQUE KEY `bom_code` (`bom_code`),
  KEY `style_id` (`style_id`),
  CONSTRAINT `boms_ibfk_1` FOREIGN KEY (`style_id`) REFERENCES `styles` (`style_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `boms`
--

LOCK TABLES `boms` WRITE;
/*!40000 ALTER TABLE `boms` DISABLE KEYS */;
/*!40000 ALTER TABLE `boms` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bundle_generation`
--

DROP TABLE IF EXISTS `bundle_generation`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bundle_generation` (
  `bundle_id` int NOT NULL AUTO_INCREMENT,
  `bundle_number` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `marker_id` int NOT NULL,
  `style_id` int NOT NULL,
  `size_name` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity` int NOT NULL,
  `bundle_type` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT 'Standard',
  `cutting_room_id` int DEFAULT NULL,
  `generated_date` date DEFAULT NULL,
  `cut_pieces` int DEFAULT '0',
  `sewing_pieces` int DEFAULT '0',
  `finished_pieces` int DEFAULT '0',
  `status` enum('generated','in_progress','completed','cancelled') COLLATE utf8mb4_unicode_ci DEFAULT 'generated',
  `piece_count` int DEFAULT '0',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`bundle_id`),
  UNIQUE KEY `uq_bundle_generation_bundle_number` (`bundle_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bundle_generation`
--

LOCK TABLES `bundle_generation` WRITE;
/*!40000 ALTER TABLE `bundle_generation` DISABLE KEYS */;
/*!40000 ALTER TABLE `bundle_generation` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bundle_pieces`
--

DROP TABLE IF EXISTS `bundle_pieces`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bundle_pieces` (
  `piece_id` int NOT NULL AUTO_INCREMENT,
  `bundle_id` int NOT NULL,
  `piece_number` varchar(50) NOT NULL,
  `piece_status` enum('cut','sewing','finished') DEFAULT 'cut',
  PRIMARY KEY (`piece_id`),
  KEY `bundle_id` (`bundle_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bundle_pieces`
--

LOCK TABLES `bundle_pieces` WRITE;
/*!40000 ALTER TABLE `bundle_pieces` DISABLE KEYS */;
/*!40000 ALTER TABLE `bundle_pieces` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bundles`
--

DROP TABLE IF EXISTS `bundles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bundles` (
  `bundle_id` int NOT NULL AUTO_INCREMENT,
  `plan_id` int NOT NULL,
  `bundle_number` varchar(50) NOT NULL,
  `size` varchar(20) DEFAULT NULL,
  `color` varchar(50) DEFAULT NULL,
  `quantity` int DEFAULT '0',
  `start_serial` int DEFAULT '1',
  `end_serial` int DEFAULT '1',
  `barcode` varchar(100) DEFAULT NULL,
  `status` enum('generated','in_sewing','completed','rejected') DEFAULT 'generated',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`bundle_id`),
  KEY `idx_plan_id` (`plan_id`),
  KEY `idx_bundle_number` (`bundle_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bundles`
--

LOCK TABLES `bundles` WRITE;
/*!40000 ALTER TABLE `bundles` DISABLE KEYS */;
/*!40000 ALTER TABLE `bundles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `buyer_brands`
--

DROP TABLE IF EXISTS `buyer_brands`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `buyer_brands` (
  `brand_id` int NOT NULL AUTO_INCREMENT,
  `buyer_id` int NOT NULL,
  `brand_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`brand_id`),
  KEY `buyer_id` (`buyer_id`),
  CONSTRAINT `buyer_brands_ibfk_1` FOREIGN KEY (`buyer_id`) REFERENCES `buyers` (`buyer_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `buyer_brands`
--

LOCK TABLES `buyer_brands` WRITE;
/*!40000 ALTER TABLE `buyer_brands` DISABLE KEYS */;
INSERT INTO `buyer_brands` VALUES (1,1,'Working Brand','Working','active','2026-02-19 03:09:55','2026-02-19 03:09:55');
/*!40000 ALTER TABLE `buyer_brands` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `buyers`
--

DROP TABLE IF EXISTS `buyers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `buyers` (
  `buyer_id` int NOT NULL AUTO_INCREMENT,
  `buyer_code` varchar(50) NOT NULL,
  `buyer_name` varchar(200) NOT NULL,
  `contact_person` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text,
  `country` varchar(50) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`buyer_id`),
  UNIQUE KEY `buyer_code` (`buyer_code`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `buyers`
--

LOCK TABLES `buyers` WRITE;
/*!40000 ALTER TABLE `buyers` DISABLE KEYS */;
INSERT INTO `buyers` VALUES (1,'IKS','Iks Aps','','','','','Denmark','active','2026-01-04 07:02:33','2026-04-14 21:22:06'),(2,'BYR002','Global Fashion Ltd.',NULL,NULL,NULL,NULL,'UK','active','2026-01-04 07:02:33','2026-01-04 07:02:33'),(3,'KIABI','KIABI','','contact@kiabi.com','','','France','active','2026-01-07 08:41:10','2026-04-14 22:13:44'),(4,'ZARA-01','Zara (Inditex)',NULL,'info@zara.com',NULL,NULL,'Spain','active','2026-01-07 08:41:10','2026-01-07 08:41:10'),(5,'GAP-01','Gap Inc.',NULL,'merchandising@gap.com',NULL,NULL,'USA','active','2026-01-07 08:41:10','2026-01-07 08:41:10'),(6,'Kaiser','Kaiser','','sourcing@Kaiser.com','','','USA','active','2026-01-07 08:41:10','2026-04-14 21:44:50'),(7,'Best And Less','Best And Less','','procurement@adidas.com','','','Australia','active','2026-01-07 08:41:10','2026-04-14 21:55:28'),(9,'INT007','Integrated Co','','','','','Vietnam','active','2026-02-02 13:57:44','2026-02-02 13:57:44'),(10,'FIN88','Final Co','','','','','USA','active','2026-02-02 14:04:51','2026-02-02 14:04:51'),(11,'TB1','TB1','','','','','United States','active','2026-02-05 23:30:10','2026-04-14 22:12:54'),(13,'NEXT','NEXT','','','','','United Kingdom','active','2026-02-06 00:38:28','2026-04-14 22:12:21');
/*!40000 ALTER TABLE `buyers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `carton_bookings`
--

DROP TABLE IF EXISTS `carton_bookings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `carton_bookings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `booking_number` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `booking_date` date DEFAULT NULL,
  `order_id` int DEFAULT NULL,
  `style_id` int DEFAULT NULL,
  `buyer_id` int DEFAULT NULL,
  `length` decimal(8,2) DEFAULT '0.00',
  `width` decimal(8,2) DEFAULT '0.00',
  `height` decimal(8,2) DEFAULT '0.00',
  `unit` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT 'cm',
  `cbm_per_carton` decimal(10,4) DEFAULT '0.0000',
  `total_cbm` decimal(10,4) DEFAULT '0.0000',
  `quantity` int DEFAULT '1',
  `status` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT 'pending',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `booking_number` (`booking_number`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `carton_bookings`
--

LOCK TABLES `carton_bookings` WRITE;
/*!40000 ALTER TABLE `carton_bookings` DISABLE KEYS */;
INSERT INTO `carton_bookings` VALUES (1,'CB-TEST-12345','2026-07-17',NULL,NULL,NULL,50.00,40.00,30.00,'cm',0.0600,66.0000,1100,'completed','Test validation','2026-07-17 12:17:32','2026-07-17 06:33:42'),(4,'CB-20260717-790','2026-07-17',21,28,3,55.00,20.00,30.00,'cm',0.0330,34.6500,1050,'approved','Test','2026-07-17 06:29:46','2026-07-17 06:33:33');
/*!40000 ALTER TABLE `carton_bookings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cartons`
--

DROP TABLE IF EXISTS `cartons`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cartons` (
  `carton_id` int NOT NULL AUTO_INCREMENT,
  `carton_number` varchar(50) NOT NULL,
  `style_code` varchar(50) DEFAULT NULL,
  `order_no` varchar(50) DEFAULT NULL,
  `packing_plan_id` int DEFAULT NULL,
  `order_id` int DEFAULT NULL,
  `style_id` int DEFAULT NULL,
  `size_name` varchar(20) DEFAULT NULL,
  `quantity` int DEFAULT NULL,
  `net_weight` decimal(10,2) DEFAULT NULL,
  `gross_weight` decimal(10,2) DEFAULT NULL,
  `length` decimal(10,2) DEFAULT NULL,
  `width` decimal(10,2) DEFAULT NULL,
  `height` decimal(10,2) DEFAULT NULL,
  `cbm` decimal(10,4) DEFAULT NULL,
  `packing_date` date DEFAULT NULL,
  `packed_by` int DEFAULT NULL,
  `notes` text,
  `created_by` int DEFAULT NULL,
  `status` enum('active','shipped') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `verification_status` varchar(30) DEFAULT 'passed',
  `scanned_date` date DEFAULT NULL,
  PRIMARY KEY (`carton_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cartons`
--

LOCK TABLES `cartons` WRITE;
/*!40000 ALTER TABLE `cartons` DISABLE KEYS */;
/*!40000 ALTER TABLE `cartons` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `chart_of_accounts`
--

DROP TABLE IF EXISTS `chart_of_accounts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `chart_of_accounts` (
  `account_id` int NOT NULL AUTO_INCREMENT,
  `account_code` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `account_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `account_type` enum('Asset','Liability','Equity','Income','Expense','Current Asset','Fixed Asset','Current Liability','Revenue') COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `created_by` int DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`account_id`),
  UNIQUE KEY `account_code` (`account_code`)
) ENGINE=InnoDB AUTO_INCREMENT=51 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `chart_of_accounts`
--

LOCK TABLES `chart_of_accounts` WRITE;
/*!40000 ALTER TABLE `chart_of_accounts` DISABLE KEYS */;
INSERT INTO `chart_of_accounts` VALUES (1,'1000','Cash and Cash Equivalents','Asset','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(2,'1010','Cash in Hand','Current Asset','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(3,'1020','Bank - Main Operating Account','Current Asset','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(4,'1021','Bank - ERQ (Export Retention Quota)','Current Asset','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(5,'1022','Bank - Margin Account (L/C)','Current Asset','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(6,'1100','Accounts Receivable - Export Buyers','Current Asset','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(7,'1110','Accounts Receivable - Local Sales','Current Asset','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(8,'1200','Inventory - Raw Materials (Fabric)','Current Asset','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(9,'1210','Inventory - Raw Materials (Accessories & Trims)','Current Asset','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(10,'1220','Inventory - Work in Progress (WIP)','Current Asset','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(11,'1230','Inventory - Finished Goods (Garments)','Current Asset','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(12,'1300','Advances, Deposits & Prepayments','Current Asset','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(13,'1310','Advance to Suppliers','Current Asset','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(14,'1320','Advance Income Tax (AIT)','Current Asset','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(15,'1400','Property, Plant & Equipment','Fixed Asset','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(16,'1410','Plant & Machinery (Sewing, Cutting, Washing)','Fixed Asset','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(17,'1420','Factory Building','Fixed Asset','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(18,'2000','Accounts Payable - Suppliers (Local)','Current Liability','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(19,'2010','Accounts Payable - Suppliers (Foreign - Back to Back L/C)','Current Liability','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(20,'2100','Short Term Bank Loans (PC, CC)','Current Liability','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(21,'2200','Accrued Wages & Salaries','Current Liability','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(22,'2210','Provision for Festival Bonus','Current Liability','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(23,'2220','Workers Profit Participation Fund (WPPF) Payable','Current Liability','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(24,'2300','Long Term Bank Loans (Term Loan)','Liability','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(25,'3000','Share Capital','Equity','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(26,'3100','Retained Earnings','Equity','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(27,'4000','Revenue - Export Sales (FOB/CM/C&F)','Income','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(28,'4100','Revenue - Local Sales / Sub-contracting','Income','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(29,'4200','Cash Incentive on Export','Income','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(30,'4300','Wastage / Scrap Sales','Income','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(31,'5000','Direct Material Consumed - Fabric','Expense','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(32,'5010','Direct Material Consumed - Accessories & Trims','Expense','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(33,'5100','Direct Labor - Sewing Operators','Expense','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(34,'5110','Direct Labor - Cutting Operators','Expense','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(35,'5120','Direct Labor - Washing Operators','Expense','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(36,'5130','Direct Labor - Packing & Finishing','Expense','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(37,'6000','Factory Rent','Expense','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(38,'6010','Factory Electricity & Utility','Expense','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(39,'6020','Generator Fuel (Diesel/Gas)','Expense','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(40,'6030','Factory Maintenance & Spare Parts','Expense','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(41,'6040','Depreciation - Plant & Machinery','Expense','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(42,'6050','Washing Chemicals','Expense','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(43,'7000','Salaries & Allowances (Admin)','Expense','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(44,'7010','Directors Remuneration','Expense','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(45,'7020','Office Electricity & Utility','Expense','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(46,'7030','Bank Charges & Commission (L/C, Export)','Expense','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(47,'7040','Freight & Forwarding Charges (Export)','Expense','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(48,'7050','Courier & Postage','Expense','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(49,'7060','Audit & Legal Fees','Expense','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04'),(50,'7070','Entertainment & Guest House Expenses','Expense','active',1,'2026-06-10 00:28:04','2026-06-10 00:28:04');
/*!40000 ALTER TABLE `chart_of_accounts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cities`
--

DROP TABLE IF EXISTS `cities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cities` (
  `city_id` int NOT NULL AUTO_INCREMENT,
  `city_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `country_id` int NOT NULL,
  `state_province` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`city_id`),
  KEY `idx_city_name` (`city_name`),
  KEY `idx_country_id` (`country_id`),
  CONSTRAINT `cities_ibfk_1` FOREIGN KEY (`country_id`) REFERENCES `countries` (`country_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=47 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cities`
--

LOCK TABLES `cities` WRITE;
/*!40000 ALTER TABLE `cities` DISABLE KEYS */;
INSERT INTO `cities` VALUES (2,'Los Angeles',226,'California','active','2026-02-05 19:01:36','2026-02-05 19:01:36'),(3,'Chicago',226,'Illinois','active','2026-02-05 19:01:36','2026-02-05 19:01:36'),(4,'Houston',226,'Texas','active','2026-02-05 19:01:36','2026-02-05 19:01:36'),(5,'Phoenix',226,'Arizona','active','2026-02-05 19:01:36','2026-02-05 19:01:36'),(6,'London',225,'England','active','2026-02-05 19:01:36','2026-02-05 19:01:36'),(7,'Manchester',225,'England','active','2026-02-05 19:01:36','2026-02-05 19:01:36'),(8,'Birmingham',225,'England','active','2026-02-05 19:01:36','2026-02-05 19:01:36'),(9,'Glasgow',225,'Scotland','active','2026-02-05 19:01:36','2026-02-05 19:01:36'),(10,'Toronto',38,'Ontario','active','2026-02-05 19:01:36','2026-02-05 19:01:36'),(11,'Vancouver',38,'British Columbia','active','2026-02-05 19:01:36','2026-02-05 19:01:36'),(12,'Montreal',38,'Quebec','active','2026-02-05 19:01:36','2026-02-05 19:01:36'),(13,'Sydney',13,'New South Wales','active','2026-02-05 19:01:36','2026-02-05 19:01:36'),(14,'Melbourne',13,'Victoria','active','2026-02-05 19:01:36','2026-02-05 19:01:36'),(15,'Brisbane',13,'Queensland','active','2026-02-05 19:01:36','2026-02-05 19:01:36'),(16,'Berlin',80,'Berlin','active','2026-02-05 19:01:36','2026-02-05 19:01:36'),(17,'Munich',80,'Bavaria','active','2026-02-05 19:01:36','2026-02-05 19:01:36'),(18,'Hamburg',80,'Hamburg','active','2026-02-05 19:01:36','2026-02-05 19:01:36'),(19,'Paris',73,'Île-de-France','active','2026-02-05 19:01:36','2026-02-05 19:01:36'),(20,'Lyon',73,'Auvergne-Rhône-Alpes','active','2026-02-05 19:01:36','2026-02-05 19:01:36'),(21,'Marseille',73,'Provence-Alpes-Côte d\'Azur','active','2026-02-05 19:01:36','2026-02-05 19:01:36'),(22,'Tokyo',107,'Tokyo','active','2026-02-05 19:01:36','2026-02-05 19:01:36'),(23,'Osaka',107,'Osaka','active','2026-02-05 19:01:36','2026-02-05 19:01:36'),(24,'Kyoto',107,'Kyoto','active','2026-02-05 19:01:36','2026-02-05 19:01:36'),(25,'Beijing',44,'Beijing','active','2026-02-05 19:01:36','2026-02-05 19:01:36'),(26,'Shanghai',44,'Shanghai','active','2026-02-05 19:01:36','2026-02-05 19:01:36'),(27,'Guangzhou',44,'Guangdong','active','2026-02-05 19:01:36','2026-02-05 19:01:36'),(28,'Mumbai',99,'Maharashtra','active','2026-02-05 19:01:36','2026-02-05 19:01:36'),(29,'Delhi',99,'Delhi','active','2026-02-05 19:01:36','2026-02-05 19:01:36'),(30,'Bangalore',99,'Karnataka','active','2026-02-05 19:01:36','2026-02-05 19:01:36'),(31,'Dhaka',18,'Dhaka','active','2026-02-05 19:01:36','2026-02-05 19:01:36'),(33,'Sylhet',18,'Sylhet','active','2026-02-05 19:01:36','2026-02-05 19:01:36'),(35,'Copenhagen',58,'Copenhagen','active','2026-02-14 03:10:53','2026-02-14 06:12:31');
/*!40000 ALTER TABLE `cities` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `commercial_invoices`
--

DROP TABLE IF EXISTS `commercial_invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `commercial_invoices` (
  `id` int NOT NULL AUTO_INCREMENT,
  `invoice_number` varchar(50) NOT NULL,
  `customer_id` int DEFAULT NULL,
  `order_id` int DEFAULT NULL,
  `invoice_date` date DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `total_amount` decimal(15,2) DEFAULT NULL,
  `paid_amount` decimal(15,2) DEFAULT '0.00',
  `balance` decimal(15,2) DEFAULT '0.00',
  `tax_rate` decimal(5,2) DEFAULT '0.00',
  `tax_amount` decimal(15,2) DEFAULT '0.00',
  `discount` decimal(15,2) DEFAULT '0.00',
  `status` varchar(20) DEFAULT 'pending',
  `notes` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoice_no` (`invoice_number`),
  KEY `customer_id` (`customer_id`),
  KEY `so_id` (`order_id`),
  CONSTRAINT `commercial_invoices_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`),
  CONSTRAINT `commercial_invoices_ibfk_2` FOREIGN KEY (`order_id`) REFERENCES `sales_orders` (`so_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `commercial_invoices`
--

LOCK TABLES `commercial_invoices` WRITE;
/*!40000 ALTER TABLE `commercial_invoices` DISABLE KEYS */;
/*!40000 ALTER TABLE `commercial_invoices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `commercial_terms_conditions`
--

DROP TABLE IF EXISTS `commercial_terms_conditions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `commercial_terms_conditions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `term_code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Unique short code e.g. T001',
  `term_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Descriptive name of the term',
  `term_type` enum('Payment','Shipment','Delivery','Quality','Warranty','Return','General','Other') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'General',
  `applies_to` enum('Buyer','Supplier','Both') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Both',
  `description` text COLLATE utf8mb4_unicode_ci COMMENT 'Full description / clause text',
  `effective_from` date DEFAULT NULL,
  `effective_to` date DEFAULT NULL,
  `is_mandatory` enum('Yes','No') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'No',
  `status` enum('Active','Inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Active',
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `term_code` (`term_code`),
  KEY `idx_term_type` (`term_type`),
  KEY `idx_applies_to` (`applies_to`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Stores commercial terms and conditions for buyers and suppliers';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `commercial_terms_conditions`
--

LOCK TABLES `commercial_terms_conditions` WRITE;
/*!40000 ALTER TABLE `commercial_terms_conditions` DISABLE KEYS */;
INSERT INTO `commercial_terms_conditions` VALUES (1,'T001','Net 30 Payment','Payment','Buyer','Payment shall be made within 30 days of invoice date. Late payments will attract an interest of 1.5% per month.',NULL,NULL,'Yes','Active',NULL,'2026-06-23 16:54:44','2026-06-23 16:54:44'),(2,'T002','FOB Chittagong','Shipment','Both','Goods are considered delivered when loaded on board the vessel at Chittagong Port. Risk transfers to buyer at that point.',NULL,NULL,'Yes','Active',NULL,'2026-06-23 16:54:44','2026-06-23 16:54:44'),(3,'T003','AQL 2.5 Quality Standard','Quality','Buyer','Shipments will be inspected per AQL 2.5 sampling plan. Lots exceeding the AQL level shall be rejected.',NULL,NULL,'Yes','Active',NULL,'2026-06-23 16:54:44','2026-06-23 16:54:44'),(4,'T004','30-Day Return Window','Return','Buyer','Defective goods may be returned within 30 days of delivery with prior written authorisation.',NULL,NULL,'No','Active',NULL,'2026-06-23 16:54:44','2026-06-23 16:54:44');
/*!40000 ALTER TABLE `commercial_terms_conditions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cost_centers`
--

DROP TABLE IF EXISTS `cost_centers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cost_centers` (
  `cost_center_id` int NOT NULL AUTO_INCREMENT,
  `cost_center_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `cost_center_code` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `profit_center_id` int DEFAULT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  PRIMARY KEY (`cost_center_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cost_centers`
--

LOCK TABLES `cost_centers` WRITE;
/*!40000 ALTER TABLE `cost_centers` DISABLE KEYS */;
INSERT INTO `cost_centers` (`cost_center_id`, `cost_center_name`, `cost_center_code`, `status`) VALUES (1,'Main Factory','CC-001','active'),(2,'Head Office','CC-002','active');
/*!40000 ALTER TABLE `cost_centers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cost_reports`
--

DROP TABLE IF EXISTS `cost_reports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cost_reports` (
  `report_id` int NOT NULL AUTO_INCREMENT,
  `vehicle_id` int NOT NULL,
  `report_month` date DEFAULT NULL,
  `maintenance_cost` decimal(12,2) DEFAULT '0.00',
  `parts_cost` decimal(12,2) DEFAULT '0.00',
  `fuel_cost` decimal(12,2) DEFAULT '0.00',
  `other_cost` decimal(12,2) DEFAULT '0.00',
  `total_cost` decimal(12,2) DEFAULT NULL,
  `created_by` int DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`report_id`),
  KEY `vehicle_id` (`vehicle_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `cost_reports_ibfk_1` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`vehicle_id`) ON DELETE CASCADE,
  CONSTRAINT `cost_reports_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cost_reports`
--

LOCK TABLES `cost_reports` WRITE;
/*!40000 ALTER TABLE `cost_reports` DISABLE KEYS */;
/*!40000 ALTER TABLE `cost_reports` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `costing_items`
--

DROP TABLE IF EXISTS `costing_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `costing_items` (
  `id` int NOT NULL AUTO_INCREMENT,
  `costing_id` int NOT NULL,
  `item_type` enum('fabric','accessory','wash','embl','other') COLLATE utf8mb4_unicode_ci NOT NULL,
  `item_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `fabric_ref` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `full_width` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cutable_width` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `uom` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `material_source` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `consumption` decimal(12,4) DEFAULT '0.0000',
  `quantity` decimal(12,4) DEFAULT '0.0000',
  `unit_price` decimal(12,4) DEFAULT '0.0000',
  `supplier_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `wash_type` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `color` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `embl_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `embl_type` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `costing_id` (`costing_id`),
  CONSTRAINT `costing_items_ibfk_1` FOREIGN KEY (`costing_id`) REFERENCES `costing_sheets` (`costing_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `costing_items`
--

LOCK TABLES `costing_items` WRITE;
/*!40000 ALTER TABLE `costing_items` DISABLE KEYS */;
INSERT INTO `costing_items` VALUES (9,1,'fabric','100% Cotton Twill (Shell Fabric)','220 GSM Twill, Reactive dyed, Peach finished','TW-220-KHAKI','58\"','56\"','YDS','Local Mill',1.2500,3750.0000,2.8000,'Envoy Textiles Ltd.','Booking confirmed with 3% wastage allowance',NULL,NULL,NULL,NULL),(10,1,'fabric','Pocketing Lining Fabric','T/C 65/35 Plain Weave, 110 GSM','PK-TC-NATURAL','44\"','42\"','YDS','Local Stock',0.3000,900.0000,1.2000,'Paramount Textile Ltd.','Natural white pocket bags',NULL,NULL,NULL,NULL),(11,1,'accessory','Metal Shank Button','20mm Antique Brass engraved shank button',NULL,NULL,NULL,'DZN',NULL,0.0833,250.0000,0.6000,'YKK Bangladesh Ltd.','Waistband front closure',NULL,NULL,NULL,NULL),(12,1,'accessory','Metal Fly Zipper','4.5\" #4.5 Antique Brass metal zipper, closed-end',NULL,NULL,NULL,'PCS',NULL,1.0000,3000.0000,0.2200,'YKK Bangladesh Ltd.','Auto-lock slider',NULL,NULL,NULL,NULL),(13,1,'accessory','Pocket Rivets','9mm Antique Brass smooth domed rivets',NULL,NULL,NULL,'DZN',NULL,0.3333,1000.0000,0.1500,'Universal Trims Ltd.','4 rivets per piece at coin & front pockets',NULL,NULL,NULL,NULL),(14,1,'accessory','Woven Label & Care Label Set','Damask woven main label + printed satin care/size label',NULL,NULL,NULL,'SET',NULL,1.0000,3000.0000,0.0800,'Sanko Label Ltd.','KIABI approved barcode included',NULL,NULL,NULL,NULL),(15,1,'accessory','Sewing Thread 40/2 Spun Poly','Matching Khaki & heavy topstitch contrast thread',NULL,NULL,NULL,'CONE',NULL,0.0100,30.0000,2.5000,'Coats Bangladesh','5000m cones',NULL,NULL,NULL,NULL),(16,1,'accessory','Polybag & Packaging','Recycled LDPE self-adhesive polybag with warning text',NULL,NULL,NULL,'PCS',NULL,1.0000,3000.0000,0.0400,'Apex Poly Pack','1 pc per polybag',NULL,NULL,NULL,NULL),(17,1,'accessory','7-Ply Export Master Carton','Heavy duty corrugated export carton (30 pcs/carton)',NULL,NULL,NULL,'PCS',NULL,0.0333,100.0000,1.8000,'Sonali Carton Box Ltd.','Total 100 cartons',NULL,NULL,NULL,NULL),(18,1,'wash','Enzyme Silicon Softener Wash','Soft touch enzyme wash with silicon finish',NULL,NULL,NULL,'PCS',NULL,1.0000,3000.0000,0.4500,'Big Boss Washing Ltd.','Pre-shrunk finish','Silicon Enzyme Wash',NULL,NULL,NULL),(19,1,'embl','Back Pocket Embroidery','Subtle tonal brand logo embroidery on right back pocket',NULL,NULL,NULL,'PCS',NULL,1.0000,3000.0000,0.2500,'In-house Embroidery Dept','1200 stitches',NULL,NULL,'Tonal Logo Embroidery',NULL),(20,1,'other','CM (Cut, Make & Trim)','Standard sewing line production, finishing & packing labor',NULL,NULL,NULL,'PCS',NULL,1.0000,3000.0000,1.6000,'Factory Floor - Line 04','SMV 18.5 mins, target 65% efficiency',NULL,NULL,NULL,NULL),(21,1,'other','Commercial & Local Transport','Forwarding, document handling and port transport to Chattogram',NULL,NULL,NULL,'LS',NULL,1.0000,1.0000,350.0000,'Apex Logistics','Lump sum coverage',NULL,NULL,NULL,NULL);
/*!40000 ALTER TABLE `costing_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `costing_sheets`
--

DROP TABLE IF EXISTS `costing_sheets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `costing_sheets` (
  `costing_id` int NOT NULL AUTO_INCREMENT,
  `factory_id` int DEFAULT NULL,
  `costing_name` varchar(255) DEFAULT NULL,
  `costing_number` varchar(50) DEFAULT NULL,
  `style_id` int DEFAULT NULL,
  `buyer_id` int DEFAULT NULL,
  `allocation_no` varchar(100) DEFAULT NULL,
  `sc_no` varchar(100) DEFAULT NULL,
  `job_no` varchar(100) DEFAULT NULL,
  `version` varchar(20) DEFAULT NULL,
  `costing_date` date DEFAULT NULL,
  `local_commission_pct` decimal(5,2) DEFAULT '0.00',
  `foreign_commission_pct` decimal(5,2) DEFAULT '0.00',
  `early_payment_cost_pct` decimal(5,2) DEFAULT '0.00',
  `order_value` decimal(14,2) DEFAULT '0.00',
  `total_costing_value` decimal(14,2) DEFAULT '0.00',
  `profit_amount` decimal(14,2) DEFAULT '0.00',
  `fabric_cost` decimal(12,2) DEFAULT '0.00',
  `trim_cost` decimal(12,2) DEFAULT '0.00',
  `embellishment_cost` decimal(12,2) DEFAULT '0.00',
  `labor_cost` decimal(12,2) DEFAULT '0.00',
  `overhead_cost` decimal(12,2) DEFAULT '0.00',
  `total_cost` decimal(12,2) DEFAULT '0.00',
  `profit_margin` decimal(5,2) DEFAULT '0.00',
  `target_price` decimal(12,2) DEFAULT '0.00',
  `selling_price` decimal(12,2) DEFAULT '0.00',
  `currency` varchar(10) DEFAULT 'USD',
  `valid_from` date DEFAULT NULL,
  `valid_to` date DEFAULT NULL,
  `status` enum('draft','approved','rejected') DEFAULT 'draft',
  `approved_by` int DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `rejected_by` int DEFAULT NULL,
  `rejected_at` datetime DEFAULT NULL,
  `rejection_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text,
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`costing_id`),
  UNIQUE KEY `costing_number` (`costing_number`),
  KEY `style_id` (`style_id`),
  KEY `buyer_id` (`buyer_id`),
  CONSTRAINT `costing_sheets_ibfk_1` FOREIGN KEY (`style_id`) REFERENCES `styles` (`style_id`),
  CONSTRAINT `costing_sheets_ibfk_2` FOREIGN KEY (`buyer_id`) REFERENCES `buyers` (`buyer_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `costing_sheets`
--

LOCK TABLES `costing_sheets` WRITE;
/*!40000 ALTER TABLE `costing_sheets` DISABLE KEYS */;
INSERT INTO `costing_sheets` (`costing_id`, `factory_id`, `costing_name`, `costing_number`, `style_id`, `buyer_id`, `allocation_no`, `sc_no`, `job_no`, `version`, `costing_date`, `local_commission_pct`, `foreign_commission_pct`, `early_payment_cost_pct`, `order_value`, `total_costing_value`, `profit_amount`, `fabric_cost`, `trim_cost`, `embellishment_cost`, `labor_cost`, `overhead_cost`, `total_cost`, `profit_margin`, `target_price`, `selling_price`, `currency`, `valid_from`, `valid_to`, `status`, `notes`, `created_by`, `updated_by`, `created_at`, `updated_at`) VALUES (1,1,'Chino Shorts Summer 2026 Bulk Costing',NULL,17,3,'03/2026','SC-2026-KB003','JOB-2026-044',NULL,'2026-03-14',2.00,3.00,1.00,25500.00,21935.00,3565.00,0.00,0.00,0.00,0.00,0.00,0.00,0.00,0.00,0.00,'USD',NULL,NULL,'draft',NULL,1,NULL,'2026-10-30 09:26:49','2026-10-30 09:26:49');
/*!40000 ALTER TABLE `costing_sheets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `costing_styles`
--

DROP TABLE IF EXISTS `costing_styles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `costing_styles` (
  `id` int NOT NULL AUTO_INCREMENT,
  `costing_id` int NOT NULL,
  `style_id` int DEFAULT NULL,
  `order_no` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quantity` int DEFAULT '0',
  `unit_price` decimal(12,4) DEFAULT '0.0000',
  `shipment_date` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `costing_id` (`costing_id`),
  CONSTRAINT `costing_styles_ibfk_1` FOREIGN KEY (`costing_id`) REFERENCES `costing_sheets` (`costing_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `costing_styles`
--

LOCK TABLES `costing_styles` WRITE;
/*!40000 ALTER TABLE `costing_styles` DISABLE KEYS */;
INSERT INTO `costing_styles` VALUES (3,1,17,'PO20260313002',3000,8.5000,'2026-04-11');
/*!40000 ALTER TABLE `costing_styles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `countries`
--

DROP TABLE IF EXISTS `countries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `countries` (
  `country_id` int NOT NULL AUTO_INCREMENT,
  `country_code` varchar(3) COLLATE utf8mb4_unicode_ci NOT NULL,
  `country_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `currency_code` varchar(3) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `region` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`country_id`),
  UNIQUE KEY `country_code` (`country_code`),
  UNIQUE KEY `country_name` (`country_name`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=240 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `countries`
--

LOCK TABLES `countries` WRITE;
/*!40000 ALTER TABLE `countries` DISABLE KEYS */;
INSERT INTO `countries` VALUES (2,'AL','Albania','ALL','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(3,'DZ','Algeria','DZD','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(4,'AS','American Samoa','USD','Oceania','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(5,'AD','Andorra','EUR','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(6,'AO','Angola','AOA','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(7,'AI','Anguilla','XCD','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(8,'AQ','Antarctica','','Polar','active','2026-02-05 16:38:33','2026-02-05 18:57:21'),(9,'AG','Antigua and Barbuda','XCD','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(10,'AR','Argentina','ARS','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(11,'AM','Armenia','AMD','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(12,'AW','Aruba','AWG','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(13,'AU','Australia','AUD','Oceania','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(14,'AT','Austria','EUR','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(15,'AZ','Azerbaijan','AZN','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(16,'BS','Bahamas','BSD','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(17,'BH','Bahrain','BHD','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(18,'BD','Bangladesh','BDT','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(19,'BB','Barbados','BBD','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(20,'BY','Belarus','BYN','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(21,'BE','Belgium','EUR','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(22,'BZ','Belize','BZD','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(23,'BJ','Benin','XOF','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(24,'BM','Bermuda','BMD','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(25,'BT','Bhutan','BTN','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(26,'BO','Bolivia','BOB','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(27,'BA','Bosnia and Herzegovina','BAM','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(28,'BW','Botswana','BWP','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(29,'BV','Bouvet Island','NOK','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(30,'BR','Brazil','BRL','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(31,'IO','British Indian Ocean Territory','USD','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(32,'BN','Brunei Darussalam','BND','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(33,'BG','Bulgaria','BGN','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(34,'BF','Burkina Faso','XOF','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(35,'BI','Burundi','BIF','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(36,'KH','Cambodia','KHR','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(37,'CM','Cameroon','XAF','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(38,'CA','Canada','CAD','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(39,'CV','Cape Verde','CVE','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(40,'KY','Cayman Islands','KYD','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(41,'CF','Central African Republic','XAF','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(42,'TD','Chad','XAF','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(43,'CL','Chile','CLP','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(44,'CN','China','CNY','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(45,'CX','Christmas Island','AUD','Oceania','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(46,'CC','Cocos (Keeling) Islands','AUD','Oceania','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(47,'CO','Colombia','COP','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(48,'KM','Comoros','KMF','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(49,'CG','Congo','XAF','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(50,'CD','Congo, Democratic Republic','CDF','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(51,'CK','Cook Islands','NZD','Oceania','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(52,'CR','Costa Rica','CRC','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(53,'CI','Cote D\'Ivoire','XOF','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(54,'HR','Croatia','HRK','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(55,'CU','Cuba','CUP','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(56,'CY','Cyprus','EUR','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(57,'CZ','Czech Republic','CZK','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(58,'DK','Denmark','DKK','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(59,'DJ','Djibouti','DJF','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(60,'DM','Dominica','XCD','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(61,'DO','Dominican Republic','DOP','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(62,'EC','Ecuador','USD','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(63,'EG','Egypt','EGP','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(64,'SV','El Salvador','USD','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(65,'GQ','Equatorial Guinea','XAF','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(66,'ER','Eritrea','ERN','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(67,'EE','Estonia','EUR','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(68,'ET','Ethiopia','ETB','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(69,'FK','Falkland Islands (Malvinas)','FKP','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(70,'FO','Faroe Islands','DKK','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(71,'FJ','Fiji','FJD','Oceania','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(72,'FI','Finland','EUR','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(73,'FR','France','EUR','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(74,'GF','French Guiana','EUR','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(75,'PF','French Polynesia','XPF','Oceania','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(76,'TF','French Southern Territories','EUR','Polar','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(77,'GA','Gabon','XAF','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(78,'GM','Gambia','GMD','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(79,'GE','Georgia','GEL','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(80,'DE','Germany','EUR','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(81,'GH','Ghana','GHS','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(82,'GI','Gibraltar','GIP','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(83,'GR','Greece','EUR','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(84,'GL','Greenland','DKK','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(85,'GD','Grenada','XCD','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(86,'GP','Guadeloupe','EUR','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(87,'GU','Guam','USD','Oceania','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(88,'GT','Guatemala','GTQ','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(89,'GN','Guinea','GNF','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(90,'GW','Guinea-Bissau','XOF','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(91,'GY','Guyana','GYD','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(92,'HT','Haiti','HTG','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(93,'HM','Heard Island and McDonald Islands','AUD','Oceania','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(94,'VA','Holy See (Vatican City State)','EUR','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(95,'HN','Honduras','HNL','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(96,'HK','Hong Kong','HKD','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(97,'HU','Hungary','HUF','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(98,'IS','Iceland','ISK','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(99,'IN','India','INR','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(100,'ID','Indonesia','IDR','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(101,'IR','Iran, Islamic Republic of','IRR','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(102,'IQ','Iraq','IQD','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(103,'IE','Ireland','EUR','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(104,'IL','Israel','ILS','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(105,'IT','Italy','EUR','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(106,'JM','Jamaica','JMD','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(107,'JP','Japan','JPY','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(108,'JO','Jordan','JOD','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(109,'KZ','Kazakhstan','KZT','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(110,'KE','Kenya','KES','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(111,'KI','Kiribati','AUD','Oceania','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(112,'KP','Korea, Democratic People\'s Republic of','KPW','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(113,'KR','Korea, Republic of','KRW','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(114,'KW','Kuwait','KWD','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(115,'KG','Kyrgyzstan','KGS','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(116,'LA','Lao People\'s Democratic Republic','LAK','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(117,'LV','Latvia','EUR','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(118,'LB','Lebanon','LBP','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(119,'LS','Lesotho','LSL','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(120,'LR','Liberia','LRD','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(121,'LY','Libyan Arab Jamahiriya','LYD','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(122,'LI','Liechtenstein','CHF','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(123,'LT','Lithuania','EUR','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(124,'LU','Luxembourg','EUR','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(125,'MO','Macao','MOP','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(126,'MK','Macedonia','MKD','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(127,'MG','Madagascar','MGA','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(128,'MW','Malawi','MWK','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(129,'MY','Malaysia','MYR','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(130,'MV','Maldives','MVR','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(131,'ML','Mali','XOF','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(132,'MT','Malta','EUR','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(133,'MH','Marshall Islands','USD','Oceania','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(134,'MQ','Martinique','EUR','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(135,'MR','Mauritania','MRU','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(136,'MU','Mauritius','MUR','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(137,'YT','Mayotte','EUR','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(138,'MX','Mexico','MXN','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(139,'FM','Micronesia, Federated States of','USD','Oceania','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(140,'MD','Moldova, Republic of','MDL','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(141,'MC','Monaco','EUR','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(142,'MN','Mongolia','MNT','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(143,'MS','Montserrat','XCD','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(144,'MA','Morocco','MAD','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(145,'MZ','Mozambique','MZN','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(146,'MM','Myanmar','MMK','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(147,'NA','Namibia','NAD','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(148,'NR','Nauru','AUD','Oceania','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(149,'NP','Nepal','NPR','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(150,'NL','Netherlands','EUR','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(151,'AN','Netherlands Antilles','ANG','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(152,'NC','New Caledonia','XPF','Oceania','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(153,'NZ','New Zealand','NZD','Oceania','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(154,'NI','Nicaragua','NIO','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(155,'NE','Niger','XOF','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(156,'NG','Nigeria','NGN','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(157,'NU','Niue','NZD','Oceania','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(158,'NF','Norfolk Island','AUD','Oceania','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(159,'MP','Northern Mariana Islands','USD','Oceania','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(160,'NO','Norway','NOK','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(161,'OM','Oman','OMR','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(162,'PK','Pakistan','PKR','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(163,'PW','Palau','USD','Oceania','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(164,'PS','Palestinian Territory, Occupied','ILS','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(165,'PA','Panama','PAB','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(166,'PG','Papua New Guinea','PGK','Oceania','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(167,'PY','Paraguay','PYG','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(168,'PE','Peru','PEN','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(169,'PH','Philippines','PHP','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(170,'PN','Pitcairn','NZD','Oceania','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(171,'PL','Poland','PLN','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(172,'PT','Portugal','EUR','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(173,'PR','Puerto Rico','USD','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(174,'QA','Qatar','QAR','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(175,'RE','Reunion','EUR','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(176,'RO','Romania','RON','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(177,'RU','Russian Federation','RUB','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(178,'RW','Rwanda','RWF','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(179,'SH','Saint Helena','SHP','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(180,'KN','Saint Kitts and Nevis','XCD','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(181,'LC','Saint Lucia','XCD','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(182,'PM','Saint Pierre and Miquelon','EUR','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(183,'VC','Saint Vincent and the Grenadines','XCD','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(184,'WS','Samoa','WST','Oceania','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(185,'SM','San Marino','EUR','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(186,'ST','Sao Tome and Principe','STN','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(187,'SA','Saudi Arabia','SAR','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(188,'SN','Senegal','XOF','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(189,'CS','Serbia and Montenegro','RSD','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(190,'SC','Seychelles','SCR','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(191,'SL','Sierra Leone','SLL','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(192,'SG','Singapore','SGD','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(193,'SK','Slovakia','EUR','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(194,'SI','Slovenia','EUR','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(195,'SB','Solomon Islands','SBD','Oceania','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(196,'SO','Somalia','SOS','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(197,'ZA','South Africa','ZAR','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(198,'GS','South Georgia and the South Sandwich Islands','GBP','Polar','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(199,'ES','Spain','EUR','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(200,'LK','Sri Lanka','LKR','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(201,'SD','Sudan','SDG','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(202,'SR','Suriname','SRD','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(203,'SJ','Svalbard and Jan Mayen','NOK','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(204,'SZ','Swaziland','SZL','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(205,'SE','Sweden','SEK','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(206,'CH','Switzerland','CHF','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(207,'SY','Syrian Arab Republic','SYP','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(208,'TW','Taiwan, Province of China','TWD','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(209,'TJ','Tajikistan','TJS','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(210,'TZ','Tanzania, United Republic of','TZS','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(211,'TH','Thailand','THB','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(212,'TL','Timor-Leste','USD','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(213,'TG','Togo','XOF','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(214,'TK','Tokelau','NZD','Oceania','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(215,'TO','Tonga','TOP','Oceania','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(216,'TT','Trinidad and Tobago','TTD','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(217,'TN','Tunisia','TND','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(218,'TR','Turkey','TRY','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(219,'TM','Turkmenistan','TMT','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(220,'TC','Turks and Caicos Islands','USD','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(221,'TV','Tuvalu','AUD','Oceania','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(222,'UG','Uganda','UGX','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(223,'UA','Ukraine','UAH','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(224,'AE','United Arab Emirates','AED','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(225,'GB','United Kingdom','GBP','Europe','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(226,'US','United States','USD','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(227,'UM','United States Minor Outlying Islands','USD','Oceania','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(228,'UY','Uruguay','UYU','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(229,'UZ','Uzbekistan','UZS','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(230,'VU','Vanuatu','VUV','Oceania','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(231,'VE','Venezuela','VES','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(232,'VN','Viet Nam','VND','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(233,'VG','Virgin Islands, British','USD','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(234,'VI','Virgin Islands, U.S.','USD','Americas','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(235,'WF','Wallis and Futuna','XPF','Oceania','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(236,'EH','Western Sahara','MAD','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(237,'YE','Yemen','YER','Asia','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(238,'ZM','Zambia','ZMW','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33'),(239,'ZW','Zimbabwe','ZWL','Africa','active','2026-02-05 16:38:33','2026-02-05 16:38:33');
/*!40000 ALTER TABLE `countries` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `currencies`
--

DROP TABLE IF EXISTS `currencies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `currencies` (
  `currency_id` int NOT NULL AUTO_INCREMENT,
  `currency_code` varchar(3) COLLATE utf8mb4_unicode_ci NOT NULL,
  `currency_name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `symbol` varchar(5) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `exchange_rate` decimal(15,6) DEFAULT '1.000000',
  `is_base_currency` tinyint(1) DEFAULT '0',
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`currency_id`),
  UNIQUE KEY `currency_code` (`currency_code`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `currencies`
--

LOCK TABLES `currencies` WRITE;
/*!40000 ALTER TABLE `currencies` DISABLE KEYS */;
INSERT INTO `currencies` VALUES (1,'USD','US Dollar','$',1.000000,1,'active','2026-02-05 18:04:16','2026-02-05 18:04:16'),(2,'EUR','Euro','€',0.920000,0,'active','2026-02-05 18:04:16','2026-02-05 18:04:16'),(3,'GBP','British Pound','£',0.790000,0,'active','2026-02-05 18:04:16','2026-02-05 18:04:16'),(4,'JPY','Japanese Yen','¥',148.500000,0,'active','2026-02-05 18:04:16','2026-02-05 18:04:16'),(5,'CAD','Canadian Dollar','C$',1.350000,0,'active','2026-02-05 18:04:16','2026-02-05 18:04:16'),(6,'AUD','Australian Dollar','A$',1.530000,0,'active','2026-02-05 18:04:16','2026-02-05 18:04:16'),(7,'CNY','Chinese Yuan','¥',7.190000,0,'active','2026-02-05 18:04:16','2026-02-05 18:04:16'),(8,'INR','Indian Rupee','₹',83.000000,0,'active','2026-02-05 18:04:16','2026-02-05 18:04:16'),(9,'BDT','Bangladeshi Taka','৳',110.000000,0,'active','2026-02-05 18:04:16','2026-02-05 18:04:16'),(10,'RUB','Russian Ruble','₽',91.500000,0,'active','2026-02-05 18:04:16','2026-02-05 18:04:16'),(11,'BRL','Brazilian Real','R$',4.970000,0,'active','2026-02-05 18:04:16','2026-02-05 18:04:16'),(12,'ZAR','South African Rand','R',18.900000,0,'active','2026-02-05 18:04:16','2026-02-05 18:04:16'),(13,'SGD','Singapore Dollar','S$',1.340000,0,'active','2026-02-05 18:04:16','2026-02-05 18:04:16'),(14,'HKD','Hong Kong Dollar','HK$',7.820000,0,'active','2026-02-05 18:04:16','2026-02-05 18:04:16'),(15,'NZD','New Zealand Dollar','NZ$',1.630000,0,'active','2026-02-05 18:04:16','2026-02-05 18:04:16'),(16,'CHF','Swiss Franc','Fr',0.880000,0,'active','2026-02-05 18:04:16','2026-02-05 18:04:16'),(17,'SEK','Swedish Krona','kr',10.400000,0,'active','2026-02-05 18:04:16','2026-02-05 18:04:16'),(18,'AED','United Arab Emirates Dirham','د.إ',3.670000,0,'active','2026-02-05 18:04:16','2026-02-05 18:04:16'),(19,'PKR','Pakistani Rupee','₨',278.500000,0,'active','2026-02-05 18:04:16','2026-02-05 18:04:16'),(20,'LKR','Sri Lankan Rupee','Rs',312.000000,0,'active','2026-02-05 18:04:16','2026-02-05 18:04:16');
/*!40000 ALTER TABLE `currencies` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customers`
--

DROP TABLE IF EXISTS `customers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `customers` (
  `customer_id` int NOT NULL AUTO_INCREMENT,
  `customer_code` varchar(50) NOT NULL,
  `customer_name` varchar(200) NOT NULL,
  `contact_person` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text,
  `city` varchar(50) DEFAULT NULL,
  `country` varchar(50) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`customer_id`),
  UNIQUE KEY `customer_code` (`customer_code`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customers`
--

LOCK TABLES `customers` WRITE;
/*!40000 ALTER TABLE `customers` DISABLE KEYS */;
INSERT INTO `customers` VALUES (1,'CUST001','ABC Retail Corp',NULL,NULL,NULL,NULL,NULL,'USA','active','2026-01-04 07:02:33','2026-01-04 07:02:33'),(2,'CUST002','XYZ Fashion Group',NULL,NULL,NULL,NULL,NULL,'UK','active','2026-01-04 07:02:33','2026-01-04 07:02:33');
/*!40000 ALTER TABLE `customers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cutting_plan_sizes`
--

DROP TABLE IF EXISTS `cutting_plan_sizes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cutting_plan_sizes` (
  `plan_size_id` int NOT NULL AUTO_INCREMENT,
  `plan_id` int NOT NULL,
  `size_name` varchar(20) NOT NULL,
  `size_quantity` int NOT NULL,
  `layers` int DEFAULT '1',
  PRIMARY KEY (`plan_size_id`),
  KEY `plan_id` (`plan_id`),
  CONSTRAINT `fk_cutting_plan_sizes_plan` FOREIGN KEY (`plan_id`) REFERENCES `cutting_plans` (`plan_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cutting_plan_sizes`
--

LOCK TABLES `cutting_plan_sizes` WRITE;
/*!40000 ALTER TABLE `cutting_plan_sizes` DISABLE KEYS */;
/*!40000 ALTER TABLE `cutting_plan_sizes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cutting_plans`
--

DROP TABLE IF EXISTS `cutting_plans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cutting_plans` (
  `plan_id` int NOT NULL AUTO_INCREMENT,
  `plan_number` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `order_id` int NOT NULL,
  `style_id` int NOT NULL,
  `total_quantity` int NOT NULL,
  `planned_date` date NOT NULL,
  `cutting_room_id` int DEFAULT NULL,
  `marker_efficiency` decimal(5,2) DEFAULT '0.00',
  `spreading_method` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` int DEFAULT NULL,
  `status` enum('planned','approved','in_progress','completed','cancelled') COLLATE utf8mb4_unicode_ci DEFAULT 'planned',
  `completed_quantity` int DEFAULT '0',
  `actual_completion_date` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`plan_id`),
  UNIQUE KEY `uq_cutting_plans_plan_number` (`plan_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cutting_plans`
--

LOCK TABLES `cutting_plans` WRITE;
/*!40000 ALTER TABLE `cutting_plans` DISABLE KEYS */;
/*!40000 ALTER TABLE `cutting_plans` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cutting_rooms`
--

DROP TABLE IF EXISTS `cutting_rooms`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cutting_rooms` (
  `cutting_room_id` int NOT NULL AUTO_INCREMENT,
  `cutting_room_name` varchar(100) NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  PRIMARY KEY (`cutting_room_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cutting_rooms`
--

LOCK TABLES `cutting_rooms` WRITE;
/*!40000 ALTER TABLE `cutting_rooms` DISABLE KEYS */;
/*!40000 ALTER TABLE `cutting_rooms` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `defects`
--

DROP TABLE IF EXISTS `defects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `defects` (
  `defect_id` int NOT NULL AUTO_INCREMENT,
  `qc_check_id` int DEFAULT NULL,
  `defect_type` varchar(100) NOT NULL,
  `defect_description` text,
  `quantity` int DEFAULT '1',
  `severity` enum('minor','major','critical') DEFAULT 'minor',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`defect_id`),
  KEY `qc_check_id` (`qc_check_id`),
  CONSTRAINT `defects_ibfk_1` FOREIGN KEY (`qc_check_id`) REFERENCES `qc_checks` (`check_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `defects`
--

LOCK TABLES `defects` WRITE;
/*!40000 ALTER TABLE `defects` DISABLE KEYS */;
/*!40000 ALTER TABLE `defects` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `department_factories`
--

DROP TABLE IF EXISTS `department_factories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `department_factories` (
  `department_id` int NOT NULL,
  `factory_id` int NOT NULL,
  PRIMARY KEY (`department_id`,`factory_id`),
  KEY `factory_id` (`factory_id`),
  CONSTRAINT `department_factories_ibfk_1` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`) ON DELETE CASCADE,
  CONSTRAINT `department_factories_ibfk_2` FOREIGN KEY (`factory_id`) REFERENCES `factories` (`factory_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `department_factories`
--

LOCK TABLES `department_factories` WRITE;
/*!40000 ALTER TABLE `department_factories` DISABLE KEYS */;
INSERT INTO `department_factories` VALUES (1,1),(2,1),(3,1),(4,1),(1,2),(2,2),(3,2),(4,2),(1,3),(2,3),(3,3),(4,3),(1,4),(2,4),(3,4),(4,4);
/*!40000 ALTER TABLE `department_factories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `departments`
--

DROP TABLE IF EXISTS `departments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `departments` (
  `department_id` int NOT NULL AUTO_INCREMENT,
  `department_code` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `department_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  PRIMARY KEY (`department_id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `departments`
--

LOCK TABLES `departments` WRITE;
/*!40000 ALTER TABLE `departments` DISABLE KEYS */;
INSERT INTO `departments` VALUES (1,'HR','HR','','active'),(2,'IT','IT','','active'),(3,'FIN','Finance','','active'),(4,'PROD','Production','','active'),(7,'ADMIN','Admin',NULL,'active'),(8,'SEW','Sewing',NULL,'active'),(9,'CUT','Cutting',NULL,'active'),(10,'WASH','Washing',NULL,'active'),(11,'PACK','Packing',NULL,'active'),(12,'QC','Quality Control',NULL,'active');
/*!40000 ALTER TABLE `departments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `districts`
--

DROP TABLE IF EXISTS `districts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `districts` (
  `district_id` int NOT NULL AUTO_INCREMENT,
  `district_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `district_name_bn` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `district_code` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `division_state` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `country_id` int DEFAULT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`district_id`),
  KEY `idx_districts_country` (`country_id`),
  KEY `idx_districts_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=65 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `districts`
--

LOCK TABLES `districts` WRITE;
/*!40000 ALTER TABLE `districts` DISABLE KEYS */;
INSERT INTO `districts` VALUES (1,'Dhaka','ঢাকা','DHK','Dhaka',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(2,'Gazipur','গাজীপুর','GZP','Dhaka',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(3,'Narayanganj','নারায়নগঞ্জ','NRG','Dhaka',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(4,'Tangail','টাঙ্গাইল','TNG','Dhaka',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(5,'Narsingdi','নরসিংদী','NRD','Dhaka',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(6,'Faridpur','ফরিদপুর','FRP','Dhaka',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(7,'Manikganj','মানিকগঞ্জ','MNK','Dhaka',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(8,'Munshiganj','মুন্সিগঞ্জ','MNS','Dhaka',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(9,'Rajbari','রাজবাড়ী','RJB','Dhaka',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(10,'Gopalganj','গোপালগঞ্জ','GPL','Dhaka',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(11,'Madaripur','মাদারীপুর','MDP','Dhaka',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(12,'Shariatpur','শরীয়তপুর','SHR','Dhaka',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(13,'Kishoreganj','কিশোরগঞ্জ','KSG','Dhaka',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(14,'Chattogram','চট্টগ্রাম','CTG','Chattogram',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(15,'Cox\'s Bazar','কক্সবাজার','CXB','Chattogram',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(16,'Cumilla','কুমিল্লা','CML','Chattogram',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(17,'Feni','ফেনী','FNI','Chattogram',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(18,'Noakhali','নোয়াখালী','NKL','Chattogram',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(19,'Lakshmipur','লক্ষ্মীপুর','LKP','Chattogram',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(20,'Brahmanbaria','ব্রাহ্মণবাড়িয়া','BMB','Chattogram',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(21,'Chandpur','চাঁদপুর','CHP','Chattogram',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(22,'Rangamati','রাঙ্গামাটি','RNG','Chattogram',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(23,'Khagrachhari','খাগড়াছড়ি','KGC','Chattogram',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(24,'Bandarban','বান্দরবান','BDB','Chattogram',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(25,'Rajshahi','রাজশাহী','RJH','Rajshahi',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(26,'Bogura','বগুড়া','BGR','Rajshahi',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(27,'Pabna','পাবনা','PBN','Rajshahi',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(28,'Sirajganj','সিরাজগঞ্জ','SRG','Rajshahi',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(29,'Naogaon','নওগাঁ','NGN','Rajshahi',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(30,'Natore','নাটোর','NTR','Rajshahi',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(31,'Joypurhat','জয়পুরহাট','JPH','Rajshahi',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(32,'Chapainawabganj','চাঁপাইনবাবগঞ্জ','CNG','Rajshahi',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(33,'Khulna','খুলনা','KLN','Khulna',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(34,'Jashore','যশোর','JSR','Khulna',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(35,'Kushtia','কুষ্টিয়া','KST','Khulna',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(36,'Satkhira','সাতক্ষীরা','STK','Khulna',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(37,'Bagerhat','বাগেরহাট','BGT','Khulna',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(38,'Jhenaidah','ঝিনাইদহ','JND','Khulna',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(39,'Chuadanga','চুয়াডাঙ্গা','CDG','Khulna',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(40,'Meherpur','মেহেরপুর','MHP','Khulna',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(41,'Magura','মাগুরা','MGR','Khulna',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(42,'Narail','নড়াইল','NRL','Khulna',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(43,'Barishal','বরিশাল','BSL','Barishal',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(44,'Bhola','ভোলা','BHL','Barishal',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(45,'Patuakhali','পটুয়াখালী','PTK','Barishal',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(46,'Pirojpur','পিরোজপুর','PRJ','Barishal',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(47,'Barguna','বরগুনা','BRG','Barishal',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(48,'Jhalokathi','ঝালকাঠি','JLK','Barishal',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(49,'Sylhet','সিলেট','SYL','Sylhet',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(50,'Moulvibazar','মৌলভীবাজার','MLB','Sylhet',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(51,'Habiganj','হবিগঞ্জ','HBG','Sylhet',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(52,'Sunamganj','সুনামগঞ্জ','SNG','Sylhet',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(53,'Rangpur','রংপুর','RPR','Rangpur',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(54,'Dinajpur','দিনাজপুর','DNP','Rangpur',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(55,'Gaibandha','গাইবান্ধা','GBD','Rangpur',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(56,'Kurigram','কুড়িগ্রাম','KRG','Rangpur',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(57,'Lalmonirhat','লালমনিরহাট','LMH','Rangpur',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(58,'Nilphamari','নীলফামারী','NPM','Rangpur',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(59,'Panchagarh','পঞ্চগড়','PNC','Rangpur',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(60,'Thakurgaon','ঠাকুরগাঁও','TKG','Rangpur',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(61,'Mymensingh','ময়মনসিংহ','MYM','Mymensingh',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(62,'Jamalpur','জামালপুর','JML','Mymensingh',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(63,'Netrokona','নেত্রকোণা','NTK','Mymensingh',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(64,'Sherpur','শেরপুর','SHP','Mymensingh',18,'active','2026-08-01 05:09:40','2026-08-01 05:17:15');
/*!40000 ALTER TABLE `districts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `earn_leave_payouts`
--

DROP TABLE IF EXISTS `earn_leave_payouts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `earn_leave_payouts` (
  `payout_id` int NOT NULL AUTO_INCREMENT,
  `employee_id` int NOT NULL,
  `payout_type` enum('monthly','yearly') COLLATE utf8mb4_unicode_ci NOT NULL,
  `year_month` varchar(7) COLLATE utf8mb4_unicode_ci NOT NULL,
  `leave_days` decimal(5,1) NOT NULL,
  `daily_rate` decimal(10,2) NOT NULL,
  `total_payout` decimal(12,2) NOT NULL,
  `status` enum('processed','paid') COLLATE utf8mb4_unicode_ci DEFAULT 'processed',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`payout_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `earn_leave_payouts`
--

LOCK TABLES `earn_leave_payouts` WRITE;
/*!40000 ALTER TABLE `earn_leave_payouts` DISABLE KEYS */;
/*!40000 ALTER TABLE `earn_leave_payouts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `employee_audit_log`
--

DROP TABLE IF EXISTS `employee_audit_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `employee_audit_log` (
  `log_id` int NOT NULL AUTO_INCREMENT,
  `employee_id` int DEFAULT NULL,
  `action` enum('add','update','delete','view') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_id` int DEFAULT NULL,
  `change_details` text COLLATE utf8mb4_unicode_ci,
  `timestamp` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`log_id`),
  KEY `idx_employee_id` (`employee_id`),
  KEY `idx_action` (`action`),
  KEY `idx_timestamp` (`timestamp`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `employee_audit_log`
--

LOCK TABLES `employee_audit_log` WRITE;
/*!40000 ALTER TABLE `employee_audit_log` DISABLE KEYS */;
/*!40000 ALTER TABLE `employee_audit_log` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `employee_health_records`
--

DROP TABLE IF EXISTS `employee_health_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `employee_health_records` (
  `id` int NOT NULL AUTO_INCREMENT,
  `employee_id` int NOT NULL,
  `blood_group` varchar(10) DEFAULT NULL,
  `height_cm` decimal(5,2) DEFAULT NULL,
  `weight_kg` decimal(5,2) DEFAULT NULL,
  `medical_conditions` text,
  `allergies` text,
  `doctor_clearance_date` date DEFAULT NULL,
  `checkup_date` date DEFAULT NULL,
  `insurance_no` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `employee_health_records`
--

LOCK TABLES `employee_health_records` WRITE;
/*!40000 ALTER TABLE `employee_health_records` DISABLE KEYS */;
INSERT INTO `employee_health_records` VALUES (1,1,'B+',170.00,68.00,'','',NULL,'2026-05-15','','2026-10-30 16:17:24'),(2,1,'B+',170.00,68.00,'','',NULL,'2026-05-15','','2026-10-30 16:19:39'),(3,1,'B+',170.00,68.00,'Fit','Physically healthy',NULL,'2026-05-15','','2026-10-30 16:30:33'),(4,1,'B+',170.00,68.00,'Fit','Physically healthy',NULL,'2026-05-15','','2026-10-30 16:31:06');
/*!40000 ALTER TABLE `employee_health_records` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `employee_incentives`
--

DROP TABLE IF EXISTS `employee_incentives`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `employee_incentives` (
  `incentive_id` int NOT NULL AUTO_INCREMENT,
  `employee_id` int NOT NULL,
  `month` varchar(7) COLLATE utf8mb4_unicode_ci NOT NULL,
  `incentive_type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `base_salary` decimal(10,2) NOT NULL DEFAULT '0.00',
  `attendance_rate` decimal(5,2) NOT NULL DEFAULT '0.00',
  `production_target` int NOT NULL DEFAULT '0',
  `actual_production` int NOT NULL DEFAULT '0',
  `quality_rate` decimal(5,2) NOT NULL DEFAULT '0.00',
  `efficiency_rate` decimal(5,2) NOT NULL DEFAULT '0.00',
  `incentive_amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `total_earnings` decimal(10,2) NOT NULL DEFAULT '0.00',
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`incentive_id`),
  KEY `employee_id` (`employee_id`),
  CONSTRAINT `employee_incentives_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`employee_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `employee_incentives`
--

LOCK TABLES `employee_incentives` WRITE;
/*!40000 ALTER TABLE `employee_incentives` DISABLE KEYS */;
/*!40000 ALTER TABLE `employee_incentives` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `employee_increments`
--

DROP TABLE IF EXISTS `employee_increments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `employee_increments` (
  `increment_id` int NOT NULL AUTO_INCREMENT,
  `employee_id` int NOT NULL,
  `increment_type` enum('annual','special','performance') COLLATE utf8mb4_unicode_ci DEFAULT 'annual',
  `effective_date` date NOT NULL,
  `previous_gross` decimal(12,2) NOT NULL,
  `increment_amount` decimal(12,2) NOT NULL,
  `new_gross` decimal(12,2) NOT NULL,
  `approved_by` int DEFAULT NULL,
  `status` enum('pending','approved','processed') COLLATE utf8mb4_unicode_ci DEFAULT 'approved',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`increment_id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `employee_increments`
--

LOCK TABLES `employee_increments` WRITE;
/*!40000 ALTER TABLE `employee_increments` DISABLE KEYS */;
INSERT INTO `employee_increments` VALUES (1,1,'annual','2026-11-01',0.00,1200.00,1200.00,NULL,'approved','2026-10-30 10:13:54'),(2,1,'annual','2026-11-01',0.00,1000.00,1000.00,NULL,'approved','2026-10-30 10:17:23'),(3,1,'annual','2026-11-01',0.00,1000.00,1000.00,NULL,'approved','2026-10-30 10:19:38'),(4,1,'annual','2026-11-01',0.00,1000.00,1000.00,NULL,'approved','2026-10-30 10:30:32'),(5,1,'annual','2026-11-01',0.00,1000.00,1000.00,NULL,'approved','2026-10-30 10:31:05');
/*!40000 ALTER TABLE `employee_increments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `employee_layoffs`
--

DROP TABLE IF EXISTS `employee_layoffs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `employee_layoffs` (
  `layoff_id` int NOT NULL AUTO_INCREMENT,
  `employee_id` int NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `layoff_reason` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `compensation_percentage` decimal(5,2) DEFAULT '50.00',
  `status` enum('active','recalled','terminated') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`layoff_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `employee_layoffs`
--

LOCK TABLES `employee_layoffs` WRITE;
/*!40000 ALTER TABLE `employee_layoffs` DISABLE KEYS */;
INSERT INTO `employee_layoffs` VALUES (1,1,'2026-11-01','2026-11-07','Machinery overhaul',50.00,'active','2026-10-30 10:30:32'),(2,1,'2026-11-01','2026-11-07','Machinery overhaul',50.00,'active','2026-10-30 10:31:05');
/*!40000 ALTER TABLE `employee_layoffs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `employee_movements`
--

DROP TABLE IF EXISTS `employee_movements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `employee_movements` (
  `movement_id` int NOT NULL AUTO_INCREMENT,
  `employee_id` int NOT NULL,
  `movement_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time DEFAULT NULL,
  `destination` varchar(255) NOT NULL,
  `purpose` varchar(255) NOT NULL,
  `movement_type` enum('official','personal','buyer_visit') DEFAULT 'official',
  `status` enum('approved','pending','rejected') DEFAULT 'approved',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`movement_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `employee_movements`
--

LOCK TABLES `employee_movements` WRITE;
/*!40000 ALTER TABLE `employee_movements` DISABLE KEYS */;
/*!40000 ALTER TABLE `employee_movements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `employee_policy_tags`
--

DROP TABLE IF EXISTS `employee_policy_tags`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `employee_policy_tags` (
  `id` int NOT NULL AUTO_INCREMENT,
  `employee_id` int NOT NULL,
  `policy_name` varchar(150) NOT NULL,
  `policy_type` varchar(100) NOT NULL DEFAULT 'Operational',
  `effective_date` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'active',
  `remarks` text,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `employee_policy_tags`
--

LOCK TABLES `employee_policy_tags` WRITE;
/*!40000 ALTER TABLE `employee_policy_tags` DISABLE KEYS */;
INSERT INTO `employee_policy_tags` VALUES (1,1,'General RMG Shift','Operational','2026-01-01',NULL,'active','','2026-10-30 16:30:33'),(2,1,'General RMG Shift','Operational','2026-01-01',NULL,'active','','2026-10-30 16:31:06');
/*!40000 ALTER TABLE `employee_policy_tags` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `employee_promotions`
--

DROP TABLE IF EXISTS `employee_promotions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `employee_promotions` (
  `promotion_id` int NOT NULL AUTO_INCREMENT,
  `employee_id` int NOT NULL,
  `effective_date` date NOT NULL,
  `previous_designation` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `new_designation` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `previous_department` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `new_department` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `salary_increment` decimal(12,2) DEFAULT '0.00',
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`promotion_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `employee_promotions`
--

LOCK TABLES `employee_promotions` WRITE;
/*!40000 ALTER TABLE `employee_promotions` DISABLE KEYS */;
INSERT INTO `employee_promotions` VALUES (1,1,'2026-11-01','Manager','Manager','','',1500.00,'Promotion to Senior','2026-10-30 10:30:32'),(2,1,'2026-11-01','Manager','Manager','','',1500.00,'Promotion to Senior','2026-10-30 10:31:05');
/*!40000 ALTER TABLE `employee_promotions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `employee_seat_allotment`
--

DROP TABLE IF EXISTS `employee_seat_allotment`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `employee_seat_allotment` (
  `allotment_id` int NOT NULL AUTO_INCREMENT,
  `employee_id` int NOT NULL,
  `vehicle_id` int NOT NULL,
  `route_id` int DEFAULT NULL,
  `seat_number` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `valid_from` date NOT NULL,
  `valid_to` date DEFAULT NULL,
  `status` enum('active','inactive','expired','cancelled') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`allotment_id`),
  KEY `employee_id` (`employee_id`),
  KEY `vehicle_id` (`vehicle_id`),
  CONSTRAINT `employee_seat_allotment_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `employee_seat_allotment_ibfk_2` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`vehicle_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `employee_seat_allotment`
--

LOCK TABLES `employee_seat_allotment` WRITE;
/*!40000 ALTER TABLE `employee_seat_allotment` DISABLE KEYS */;
INSERT INTO `employee_seat_allotment` VALUES (1,1,1,6,'2','2026-01-07','2026-01-31','active','2026-01-07 11:12:20','2026-01-07 12:20:03');
/*!40000 ALTER TABLE `employee_seat_allotment` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `employee_submitted_documents`
--

DROP TABLE IF EXISTS `employee_submitted_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `employee_submitted_documents` (
  `id` int NOT NULL AUTO_INCREMENT,
  `employee_id` int NOT NULL,
  `document_type` varchar(100) NOT NULL,
  `document_name` varchar(255) NOT NULL,
  `document_number` varchar(100) DEFAULT NULL,
  `submission_date` date DEFAULT NULL,
  `verification_status` varchar(50) NOT NULL DEFAULT 'Submitted',
  `remarks` text,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `employee_submitted_documents`
--

LOCK TABLES `employee_submitted_documents` WRITE;
/*!40000 ALTER TABLE `employee_submitted_documents` DISABLE KEYS */;
/*!40000 ALTER TABLE `employee_submitted_documents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `employee_tax_certificates`
--

DROP TABLE IF EXISTS `employee_tax_certificates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `employee_tax_certificates` (
  `id` int NOT NULL AUTO_INCREMENT,
  `employee_id` int NOT NULL,
  `tin_number` varchar(50) NOT NULL,
  `tax_circle` varchar(100) DEFAULT NULL,
  `tax_zone` varchar(100) DEFAULT NULL,
  `assessment_year` varchar(20) NOT NULL DEFAULT '2025-2026',
  `tax_amount` decimal(12,2) DEFAULT '0.00',
  `tds_deducted` decimal(12,2) DEFAULT '0.00',
  `submission_status` varchar(50) NOT NULL DEFAULT 'Submitted',
  `submission_date` date DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `employee_tax_certificates`
--

LOCK TABLES `employee_tax_certificates` WRITE;
/*!40000 ALTER TABLE `employee_tax_certificates` DISABLE KEYS */;
INSERT INTO `employee_tax_certificates` VALUES (1,1,'123456789012','Circle-54','Zone-3 Gazipur','2025-2026',0.00,0.00,'Submitted','2026-09-30','2026-10-30 16:17:24'),(2,1,'123456789012','Circle-54','Zone-3 Gazipur','2025-2026',0.00,0.00,'Submitted','2026-09-30','2026-10-30 16:19:40'),(3,1,'123456789012','Circle-54','Zone-3 Gazipur','2025-2026',0.00,0.00,'Submitted','2026-09-30','2026-10-30 16:30:33'),(4,1,'123456789012','Circle-54','Zone-3 Gazipur','2025-2026',0.00,0.00,'Submitted','2026-09-30','2026-10-30 16:31:06');
/*!40000 ALTER TABLE `employee_tax_certificates` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ex_factory_lines`
--

DROP TABLE IF EXISTS `ex_factory_lines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ex_factory_lines` (
  `id` int NOT NULL AUTO_INCREMENT,
  `shipment_id` int NOT NULL,
  `color` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `size` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `qty` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `idx_exfl_shipment` (`shipment_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `employee_vaccinations`
--

DROP TABLE IF EXISTS `employee_vaccinations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `employee_vaccinations` (
  `id` int NOT NULL AUTO_INCREMENT,
  `employee_id` int NOT NULL,
  `vaccine_name` varchar(150) NOT NULL,
  `dose_number` varchar(50) NOT NULL DEFAULT '1st Dose',
  `vaccination_date` date DEFAULT NULL,
  `certificate_no` varchar(100) DEFAULT NULL,
  `dose_status` varchar(50) NOT NULL DEFAULT 'Fully Vaccinated',
  `center_name` varchar(200) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `employee_vaccinations`
--

LOCK TABLES `employee_vaccinations` WRITE;
/*!40000 ALTER TABLE `employee_vaccinations` DISABLE KEYS */;
INSERT INTO `employee_vaccinations` VALUES (1,1,'COVID-19 Booster','3rd Dose','2026-02-10','VAC-998877','Fully Vaccinated','Gazipur Sadar Hospital','2026-10-30 16:17:24'),(2,1,'COVID-19 Booster','3rd Dose','2026-02-10','VAC-998877','Fully Vaccinated','Gazipur Sadar Hospital','2026-10-30 16:19:39'),(3,1,'COVID-19 Booster','3rd Dose','2026-02-10','VAC-998877','Fully Vaccinated','Gazipur Sadar Hospital','2026-10-30 16:30:33'),(4,1,'COVID-19 Booster','3rd Dose','2026-02-10','VAC-998877','Fully Vaccinated','Gazipur Sadar Hospital','2026-10-30 16:31:06');
/*!40000 ALTER TABLE `employee_vaccinations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ex_factory_shipments`
--

DROP TABLE IF EXISTS `ex_factory_shipments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ex_factory_shipments` (
  `shipment_id` int NOT NULL AUTO_INCREMENT,
  `shipment_no` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `po_id` int NOT NULL COMMENT 'production_orders.po_id',
  `style_id` int DEFAULT NULL,
  `buyer_id` int DEFAULT NULL,
  `ship_date` date NOT NULL,
  `ship_mode` enum('sea','air','road','courier') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'sea',
  `destination` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `export_document_id` int DEFAULT NULL COMMENT 'export_documents: the commercial invoice it ships under',
  `invoice_no` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `vehicle_no` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `driver_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `driver_phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `container_no` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `seal_no` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cartons` int NOT NULL DEFAULT '0',
  `total_qty` int NOT NULL DEFAULT '0',
  `gross_weight` decimal(10,2) DEFAULT NULL,
  `cbm` decimal(10,3) DEFAULT NULL,
  `currency` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'USD',
  `unit_price` decimal(12,4) NOT NULL DEFAULT '0.0000' COMMENT 'the order price when shipped',
  `value` decimal(15,2) NOT NULL DEFAULT '0.00',
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `status` enum('shipped','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'shipped',
  `cancel_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cancelled_by` int DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`shipment_id`),
  UNIQUE KEY `uq_exf_no` (`shipment_no`),
  KEY `idx_exf_order` (`po_id`,`status`),
  KEY `idx_exf_date` (`ship_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `employee_weekends`
--

DROP TABLE IF EXISTS `employee_weekends`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `employee_weekends` (
  `id` int NOT NULL AUTO_INCREMENT,
  `employee_id` int NOT NULL,
  `weekend_days` varchar(100) NOT NULL DEFAULT 'Friday',
  `effective_date` date DEFAULT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'active',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `employee_weekends`
--

LOCK TABLES `employee_weekends` WRITE;
/*!40000 ALTER TABLE `employee_weekends` DISABLE KEYS */;
/*!40000 ALTER TABLE `employee_weekends` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `export_bill_documents`
--

DROP TABLE IF EXISTS `export_bill_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `export_bill_documents` (
  `id` int NOT NULL AUTO_INCREMENT,
  `bill_id` int NOT NULL,
  `document_id` int NOT NULL COMMENT 'export_documents.document_id',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bill_document` (`bill_id`,`document_id`),
  KEY `idx_bill_document` (`document_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `export_bills`
--

DROP TABLE IF EXISTS `export_bills`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `export_bills` (
  `bill_id` int NOT NULL AUTO_INCREMENT,
  `bill_no` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `lc_id` int NOT NULL COMMENT 'export L/C or sales contract (letters_of_credit)',
  `buyer_id` int DEFAULT NULL,
  `currency` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'USD',
  `bill_amount` decimal(15,2) NOT NULL,
  `base_rate` decimal(15,6) NOT NULL DEFAULT '1.000000' COMMENT 'base currency per unit of the bill currency at submission',
  `submission_date` date NOT NULL,
  `bank_ref` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'the bank''s bill reference (FDBC / FDBP no.)',
  `negotiating_bank` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('submitted','accepted','partially_realized','realized','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'submitted',
  `acceptance_date` date DEFAULT NULL,
  `maturity_date` date DEFAULT NULL,
  `receivable_id` int DEFAULT NULL COMMENT 'accounts_receivable row posted on submission',
  `realized_amount` decimal(15,2) NOT NULL DEFAULT '0.00' COMMENT 'bill currency, through this module',
  `short_amount` decimal(15,2) NOT NULL DEFAULT '0.00' COMMENT 'bill currency written off on the final realization',
  `remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `cancelled_at` datetime DEFAULT NULL,
  `cancel_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`bill_id`),
  UNIQUE KEY `uq_export_bill_no` (`bill_no`),
  KEY `idx_export_bill_lc` (`lc_id`),
  KEY `idx_export_bill_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `employees`
--

DROP TABLE IF EXISTS `employees`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `employees` (
  `employee_id` int NOT NULL AUTO_INCREMENT,
  `employee_code` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `first_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `alternate_phone` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `gender` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `blood_group` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `marital_status` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nationality` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `religion` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nid_number` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `passport_number` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `present_address` text COLLATE utf8mb4_unicode_ci,
  `permanent_address` text COLLATE utf8mb4_unicode_ci,
  `city` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `postal_code` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `country` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `department_id` int DEFAULT NULL,
  `position_id` int DEFAULT NULL,
  `worker_grade` int DEFAULT NULL,
  `section_id` int DEFAULT NULL,
  `line_id` int DEFAULT NULL,
  `shift_id` int DEFAULT NULL,
  `cost_center_id` int DEFAULT NULL,
  `employment_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `hire_date` date DEFAULT NULL,
  `confirmation_date` date DEFAULT NULL,
  `salary` decimal(15,2) DEFAULT NULL,
  `basic_salary` decimal(15,2) DEFAULT NULL,
  `house_rent` decimal(15,2) DEFAULT NULL,
  `medical_allowance` decimal(15,2) DEFAULT NULL,
  `transport_allowance` decimal(15,2) DEFAULT NULL,
  `food_allowance` decimal(15,2) DEFAULT NULL,
  `other_allowances` decimal(15,2) DEFAULT NULL,
  `bank_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bank_account` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bank_branch` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `emergency_contact_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `emergency_contact_phone` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `emergency_contact_relation` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `education_qualification` text COLLATE utf8mb4_unicode_ci,
  `experience_years` float DEFAULT NULL,
  `previous_company` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `skills` text COLLATE utf8mb4_unicode_ci,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` int DEFAULT NULL,
  `status` enum('active','inactive','terminated') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`employee_id`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `employees`
--

LOCK TABLES `employees` WRITE;
/*!40000 ALTER TABLE `employees` DISABLE KEYS */;
INSERT INTO `employees` VALUES (1,'EMP-FINAL-01','Final','Test','final.test@example.com','9876543210','','1995-05-05','Female','','','','','','','','','','','',3,1,1,1,1,1,NULL,'Probation','2024-01-01',NULL,NULL,1000.00,0.00,0.00,0.00,0.00,0.00,'','','','','','','',0,'','','',NULL,'active','2026-01-22 22:31:31','2026-10-30 10:17:23'),(2,NULL,'Test','Driver','driver@test.com','1234567890',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,5,5,NULL,NULL,NULL,NULL,NULL,'2026-01-29',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'active','2026-01-29 04:17:38','2026-06-09 18:01:06'),(3,'000001233','Md. Sazzad','Hossain',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,7,10,NULL,7,7,NULL,NULL,'Staff','2019-07-02',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'active','2026-07-31 04:44:25','2026-07-31 10:44:25'),(4,'000002191','Md. Rasel','Mondol',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,7,11,NULL,7,7,NULL,NULL,'Staff','2020-10-18',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'active','2026-07-31 04:44:25','2026-07-31 10:44:25'),(5,'000002369','Md. Lutfor','Rahman',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,7,11,NULL,7,7,NULL,NULL,'Staff','2021-01-04',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'active','2026-07-31 04:44:25','2026-07-31 10:44:25'),(6,'000007183','Shahnewaz','Sina',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,7,12,NULL,7,7,NULL,NULL,'Staff','2025-04-15',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'active','2026-07-31 04:44:25','2026-07-31 10:44:25'),(7,'000007190','Md. Masud','Rana',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,7,13,NULL,7,7,NULL,NULL,'Staff','2025-04-15',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'active','2026-07-31 04:44:25','2026-07-31 10:44:25'),(8,'000007195','Md.','Obaidulla',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,7,13,NULL,7,7,NULL,NULL,'Staff','2025-04-15',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'active','2026-07-31 04:44:25','2026-07-31 10:44:25'),(9,'000007224','Abu Sadat','Al Chisti',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,7,14,NULL,7,7,NULL,NULL,'Staff','2025-05-05',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'active','2026-07-31 04:44:25','2026-07-31 10:44:25'),(10,'000007246','Sakibul Hassan','Sohug',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,7,15,NULL,7,7,NULL,NULL,'Staff','2025-06-21',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'active','2026-07-31 04:44:25','2026-07-31 10:44:25'),(11,'081001360','Fahim Muntasir','Bappi',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,7,16,NULL,7,7,NULL,NULL,'Staff','2024-11-16',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'active','2026-07-31 04:44:25','2026-07-31 10:44:25'),(12,'091004451','Md. Alomgir','Hossain',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,7,11,NULL,7,7,NULL,NULL,'Staff','2022-04-11',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'active','2026-07-31 04:44:25','2026-07-31 10:44:25'),(13,'000006568','Md. Zosim','Uddin',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,7,17,NULL,7,8,NULL,NULL,'Worker','2023-05-10',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'active','2026-07-31 04:44:25','2026-07-31 10:44:25'),(14,'000006798','Md. Al','Amin',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,7,17,NULL,7,8,NULL,NULL,'Worker','2024-01-03',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'active','2026-07-31 04:44:25','2026-07-31 10:44:25'),(15,'000007318','Md. Rabbi','Mahin',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,7,17,NULL,7,8,NULL,NULL,'Worker','2025-08-19',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'active','2026-07-31 04:44:25','2026-07-31 10:44:25'),(16,'000007368','Md. Rashedul','Hoq',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,7,17,NULL,7,8,NULL,NULL,'Worker','2025-09-20',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'active','2026-07-31 04:44:25','2026-07-31 10:44:25'),(17,'000007398','Md. Mostofa','Kamal',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,7,17,NULL,7,8,NULL,NULL,'Worker','2025-10-18',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'active','2026-07-31 04:44:25','2026-07-31 10:44:25'),(18,'000007399','Md. Ahsanul','Haque',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,7,17,NULL,7,8,NULL,NULL,'Worker','2025-10-18',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'active','2026-07-31 04:44:25','2026-07-31 10:44:25'),(19,'000007422','Md. Foysal Hossen','Roni',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,7,17,NULL,7,8,NULL,NULL,'Worker','2025-11-06',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'active','2026-07-31 04:44:25','2026-07-31 10:44:25'),(20,'000007559','Md. Masud','Rana',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,7,18,NULL,7,8,NULL,NULL,'Worker','2026-06-20',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'active','2026-07-31 04:44:25','2026-07-31 10:44:25'),(21,'000007560','Md. Arafat','Khan',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,7,17,NULL,7,8,NULL,NULL,'Worker','2026-06-20',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'active','2026-07-31 04:44:25','2026-07-31 10:44:25');
/*!40000 ALTER TABLE `employees` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `export_cartons`
--

DROP TABLE IF EXISTS `export_cartons`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `export_cartons` (
  `export_carton_id` int NOT NULL AUTO_INCREMENT,
  `document_id` int NOT NULL,
  `carton_number` varchar(50) NOT NULL,
  `quantity` int NOT NULL,
  `description` varchar(255) DEFAULT '',
  `hs_code` varchar(50) DEFAULT '',
  PRIMARY KEY (`export_carton_id`),
  KEY `document_id` (`document_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `export_cartons`
--

LOCK TABLES `export_cartons` WRITE;
/*!40000 ALTER TABLE `export_cartons` DISABLE KEYS */;
/*!40000 ALTER TABLE `export_cartons` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `export_documents`
--

DROP TABLE IF EXISTS `export_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `export_documents` (
  `document_id` int NOT NULL AUTO_INCREMENT,
  `document_number` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `order_id` int NOT NULL,
  `document_type` enum('invoice','packing_list','other') COLLATE utf8mb4_unicode_ci NOT NULL,
  `export_date` date NOT NULL,
  `buyer_id` int DEFAULT NULL,
  `consignee_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `consignee_address` text COLLATE utf8mb4_unicode_ci,
  `port_of_loading` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `port_of_discharge` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `vessel_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `voyage_number` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `invoice_number` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `invoice_value` decimal(15,2) DEFAULT '0.00',
  `currency` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT 'USD',
  `payment_terms` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `shipment_terms` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` int DEFAULT NULL,
  `status` enum('draft','finalized','sent') COLLATE utf8mb4_unicode_ci DEFAULT 'draft',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`document_id`),
  UNIQUE KEY `uq_export_documents_document_number` (`document_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `export_documents`
--

LOCK TABLES `export_documents` WRITE;
/*!40000 ALTER TABLE `export_documents` DISABLE KEYS */;
/*!40000 ALTER TABLE `export_documents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bundle_tickets`
--

DROP TABLE IF EXISTS `bundle_tickets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bundle_tickets` (
  `ticket_id` int NOT NULL AUTO_INCREMENT,
  `bundle_id` int DEFAULT NULL,
  `style_id` int DEFAULT NULL,
  `size_name` varchar(30) DEFAULT NULL,
  `ticket_count` int NOT NULL DEFAULT '0',
  `ticket_type` varchar(30) DEFAULT NULL,
  `printed_date` date DEFAULT NULL,
  `operator_name` varchar(100) DEFAULT NULL,
  `notes` text,
  `status` varchar(30) NOT NULL DEFAULT 'printed',
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`ticket_id`),
  KEY `idx_bt_bundle` (`bundle_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `cutting_executions`
--

DROP TABLE IF EXISTS `cutting_executions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cutting_executions` (
  `execution_id` int NOT NULL AUTO_INCREMENT,
  `execution_number` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `plan_id` int DEFAULT NULL,
  `style_id` int DEFAULT NULL,
  `cutting_room_id` int DEFAULT NULL,
  `operator_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cutting_date` date DEFAULT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `cut_quantity` int NOT NULL DEFAULT '0',
  `defect_quantity` int NOT NULL DEFAULT '0',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'completed',
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`execution_id`),
  UNIQUE KEY `uq_cutting_executions_execution_number` (`execution_number`),
  KEY `idx_ce_plan` (`plan_id`),
  KEY `idx_ce_style` (`style_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `export_realizations`
--

DROP TABLE IF EXISTS `export_realizations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `export_realizations` (
  `realization_id` int NOT NULL AUTO_INCREMENT,
  `bill_id` int NOT NULL,
  `realization_date` date NOT NULL,
  `bank_ref` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `rate` decimal(15,6) NOT NULL DEFAULT '1.000000' COMMENT 'base currency per unit on the day',
  `realized_amount` decimal(15,2) NOT NULL DEFAULT '0.00' COMMENT 'bill currency received (all parts below)',
  `net_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `net_account_id` int DEFAULT NULL,
  `erq_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `btb_margin_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `loan_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `charges_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `tax_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `short_amount` decimal(15,2) NOT NULL DEFAULT '0.00' COMMENT 'bill currency written off (final realization)',
  `settled_base` decimal(15,2) NOT NULL DEFAULT '0.00' COMMENT 'receivable cleared, base currency',
  `fx_amount` decimal(15,2) NOT NULL DEFAULT '0.00' COMMENT 'base: + exchange gain, - loss',
  `remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`realization_id`),
  KEY `idx_realization_bill` (`bill_id`),
  KEY `idx_realization_date` (`realization_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `cutting_qc`
--

DROP TABLE IF EXISTS `cutting_qc`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cutting_qc` (
  `qc_id` int NOT NULL AUTO_INCREMENT,
  `plan_id` int DEFAULT NULL,
  `style_id` int DEFAULT NULL,
  `cutting_room_id` int DEFAULT NULL,
  `inspector_name` varchar(100) DEFAULT NULL,
  `inspection_date` date DEFAULT NULL,
  `checked_quantity` int NOT NULL DEFAULT '0',
  `defect_quantity` int NOT NULL DEFAULT '0',
  `defect_type` varchar(100) DEFAULT NULL,
  `result` varchar(20) NOT NULL DEFAULT 'pass',
  `notes` text,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`qc_id`),
  KEY `idx_cq_plan` (`plan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `finance_bank_reconciliations`
--

DROP TABLE IF EXISTS `finance_bank_reconciliations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `finance_bank_reconciliations` (
  `reconciliation_id` int NOT NULL AUTO_INCREMENT,
  `account_id` int NOT NULL,
  `statement_date` date NOT NULL,
  `statement_balance` decimal(15,2) NOT NULL,
  `deposits_in_transit` decimal(15,2) NOT NULL DEFAULT '0.00',
  `outstanding_cheques` decimal(15,2) NOT NULL DEFAULT '0.00',
  `book_balance` decimal(15,2) NOT NULL,
  `difference` decimal(15,2) NOT NULL,
  `status` enum('balanced','difference') COLLATE utf8mb4_unicode_ci NOT NULL,
  `notes` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`reconciliation_id`),
  KEY `idx_recon_account` (`account_id`,`statement_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `finance_budgets`
--

DROP TABLE IF EXISTS `finance_budgets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `finance_budgets` (
  `budget_id` int NOT NULL AUTO_INCREMENT,
  `fiscal_year_id` int NOT NULL,
  `account_id` int NOT NULL COMMENT 'expense account budgeted',
  `cost_center_id` int NOT NULL DEFAULT '0' COMMENT '0 = whole company',
  `amount` decimal(15,2) NOT NULL,
  `notes` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`budget_id`),
  UNIQUE KEY `uq_budget` (`fiscal_year_id`,`account_id`,`cost_center_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `finance_cheques`
--

DROP TABLE IF EXISTS `finance_cheques`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `finance_cheques` (
  `cheque_id` int NOT NULL AUTO_INCREMENT,
  `cheque_no` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `account_id` int NOT NULL COMMENT 'bank account in chart_of_accounts',
  `direction` enum('issued','received') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'issued',
  `party` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'payee (issued) or drawer (received)',
  `amount` decimal(15,2) NOT NULL,
  `issue_date` date NOT NULL,
  `clearance_date` date DEFAULT NULL,
  `status` enum('pending','cleared','bounced','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `notes` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`cheque_id`),
  UNIQUE KEY `uq_cheque` (`account_id`,`direction`,`cheque_no`),
  KEY `idx_cheque_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `finance_depreciation_entries`
--

DROP TABLE IF EXISTS `finance_depreciation_entries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `finance_depreciation_entries` (
  `entry_id` int NOT NULL AUTO_INCREMENT,
  `asset_id` int NOT NULL,
  `period` char(7) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'YYYY-MM',
  `amount` decimal(15,2) NOT NULL,
  `voucher_id` int DEFAULT NULL,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`entry_id`),
  UNIQUE KEY `uq_depreciation` (`asset_id`,`period`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `finance_opening_balances`
--

DROP TABLE IF EXISTS `finance_opening_balances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `finance_opening_balances` (
  `id` int NOT NULL AUTO_INCREMENT,
  `account_id` int NOT NULL,
  `as_of_date` date NOT NULL COMMENT 'the cut-over date: the same for every account',
  `balance` decimal(15,2) NOT NULL COMMENT 'debit positive, credit negative',
  `last_voucher_id` int DEFAULT NULL COMMENT 'the voucher that last changed it',
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_by` int DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_opening_account` (`account_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `finance_fixed_assets`
--

DROP TABLE IF EXISTS `finance_fixed_assets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `finance_fixed_assets` (
  `asset_id` int NOT NULL AUTO_INCREMENT,
  `asset_code` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `asset_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `asset_account_id` int NOT NULL,
  `expense_account_id` int NOT NULL COMMENT 'depreciation expense',
  `accumulated_account_id` int NOT NULL COMMENT 'accumulated depreciation',
  `cost_center_id` int DEFAULT NULL,
  `purchase_date` date NOT NULL,
  `purchase_cost` decimal(15,2) NOT NULL,
  `salvage_value` decimal(15,2) NOT NULL DEFAULT '0.00',
  `depreciation_method` enum('straight_line','reducing_balance') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'straight_line',
  `annual_rate` decimal(5,2) NOT NULL COMMENT 'percent per year',
  `status` enum('active','disposed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `notes` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`asset_id`),
  UNIQUE KEY `uq_asset_code` (`asset_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `finance_profit_centers`
--

DROP TABLE IF EXISTS `finance_profit_centers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `finance_profit_centers` (
  `profit_center_id` int NOT NULL AUTO_INCREMENT,
  `profit_center_code` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `profit_center_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`profit_center_id`),
  UNIQUE KEY `uq_profit_center_code` (`profit_center_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `finance_vat_returns`
--

DROP TABLE IF EXISTS `finance_vat_returns`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `finance_vat_returns` (
  `return_id` int NOT NULL AUTO_INCREMENT,
  `period` char(7) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'YYYY-MM',
  `output_vat` decimal(15,2) NOT NULL,
  `input_vat` decimal(15,2) NOT NULL,
  `net_payable` decimal(15,2) NOT NULL,
  `status` enum('filed','paid') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'filed',
  `submission_ref` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `filed_date` date NOT NULL,
  `paid_date` date DEFAULT NULL,
  `payment_account_id` int DEFAULT NULL,
  `offset_voucher_id` int DEFAULT NULL COMMENT 'Journal: output VAT set off against input VAT',
  `payment_voucher_id` int DEFAULT NULL COMMENT 'Payment: net VAT paid to NBR',
  `notes` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`return_id`),
  UNIQUE KEY `uq_vat_period` (`period`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `grn_bills`
--

DROP TABLE IF EXISTS `grn_bills`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `grn_bills` (
  `bill_id` int NOT NULL AUTO_INCREMENT,
  `vendor_id` int NOT NULL,
  `bill_no` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'the supplier''s invoice number; the payable''s bill number',
  `bill_date` date NOT NULL,
  `due_date` date NOT NULL,
  `grn_value` decimal(15,2) NOT NULL COMMENT 'value of the GRNs matched (posted to GRNI)',
  `amount` decimal(15,2) NOT NULL COMMENT 'the invoice amount, the payable',
  `variance` decimal(15,2) NOT NULL DEFAULT '0.00' COMMENT 'amount - grn_value, to purchase price variance',
  `payable_id` int DEFAULT NULL COMMENT 'accounts_payable row',
  `variance_voucher_id` int DEFAULT NULL,
  `status` enum('open','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cancel_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`bill_id`),
  KEY `idx_grnbill_vendor` (`vendor_id`),
  KEY `idx_grnbill_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `fiscal_years`
--

DROP TABLE IF EXISTS `fiscal_years`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fiscal_years` (
  `fiscal_year_id` int NOT NULL AUTO_INCREMENT,
  `year_label` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `status` enum('open','locked') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `locked_by` int DEFAULT NULL,
  `locked_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`fiscal_year_id`),
  UNIQUE KEY `uq_fiscal_year_label` (`year_label`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hr_payroll_rules`
--

DROP TABLE IF EXISTS `hr_payroll_rules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hr_payroll_rules` (
  `rule_key` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `rule_value` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `updated_by` int DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`rule_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hr_process_run_lines`
--

DROP TABLE IF EXISTS `hr_process_run_lines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hr_process_run_lines` (
  `line_id` int NOT NULL AUTO_INCREMENT,
  `run_id` int NOT NULL,
  `employee_id` int DEFAULT NULL,
  `cost_center_id` int DEFAULT NULL,
  `basis` decimal(12,2) NOT NULL DEFAULT '0.00' COMMENT 'days, hours, nights ... the amount is based on',
  `rate` decimal(12,2) NOT NULL DEFAULT '0.00',
  `amount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`line_id`),
  KEY `idx_line_run` (`run_id`),
  KEY `idx_line_employee` (`employee_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `hr_process_runs`
--

DROP TABLE IF EXISTS `hr_process_runs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hr_process_runs` (
  `run_id` int NOT NULL AUTO_INCREMENT,
  `process_type` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `period` char(7) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'YYYY-MM (yearly runs: YYYY-12)',
  `department_id` int DEFAULT NULL,
  `params` text COLLATE utf8mb4_unicode_ci,
  `employee_count` int NOT NULL DEFAULT '0',
  `total_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `status` enum('processed','reversed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'processed',
  `remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `reversed_by` int DEFAULT NULL,
  `reversed_at` datetime DEFAULT NULL,
  PRIMARY KEY (`run_id`),
  KEY `idx_run_lookup` (`process_type`,`period`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `lc_amendments`
--

DROP TABLE IF EXISTS `lc_amendments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `lc_amendments` (
  `amendment_id` int NOT NULL AUTO_INCREMENT,
  `lc_id` int NOT NULL,
  `amendment_no` int NOT NULL,
  `amendment_date` date NOT NULL,
  `old_amount` decimal(15,2) DEFAULT NULL,
  `new_amount` decimal(15,2) DEFAULT NULL,
  `old_expiry_date` date DEFAULT NULL,
  `new_expiry_date` date DEFAULT NULL,
  `old_shipment_date` date DEFAULT NULL,
  `new_shipment_date` date DEFAULT NULL,
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`amendment_id`),
  KEY `idx_amend_lc` (`lc_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `login_attempts`
--

DROP TABLE IF EXISTS `login_attempts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `login_attempts` (
  `id` bigint NOT NULL AUTO_INCREMENT,
  `identifier` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'the email or username typed, trimmed and lower-cased',
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci NOT NULL,
  `succeeded` tinyint(1) NOT NULL DEFAULT '0',
  `attempted_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_login_attempts_identifier` (`identifier`,`attempted_at`),
  KEY `idx_login_attempts_ip` (`ip`,`attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `fabric_rolls`
--

DROP TABLE IF EXISTS `fabric_rolls`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fabric_rolls` (
  `roll_id` int NOT NULL AUTO_INCREMENT,
  `roll_number` varchar(60) NOT NULL,
  `barcode` varchar(100) DEFAULT NULL,
  `style_id` int DEFAULT NULL,
  `cutting_room_id` int DEFAULT NULL,
  `length` decimal(10,2) DEFAULT NULL,
  `width` decimal(10,2) DEFAULT NULL,
  `weight` decimal(10,2) DEFAULT NULL,
  `shade` varchar(30) DEFAULT NULL,
  `relaxation_start` datetime DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'received',
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`roll_id`),
  KEY `idx_fr_style` (`style_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `material_booking_bills`
--

DROP TABLE IF EXISTS `material_booking_bills`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `material_booking_bills` (
  `bill_id` int NOT NULL AUTO_INCREMENT,
  `booking_id` int NOT NULL,
  `bill_no` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'the supplier''s invoice number; the payable''s bill number',
  `bill_date` date NOT NULL,
  `due_date` date NOT NULL,
  `amount` decimal(15,2) NOT NULL COMMENT 'booking currency: received quantity x booked price',
  `rate` decimal(15,6) NOT NULL DEFAULT '1.000000' COMMENT 'base currency per unit of the booking currency',
  `base_amount` decimal(15,2) NOT NULL,
  `debit_account_id` int DEFAULT NULL,
  `payable_id` int DEFAULT NULL COMMENT 'accounts_payable row',
  `status` enum('open','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cancel_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`bill_id`),
  KEY `idx_bbill_booking` (`booking_id`),
  KEY `idx_bbill_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `leftover_fabrics`
--

DROP TABLE IF EXISTS `leftover_fabrics`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `leftover_fabrics` (
  `leftover_id` int NOT NULL AUTO_INCREMENT,
  `record_date` date NOT NULL,
  `po_id` int DEFAULT NULL,
  `style_id` int DEFAULT NULL,
  `item_id` int DEFAULT NULL COMMENT 'fabric item, if known',
  `fabric_description` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity` decimal(12,2) NOT NULL,
  `unit` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Yds',
  `kind` enum('leftover','scrap') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'leftover',
  `store_bin` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('in_store','reused','sold','disposed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'in_store',
  `sale_amount` decimal(15,2) DEFAULT NULL,
  `voucher_id` int DEFAULT NULL COMMENT 'receipt voucher of a scrap sale',
  `remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`leftover_id`),
  KEY `idx_leftover_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `material_booking_lines`
--

DROP TABLE IF EXISTS `material_booking_lines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `material_booking_lines` (
  `line_id` int NOT NULL AUTO_INCREMENT,
  `booking_id` int NOT NULL,
  `line_no` int NOT NULL DEFAULT '1',
  `source` enum('costing','bom','manual') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'manual',
  `source_id` int DEFAULT NULL COMMENT 'costing_items.id or bom_components.component_id',
  `item_id` int DEFAULT NULL COMMENT 'items.item_id: receipts go into stock',
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `item_ref` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `color` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gmts_qty` decimal(12,2) NOT NULL DEFAULT '0.00' COMMENT 'garments the line is for',
  `consumption` decimal(12,4) NOT NULL DEFAULT '0.0000' COMMENT 'per garment, in uom',
  `wastage_pct` decimal(5,2) NOT NULL DEFAULT '0.00',
  `required_qty` decimal(14,3) NOT NULL DEFAULT '0.000' COMMENT 'gmts x consumption x (1 + wastage)',
  `booked_qty` decimal(14,3) NOT NULL DEFAULT '0.000',
  `uom` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unit_price` decimal(12,4) NOT NULL DEFAULT '0.0000',
  `amount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `received_qty` decimal(14,3) NOT NULL DEFAULT '0.000',
  `remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`line_id`),
  KEY `idx_bline_booking` (`booking_id`),
  KEY `idx_bline_source` (`source`,`source_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `material_booking_receipts`
--

DROP TABLE IF EXISTS `material_booking_receipts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `material_booking_receipts` (
  `receipt_id` int NOT NULL AUTO_INCREMENT,
  `booking_id` int NOT NULL,
  `line_id` int NOT NULL,
  `receipt_date` date NOT NULL,
  `challan_no` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quantity` decimal(14,3) NOT NULL,
  `warehouse_id` int DEFAULT NULL,
  `stock_moved` tinyint(1) NOT NULL DEFAULT '0',
  `bill_id` int DEFAULT NULL,
  `remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`receipt_id`),
  KEY `idx_breceipt_booking` (`booking_id`),
  KEY `idx_breceipt_line` (`line_id`),
  KEY `idx_breceipt_bill` (`bill_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `material_bookings`
--

DROP TABLE IF EXISTS `material_bookings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `material_bookings` (
  `booking_id` int NOT NULL AUTO_INCREMENT,
  `booking_no` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `booking_type` enum('fabric','trims') COLLATE utf8mb4_unicode_ci NOT NULL,
  `po_id` int NOT NULL COMMENT 'production_orders.po_id',
  `style_id` int DEFAULT NULL,
  `buyer_id` int DEFAULT NULL,
  `costing_id` int DEFAULT NULL COMMENT 'costing_sheets the lines were proposed from',
  `vendor_id` int NOT NULL,
  `booking_date` date NOT NULL,
  `delivery_date` date DEFAULT NULL,
  `currency` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'USD',
  `total_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `status` enum('draft','confirmed','partially_received','received','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `confirmed_by` int DEFAULT NULL,
  `confirmed_at` datetime DEFAULT NULL,
  `cancelled_by` int DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `cancel_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`booking_id`),
  UNIQUE KEY `uq_booking_no` (`booking_no`),
  KEY `idx_booking_order` (`po_id`,`booking_type`),
  KEY `idx_booking_vendor` (`vendor_id`),
  KEY `idx_booking_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `order_closings`
--

DROP TABLE IF EXISTS `order_closings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `order_closings` (
  `closing_id` int NOT NULL AUTO_INCREMENT,
  `po_id` int NOT NULL,
  `closed_on` date NOT NULL,
  `close_type` enum('complete','short','excess') COLLATE utf8mb4_unicode_ci NOT NULL,
  `order_qty` int NOT NULL DEFAULT '0',
  `shipped_qty` int NOT NULL DEFAULT '0',
  `balance_qty` int NOT NULL DEFAULT '0' COMMENT 'ordered - shipped: below zero = excess',
  `currency` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'USD',
  `shipped_value` decimal(15,2) NOT NULL DEFAULT '0.00',
  `short_value` decimal(15,2) NOT NULL DEFAULT '0.00' COMMENT 'pieces short x order price',
  `first_ship_date` date DEFAULT NULL,
  `last_ship_date` date DEFAULT NULL,
  `planned_date` date DEFAULT NULL COMMENT 'ex-factory (else required / due) date of the order',
  `on_time` tinyint(1) DEFAULT NULL COMMENT 'last shipment on or before the planned date; null = no planned date',
  `prev_status` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'order status before closing, restored on reopen',
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('closed','reopened') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'closed',
  `closed_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `reopened_by` int DEFAULT NULL,
  `reopened_at` datetime DEFAULT NULL,
  `reopen_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`closing_id`),
  KEY `idx_close_order` (`po_id`,`status`),
  KEY `idx_close_date` (`closed_on`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `lay_sheets`
--

DROP TABLE IF EXISTS `lay_sheets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `lay_sheets` (
  `lay_id` int NOT NULL AUTO_INCREMENT,
  `lay_number` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `plan_id` int DEFAULT NULL,
  `style_id` int DEFAULT NULL,
  `marker_id` int DEFAULT NULL,
  `cutting_room_id` int DEFAULT NULL,
  `total_plies` int NOT NULL DEFAULT '0',
  `fabric_width` decimal(10,2) NOT NULL DEFAULT '0.00',
  `lay_length` decimal(10,2) NOT NULL DEFAULT '0.00',
  `spreading_method` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `relaxation_hours` int NOT NULL DEFAULT '24',
  `lay_date` date DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`lay_id`),
  UNIQUE KEY `uq_lay_sheets_lay_number` (`lay_number`),
  KEY `idx_lay_plan` (`plan_id`),
  KEY `idx_lay_style` (`style_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `procurement_return_lines`
--

DROP TABLE IF EXISTS `procurement_return_lines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `procurement_return_lines` (
  `id` int NOT NULL AUTO_INCREMENT,
  `return_id` int NOT NULL,
  `grn_line_id` int NOT NULL,
  `item_id` int NOT NULL,
  `quantity` decimal(12,2) NOT NULL,
  `unit_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `amount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `inventory_account_id` int DEFAULT NULL COMMENT 'the account credited (the GRN line''s)',
  PRIMARY KEY (`id`),
  KEY `idx_pretl_return` (`return_id`),
  KEY `idx_pretl_grnline` (`grn_line_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `sales_order_lines`
--

DROP TABLE IF EXISTS `sales_order_lines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sales_order_lines` (
  `line_id` int NOT NULL AUTO_INCREMENT,
  `so_id` int NOT NULL,
  `line_number` int NOT NULL,
  `style_no` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `color` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quantity` decimal(12,2) NOT NULL,
  `unit_price` decimal(12,4) NOT NULL DEFAULT '0.0000',
  `discount_percent` decimal(5,2) NOT NULL DEFAULT '0.00',
  `line_total` decimal(15,2) NOT NULL DEFAULT '0.00' COMMENT 'quantity x price less the discount',
  `delivery_date` date DEFAULT NULL,
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`line_id`),
  KEY `idx_sol_so` (`so_id`),
  CONSTRAINT `fk_sales_order_lines_so` FOREIGN KEY (`so_id`) REFERENCES `sales_orders` (`so_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `panel_numbering`
--

DROP TABLE IF EXISTS `panel_numbering`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `panel_numbering` (
  `numbering_id` int NOT NULL AUTO_INCREMENT,
  `bundle_id` int DEFAULT NULL,
  `style_id` int DEFAULT NULL,
  `size_name` varchar(30) DEFAULT NULL,
  `panel_count` int NOT NULL DEFAULT '0',
  `numbering_date` date DEFAULT NULL,
  `operator_name` varchar(100) DEFAULT NULL,
  `notes` text,
  `status` varchar(30) NOT NULL DEFAULT 'completed',
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`numbering_id`),
  KEY `idx_pn_bundle` (`bundle_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `sewing_incentives`
--

DROP TABLE IF EXISTS `sewing_incentives`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sewing_incentives` (
  `incentive_id` int NOT NULL AUTO_INCREMENT,
  `operator_name` varchar(100) NOT NULL,
  `month` char(7) NOT NULL,
  `incentive_type` enum('production','attendance','quality','efficiency') NOT NULL DEFAULT 'production',
  `base_salary` decimal(12,2) DEFAULT NULL,
  `production_target` int DEFAULT NULL,
  `actual_production` int DEFAULT NULL,
  `incentive_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `attendance_rate` decimal(5,2) DEFAULT NULL,
  `quality_rate` decimal(5,2) DEFAULT NULL,
  `efficiency_rate` decimal(5,2) DEFAULT NULL,
  `remarks` text,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`incentive_id`),
  KEY `idx_sinc_month` (`month`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `sewing_inputs`
--

DROP TABLE IF EXISTS `sewing_inputs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sewing_inputs` (
  `input_id` int NOT NULL AUTO_INCREMENT,
  `line_id` int NOT NULL,
  `style_id` int DEFAULT NULL,
  `order_id` int DEFAULT NULL,
  `bundle_count` int NOT NULL,
  `pcs_per_bundle` int NOT NULL,
  `total_pcs` int NOT NULL,
  `input_date` date NOT NULL,
  `input_time` time DEFAULT NULL,
  `remarks` text,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`input_id`),
  KEY `idx_si_line_date` (`line_id`,`input_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `sewing_machines`
--

DROP TABLE IF EXISTS `sewing_machines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sewing_machines` (
  `machine_id` int NOT NULL AUTO_INCREMENT,
  `line_id` int NOT NULL,
  `machine_type` varchar(60) NOT NULL,
  `machine_model` varchar(100) DEFAULT NULL,
  `machine_status` enum('operational','maintenance','breakdown') NOT NULL DEFAULT 'operational',
  `notes` text,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`machine_id`),
  KEY `idx_sm_line` (`line_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `sewing_operators`
--

DROP TABLE IF EXISTS `sewing_operators`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sewing_operators` (
  `assignment_id` int NOT NULL AUTO_INCREMENT,
  `line_id` int NOT NULL,
  `operator_name` varchar(100) NOT NULL,
  `employee_code` varchar(50) DEFAULT NULL,
  `operation` varchar(60) DEFAULT NULL,
  `skill_grade` enum('A','B','C') NOT NULL DEFAULT 'B',
  `smv` decimal(8,2) DEFAULT NULL,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`assignment_id`),
  KEY `idx_sop_line` (`line_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `sewing_outputs`
--

DROP TABLE IF EXISTS `sewing_outputs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sewing_outputs` (
  `output_id` int NOT NULL AUTO_INCREMENT,
  `line_id` int NOT NULL,
  `style_id` int DEFAULT NULL,
  `order_id` int DEFAULT NULL,
  `output_qty` int NOT NULL,
  `destination` varchar(30) NOT NULL,
  `output_date` date NOT NULL,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`output_id`),
  KEY `idx_so_line_date` (`line_id`,`output_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `sewing_qc_checks`
--

DROP TABLE IF EXISTS `sewing_qc_checks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sewing_qc_checks` (
  `qc_id` int NOT NULL AUTO_INCREMENT,
  `line_id` int NOT NULL,
  `defect_type` varchar(50) NOT NULL,
  `qty_inspected` int NOT NULL,
  `qty_defects` int NOT NULL,
  `severity` enum('minor','major','critical') NOT NULL DEFAULT 'minor',
  `inspector_name` varchar(100) DEFAULT NULL,
  `inspection_date` date NOT NULL,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`qc_id`),
  KEY `idx_sq_line_date` (`line_id`,`inspection_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `fabric_roll_inspections`
--

DROP TABLE IF EXISTS `fabric_roll_inspections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `fabric_roll_inspections` (
  `inspection_id` int NOT NULL AUTO_INCREMENT,
  `roll_no` varchar(60) NOT NULL,
  `item_id` int NOT NULL,
  `grn_id` int DEFAULT NULL,
  `length_yards` decimal(10,2) NOT NULL,
  `width_inches` decimal(8,2) NOT NULL,
  `defect_points` int NOT NULL DEFAULT '0',
  `points_per_100_sq_yd` decimal(8,2) NOT NULL,
  `grade` char(1) NOT NULL,
  `result` enum('passed','failed') NOT NULL,
  `remarks` text,
  `inspected_by` int DEFAULT NULL,
  `inspection_date` date NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`inspection_id`),
  KEY `idx_fri_item` (`item_id`),
  KEY `idx_fri_roll` (`roll_no`),
  KEY `idx_fri_date` (`inspection_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `factories`
--

DROP TABLE IF EXISTS `factories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `factories` (
  `factory_id` int NOT NULL AUTO_INCREMENT,
  `factory_code` varchar(20) NOT NULL,
  `factory_name` varchar(100) NOT NULL,
  `address` text,
  `city` varchar(50) DEFAULT NULL,
  `country` varchar(50) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`factory_id`),
  UNIQUE KEY `factory_code` (`factory_code`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `factories`
--

LOCK TABLES `factories` WRITE;
/*!40000 ALTER TABLE `factories` DISABLE KEYS */;
INSERT INTO `factories` VALUES (1,'BBCL','Big Boss Corporation Ltd.',NULL,NULL,NULL,'active','2026-02-06 11:54:48'),(2,'BBWL','Big Boss Washing Ltd.',NULL,NULL,NULL,'active','2026-02-06 11:55:23'),(3,'ACL','Aptech Caswier Ltd.',NULL,NULL,NULL,'active','2026-02-06 11:56:35'),(4,'SFL','Shanila Fashoin Ltd.',NULL,NULL,NULL,'active','2026-02-15 06:32:41');
/*!40000 ALTER TABLE `factories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `factory_holidays`
--

DROP TABLE IF EXISTS `factory_holidays`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `factory_holidays` (
  `holiday_id` int NOT NULL AUTO_INCREMENT,
  `holiday_title` varchar(255) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `holiday_type` enum('government','festival','company_declared') DEFAULT 'festival',
  `is_recurring` tinyint(1) DEFAULT '0',
  `status` enum('active','removed') DEFAULT 'active',
  `remarks` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`holiday_id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `factory_holidays`
--

LOCK TABLES `factory_holidays` WRITE;
/*!40000 ALTER TABLE `factory_holidays` DISABLE KEYS */;
INSERT INTO `factory_holidays` VALUES (1,'Test Holiday 91','2026-12-16','2026-12-16','festival',0,'active','Victory Day','2026-10-30 10:17:22'),(2,'May Day','2026-05-01','2026-05-01','festival',0,'active','Labor day','2026-10-30 10:17:51'),(3,'Test Holiday 96','2026-12-16','2026-12-16','festival',0,'active','Victory Day','2026-10-30 10:19:38'),(4,'May Day','2026-05-01','2026-05-01','festival',0,'active','Labor day','2026-10-30 10:20:01'),(5,'Test Holiday 25','2026-12-16','2026-12-16','festival',0,'active','Victory Day','2026-10-30 10:30:31'),(6,'Test Holiday 52','2026-12-16','2026-12-16','festival',0,'active','Victory Day','2026-10-30 10:31:04');
/*!40000 ALTER TABLE `factory_holidays` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `factory_weekends`
--

DROP TABLE IF EXISTS `factory_weekends`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `factory_weekends` (
  `weekend_id` int NOT NULL AUTO_INCREMENT,
  `department_id` int DEFAULT NULL,
  `weekend_day` enum('Friday','Saturday','Sunday') DEFAULT 'Friday',
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`weekend_id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `factory_weekends`
--

LOCK TABLES `factory_weekends` WRITE;
/*!40000 ALTER TABLE `factory_weekends` DISABLE KEYS */;
INSERT INTO `factory_weekends` VALUES (1,1,'Friday','active','2026-10-30 10:17:22'),(2,1,'Friday','active','2026-10-30 10:17:51'),(3,1,'Friday','active','2026-10-30 10:19:38'),(4,1,'Friday','active','2026-10-30 10:20:01'),(5,1,'Friday','active','2026-10-30 10:30:31'),(6,1,'Friday','active','2026-10-30 10:31:05');
/*!40000 ALTER TABLE `factory_weekends` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `final_settlements`
--

DROP TABLE IF EXISTS `final_settlements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `final_settlements` (
  `settlement_id` int NOT NULL AUTO_INCREMENT,
  `employee_id` int NOT NULL,
  `resignation_date` date NOT NULL,
  `release_date` date NOT NULL,
  `service_length_years` decimal(4,1) DEFAULT '0.0',
  `encashment_amount` decimal(12,2) DEFAULT '0.00',
  `gratuity_amount` decimal(12,2) DEFAULT '0.00',
  `notice_pay` decimal(12,2) DEFAULT '0.00',
  `deductions` decimal(12,2) DEFAULT '0.00',
  `net_settlement` decimal(12,2) NOT NULL,
  `status` enum('draft','approved','disbursed') COLLATE utf8mb4_unicode_ci DEFAULT 'draft',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`settlement_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `final_settlements`
--

LOCK TABLES `final_settlements` WRITE;
/*!40000 ALTER TABLE `final_settlements` DISABLE KEYS */;
/*!40000 ALTER TABLE `final_settlements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `finishing_ironing`
--

DROP TABLE IF EXISTS `finishing_ironing`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `finishing_ironing` (
  `id` int NOT NULL AUTO_INCREMENT,
  `receive_id` int DEFAULT NULL,
  `batch_no` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `qty_ironed` int NOT NULL DEFAULT '0',
  `qty_defective` int NOT NULL DEFAULT '0',
  `operator_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ironing_date` date DEFAULT NULL,
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `finishing_ironing`
--

LOCK TABLES `finishing_ironing` WRITE;
/*!40000 ALTER TABLE `finishing_ironing` DISABLE KEYS */;
/*!40000 ALTER TABLE `finishing_ironing` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `finishing_packing`
--

DROP TABLE IF EXISTS `finishing_packing`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `finishing_packing` (
  `id` int NOT NULL AUTO_INCREMENT,
  `style_code` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `po_number` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `packing_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'flat',
  `qty_folded` int NOT NULL DEFAULT '0',
  `qty_packed` int NOT NULL DEFAULT '0',
  `carton_count` int NOT NULL DEFAULT '0',
  `pack_date` date DEFAULT NULL,
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `finishing_packing`
--

LOCK TABLES `finishing_packing` WRITE;
/*!40000 ALTER TABLE `finishing_packing` DISABLE KEYS */;
/*!40000 ALTER TABLE `finishing_packing` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `finishing_qc`
--

DROP TABLE IF EXISTS `finishing_qc`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `finishing_qc` (
  `id` int NOT NULL AUTO_INCREMENT,
  `qty_inspected` int NOT NULL DEFAULT '0',
  `qty_passed` int NOT NULL DEFAULT '0',
  `qty_rejected` int NOT NULL DEFAULT '0',
  `defect_type` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `needle_status` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT 'pass',
  `inspector_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `style_code` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `inspection_date` date DEFAULT NULL,
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `finishing_qc`
--

LOCK TABLES `finishing_qc` WRITE;
/*!40000 ALTER TABLE `finishing_qc` DISABLE KEYS */;
/*!40000 ALTER TABLE `finishing_qc` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `finishing_receive`
--

DROP TABLE IF EXISTS `finishing_receive`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `finishing_receive` (
  `id` int NOT NULL AUTO_INCREMENT,
  `batch_no` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `po_number` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `style_code` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `qty_received` int NOT NULL DEFAULT '0',
  `received_date` date DEFAULT NULL,
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `finishing_receive`
--

LOCK TABLES `finishing_receive` WRITE;
/*!40000 ALTER TABLE `finishing_receive` DISABLE KEYS */;
/*!40000 ALTER TABLE `finishing_receive` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `garment_sample_types`
--

DROP TABLE IF EXISTS `garment_sample_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `garment_sample_types` (
  `sample_type_id` int NOT NULL AUTO_INCREMENT,
  `sample_type_code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Short unique code e.g. PROTO, FIT, PPS',
  `sample_type_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Descriptive name e.g. Proto Sample',
  `description` text COLLATE utf8mb4_unicode_ci,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`sample_type_id`),
  UNIQUE KEY `sample_type_code` (`sample_type_code`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Stores various garment sample types used in RMG Merchandising';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `garment_sample_types`
--

LOCK TABLES `garment_sample_types` WRITE;
/*!40000 ALTER TABLE `garment_sample_types` DISABLE KEYS */;
INSERT INTO `garment_sample_types` VALUES (1,'PROTO','Proto Sample','Initial sample made from mock-up fabric to check fit and styling.','active','2026-06-24 06:46:13','2026-06-24 06:46:13'),(2,'FIT','Fit Sample','Sample made to test fit, measurements, and patterns on standard models.','active','2026-06-24 06:46:13','2026-06-24 06:46:13'),(3,'PHOTO','Photo Sample','Made in actual fabric/colours for catalogue or marketing photoshoots.','active','2026-06-24 06:46:13','2026-06-24 06:46:13'),(4,'SIZE_SET','Size Set Sample','Sample set prepared across all sizes to verify scale and grading.','active','2026-06-24 06:46:13','2026-06-24 06:46:13'),(5,'PP','Pre-Production Sample','Final sample made in the production sewing line with actual fabric/trims before bulk cutting starts.','active','2026-06-24 06:46:13','2026-06-24 06:46:13'),(6,'TOP','Top of Production Sample','Sample pulled from the initial bulk production line run to verify final output.','active','2026-06-24 06:46:13','2026-06-24 06:46:13');
/*!40000 ALTER TABLE `garment_sample_types` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `garments_items`
--

DROP TABLE IF EXISTS `garments_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `garments_items` (
  `item_id` int NOT NULL AUTO_INCREMENT,
  `item_code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Unique code e.g. GITEM_01',
  `item_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Descriptive name e.g. Basic T-Shirt',
  `description` text COLLATE utf8mb4_unicode_ci,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`item_id`),
  UNIQUE KEY `item_code` (`item_code`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Stores actual garments items';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `garments_items`
--

LOCK TABLES `garments_items` WRITE;
/*!40000 ALTER TABLE `garments_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `garments_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `gate_pass_items`
--

DROP TABLE IF EXISTS `gate_pass_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `gate_pass_items` (
  `id` int NOT NULL AUTO_INCREMENT,
  `gate_pass_id` int NOT NULL,
  `buyer_id` int DEFAULT NULL,
  `style_id` int DEFAULT NULL,
  `allocation_no` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `item_category_id` int DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `color` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `size` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unit` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quantity` decimal(15,2) NOT NULL DEFAULT '0.00',
  `weight` decimal(15,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `gate_pass_id` (`gate_pass_id`),
  KEY `buyer_id` (`buyer_id`),
  KEY `style_id` (`style_id`),
  KEY `item_category_id` (`item_category_id`),
  CONSTRAINT `gate_pass_items_ibfk_1` FOREIGN KEY (`gate_pass_id`) REFERENCES `gate_passes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `gate_pass_items_ibfk_2` FOREIGN KEY (`buyer_id`) REFERENCES `buyers` (`buyer_id`) ON DELETE SET NULL,
  CONSTRAINT `gate_pass_items_ibfk_3` FOREIGN KEY (`style_id`) REFERENCES `styles` (`style_id`) ON DELETE SET NULL,
  CONSTRAINT `gate_pass_items_ibfk_4` FOREIGN KEY (`item_category_id`) REFERENCES `item_categories` (`category_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `gate_pass_items`
--

LOCK TABLES `gate_pass_items` WRITE;
/*!40000 ALTER TABLE `gate_pass_items` DISABLE KEYS */;
INSERT INTO `gate_pass_items` VALUES (1,1,7,11,NULL,NULL,'Mens Long Pant',NULL,'XL','Pcs',3.00,NULL,'2026-03-11 10:42:47'),(2,2,7,11,NULL,NULL,'Sample Fabric',NULL,'XL','Pcs',10.00,NULL,'2026-03-11 10:48:35');
/*!40000 ALTER TABLE `gate_pass_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `gate_passes`
--

DROP TABLE IF EXISTS `gate_passes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `gate_passes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `gate_pass_no` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `challan_no` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `challan_date` date DEFAULT NULL,
  `prepared_for` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `bearer_by` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name_and_desig` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `department_id` int DEFAULT NULL,
  `basis` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `returnable` tinyint(1) DEFAULT '0',
  `date` date NOT NULL,
  `time` time NOT NULL,
  `exp_return_date` date DEFAULT NULL,
  `verified_by` int DEFAULT NULL,
  `approve_by` int DEFAULT NULL,
  `prepared_by` int DEFAULT NULL,
  `designation` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mobile_no` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `supervisor` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `gate_pass_no` (`gate_pass_no`),
  KEY `department_id` (`department_id`),
  KEY `verified_by` (`verified_by`),
  KEY `approve_by` (`approve_by`),
  KEY `prepared_by` (`prepared_by`),
  CONSTRAINT `gate_passes_ibfk_1` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`) ON DELETE SET NULL,
  CONSTRAINT `gate_passes_ibfk_2` FOREIGN KEY (`verified_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  CONSTRAINT `gate_passes_ibfk_3` FOREIGN KEY (`approve_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  CONSTRAINT `gate_passes_ibfk_4` FOREIGN KEY (`prepared_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `gate_passes`
--

LOCK TABLES `gate_passes` WRITE;
/*!40000 ALTER TABLE `gate_passes` DISABLE KEYS */;
INSERT INTO `gate_passes` VALUES (1,'BBCL-GPE-26-00001','','2026-03-11','Buyer','USA','Mr. X','Sample',4,'IP',NULL,1,'2026-03-11','10:38:00','2026-03-25',7,1,1,NULL,NULL,NULL,NULL,'2026-03-11 10:42:47',NULL),(2,'BBCL-GPE-26-00002','','2026-03-11','Test Supplier Ltd','USA','Mr. X','Sample',4,'IP',NULL,1,'2026-03-11','10:38:00','2026-03-25',7,1,1,NULL,NULL,NULL,NULL,'2026-03-11 10:48:35',NULL);
/*!40000 ALTER TABLE `gate_passes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `general_ledger`
--

DROP TABLE IF EXISTS `general_ledger`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `general_ledger` (
  `ledger_id` int NOT NULL AUTO_INCREMENT,
  `transaction_date` date NOT NULL,
  `account_id` int NOT NULL,
  `cost_center_id` int DEFAULT NULL,
  `debit_amount` decimal(15,2) DEFAULT '0.00',
  `credit_amount` decimal(15,2) DEFAULT '0.00',
  `description` text,
  `reference_type` varchar(50) DEFAULT NULL,
  `reference_id` int DEFAULT NULL,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`ledger_id`)
) ENGINE=InnoDB AUTO_INCREMENT=61 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `general_ledger`
--

LOCK TABLES `general_ledger` WRITE;
/*!40000 ALTER TABLE `general_ledger` DISABLE KEYS */;
INSERT INTO `general_ledger` VALUES (1,'2026-07-01',2,NULL,150000.00,0.00,'Export Order Advance Payment - H&M','receipt',1001,1,'2026-08-11 03:23:35','2026-08-11 03:23:35'),(2,'2026-07-01',27,NULL,0.00,150000.00,'Export Order Advance Payment - H&M','receipt',1001,1,'2026-08-11 03:23:35','2026-08-11 03:23:35'),(3,'2026-07-03',31,NULL,45000.00,0.00,'Fabric Purchase Invoice - Apex Textiles','invoice',1002,1,'2026-08-11 03:23:35','2026-08-11 03:23:35'),(4,'2026-07-03',18,NULL,0.00,45000.00,'Fabric Purchase Invoice - Apex Textiles','invoice',1002,1,'2026-08-11 03:23:35','2026-08-11 03:23:35'),(5,'2026-07-05',33,NULL,32000.00,0.00,'Disbursed Sewing Operators Weekly Wage','payment',1003,1,'2026-08-11 03:23:35','2026-08-11 03:23:35'),(6,'2026-07-05',3,NULL,0.00,32000.00,'Disbursed Sewing Operators Weekly Wage','payment',1003,1,'2026-08-11 03:23:35','2026-08-11 03:23:35'),(7,'2026-07-08',38,NULL,12500.00,0.00,'Factory Electricity Bill Payment','payment',1004,1,'2026-08-11 03:23:35','2026-08-11 03:23:35'),(8,'2026-07-08',3,NULL,0.00,12500.00,'Factory Electricity Bill Payment','payment',1004,1,'2026-08-11 03:23:35','2026-08-11 03:23:35'),(9,'2026-07-10',3,NULL,85000.00,0.00,'Export Invoice Realization - Zara','receipt',1005,1,'2026-08-11 03:23:35','2026-08-11 03:23:35'),(10,'2026-07-10',6,NULL,0.00,85000.00,'Export Invoice Realization - Zara','receipt',1005,1,'2026-08-11 03:23:35','2026-08-11 03:23:35'),(11,'2026-07-12',43,NULL,18000.00,0.00,'Staff Salary Partial Disbursement','payment',1006,1,'2026-08-11 03:23:35','2026-08-11 03:23:35'),(12,'2026-07-12',2,NULL,0.00,18000.00,'Staff Salary Partial Disbursement','payment',1006,1,'2026-08-11 03:23:35','2026-08-11 03:23:35'),(13,'2026-07-15',32,NULL,14200.00,0.00,'Trims & Buttons Booking Invoice','invoice',1007,1,'2026-08-11 03:23:35','2026-08-11 03:23:35'),(14,'2026-07-15',18,NULL,0.00,14200.00,'Trims & Buttons Booking Invoice','invoice',1007,1,'2026-08-11 03:23:35','2026-08-11 03:23:35'),(15,'2026-07-20',2,NULL,22000.00,0.00,'Scrap & Waste Fabric Sales Receipt','receipt',1008,1,'2026-08-11 03:23:35','2026-08-11 03:23:35'),(16,'2026-07-20',28,NULL,0.00,22000.00,'Scrap & Waste Fabric Sales Receipt','receipt',1008,1,'2026-08-11 03:23:35','2026-08-11 03:23:35'),(17,'2026-07-12',38,NULL,5400.00,0.00,'Supplier transport bills release','Payment',102,1,'2026-08-11 03:43:31','2026-08-11 03:43:31'),(18,'2026-07-12',3,NULL,0.00,5400.00,'Supplier transport bills release','Payment',102,1,'2026-08-11 03:43:31','2026-08-11 03:43:31'),(19,'2026-07-12',38,NULL,5400.00,0.00,'Supplier transport bills release','Payment',1,1,'2026-08-11 03:48:04','2026-08-11 03:48:04'),(20,'2026-07-12',3,NULL,0.00,5400.00,'Supplier transport bills release','Payment',1,1,'2026-08-11 03:48:04','2026-08-11 03:48:04'),(21,'2026-03-01',3,NULL,500000.00,0.00,'Capital Injection by Shareholders','capital',101,1,'2026-08-11 04:29:21','2026-08-11 04:29:21'),(22,'2026-03-01',25,NULL,0.00,500000.00,'Capital Injection by Shareholders','capital',101,1,'2026-08-11 04:29:21','2026-08-11 04:29:21'),(23,'2026-03-15',27,NULL,0.00,320000.00,'Export Shipment FOB Invoice - Levi Strauss','invoice',102,1,'2026-08-11 04:29:21','2026-08-11 04:29:21'),(24,'2026-03-15',3,NULL,320000.00,0.00,'Export Shipment FOB Invoice - Levi Strauss','invoice',102,1,'2026-08-11 04:29:21','2026-08-11 04:29:21'),(25,'2026-03-25',31,NULL,180000.00,0.00,'Bulk Denim Fabric Purchase','bill',103,1,'2026-08-11 04:29:21','2026-08-11 04:29:21'),(26,'2026-03-25',18,NULL,0.00,180000.00,'Bulk Denim Fabric Purchase','bill',103,1,'2026-08-11 04:29:21','2026-08-11 04:29:21'),(27,'2026-04-05',39,NULL,35000.00,0.00,'Factory Premises Monthly Lease Rent','payment',104,1,'2026-08-11 04:29:21','2026-08-11 04:29:21'),(28,'2026-04-05',3,NULL,0.00,35000.00,'Factory Premises Monthly Lease Rent','payment',104,1,'2026-08-11 04:29:21','2026-08-11 04:29:21'),(29,'2026-04-12',27,NULL,0.00,410000.00,'Export Order Invoice - Target Stores','invoice',105,1,'2026-08-11 04:29:21','2026-08-11 04:29:21'),(30,'2026-04-12',3,NULL,410000.00,0.00,'Export Order Invoice - Target Stores','invoice',105,1,'2026-08-11 04:29:21','2026-08-11 04:29:21'),(31,'2026-04-20',33,NULL,95000.00,0.00,'Sewing & Finishing Operators Monthly Wages','payment',106,1,'2026-08-11 04:29:21','2026-08-11 04:29:21'),(32,'2026-04-20',3,NULL,0.00,95000.00,'Sewing & Finishing Operators Monthly Wages','payment',106,1,'2026-08-11 04:29:21','2026-08-11 04:29:21'),(33,'2026-05-10',43,NULL,45000.00,0.00,'Executive & Admin Staff Salary May','payment',107,1,'2026-08-11 04:29:21','2026-08-11 04:29:21'),(34,'2026-05-10',3,NULL,0.00,45000.00,'Executive & Admin Staff Salary May','payment',107,1,'2026-08-11 04:29:21','2026-08-11 04:29:21'),(35,'2026-05-18',27,NULL,0.00,520000.00,'Export Order Shipment - Next Retail','invoice',108,1,'2026-08-11 04:29:21','2026-08-11 04:29:21'),(36,'2026-05-18',3,NULL,520000.00,0.00,'Export Order Shipment - Next Retail','invoice',108,1,'2026-08-11 04:29:21','2026-08-11 04:29:21'),(37,'2026-05-28',38,NULL,28000.00,0.00,'Gas & Power Utility Bills May','payment',109,1,'2026-08-11 04:29:21','2026-08-11 04:29:21'),(38,'2026-05-28',3,NULL,0.00,28000.00,'Gas & Power Utility Bills May','payment',109,1,'2026-08-11 04:29:21','2026-08-11 04:29:21'),(39,'2026-03-01',3,NULL,500000.00,0.00,'Capital Injection by Shareholders','capital',101,1,'2026-08-11 04:29:33','2026-08-11 04:29:33'),(40,'2026-03-01',25,NULL,0.00,500000.00,'Capital Injection by Shareholders','capital',101,1,'2026-08-11 04:29:33','2026-08-11 04:29:33'),(41,'2026-03-15',27,NULL,0.00,320000.00,'Export Shipment FOB Invoice - Levi Strauss','invoice',102,1,'2026-08-11 04:29:33','2026-08-11 04:29:33'),(42,'2026-03-15',3,NULL,320000.00,0.00,'Export Shipment FOB Invoice - Levi Strauss','invoice',102,1,'2026-08-11 04:29:33','2026-08-11 04:29:33'),(43,'2026-03-25',31,NULL,180000.00,0.00,'Bulk Denim Fabric Purchase','bill',103,1,'2026-08-11 04:29:33','2026-08-11 04:29:33'),(44,'2026-03-25',18,NULL,0.00,180000.00,'Bulk Denim Fabric Purchase','bill',103,1,'2026-08-11 04:29:33','2026-08-11 04:29:33'),(45,'2026-04-05',38,NULL,35000.00,0.00,'Factory Premises Monthly Lease & Utilities','payment',104,1,'2026-08-11 04:29:33','2026-08-11 04:29:33'),(46,'2026-04-05',3,NULL,0.00,35000.00,'Factory Premises Monthly Lease & Utilities','payment',104,1,'2026-08-11 04:29:33','2026-08-11 04:29:33'),(47,'2026-04-12',27,NULL,0.00,410000.00,'Export Order Invoice - Target Stores','invoice',105,1,'2026-08-11 04:29:33','2026-08-11 04:29:33'),(48,'2026-04-12',3,NULL,410000.00,0.00,'Export Order Invoice - Target Stores','invoice',105,1,'2026-08-11 04:29:33','2026-08-11 04:29:33'),(49,'2026-04-20',33,NULL,95000.00,0.00,'Sewing & Finishing Operators Monthly Wages','payment',106,1,'2026-08-11 04:29:33','2026-08-11 04:29:33'),(50,'2026-04-20',3,NULL,0.00,95000.00,'Sewing & Finishing Operators Monthly Wages','payment',106,1,'2026-08-11 04:29:33','2026-08-11 04:29:33'),(51,'2026-05-10',43,NULL,45000.00,0.00,'Executive & Admin Staff Salary May','payment',107,1,'2026-08-11 04:29:33','2026-08-11 04:29:33'),(52,'2026-05-10',3,NULL,0.00,45000.00,'Executive & Admin Staff Salary May','payment',107,1,'2026-08-11 04:29:33','2026-08-11 04:29:33'),(53,'2026-05-18',27,NULL,0.00,520000.00,'Export Order Shipment - Next Retail','invoice',108,1,'2026-08-11 04:29:33','2026-08-11 04:29:33'),(54,'2026-05-18',3,NULL,520000.00,0.00,'Export Order Shipment - Next Retail','invoice',108,1,'2026-08-11 04:29:33','2026-08-11 04:29:33'),(55,'2026-05-28',38,NULL,28000.00,0.00,'Gas & Power Utility Bills May','payment',109,1,'2026-08-11 04:29:33','2026-08-11 04:29:33'),(56,'2026-05-28',3,NULL,0.00,28000.00,'Gas & Power Utility Bills May','payment',109,1,'2026-08-11 04:29:33','2026-08-11 04:29:33'),(57,'2026-06-02',32,NULL,42000.00,0.00,'Zippers, Labels & Buttons Procurement','bill',110,1,'2026-08-11 04:29:33','2026-08-11 04:29:33'),(58,'2026-06-02',18,NULL,0.00,42000.00,'Zippers, Labels & Buttons Procurement','bill',110,1,'2026-08-11 04:29:33','2026-08-11 04:29:33'),(59,'2026-06-15',27,NULL,0.00,480000.00,'Knitwear FOB Export Realization - PVH','invoice',111,1,'2026-08-11 04:29:33','2026-08-11 04:29:33'),(60,'2026-06-15',3,NULL,480000.00,0.00,'Knitwear FOB Export Realization - PVH','invoice',111,1,'2026-08-11 04:29:33','2026-08-11 04:29:33');
/*!40000 ALTER TABLE `general_ledger` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `grn`
--

DROP TABLE IF EXISTS `grn`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `grn` (
  `grn_id` int NOT NULL AUTO_INCREMENT,
  `grn_number` varchar(50) NOT NULL,
  `po_id` int DEFAULT NULL,
  `vendor_id` int DEFAULT NULL,
  `factory_id` int DEFAULT NULL,
  `warehouse_id` int DEFAULT NULL,
  `received_date` date NOT NULL,
  `receipt_date` date DEFAULT NULL,
  `received_by` int DEFAULT NULL,
  `total_amount` decimal(15,2) DEFAULT NULL,
  `posted_value` decimal(15,2) DEFAULT NULL COMMENT 'value posted Dr inventory Cr GRNI',
  `returned_value` decimal(15,2) NOT NULL DEFAULT '0.00' COMMENT 'value of approved purchase returns',
  `posted_at` datetime DEFAULT NULL,
  `bill_id` int DEFAULT NULL,
  `status` enum('draft','pending_qc','approved','rejected') DEFAULT 'draft',
  `remarks` text,
  `comments` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`grn_id`),
  UNIQUE KEY `grn_number` (`grn_number`),
  KEY `po_id` (`po_id`),
  KEY `vendor_id` (`vendor_id`),
  KEY `received_by` (`received_by`),
  KEY `idx_grn_bill` (`bill_id`),
  CONSTRAINT `grn_ibfk_1` FOREIGN KEY (`po_id`) REFERENCES `purchase_orders` (`po_id`) ON DELETE SET NULL,
  CONSTRAINT `grn_ibfk_2` FOREIGN KEY (`vendor_id`) REFERENCES `vendors` (`vendor_id`) ON DELETE SET NULL,
  CONSTRAINT `grn_ibfk_3` FOREIGN KEY (`received_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `grn`
--

LOCK TABLES `grn` WRITE;
/*!40000 ALTER TABLE `grn` DISABLE KEYS */;
/*!40000 ALTER TABLE `grn` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `grn_lines`
--

DROP TABLE IF EXISTS `grn_lines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `grn_lines` (
  `grn_line_id` int NOT NULL AUTO_INCREMENT,
  `grn_id` int DEFAULT NULL,
  `item_id` int DEFAULT NULL,
  `quantity_received` decimal(10,2) DEFAULT NULL,
  `quantity_accepted` decimal(10,2) DEFAULT '0.00',
  `quantity_rejected` decimal(10,2) DEFAULT '0.00',
  `quantity_returned` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT 'sent back on approved purchase returns',
  `unit_price` decimal(10,2) DEFAULT NULL,
  `total_price` decimal(12,2) DEFAULT NULL,
  `inventory_account_id` int DEFAULT NULL,
  `inspection_notes` text,
  `status` enum('pending','inspected','rejected') DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`grn_line_id`),
  KEY `grn_id` (`grn_id`),
  CONSTRAINT `grn_lines_ibfk_1` FOREIGN KEY (`grn_id`) REFERENCES `grn` (`grn_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `grn_lines`
--

LOCK TABLES `grn_lines` WRITE;
/*!40000 ALTER TABLE `grn_lines` DISABLE KEYS */;
/*!40000 ALTER TABLE `grn_lines` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hr_extended_records`
--

DROP TABLE IF EXISTS `hr_extended_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hr_extended_records` (
  `id` int NOT NULL AUTO_INCREMENT,
  `section` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `page` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `data` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=61 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hr_extended_records`
--

LOCK TABLES `hr_extended_records` WRITE;
/*!40000 ALTER TABLE `hr_extended_records` DISABLE KEYS */;
INSERT INTO `hr_extended_records` VALUES (2,'training','schedule','[\"2026-07-14\",\"REG-10023\",\"Lifecycle event recorded successfully for employee.\",\"HR & Admin\",\"Admin User\",\"Completed\"]','2026-07-14 17:17:01',NULL),(3,'training','schedule','[\"2026-07-13\",\"REG-10022\",\"Scheduled cycle or record adjustment configured.\",\"Operations\",\"HR Executive\",\"Active\"]','2026-07-14 17:17:01',NULL),(4,'training','schedule','[\"2026-07-11\",\"REG-10015\",\"Verification details reviewed for buyer audit requirements.\",\"Compliance\",\"Audit Lead\",\"Approved\"]','2026-07-14 17:17:01',NULL),(5,'recruitment','cv-bank','[\"Mizanur Rahman\",\"Sewing Operator\",\"5 Years\",\"$180\",\"Walk-in\",\"Selected\"]','2026-07-14 17:17:27',NULL),(6,'recruitment','cv-bank','[\"Sultana Begum\",\"Helper\",\"2 Years\",\"$130\",\"Reference\",\"Interviewing\"]','2026-07-14 17:17:27',NULL),(7,'recruitment','cv-bank','[\"Kamrul Hasan\",\"Line Supervisor\",\"8 Years\",\"$280\",\"Circular\",\"Shortlisted\"]','2026-07-14 17:17:27',NULL),(8,'recruitment','cv-bank','[\"Kohinur Akter\",\"Quality Inspector\",\"4 Years\",\"$170\",\"Walk-in\",\"Rejected\"]','2026-07-14 17:17:27',NULL),(9,'recruitment','cv-bank','[\"Sajidul Islam\",\"Production Clerk\",\"1 Year\",\"$150\",\"Job Portal\",\"Applied\"]','2026-07-14 17:17:27',NULL),(10,'shift-management','shift-master','[\"General Shift\",\"08:00 AM\",\"05:00 PM\",\"1 Hour\",\"15 Mins\",\"Friday\",\"Active\"]','2026-07-14 17:17:43',NULL),(11,'shift-management','shift-master','[\"Night Shift A\",\"08:00 PM\",\"05:00 AM\",\"1 Hour\",\"10 Mins\",\"Friday\",\"Active\"]','2026-07-14 17:17:43',NULL),(12,'shift-management','shift-master','[\"Rostered Evening Shift\",\"02:00 PM\",\"10:00 PM\",\"30 Mins\",\"15 Mins\",\"Rotating\",\"Active\"]','2026-07-14 17:17:43',NULL),(13,'overtime','ot-approval','[\"2026-07-13\",\"Sewing Line 03\",\"25 Workers\",\"50 Hours\",\"$75.00\",\"Approved\"]','2026-07-14 17:17:51',NULL),(14,'overtime','ot-approval','[\"2026-07-13\",\"Finishing Section\",\"15 Workers\",\"30 Hours\",\"$45.00\",\"Approved\"]','2026-07-14 17:17:52',NULL),(15,'overtime','ot-approval','[\"2026-07-14\",\"Cutting Section\",\"10 Workers\",\"20 Hours\",\"$30.00\",\"Pending Approval\"]','2026-07-14 17:17:52',NULL),(16,'overtime','ot-approval','[\"2026-07-14\",\"Sewing Line 05\",\"28 Workers\",\"56 Hours\",\"$84.00\",\"Pending Approval\"]','2026-07-14 17:17:52',NULL),(17,'benefits','allowance-setup','[\"2026-07-14\",\"REG-10023\",\"Lifecycle event recorded successfully for employee.\",\"HR & Admin\",\"Admin User\",\"Completed\"]','2026-07-14 17:18:01',NULL),(18,'benefits','allowance-setup','[\"2026-07-13\",\"REG-10022\",\"Scheduled cycle or record adjustment configured.\",\"Operations\",\"HR Executive\",\"Active\"]','2026-07-14 17:18:01',NULL),(19,'benefits','allowance-setup','[\"2026-07-11\",\"REG-10015\",\"Verification details reviewed for buyer audit requirements.\",\"Compliance\",\"Audit Lead\",\"Approved\"]','2026-07-14 17:18:01',NULL),(20,'performance','appraisals','[\"2026-07-14\",\"REG-10023\",\"Lifecycle event recorded successfully for employee.\",\"HR & Admin\",\"Admin User\",\"Completed\"]','2026-07-14 17:18:04',NULL),(21,'performance','appraisals','[\"2026-07-13\",\"REG-10022\",\"Scheduled cycle or record adjustment configured.\",\"Operations\",\"HR Executive\",\"Active\"]','2026-07-14 17:18:04',NULL),(22,'performance','appraisals','[\"2026-07-11\",\"REG-10015\",\"Verification details reviewed for buyer audit requirements.\",\"Compliance\",\"Audit Lead\",\"Approved\"]','2026-07-14 17:18:04',NULL),(23,'ess','portal','[\"2026-07-14\",\"REG-10023\",\"Lifecycle event recorded successfully for employee.\",\"HR & Admin\",\"Admin User\",\"Completed\"]','2026-07-14 17:18:13',NULL),(24,'ess','portal','[\"2026-07-13\",\"REG-10022\",\"Scheduled cycle or record adjustment configured.\",\"Operations\",\"HR Executive\",\"Active\"]','2026-07-14 17:18:13',NULL),(25,'ess','portal','[\"2026-07-11\",\"REG-10015\",\"Verification details reviewed for buyer audit requirements.\",\"Compliance\",\"Audit Lead\",\"Approved\"]','2026-07-14 17:18:13',NULL),(26,'loan-advance','requests','[\"2026-07-14\",\"REG-10023\",\"Lifecycle event recorded successfully for employee.\",\"HR & Admin\",\"Admin User\",\"Completed\"]','2026-07-14 17:18:19',NULL),(27,'loan-advance','requests','[\"2026-07-13\",\"REG-10022\",\"Scheduled cycle or record adjustment configured.\",\"Operations\",\"HR Executive\",\"Active\"]','2026-07-14 17:18:19',NULL),(28,'loan-advance','requests','[\"2026-07-11\",\"REG-10015\",\"Verification details reviewed for buyer audit requirements.\",\"Compliance\",\"Audit Lead\",\"Approved\"]','2026-07-14 17:18:19',NULL),(29,'disciplinary','warning-letters','[\"2026-07-14\",\"REG-10023\",\"Lifecycle event recorded successfully for employee.\",\"HR & Admin\",\"Admin User\",\"Completed\"]','2026-07-14 17:18:24',NULL),(30,'disciplinary','warning-letters','[\"2026-07-13\",\"REG-10022\",\"Scheduled cycle or record adjustment configured.\",\"Operations\",\"HR Executive\",\"Active\"]','2026-07-14 17:18:24',NULL),(31,'disciplinary','warning-letters','[\"2026-07-11\",\"REG-10015\",\"Verification details reviewed for buyer audit requirements.\",\"Compliance\",\"Audit Lead\",\"Approved\"]','2026-07-14 17:18:24',NULL),(32,'welfare','canteen-dormitory','[\"2026-07-14\",\"REG-10023\",\"Lifecycle event recorded successfully for employee.\",\"HR & Admin\",\"Admin User\",\"Completed\"]','2026-07-14 17:18:35',NULL),(33,'welfare','canteen-dormitory','[\"2026-07-13\",\"REG-10022\",\"Scheduled cycle or record adjustment configured.\",\"Operations\",\"HR Executive\",\"Active\"]','2026-07-14 17:18:35',NULL),(34,'welfare','canteen-dormitory','[\"2026-07-11\",\"REG-10015\",\"Verification details reviewed for buyer audit requirements.\",\"Compliance\",\"Audit Lead\",\"Approved\"]','2026-07-14 17:18:35',NULL),(35,'time-office','time-cards','[\"2026-07-14\",\"REG-10023\",\"Lifecycle event recorded successfully for employee.\",\"HR & Admin\",\"Admin User\",\"Completed\"]','2026-07-14 17:18:42',NULL),(36,'time-office','time-cards','[\"2026-07-13\",\"REG-10022\",\"Scheduled cycle or record adjustment configured.\",\"Operations\",\"HR Executive\",\"Active\"]','2026-07-14 17:18:42',NULL),(37,'time-office','time-cards','[\"2026-07-11\",\"REG-10015\",\"Verification details reviewed for buyer audit requirements.\",\"Compliance\",\"Audit Lead\",\"Approved\"]','2026-07-14 17:18:42',NULL),(38,'administration','gatepass-vehicles','[\"2026-07-14\",\"REG-10023\",\"Lifecycle event recorded successfully for employee.\",\"HR & Admin\",\"Admin User\",\"Completed\"]','2026-07-14 17:18:57',NULL),(39,'administration','gatepass-vehicles','[\"2026-07-13\",\"REG-10022\",\"Scheduled cycle or record adjustment configured.\",\"Operations\",\"HR Executive\",\"Active\"]','2026-07-14 17:18:57',NULL),(40,'administration','gatepass-vehicles','[\"2026-07-11\",\"REG-10015\",\"Verification details reviewed for buyer audit requirements.\",\"Compliance\",\"Audit Lead\",\"Approved\"]','2026-07-14 17:18:57',NULL),(41,'documents','employee-contracts','[\"2026-07-14\",\"REG-10023\",\"Lifecycle event recorded successfully for employee.\",\"HR & Admin\",\"Admin User\",\"Completed\"]','2026-07-14 17:19:01',NULL),(42,'documents','employee-contracts','[\"2026-07-13\",\"REG-10022\",\"Scheduled cycle or record adjustment configured.\",\"Operations\",\"HR Executive\",\"Active\"]','2026-07-14 17:19:01',NULL),(43,'documents','employee-contracts','[\"2026-07-11\",\"REG-10015\",\"Verification details reviewed for buyer audit requirements.\",\"Compliance\",\"Audit Lead\",\"Approved\"]','2026-07-14 17:19:01',NULL),(44,'reports','all-reports','[\"2026-07-14\",\"REG-10023\",\"Lifecycle event recorded successfully for employee.\",\"HR & Admin\",\"Admin User\",\"Completed\"]','2026-07-14 17:19:06',NULL),(45,'reports','all-reports','[\"2026-07-13\",\"REG-10022\",\"Scheduled cycle or record adjustment configured.\",\"Operations\",\"HR Executive\",\"Active\"]','2026-07-14 17:19:06',NULL),(46,'reports','all-reports','[\"2026-07-11\",\"REG-10015\",\"Verification details reviewed for buyer audit requirements.\",\"Compliance\",\"Audit Lead\",\"Approved\"]','2026-07-14 17:19:06',NULL),(47,'approvals','pending','[\"2026-07-14\",\"REG-10023\",\"Lifecycle event recorded successfully for employee.\",\"HR & Admin\",\"Admin User\",\"Completed\"]','2026-07-14 17:19:27',NULL),(48,'approvals','pending','[\"2026-07-13\",\"REG-10022\",\"Scheduled cycle or record adjustment configured.\",\"Operations\",\"HR Executive\",\"Active\"]','2026-07-14 17:19:27',NULL),(49,'approvals','pending','[\"2026-07-11\",\"REG-10015\",\"Verification details reviewed for buyer audit requirements.\",\"Compliance\",\"Audit Lead\",\"Approved\"]','2026-07-14 17:19:27',NULL),(50,'settings','hr-rules','[\"2026-07-14\",\"REG-10023\",\"Lifecycle event recorded successfully for employee.\",\"HR & Admin\",\"Admin User\",\"Completed\"]','2026-07-14 17:19:38',NULL),(51,'settings','hr-rules','[\"2026-07-13\",\"REG-10022\",\"Scheduled cycle or record adjustment configured.\",\"Operations\",\"HR Executive\",\"Active\"]','2026-07-14 17:19:38',NULL),(52,'settings','hr-rules','[\"2026-07-11\",\"REG-10015\",\"Verification details reviewed for buyer audit requirements.\",\"Compliance\",\"Audit Lead\",\"Approved\"]','2026-07-14 17:19:38',NULL),(53,'rmg-specific','sewing-line-operators','[\"OP-401\",\"Anwar Hossain\",\"Collar Joint (Flatbed)\",\"Grade A\",\"87%\",\"Lockstitch Machine\",\"Active\"]','2026-07-14 17:22:27',NULL),(54,'rmg-specific','sewing-line-operators','[\"OP-405\",\"Khadiza Begum\",\"Sleeve Joint (Overlock)\",\"Grade A+\",\"92%\",\"4-Thread Overlock\",\"Active\"]','2026-07-14 17:22:27',NULL),(55,'rmg-specific','sewing-line-operators','[\"OP-410\",\"Babul Mia\",\"Bottom Hemming\",\"Grade B\",\"76%\",\"Chainstitch Hemmer\",\"Active\"]','2026-07-14 17:22:27',NULL),(56,'rmg-specific','sewing-line-operators','[\"OP-415\",\"Monira Akter\",\"Pocket Joint\",\"Grade A\",\"84%\",\"Automatic Pocket Setter\",\"Active\"]','2026-07-14 17:22:27',NULL),(57,'rmg-specific','worker-age-verification','[\"EMP-10903\",\"Milon Hossain\",\"22 Years\",\"Verified (Match)\",\"Submitted\",\"Fit (Above 18)\",\"Yes\"]','2026-07-14 17:22:48',NULL),(58,'rmg-specific','worker-age-verification','[\"EMP-10912\",\"Nazmin Akhter\",\"19 Years\",\"Verified (Match)\",\"Submitted\",\"Fit (Above 18)\",\"Yes\"]','2026-07-14 17:22:48',NULL),(59,'rmg-specific','worker-age-verification','[\"EMP-10915\",\"Riyaz Uddin\",\"16 Years (Apprentice)\",\"Verified (Underage)\",\"Under Review\",\"Restricted Hours Only\",\"Special Approval\"]','2026-07-14 17:22:48',NULL),(60,'rmg-specific','worker-age-verification','[\"EMP-10920\",\"Sujon Mia\",\"24 Years\",\"Failed NID Check\",\"Not Submitted\",\"Fit (Above 18)\",\"Hold\"]','2026-07-14 17:22:48',NULL);
/*!40000 ALTER TABLE `hr_extended_records` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `invoice_items`
--

DROP TABLE IF EXISTS `invoice_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `invoice_items` (
  `id` int NOT NULL AUTO_INCREMENT,
  `invoice_id` int NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity` decimal(15,2) NOT NULL DEFAULT '1.00',
  `unit_price` decimal(15,2) NOT NULL DEFAULT '0.00',
  `total` decimal(15,2) NOT NULL DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `invoice_id` (`invoice_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoice_items`
--

LOCK TABLES `invoice_items` WRITE;
/*!40000 ALTER TABLE `invoice_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `invoice_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `invoice_payments`
--

DROP TABLE IF EXISTS `invoice_payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `invoice_payments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `invoice_id` int NOT NULL,
  `payment_amount` decimal(15,2) NOT NULL,
  `payment_date` date NOT NULL,
  `payment_method` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reference_number` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `invoice_id` (`invoice_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoice_payments`
--

LOCK TABLES `invoice_payments` WRITE;
/*!40000 ALTER TABLE `invoice_payments` DISABLE KEYS */;
/*!40000 ALTER TABLE `invoice_payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `item_categories`
--

DROP TABLE IF EXISTS `item_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `item_categories` (
  `category_id` int NOT NULL AUTO_INCREMENT,
  `category_code` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `parent_category_id` int DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `category_code` (`category_code`),
  UNIQUE KEY `category_name` (`category_name`),
  KEY `idx_parent` (`parent_category_id`),
  CONSTRAINT `item_categories_ibfk_1` FOREIGN KEY (`parent_category_id`) REFERENCES `item_categories` (`category_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `item_categories`
--

LOCK TABLES `item_categories` WRITE;
/*!40000 ALTER TABLE `item_categories` DISABLE KEYS */;
INSERT INTO `item_categories` VALUES (1,'FAB','Fabric',NULL,NULL,'active','2026-03-13 05:23:02','2026-03-13 05:23:02');
/*!40000 ALTER TABLE `item_categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `items`
--

DROP TABLE IF EXISTS `items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `items` (
  `item_id` int NOT NULL AUTO_INCREMENT,
  `item_code` varchar(50) NOT NULL,
  `item_name` varchar(200) NOT NULL,
  `item_type` varchar(50) DEFAULT NULL,
  `category` varchar(50) DEFAULT NULL,
  `unit_of_measure` varchar(20) DEFAULT NULL,
  `min_stock_level` int DEFAULT '0',
  `max_stock_level` int DEFAULT '0',
  `unit_price` decimal(10,2) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `current_stock` int DEFAULT '0',
  `supplier_id` int DEFAULT NULL,
  PRIMARY KEY (`item_id`),
  UNIQUE KEY `item_code` (`item_code`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `items`
--

LOCK TABLES `items` WRITE;
/*!40000 ALTER TABLE `items` DISABLE KEYS */;
INSERT INTO `items` VALUES (1,'FAB-BW-001','Black Woven Fabric','raw_material',NULL,'yards',0,0,NULL,'active','2026-03-13 05:26:21',0,NULL),(2,'THR-WT-001','White Sewing Thread','raw_material',NULL,'cones',0,0,NULL,'active','2026-03-13 05:26:21',0,NULL);
/*!40000 ALTER TABLE `items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `leaves`
--

DROP TABLE IF EXISTS `leaves`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `leaves` (
  `id` int NOT NULL AUTO_INCREMENT,
  `employee_id` int NOT NULL,
  `leave_type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci,
  `status` enum('Pending','Approved','Rejected') COLLATE utf8mb4_unicode_ci DEFAULT 'Pending',
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `days_part` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT 'Full Day',
  `adjust_leave_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `total_days` decimal(5,1) DEFAULT '1.0',
  `attachment_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `during_destination` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `during_contact_person` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `during_contact_no` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `job_responsible_id` int DEFAULT NULL,
  `special_instruction` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  KEY `employee_id` (`employee_id`),
  CONSTRAINT `leaves_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`employee_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `leaves`
--

LOCK TABLES `leaves` WRITE;
/*!40000 ALTER TABLE `leaves` DISABLE KEYS */;
INSERT INTO `leaves` VALUES (3,1,'Casual Leave','2026-11-12','2026-11-13','Personal work','Pending',1,'2026-10-30 10:17:24','2026-10-30 10:17:24','Full Day',NULL,1.0,NULL,NULL,NULL,NULL,NULL,NULL),(4,1,'Sick Leave','2026-11-20','2026-11-21','Medical recovery','Pending',1,'2026-10-30 10:17:24','2026-10-30 10:17:24','Full Day',NULL,2.0,NULL,'Home',NULL,'01700000000',NULL,NULL),(5,1,'Casual Leave','2026-11-12','2026-11-13','Personal work','Pending',1,'2026-10-30 10:19:39','2026-10-30 10:19:39','Full Day',NULL,1.0,NULL,NULL,NULL,NULL,NULL,NULL),(6,1,'Sick Leave','2026-11-20','2026-11-21','Medical recovery','Pending',1,'2026-10-30 10:19:39','2026-10-30 10:19:39','Full Day',NULL,2.0,NULL,'Home',NULL,'01700000000',NULL,NULL),(7,1,'Casual Leave','2026-11-12','2026-11-13','Personal work','Pending',1,'2026-10-30 10:30:32','2026-10-30 10:30:32','Full Day',NULL,1.0,NULL,NULL,NULL,NULL,NULL,NULL),(8,1,'Sick Leave','2026-11-20','2026-11-21','Medical recovery','Pending',1,'2026-10-30 10:30:32','2026-10-30 10:30:32','Full Day',NULL,2.0,NULL,'Home',NULL,'01700000000',NULL,NULL),(9,1,'Casual Leave','2026-11-12','2026-11-13','Personal work','Pending',1,'2026-10-30 10:31:06','2026-10-30 10:31:06','Full Day',NULL,1.0,NULL,NULL,NULL,NULL,NULL,NULL),(10,1,'Sick Leave','2026-11-20','2026-11-21','Medical recovery','Pending',1,'2026-10-30 10:31:06','2026-10-30 10:31:06','Full Day',NULL,2.0,NULL,'Home',NULL,'01700000000',NULL,NULL);
/*!40000 ALTER TABLE `leaves` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `letters_of_credit`
--

DROP TABLE IF EXISTS `letters_of_credit`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `letters_of_credit` (
  `lc_id` int NOT NULL AUTO_INCREMENT,
  `lc_number` varchar(100) NOT NULL,
  `lc_type` enum('master_lc','back_to_back_lc','contract') DEFAULT 'master_lc',
  `master_lc_id` int DEFAULT NULL,
  `buyer_id` int DEFAULT NULL,
  `customer_id` int DEFAULT NULL,
  `vendor_id` int DEFAULT NULL,
  `pi_number` varchar(100) DEFAULT NULL,
  `opening_bank` varchar(150) DEFAULT NULL,
  `advising_bank` varchar(150) DEFAULT NULL,
  `lc_amount` decimal(15,2) DEFAULT '0.00',
  `utilized_amount` decimal(15,2) DEFAULT '0.00',
  `btb_limit_pct` decimal(5,2) DEFAULT NULL COMMENT 'export L/C: back-to-back entitlement, % of its amount',
  `currency` varchar(10) DEFAULT 'USD',
  `issue_date` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `shipment_date` date DEFAULT NULL,
  `tenure_days` int DEFAULT '60',
  `payment_terms` varchar(20) DEFAULT NULL COMMENT 'sight, deferred or upas',
  `status` enum('active','amendment','fully_negotiated','expired','cancelled','closed') DEFAULT 'active',
  `notes` text,
  `cancel_reason` varchar(255) DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`lc_id`),
  KEY `idx_lc_number` (`lc_number`),
  KEY `idx_buyer_id` (`buyer_id`),
  KEY `idx_status` (`status`),
  KEY `idx_lc_master` (`master_lc_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `letters_of_credit`
--

LOCK TABLES `letters_of_credit` WRITE;
/*!40000 ALTER TABLE `letters_of_credit` DISABLE KEYS */;
/*!40000 ALTER TABLE `letters_of_credit` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `line_performance`
--

DROP TABLE IF EXISTS `line_performance`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `line_performance` (
  `performance_id` int NOT NULL AUTO_INCREMENT,
  `line_id` int NOT NULL,
  `date` date NOT NULL,
  `shift` int NOT NULL,
  `recorded_hour` time DEFAULT NULL,
  `planned_output` int NOT NULL DEFAULT '0',
  `actual_output` int NOT NULL DEFAULT '0',
  `rejection_quantity` int NOT NULL DEFAULT '0',
  `repair_quantity` int NOT NULL DEFAULT '0',
  `efficiency` decimal(5,2) NOT NULL DEFAULT '0.00',
  `downtime_minutes` int NOT NULL DEFAULT '0',
  `supervisor_id` int DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`performance_id`),
  KEY `line_id` (`line_id`),
  KEY `shift` (`shift`),
  KEY `supervisor_id` (`supervisor_id`),
  CONSTRAINT `line_performance_ibfk_1` FOREIGN KEY (`line_id`) REFERENCES `production_lines` (`production_line_id`) ON DELETE CASCADE,
  CONSTRAINT `line_performance_ibfk_2` FOREIGN KEY (`shift`) REFERENCES `shifts` (`shift_id`) ON DELETE CASCADE,
  CONSTRAINT `line_performance_ibfk_3` FOREIGN KEY (`supervisor_id`) REFERENCES `employees` (`employee_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `line_performance`
--

LOCK TABLES `line_performance` WRITE;
/*!40000 ALTER TABLE `line_performance` DISABLE KEYS */;
/*!40000 ALTER TABLE `line_performance` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `maintenance_schedule`
--

DROP TABLE IF EXISTS `maintenance_schedule`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `maintenance_schedule` (
  `maintenance_id` int NOT NULL AUTO_INCREMENT,
  `vehicle_id` int NOT NULL,
  `maintenance_type` varchar(100) NOT NULL,
  `scheduled_date` date NOT NULL,
  `due_date` date DEFAULT NULL,
  `completed_date` date DEFAULT NULL,
  `status` enum('scheduled','pending','in_progress','completed','overdue') DEFAULT 'scheduled',
  `description` text,
  `cost` decimal(10,2) DEFAULT NULL,
  `service_provider` varchar(100) DEFAULT NULL,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`maintenance_id`),
  KEY `vehicle_id` (`vehicle_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `maintenance_schedule_ibfk_1` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`vehicle_id`) ON DELETE CASCADE,
  CONSTRAINT `maintenance_schedule_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `maintenance_schedule`
--

LOCK TABLES `maintenance_schedule` WRITE;
/*!40000 ALTER TABLE `maintenance_schedule` DISABLE KEYS */;
/*!40000 ALTER TABLE `maintenance_schedule` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `marker_sizes`
--

DROP TABLE IF EXISTS `marker_sizes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `marker_sizes` (
  `marker_size_id` int NOT NULL AUTO_INCREMENT,
  `marker_id` int NOT NULL,
  `size_name` varchar(20) NOT NULL,
  `quantity` int NOT NULL,
  `position` int DEFAULT NULL,
  PRIMARY KEY (`marker_size_id`),
  KEY `marker_id` (`marker_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `marker_sizes`
--

LOCK TABLES `marker_sizes` WRITE;
/*!40000 ALTER TABLE `marker_sizes` DISABLE KEYS */;
/*!40000 ALTER TABLE `marker_sizes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `markers`
--

DROP TABLE IF EXISTS `markers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `markers` (
  `marker_id` int NOT NULL AUTO_INCREMENT,
  `marker_number` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `plan_id` int NOT NULL,
  `style_id` int NOT NULL,
  `marker_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'Standard',
  `total_pieces` int DEFAULT '0',
  `marker_length` decimal(10,2) DEFAULT NULL,
  `marker_width` decimal(10,2) DEFAULT NULL,
  `fabric_consumption` decimal(10,2) DEFAULT NULL,
  `efficiency` decimal(5,2) DEFAULT NULL,
  `created_date` date DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` int DEFAULT NULL,
  `status` enum('active','approved','inactive') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`marker_id`),
  UNIQUE KEY `uq_markers_marker_number` (`marker_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `markers`
--

LOCK TABLES `markers` WRITE;
/*!40000 ALTER TABLE `markers` DISABLE KEYS */;
/*!40000 ALTER TABLE `markers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `maternity_benefits`
--

DROP TABLE IF EXISTS `maternity_benefits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `maternity_benefits` (
  `id` int NOT NULL AUTO_INCREMENT,
  `employee_id` int NOT NULL,
  `expected_delivery_date` date NOT NULL,
  `leave_start_date` date NOT NULL,
  `leave_end_date` date NOT NULL,
  `avg_daily_wage` decimal(10,2) NOT NULL,
  `total_benefit_amount` decimal(10,2) NOT NULL,
  `payment_status` enum('Pending','Partially Paid','Fully Paid') COLLATE utf8mb4_unicode_ci DEFAULT 'Pending',
  `payment1_amount` decimal(10,2) DEFAULT '0.00',
  `payment1_date` date DEFAULT NULL,
  `payment2_amount` decimal(10,2) DEFAULT '0.00',
  `payment2_date` date DEFAULT NULL,
  `status` enum('Pending','Approved','Rejected') COLLATE utf8mb4_unicode_ci DEFAULT 'Pending',
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `employee_id` (`employee_id`),
  CONSTRAINT `maternity_benefits_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`employee_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `maternity_benefits`
--

LOCK TABLES `maternity_benefits` WRITE;
/*!40000 ALTER TABLE `maternity_benefits` DISABLE KEYS */;
INSERT INTO `maternity_benefits` VALUES (1,1,'2027-02-15','2027-01-01','2027-04-22',0.00,0.00,'Pending',0.00,NULL,0.00,NULL,'Pending',1,'2026-10-30 10:17:25','2026-10-30 10:17:25'),(2,1,'2027-02-15','2027-01-01','2027-04-22',0.00,0.00,'Pending',0.00,NULL,0.00,NULL,'Pending',1,'2026-10-30 10:19:40','2026-10-30 10:19:40'),(3,1,'2027-02-15','2027-01-01','2027-04-22',0.00,0.00,'Pending',0.00,NULL,0.00,NULL,'Pending',1,'2026-10-30 10:30:34','2026-10-30 10:30:34'),(4,1,'2027-02-15','2027-01-01','2027-04-22',0.00,0.00,'Pending',0.00,NULL,0.00,NULL,'Pending',1,'2026-10-30 10:31:07','2026-10-30 10:31:07');
/*!40000 ALTER TABLE `maternity_benefits` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_breakdowns`
--

DROP TABLE IF EXISTS `order_breakdowns`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `order_breakdowns` (
  `id` int NOT NULL AUTO_INCREMENT,
  `order_id` int NOT NULL,
  `color` varchar(50) DEFAULT NULL,
  `color_type` varchar(50) DEFAULT NULL,
  `size` varchar(20) DEFAULT NULL,
  `inseam` varchar(20) DEFAULT NULL,
  `quantity` int NOT NULL,
  `unit_price` decimal(10,2) DEFAULT NULL,
  `converted_unit_price` decimal(10,4) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_order_breakdowns_po` (`order_id`),
  CONSTRAINT `fk_order_breakdowns_po` FOREIGN KEY (`order_id`) REFERENCES `production_orders` (`po_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=157 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_breakdowns`
--

LOCK TABLES `order_breakdowns` WRITE;
/*!40000 ALTER TABLE `order_breakdowns` DISABLE KEYS */;
INSERT INTO `order_breakdowns` VALUES (102,11,'Blue','Solid','S','',10,10.00,NULL,'2026-02-14 04:00:21','2026-02-14 10:00:21'),(103,7,'black','Plain','S','30',50,10.00,NULL,'2026-02-14 04:01:02','2026-02-14 10:01:02'),(104,7,'black','Plain','M','30',100,10.00,NULL,'2026-02-14 04:01:02','2026-02-14 10:01:02'),(105,7,'black','Plain','L','30',100,10.00,NULL,'2026-02-14 04:01:02','2026-02-14 10:01:02'),(106,7,'black','Plain','XL','30',50,10.00,NULL,'2026-02-14 04:01:02','2026-02-14 10:01:02'),(107,7,'Blue','Plain','S','30',30,8.00,NULL,'2026-02-14 04:01:02','2026-02-14 10:01:02'),(108,7,'Blue','Plain','M','30',50,8.00,NULL,'2026-02-14 04:01:02','2026-02-14 10:01:02'),(109,7,'Blue','Plain','L','30',50,8.00,NULL,'2026-02-14 04:01:02','2026-02-14 10:01:02'),(110,7,'Blue','Plain','XL','30',30,8.00,NULL,'2026-02-14 04:01:02','2026-02-14 10:01:02'),(111,12,'Blue','Solid','S','',155,10.00,NULL,'2026-02-14 04:05:55','2026-02-14 10:05:55'),(112,16,'Blue','Solid','S','',10,10.00,NULL,'2026-02-14 04:12:20','2026-02-14 10:12:20'),(113,17,'Navy','Plain','S','32',50,12.50,NULL,'2026-02-14 04:17:12','2026-02-14 10:17:12'),(114,17,'Navy','Plain','M','32',75,12.50,NULL,'2026-02-14 04:17:12','2026-02-14 10:17:12'),(125,19,'Blue','Solid','S','30',50,15.00,NULL,'2026-02-28 02:10:20','2026-02-28 08:10:20'),(126,19,'Blue','Solid','M','30',50,15.00,NULL,'2026-02-28 02:10:20','2026-02-28 08:10:20'),(127,19,'Blue','Solid','L','30',100,15.00,NULL,'2026-02-28 02:10:20','2026-02-28 08:10:20'),(128,19,'Blue','Solid','S','32',30,15.00,NULL,'2026-02-28 02:10:20','2026-02-28 08:10:20'),(129,19,'Blue','Solid','M','32',100,15.00,NULL,'2026-02-28 02:10:20','2026-02-28 08:10:20'),(130,19,'Blue','Solid','L','32',50,15.00,NULL,'2026-02-28 02:10:20','2026-02-28 08:10:20'),(131,19,'Green','Solid','S','30',50,14.00,NULL,'2026-02-28 02:10:20','2026-02-28 08:10:20'),(132,19,'Green','Solid','M','30',100,14.00,NULL,'2026-02-28 02:10:20','2026-02-28 08:10:20'),(133,19,'Green','Solid','L','30',50,14.00,NULL,'2026-02-28 02:10:20','2026-02-28 08:10:20'),(134,19,'Green','Solid','XL','30',50,14.00,NULL,'2026-02-28 02:10:20','2026-02-28 08:10:20'),(135,20,'Grey','Solid','8','',100,10.50,10.5000,'2026-03-13 03:53:14','2026-03-13 09:53:14'),(136,20,'Grey','Solid','10','',200,10.50,10.5000,'2026-03-13 03:53:14','2026-03-13 09:53:14'),(137,20,'Grey','Solid','12','',200,10.50,10.5000,'2026-03-13 03:53:14','2026-03-13 09:53:14'),(138,20,'Grey','Solid','14','',200,10.50,10.5000,'2026-03-13 03:53:14','2026-03-13 09:53:14'),(139,20,'Grey','Solid','16','',100,10.50,10.5000,'2026-03-13 03:53:14','2026-03-13 09:53:14'),(140,20,'Grey','Solid','18','',100,10.50,10.5000,'2026-03-13 03:53:14','2026-03-13 09:53:14'),(145,21,'Green','Plain','S','',500,8.50,8.5000,'2026-03-13 04:13:23','2026-03-13 10:13:23'),(146,21,'Green','Plain','M','',1000,8.50,8.5000,'2026-03-13 04:13:23','2026-03-13 10:13:23'),(147,21,'Green','Plain','L','',1000,8.50,8.5000,'2026-03-13 04:13:23','2026-03-13 10:13:23'),(148,21,'Green','Plain','XL','',500,8.50,8.5000,'2026-03-13 04:13:23','2026-03-13 10:13:23');
/*!40000 ALTER TABLE `order_breakdowns` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_tna`
--

DROP TABLE IF EXISTS `order_tna`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `order_tna` (
  `id` int NOT NULL AUTO_INCREMENT,
  `po_id` int NOT NULL,
  `style_id` int DEFAULT NULL,
  `milestone_code` varchar(50) NOT NULL,
  `milestone_name` varchar(150) NOT NULL,
  `responsible_person` varchar(100) DEFAULT NULL,
  `target_date` date DEFAULT NULL,
  `revised_date` date DEFAULT NULL,
  `actual_date` date DEFAULT NULL,
  `status` enum('pending','in_progress','completed','delayed') DEFAULT 'pending',
  `remarks` text,
  `updated_by` int DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tna_po_id` (`po_id`),
  KEY `idx_tna_style_id` (`style_id`),
  KEY `idx_tna_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=127 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_tna`
--

LOCK TABLES `order_tna` WRITE;
/*!40000 ALTER TABLE `order_tna` DISABLE KEYS */;
INSERT INTO `order_tna` VALUES (1,21,17,'lab_dip','Lab Dip & Color Approval','Lab Specialist','2026-02-03',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(2,21,17,'fit_sample','Fit Sample Approval','Sample Merchant','2026-02-13',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(3,21,17,'fabric_booking','Bulk Fabric Booking','Fabric Purchase','2026-02-18',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(4,21,17,'trim_booking','Trims & Accessories Booking','Trims Merchant','2026-02-23',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(5,21,17,'fabric_inhouse','Fabric In-House Date','Store In-charge','2026-03-10',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(6,21,17,'trim_inhouse','Trims In-House Date','Store In-charge','2026-03-15',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(7,21,17,'pp_sample','PP Sample Approval','Sample Merchant','2026-03-17',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(8,21,17,'pp_meeting','Pre-Production (PP) Meeting','Factory Manager','2026-03-20',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(9,21,17,'cutting_start','Bulk Cutting Start','Cutting In-charge','2026-03-21',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(10,21,17,'sewing_start','Sewing Line Loading Start','Production Manager','2026-03-25',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(11,21,17,'washing_finish','Washing & Finishing Finish','Wash In-charge','2026-03-30',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(12,21,17,'packing_finish','Packing & Cartoning Finish','Packing In-charge','2026-04-01',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(13,21,17,'final_inspection','Final Quality Inspection (AQL)','QA Manager','2026-04-02',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(14,21,17,'ex_factory','Ex-Factory / Shipment Target','Commercial Merchant','2026-04-04',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(15,20,19,'lab_dip','Lab Dip & Color Approval','Lab Specialist','2026-03-07',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(16,20,19,'fit_sample','Fit Sample Approval','Sample Merchant','2026-03-17',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(17,20,19,'fabric_booking','Bulk Fabric Booking','Fabric Purchase','2026-03-22',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(18,20,19,'trim_booking','Trims & Accessories Booking','Trims Merchant','2026-03-27',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(19,20,19,'fabric_inhouse','Fabric In-House Date','Store In-charge','2026-04-11',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(20,20,19,'trim_inhouse','Trims In-House Date','Store In-charge','2026-04-16',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(21,20,19,'pp_sample','PP Sample Approval','Sample Merchant','2026-04-18',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(22,20,19,'pp_meeting','Pre-Production (PP) Meeting','Factory Manager','2026-04-21',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(23,20,19,'cutting_start','Bulk Cutting Start','Cutting In-charge','2026-04-22',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(24,20,19,'sewing_start','Sewing Line Loading Start','Production Manager','2026-04-26',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(25,20,19,'washing_finish','Washing & Finishing Finish','Wash In-charge','2026-05-01',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(26,20,19,'packing_finish','Packing & Cartoning Finish','Packing In-charge','2026-05-03',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(27,20,19,'final_inspection','Final Quality Inspection (AQL)','QA Manager','2026-05-04',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(28,20,19,'ex_factory','Ex-Factory / Shipment Target','Commercial Merchant','2026-05-06',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(29,19,11,'lab_dip','Lab Dip & Color Approval','Lab Specialist','2026-01-19',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(30,19,11,'fit_sample','Fit Sample Approval','Sample Merchant','2026-01-29',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(31,19,11,'fabric_booking','Bulk Fabric Booking','Fabric Purchase','2026-02-03',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(32,19,11,'trim_booking','Trims & Accessories Booking','Trims Merchant','2026-02-08',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(33,19,11,'fabric_inhouse','Fabric In-House Date','Store In-charge','2026-02-23',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(34,19,11,'trim_inhouse','Trims In-House Date','Store In-charge','2026-02-28',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(35,19,11,'pp_sample','PP Sample Approval','Sample Merchant','2026-03-02',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(36,19,11,'pp_meeting','Pre-Production (PP) Meeting','Factory Manager','2026-03-05',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(37,19,11,'cutting_start','Bulk Cutting Start','Cutting In-charge','2026-03-06',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(38,19,11,'sewing_start','Sewing Line Loading Start','Production Manager','2026-03-10',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(39,19,11,'washing_finish','Washing & Finishing Finish','Wash In-charge','2026-03-15',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(40,19,11,'packing_finish','Packing & Cartoning Finish','Packing In-charge','2026-03-17',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(41,19,11,'final_inspection','Final Quality Inspection (AQL)','QA Manager','2026-03-18',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(42,19,11,'ex_factory','Ex-Factory / Shipment Target','Commercial Merchant','2026-03-20',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(43,17,11,'lab_dip','Lab Dip & Color Approval','Lab Specialist','2026-01-08',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(44,17,11,'fit_sample','Fit Sample Approval','Sample Merchant','2026-01-18',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(45,17,11,'fabric_booking','Bulk Fabric Booking','Fabric Purchase','2026-01-23',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(46,17,11,'trim_booking','Trims & Accessories Booking','Trims Merchant','2026-01-28',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(47,17,11,'fabric_inhouse','Fabric In-House Date','Store In-charge','2026-02-12',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(48,17,11,'trim_inhouse','Trims In-House Date','Store In-charge','2026-02-17',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(49,17,11,'pp_sample','PP Sample Approval','Sample Merchant','2026-02-19',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(50,17,11,'pp_meeting','Pre-Production (PP) Meeting','Factory Manager','2026-02-22',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(51,17,11,'cutting_start','Bulk Cutting Start','Cutting In-charge','2026-02-23',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(52,17,11,'sewing_start','Sewing Line Loading Start','Production Manager','2026-02-27',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(53,17,11,'washing_finish','Washing & Finishing Finish','Wash In-charge','2026-03-04',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(54,17,11,'packing_finish','Packing & Cartoning Finish','Packing In-charge','2026-03-06',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(55,17,11,'final_inspection','Final Quality Inspection (AQL)','QA Manager','2026-03-07',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(56,17,11,'ex_factory','Ex-Factory / Shipment Target','Commercial Merchant','2026-03-09',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(57,16,11,'lab_dip','Lab Dip & Color Approval','Lab Specialist','2026-01-15',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(58,16,11,'fit_sample','Fit Sample Approval','Sample Merchant','2026-01-25',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(59,16,11,'fabric_booking','Bulk Fabric Booking','Fabric Purchase','2026-01-30',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(60,16,11,'trim_booking','Trims & Accessories Booking','Trims Merchant','2026-02-04',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(61,16,11,'fabric_inhouse','Fabric In-House Date','Store In-charge','2026-02-19',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(62,16,11,'trim_inhouse','Trims In-House Date','Store In-charge','2026-02-24',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(63,16,11,'pp_sample','PP Sample Approval','Sample Merchant','2026-02-26',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(64,16,11,'pp_meeting','Pre-Production (PP) Meeting','Factory Manager','2026-03-01',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(65,16,11,'cutting_start','Bulk Cutting Start','Cutting In-charge','2026-03-02',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(66,16,11,'sewing_start','Sewing Line Loading Start','Production Manager','2026-03-06',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(67,16,11,'washing_finish','Washing & Finishing Finish','Wash In-charge','2026-03-11',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(68,16,11,'packing_finish','Packing & Cartoning Finish','Packing In-charge','2026-03-13',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(69,16,11,'final_inspection','Final Quality Inspection (AQL)','QA Manager','2026-03-14',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(70,16,11,'ex_factory','Ex-Factory / Shipment Target','Commercial Merchant','2026-03-16',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(71,15,11,'lab_dip','Lab Dip & Color Approval','Lab Specialist','2026-01-15',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(72,15,11,'fit_sample','Fit Sample Approval','Sample Merchant','2026-01-25',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(73,15,11,'fabric_booking','Bulk Fabric Booking','Fabric Purchase','2026-01-30',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(74,15,11,'trim_booking','Trims & Accessories Booking','Trims Merchant','2026-02-04',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(75,15,11,'fabric_inhouse','Fabric In-House Date','Store In-charge','2026-02-19',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(76,15,11,'trim_inhouse','Trims In-House Date','Store In-charge','2026-02-24',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(77,15,11,'pp_sample','PP Sample Approval','Sample Merchant','2026-02-26',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(78,15,11,'pp_meeting','Pre-Production (PP) Meeting','Factory Manager','2026-03-01',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(79,15,11,'cutting_start','Bulk Cutting Start','Cutting In-charge','2026-03-02',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(80,15,11,'sewing_start','Sewing Line Loading Start','Production Manager','2026-03-06',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(81,15,11,'washing_finish','Washing & Finishing Finish','Wash In-charge','2026-03-11',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(82,15,11,'packing_finish','Packing & Cartoning Finish','Packing In-charge','2026-03-13',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(83,15,11,'final_inspection','Final Quality Inspection (AQL)','QA Manager','2026-03-14',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(84,15,11,'ex_factory','Ex-Factory / Shipment Target','Commercial Merchant','2026-03-16',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(85,12,11,'lab_dip','Lab Dip & Color Approval','Lab Specialist','2026-01-15',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(86,12,11,'fit_sample','Fit Sample Approval','Sample Merchant','2026-01-25',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(87,12,11,'fabric_booking','Bulk Fabric Booking','Fabric Purchase','2026-01-30',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(88,12,11,'trim_booking','Trims & Accessories Booking','Trims Merchant','2026-02-04',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(89,12,11,'fabric_inhouse','Fabric In-House Date','Store In-charge','2026-02-19',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(90,12,11,'trim_inhouse','Trims In-House Date','Store In-charge','2026-02-24',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(91,12,11,'pp_sample','PP Sample Approval','Sample Merchant','2026-02-26',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(92,12,11,'pp_meeting','Pre-Production (PP) Meeting','Factory Manager','2026-03-01',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(93,12,11,'cutting_start','Bulk Cutting Start','Cutting In-charge','2026-03-02',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(94,12,11,'sewing_start','Sewing Line Loading Start','Production Manager','2026-03-06',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(95,12,11,'washing_finish','Washing & Finishing Finish','Wash In-charge','2026-03-11',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(96,12,11,'packing_finish','Packing & Cartoning Finish','Packing In-charge','2026-03-13',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(97,12,11,'final_inspection','Final Quality Inspection (AQL)','QA Manager','2026-03-14',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(98,12,11,'ex_factory','Ex-Factory / Shipment Target','Commercial Merchant','2026-03-16',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(99,11,11,'lab_dip','Lab Dip & Color Approval','Lab Specialist','2026-01-15',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(100,11,11,'fit_sample','Fit Sample Approval','Sample Merchant','2026-01-25',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(101,11,11,'fabric_booking','Bulk Fabric Booking','Fabric Purchase','2026-01-30',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(102,11,11,'trim_booking','Trims & Accessories Booking','Trims Merchant','2026-02-04',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(103,11,11,'fabric_inhouse','Fabric In-House Date','Store In-charge','2026-02-19',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(104,11,11,'trim_inhouse','Trims In-House Date','Store In-charge','2026-02-24',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(105,11,11,'pp_sample','PP Sample Approval','Sample Merchant','2026-02-26',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(106,11,11,'pp_meeting','Pre-Production (PP) Meeting','Factory Manager','2026-03-01',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(107,11,11,'cutting_start','Bulk Cutting Start','Cutting In-charge','2026-03-02',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(108,11,11,'sewing_start','Sewing Line Loading Start','Production Manager','2026-03-06',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(109,11,11,'washing_finish','Washing & Finishing Finish','Wash In-charge','2026-03-11',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(110,11,11,'packing_finish','Packing & Cartoning Finish','Packing In-charge','2026-03-13',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(111,11,11,'final_inspection','Final Quality Inspection (AQL)','QA Manager','2026-03-14',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(112,11,11,'ex_factory','Ex-Factory / Shipment Target','Commercial Merchant','2026-03-16',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(113,7,11,'lab_dip','Lab Dip & Color Approval','Lab Specialist','2026-01-14',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(114,7,11,'fit_sample','Fit Sample Approval','Sample Merchant','2026-01-24',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(115,7,11,'fabric_booking','Bulk Fabric Booking','Fabric Purchase','2026-01-29',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(116,7,11,'trim_booking','Trims & Accessories Booking','Trims Merchant','2026-02-03',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(117,7,11,'fabric_inhouse','Fabric In-House Date','Store In-charge','2026-02-18',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(118,7,11,'trim_inhouse','Trims In-House Date','Store In-charge','2026-02-23',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(119,7,11,'pp_sample','PP Sample Approval','Sample Merchant','2026-02-25',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(120,7,11,'pp_meeting','Pre-Production (PP) Meeting','Factory Manager','2026-02-28',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(121,7,11,'cutting_start','Bulk Cutting Start','Cutting In-charge','2026-03-01',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(122,7,11,'sewing_start','Sewing Line Loading Start','Production Manager','2026-03-05',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(123,7,11,'washing_finish','Washing & Finishing Finish','Wash In-charge','2026-03-10',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(124,7,11,'packing_finish','Packing & Cartoning Finish','Packing In-charge','2026-03-12',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(125,7,11,'final_inspection','Final Quality Inspection (AQL)','QA Manager','2026-03-13',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44'),(126,7,11,'ex_factory','Ex-Factory / Shipment Target','Commercial Merchant','2026-03-15',NULL,NULL,'pending',NULL,NULL,'2026-08-05 13:40:44','2026-08-05 13:40:44');
/*!40000 ALTER TABLE `order_tna` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ot_requisitions`
--

DROP TABLE IF EXISTS `ot_requisitions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ot_requisitions` (
  `requisition_id` int NOT NULL AUTO_INCREMENT,
  `department_id` int NOT NULL,
  `requisition_date` date NOT NULL,
  `requested_ot_hours` decimal(5,2) NOT NULL,
  `worker_count` int NOT NULL,
  `reason` varchar(255) NOT NULL,
  `status` enum('approved','pending','rejected') DEFAULT 'pending',
  `approved_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`requisition_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ot_requisitions`
--

LOCK TABLES `ot_requisitions` WRITE;
/*!40000 ALTER TABLE `ot_requisitions` DISABLE KEYS */;
INSERT INTO `ot_requisitions` VALUES (1,1,'2026-10-28',2.00,15,'Export packing','approved',NULL,'2026-10-30 10:17:23'),(2,1,'2026-10-28',2.00,15,'Export packing','approved',NULL,'2026-10-30 10:19:38'),(3,1,'2026-10-28',2.00,15,'Export packing','approved',NULL,'2026-10-30 10:30:31'),(4,1,'2026-10-28',2.00,15,'Export packing','approved',NULL,'2026-10-30 10:31:05');
/*!40000 ALTER TABLE `ot_requisitions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `packing_plans`
--

DROP TABLE IF EXISTS `packing_plans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `packing_plans` (
  `plan_id` int NOT NULL AUTO_INCREMENT,
  `plan_number` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `order_id` int NOT NULL,
  `style_id` int NOT NULL,
  `packing_date` date NOT NULL,
  `target_quantity` int NOT NULL,
  `actual_quantity` int DEFAULT '0',
  `packing_line` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `supervisor_id` int DEFAULT NULL,
  `status` enum('planned','in_progress','completed','cancelled') COLLATE utf8mb4_unicode_ci DEFAULT 'planned',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `completion_date` date DEFAULT NULL,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`plan_id`),
  UNIQUE KEY `uq_packing_plans_plan_number` (`plan_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `packing_plans`
--

LOCK TABLES `packing_plans` WRITE;
/*!40000 ALTER TABLE `packing_plans` DISABLE KEYS */;
/*!40000 ALTER TABLE `packing_plans` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `packing_scans`
--

DROP TABLE IF EXISTS `packing_scans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `packing_scans` (
  `id` int NOT NULL AUTO_INCREMENT,
  `carton_number` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `scan_time` datetime DEFAULT NULL,
  `gross_weight` decimal(6,2) DEFAULT NULL,
  `deviation` decimal(4,2) DEFAULT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT 'verified',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `packing_scans`
--

LOCK TABLES `packing_scans` WRITE;
/*!40000 ALTER TABLE `packing_scans` DISABLE KEYS */;
/*!40000 ALTER TABLE `packing_scans` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `packing_sizes`
--

DROP TABLE IF EXISTS `packing_sizes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `packing_sizes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `plan_id` int NOT NULL,
  `size_name` varchar(20) NOT NULL,
  `quantity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `plan_id` (`plan_id`),
  CONSTRAINT `fk_packing_sizes_plan` FOREIGN KEY (`plan_id`) REFERENCES `packing_plans` (`plan_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `packing_sizes`
--

LOCK TABLES `packing_sizes` WRITE;
/*!40000 ALTER TABLE `packing_sizes` DISABLE KEYS */;
/*!40000 ALTER TABLE `packing_sizes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `page_permissions`
--

DROP TABLE IF EXISTS `page_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `page_permissions` (
  `page_permission_id` int NOT NULL AUTO_INCREMENT,
  `page_id` int NOT NULL,
  `permission_id` int NOT NULL,
  `is_active` tinyint(1) DEFAULT '1',
  PRIMARY KEY (`page_permission_id`),
  UNIQUE KEY `unique_page_permission` (`page_id`,`permission_id`),
  KEY `permission_id` (`permission_id`),
  CONSTRAINT `page_permissions_ibfk_1` FOREIGN KEY (`page_id`) REFERENCES `pages` (`page_id`) ON DELETE CASCADE,
  CONSTRAINT `page_permissions_ibfk_2` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`permission_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=81 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `page_permissions`
--

LOCK TABLES `page_permissions` WRITE;
/*!40000 ALTER TABLE `page_permissions` DISABLE KEYS */;
/*!40000 ALTER TABLE `page_permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pages`
--

DROP TABLE IF EXISTS `pages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pages` (
  `page_id` int NOT NULL AUTO_INCREMENT,
  `page_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `page_title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `page_url` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `module` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `icon` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`page_id`),
  UNIQUE KEY `page_name` (`page_name`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pages`
--

LOCK TABLES `pages` WRITE;
/*!40000 ALTER TABLE `pages` DISABLE KEYS */;
INSERT INTO `pages` VALUES (1,'dashboard','Dashboard','index.php?page=dashboard','Core','fas fa-tachometer-alt','Main dashboard page',1,'2026-01-12 07:10:28','2026-01-12 07:10:28'),(2,'user_management','User Management','index.php?page=user_management','Admin','fas fa-users','Manage system users',1,'2026-01-12 07:10:28','2026-01-12 07:10:28'),(3,'role_management','Role Management','index.php?page=role_management','Admin','fas fa-user-shield','Manage user roles and permissions',1,'2026-01-12 07:10:28','2026-01-12 07:10:28'),(4,'permission_management','Permission Management','index.php?page=permission_management','Admin','fas fa-key','Manage page permissions',1,'2026-01-12 07:10:28','2026-01-12 07:10:28'),(5,'vehicle_management','Vehicle Management','index.php?page=vehicle_management','Transport','fas fa-truck','Manage vehicles',1,'2026-01-12 07:10:28','2026-01-12 07:10:28'),(6,'maintenance','Maintenance','index.php?page=maintenance','Transport','fas fa-wrench','Vehicle maintenance',1,'2026-01-12 07:10:28','2026-01-12 07:10:28'),(7,'parts_inventory','Parts Inventory','transport/parts-inventory','Transport','fas fa-boxes','Manage parts inventory',1,'2026-01-12 07:10:28','2026-01-12 07:10:28'),(8,'reports','Reports','index.php?page=reports','Reports','fas fa-chart-bar','View reports',1,'2026-01-12 07:10:28','2026-01-12 07:10:28'),(9,'audit_logs','Audit Logs','index.php?page=audit_logs','Admin','fas fa-history','View system audit logs',1,'2026-01-12 07:10:28','2026-01-12 07:10:28'),(10,'settings','Settings','index.php?page=settings','Core','fas fa-cog','System settings',1,'2026-01-12 07:10:28','2026-01-12 07:10:28'),(11,'sales_contracts','Sales Contracts','commercial/sales-contracts','Commercial','fas fa-file-contract','Manage Sales Contracts',1,'2026-03-17 05:34:41','2026-03-17 05:34:41');
/*!40000 ALTER TABLE `pages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `parts_inventory`
--

DROP TABLE IF EXISTS `parts_inventory`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `parts_inventory` (
  `part_id` int NOT NULL AUTO_INCREMENT,
  `part_number` varchar(50) NOT NULL,
  `part_name` varchar(200) NOT NULL,
  `description` text,
  `quantity_on_hand` int DEFAULT '0',
  `min_stock_level` int DEFAULT '0',
  `unit_price` decimal(10,2) DEFAULT NULL,
  `supplier` varchar(100) DEFAULT NULL,
  `location` varchar(100) DEFAULT NULL,
  `status` enum('active','discontinued') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`part_id`),
  UNIQUE KEY `part_number` (`part_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `parts_inventory`
--

LOCK TABLES `parts_inventory` WRITE;
/*!40000 ALTER TABLE `parts_inventory` DISABLE KEYS */;
/*!40000 ALTER TABLE `parts_inventory` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payroll`
--

DROP TABLE IF EXISTS `payroll`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `payroll` (
  `id` int NOT NULL AUTO_INCREMENT,
  `employee_id` int NOT NULL,
  `payroll_period` varchar(7) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `payment_date` date DEFAULT NULL,
  `department_id` int DEFAULT NULL,
  `pay_date` date NOT NULL,
  `basic_salary` decimal(10,2) DEFAULT '0.00',
  `allowances` decimal(10,2) DEFAULT '0.00',
  `deductions` decimal(10,2) DEFAULT '0.00',
  `net_salary` decimal(10,2) DEFAULT '0.00',
  `status` enum('Pending','Processed','Paid') COLLATE utf8mb4_unicode_ci DEFAULT 'Pending',
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `house_rent` decimal(10,2) DEFAULT '0.00',
  `medical_allowance` decimal(10,2) DEFAULT '0.00',
  `transport_allowance` decimal(10,2) DEFAULT '0.00',
  `food_allowance` decimal(10,2) DEFAULT '0.00',
  `other_allowances` decimal(10,2) DEFAULT '0.00',
  `earned_basic` decimal(10,2) DEFAULT '0.00',
  `earned_house_rent` decimal(10,2) DEFAULT '0.00',
  `earned_medical` decimal(10,2) DEFAULT '0.00',
  `earned_transport` decimal(10,2) DEFAULT '0.00',
  `earned_food` decimal(10,2) DEFAULT '0.00',
  `earned_other` decimal(10,2) DEFAULT '0.00',
  `total_earned` decimal(10,2) DEFAULT '0.00',
  `overtime_hours` decimal(5,2) DEFAULT '0.00',
  `overtime_amount` decimal(10,2) DEFAULT '0.00',
  `working_days` int DEFAULT '30',
  `present_days` int DEFAULT '0',
  `absent_days` int DEFAULT '0',
  `leave_days` int DEFAULT '0',
  `total_late_minutes` int DEFAULT '0',
  `absent_deduction` decimal(10,2) DEFAULT '0.00',
  `late_deduction` decimal(10,2) DEFAULT '0.00',
  `provident_fund` decimal(10,2) DEFAULT '0.00',
  `tax_deduction` decimal(10,2) DEFAULT '0.00',
  `total_deductions` decimal(10,2) DEFAULT '0.00',
  `approved_by` int DEFAULT NULL,
  `approved_date` datetime DEFAULT NULL,
  `paid_by` int DEFAULT NULL,
  `paid_date` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_pay_date` (`pay_date`),
  KEY `idx_employee` (`employee_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payroll`
--

LOCK TABLES `payroll` WRITE;
/*!40000 ALTER TABLE `payroll` DISABLE KEYS */;
/*!40000 ALTER TABLE `payroll` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payroll_period_locks`
--

DROP TABLE IF EXISTS `payroll_period_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `payroll_period_locks` (
  `lock_id` int NOT NULL AUTO_INCREMENT,
  `year_month` varchar(7) COLLATE utf8mb4_unicode_ci NOT NULL,
  `department_id` int DEFAULT NULL,
  `lock_status` enum('unlocked','locked') COLLATE utf8mb4_unicode_ci DEFAULT 'locked',
  `locked_by` int DEFAULT NULL,
  `locked_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`lock_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payroll_period_locks`
--

LOCK TABLES `payroll_period_locks` WRITE;
/*!40000 ALTER TABLE `payroll_period_locks` DISABLE KEYS */;
INSERT INTO `payroll_period_locks` VALUES (1,'2026-09',NULL,'locked',NULL,'2026-10-30 10:19:40','September salary finalized'),(2,'2026-09',NULL,'locked',NULL,'2026-10-30 10:20:01','Locked'),(3,'2026-09',NULL,'locked',NULL,'2026-10-30 10:30:33','September salary finalized'),(4,'2026-09',NULL,'locked',NULL,'2026-10-30 10:31:07','September salary finalized');
/*!40000 ALTER TABLE `payroll_period_locks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `permissions`
--

DROP TABLE IF EXISTS `permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `permissions` (
  `permission_id` int NOT NULL AUTO_INCREMENT,
  `permission_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `permission_code` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `module` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'general',
  `category` enum('view','create','edit','delete','approve','admin') COLLATE utf8mb4_unicode_ci DEFAULT 'view',
  `critical` tinyint(1) DEFAULT '0',
  PRIMARY KEY (`permission_id`),
  UNIQUE KEY `permission_name` (`permission_name`),
  UNIQUE KEY `permission_code` (`permission_code`)
) ENGINE=InnoDB AUTO_INCREMENT=186 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permissions`
--

LOCK TABLES `permissions` WRITE;
/*!40000 ALTER TABLE `permissions` DISABLE KEYS */;
INSERT INTO `permissions` VALUES (1,'user_permissions','user_permissions','Access to User Permissions','2026-01-19 20:10:15','Admin','view',0),(2,'user_management','user_management','Access to User Management','2026-01-19 20:10:15','Admin','view',0),(3,'role_permissions','role_permissions','Access to Role Permissions','2026-01-19 20:10:15','Admin','view',0),(4,'system_settings','system_settings','Access to System Settings','2026-01-19 20:10:15','Admin','view',0),(5,'register','register','Access to Register','2026-01-19 20:10:15','Admin','view',0),(6,'admin/departments','admin/departments','Access to Admin Departments','2026-01-19 20:10:15','Admin','view',0),(7,'admin/roles','admin/roles','Access to Admin Roles','2026-01-19 20:10:15','Admin','view',0),(8,'admin/setup','admin/setup','Access to Admin Setup','2026-01-19 20:10:15','Admin','view',0),(9,'admin/setup/system-info','admin/setup/system-info','Access to Admin Setup System Info','2026-01-19 20:10:15','Admin','view',0),(10,'admin/setup/configuration','admin/setup/configuration','Access to Admin Setup Configuration','2026-01-19 20:10:15','Admin','view',0),(11,'admin/setup/backup','admin/setup/backup','Access to Admin Setup Backup','2026-01-19 20:10:15','Admin','view',0),(12,'admin/setup/wizard','admin/setup/wizard','Access to Admin Setup Wizard','2026-01-19 20:10:15','Admin','view',0),(13,'vehicle_management','vehicle_management','Access to Vehicle Management','2026-01-19 20:10:15','Transport','view',0),(14,'vehicle_management/maintenance','vehicle_management/maintenance','Access to Vehicle Management Maintenance','2026-01-19 20:10:15','Transport','view',0),(15,'vehicle_routes','vehicle_routes','Access to Vehicle Routes','2026-01-19 20:10:15','Transport','view',0),(16,'vehicles','vehicles','Access to Vehicles','2026-01-19 20:10:15','Transport','view',0),(17,'employee_seat_allotment','employee_seat_allotment','Access to Employee Seat Allotment','2026-01-19 20:10:15','Transport','view',0),(18,'routes','routes','Access to Routes','2026-01-19 20:10:15','Transport','view',0),(19,'vehicle_requisition','vehicle_requisition','Access to Vehicle Requisition','2026-01-19 20:10:15','Transport','view',0),(20,'production_planning','production_planning','Access to Production Planning','2026-01-19 20:10:15','Production','view',0),(21,'line_loading','line_loading','Access to Line Loading','2026-01-19 20:10:15','Production','view',0),(22,'capacity_planning','capacity_planning','Access to Capacity Planning','2026-01-19 20:10:15','Production','view',0),(23,'cutting_plans','cutting_plans','Access to Cutting Plans','2026-01-19 20:10:15','Cutting','view',0),(24,'bundle_generation','bundle_generation','Access to Bundle Generation','2026-01-19 20:10:15','Cutting','view',0),(25,'markers','markers','Access to Markers','2026-01-19 20:10:15','Cutting','view',0),(26,'sewing_lines','sewing_lines','Access to Sewing Lines','2026-01-19 20:10:15','Sewing','view',0),(27,'line_performance','line_performance','Access to Line Performance','2026-01-19 20:10:15','Sewing','view',0),(28,'qc_tracking','qc_tracking','Access to Qc Tracking','2026-01-19 20:10:15','Sewing','view',0),(29,'incentives','incentives','Access to Incentives','2026-01-19 20:10:15','Sewing','view',0),(30,'wash_batch_management','wash_batch_management','Access to Wash Batch Management','2026-01-19 20:10:15','Washing','view',0),(31,'chemical_controls','chemical_controls','Access to Chemical Controls','2026-01-19 20:10:15','Washing','view',0),(32,'carton_management','carton_management','Access to Carton Management','2026-01-19 20:10:15','Packing','view',0),(33,'export_documents','export_documents','Access to Export Documents','2026-01-19 20:10:15','Packing','view',0),(34,'packing_plans','packing_plans','Access to Packing Plans','2026-01-19 20:10:15','Packing','view',0),(35,'accounts_payable','accounts_payable','Access to Accounts Payable','2026-01-19 20:10:15','Finance','view',0),(36,'accounts_receivable','accounts_receivable','Access to Accounts Receivable','2026-01-19 20:10:15','Finance','view',0),(37,'general_ledger','general_ledger','Access to General Ledger','2026-01-19 20:10:15','Finance','view',0),(38,'employee_master','employee_master','Access to Employee Master','2026-01-19 20:10:15','HR','view',0),(39,'attendance','attendance','Access to Attendance','2026-01-19 20:10:15','HR','view',0),(40,'payroll','payroll','Access to Payroll','2026-01-19 20:10:15','HR','view',0),(41,'leave_management','leave_management','Access to Leave Management','2026-01-19 20:10:15','HR','view',0),(42,'styles','styles','Access to Styles','2026-01-19 20:10:15','merchandising','view',0),(43,'bom','bom','Access to Bom','2026-01-19 20:10:15','merchandising','view',0),(44,'sampling','sampling','Access to Sampling','2026-01-19 20:10:15','merchandising','view',0),(45,'production_orders','production_orders','Access to Production Orders','2026-01-19 20:10:15','merchandising','view',0),(46,'bulk-costing','bulk-costing','Access to Bulk Costing','2026-01-19 20:10:15','merchandising','view',0),(47,'purchase_requests','purchase_requests','Access to Purchase Requests','2026-01-19 20:10:15','merchandising','view',0),(48,'transfer','transfer','Access to Transfer','2026-01-19 20:10:15','merchandising','view',0),(49,'purchase_orders','purchase_orders','Access to Purchase Orders','2026-01-19 20:10:15','Procurement','view',0),(50,'grn','grn','Access to Grn','2026-01-19 20:10:15','Procurement','view',0),(51,'grn_management','grn_management','Access to Grn Management','2026-01-19 20:10:15','Procurement','view',0),(52,'vendor_management','vendor_management','Access to Vendor Management','2026-01-19 20:10:15','Procurement','view',0),(53,'carton_booking','carton_booking','Access to Carton Booking','2026-01-19 20:10:15','Procurement','view',0),(54,'store_stock','store_stock','Access to Store Stock','2026-01-19 20:10:15','Store Inventory','view',0),(55,'stock_transfers','stock_transfers','Access to Stock Transfers','2026-01-19 20:10:15','Store Inventory','view',0),(56,'store_requisitions','store_requisitions','Access to Store Requisitions','2026-01-19 20:10:15','Store Inventory','view',0),(57,'visitor_log','visitor_log','Access to Visitor Log','2026-01-29 15:26:26','Visitor','view',0),(58,'add_visitor','add_visitor','Create new visitors','2026-01-29 15:26:26','Visitor','create',0),(59,'view_finance','finance_view','View Finance Module','2026-01-30 03:07:19','finance','view',0),(60,'manage_accounts','finance_accounts_manage','Create and Edit Chart of Accounts','2026-01-30 03:07:19','finance','view',0),(61,'view_accounts','finance_accounts_view','View Chart of Accounts','2026-01-30 03:07:19','finance','view',0),(62,'create_voucher','finance_voucher_create','Create New Vouchers','2026-01-30 03:07:19','finance','view',0),(63,'view_vouchers','finance_voucher_view','View Vouchers & Daybook','2026-01-30 03:07:19','finance','view',0),(64,'approve_voucher','finance_voucher_approve','Approve Vouchers (if applicable)','2026-01-30 03:07:19','finance','view',0),(65,'view_reports','finance_reports_view','View Financial Reports (Trial Balance, etc.)','2026-01-30 03:07:19','finance','view',0),(66,'buyers','merchandising_buyers','Manage Buyers','2026-02-03 05:18:01','merchandising','view',0),(68,'View Countries','view_countries','Can view Countries list and details','2026-02-03 18:55:00','master_library','view',0),(69,'Create Countries','create_countries','Can create new Countries','2026-02-03 18:55:00','master_library','view',0),(70,'Edit Countries','edit_countries','Can edit existing Countries','2026-02-03 18:55:00','master_library','view',0),(71,'Delete Countries','delete_countries','Can delete Countries','2026-02-03 18:55:00','master_library','view',0),(72,'View Cities','view_cities','Can view Cities list and details','2026-02-03 18:55:00','master_library','view',0),(73,'Create Cities','create_cities','Can create new Cities','2026-02-03 18:55:00','master_library','view',0),(74,'Edit Cities','edit_cities','Can edit existing Cities','2026-02-03 18:55:00','master_library','view',0),(75,'Delete Cities','delete_cities','Can delete Cities','2026-02-03 18:55:00','master_library','view',0),(76,'View Banks','view_banks','Can view Banks list and details','2026-02-03 18:55:00','master_library','view',0),(77,'Create Banks','create_banks','Can create new Banks','2026-02-03 18:55:00','master_library','view',0),(78,'Edit Banks','edit_banks','Can edit existing Banks','2026-02-03 18:55:00','master_library','view',0),(79,'Delete Banks','delete_banks','Can delete Banks','2026-02-03 18:55:00','master_library','view',0),(80,'View Currencies','view_currencies','Can view Currencies list and details','2026-02-03 18:55:00','master_library','view',0),(81,'Create Currencies','create_currencies','Can create new Currencies','2026-02-03 18:55:00','master_library','view',0),(82,'Edit Currencies','edit_currencies','Can edit existing Currencies','2026-02-03 18:55:00','master_library','view',0),(83,'Delete Currencies','delete_currencies','Can delete Currencies','2026-02-03 18:55:00','master_library','view',0),(84,'View Factories','view_factories','Can view Factories list and details','2026-02-03 18:55:00','master_library','view',0),(85,'Create Factories','create_factories','Can create new Factories','2026-02-03 18:55:00','master_library','view',0),(86,'Edit Factories','edit_factories','Can edit existing Factories','2026-02-03 18:55:00','master_library','view',0),(87,'Delete Factories','delete_factories','Can delete Factories','2026-02-03 18:55:00','master_library','view',0),(88,'View Stores','view_stores','Can view Stores list and details','2026-02-03 18:55:00','master_library','view',0),(89,'Create Stores','create_stores','Can create new Stores','2026-02-03 18:55:00','master_library','view',0),(90,'Edit Stores','edit_stores','Can edit existing Stores','2026-02-03 18:55:00','master_library','view',0),(91,'Delete Stores','delete_stores','Can delete Stores','2026-02-03 18:55:00','master_library','view',0),(92,'View Racks','view_racks','Can view Racks list and details','2026-02-03 18:55:00','master_library','view',0),(93,'Create Racks','create_racks','Can create new Racks','2026-02-03 18:55:00','master_library','view',0),(94,'Edit Racks','edit_racks','Can edit existing Racks','2026-02-03 18:55:00','master_library','view',0),(95,'Delete Racks','delete_racks','Can delete Racks','2026-02-03 18:55:00','master_library','view',0),(96,'View Item Categories','view_item_categories','Can view Item Categories list and details','2026-02-03 18:55:00','master_library','view',0),(97,'Create Item Categories','create_item_categories','Can create new Item Categories','2026-02-03 18:55:00','master_library','view',0),(98,'Edit Item Categories','edit_item_categories','Can edit existing Item Categories','2026-02-03 18:55:00','master_library','view',0),(99,'Delete Item Categories','delete_item_categories','Can delete Item Categories','2026-02-03 18:55:00','master_library','view',0),(100,'View Production Floors','view_production_floors','Can view Production Floors list and details','2026-02-03 18:55:00','master_library','view',0),(101,'Create Production Floors','create_production_floors','Can create new Production Floors','2026-02-03 18:55:00','master_library','view',0),(102,'Edit Production Floors','edit_production_floors','Can edit existing Production Floors','2026-02-03 18:55:00','master_library','view',0),(103,'Delete Production Floors','delete_production_floors','Can delete Production Floors','2026-02-03 18:55:00','master_library','view',0),(104,'View Production Lines','view_production_lines','Can view Production Lines list and details','2026-02-03 18:55:00','master_library','view',0),(105,'Create Production Lines','create_production_lines','Can create new Production Lines','2026-02-03 18:55:00','master_library','view',0),(106,'Edit Production Lines','edit_production_lines','Can edit existing Production Lines','2026-02-03 18:55:00','master_library','view',0),(107,'Delete Production Lines','delete_production_lines','Can delete Production Lines','2026-02-03 18:55:00','master_library','view',0),(108,'View Master Library Dashboard','view_master_library_dashboard','Can access Master Library Dashboard','2026-02-03 18:55:00','master_library','view',0),(109,'Buyer Brands','buyer_brands','Manage Buyer Brands','2026-02-19 03:42:32','master_library','view',0),(110,'Product Categories','product_categories','Manage Product Categories','2026-02-19 03:42:32','master_library','view',0),(111,'Product Departments','product_departments','Manage Product Departments','2026-02-19 03:42:32','master_library','view',0),(112,'Gate Passes','view_gate_passes','Access to Gate Passes','2026-03-11 04:06:48','Store Inventory','view',0),(113,'View Sales Contracts','sales_contracts_view','Can view Sales Contracts list and details','2026-03-17 05:34:41','commercial','view',0),(114,'View Trims Costing Template','view_trims_costing_template','Can view trims costing template list and details','2026-04-23 19:40:48','master_library','view',0),(115,'Create Trims Costing Template','create_trims_costing_template','Can create new trims costing templates','2026-04-23 19:40:48','master_library','view',0),(116,'Edit Trims Costing Template','edit_trims_costing_template','Can edit existing trims costing templates','2026-04-23 19:40:48','master_library','view',0),(117,'Delete Trims Costing Template','delete_trims_costing_template','Can delete trims costing templates','2026-04-23 19:40:48','master_library','view',0),(118,'Copy Trims Costing Template','copy_trims_costing_template','Can copy existing trims costing templates','2026-04-23 19:40:48','master_library','view',0),(120,'View Employee Departments','view_employee_departments','Can view employee departments list and details','2026-06-23 18:05:35','master_library','view',0),(121,'Create Employee Departments','create_employee_departments','Can create new employee departments','2026-06-23 18:05:35','master_library','view',0),(122,'Edit Employee Departments','edit_employee_departments','Can edit existing employee departments','2026-06-23 18:05:35','master_library','view',0),(123,'Delete Employee Departments','delete_employee_departments','Can delete employee departments','2026-06-23 18:05:35','master_library','view',0),(124,'View Employee Sections','view_employee_sections','Can view employee sections list and details','2026-06-23 18:05:35','master_library','view',0),(125,'Create Employee Sections','create_employee_sections','Can create new employee sections','2026-06-23 18:05:35','master_library','view',0),(126,'Edit Employee Sections','edit_employee_sections','Can edit existing employee sections','2026-06-23 18:05:35','master_library','view',0),(127,'Delete Employee Sections','delete_employee_sections','Can delete employee sections','2026-06-23 18:05:35','master_library','view',0),(128,'View Employee Designations','view_employee_designations','Can view employee designations list and details','2026-06-23 18:27:56','master_library','view',0),(129,'Create Employee Designations','create_employee_designations','Can create new employee designations','2026-06-23 18:27:56','master_library','view',0),(130,'Edit Employee Designations','edit_employee_designations','Can edit existing employee designations','2026-06-23 18:27:56','master_library','view',0),(131,'Delete Employee Designations','delete_employee_designations','Can delete employee designations','2026-06-23 18:27:56','master_library','view',0),(132,'View Garment Sample Types','view_garment_sample_types','Can view garment sample types list and details','2026-06-24 06:46:13','master_library','view',0),(133,'Create Garment Sample Types','create_garment_sample_types','Can create new garment sample types','2026-06-24 06:46:13','master_library','view',0),(134,'Edit Garment Sample Types','edit_garment_sample_types','Can edit existing garment sample types','2026-06-24 06:46:13','master_library','view',0),(135,'Delete Garment Sample Types','delete_garment_sample_types','Can delete garment sample types','2026-06-24 06:46:13','master_library','view',0),(136,'View Product Natures','view_product_natures','Can view product natures list and details','2026-06-24 11:39:37','master_library','view',0),(137,'Create Product Natures','create_product_natures','Can create new product natures','2026-06-24 11:39:37','master_library','view',0),(138,'Edit Product Natures','edit_product_natures','Can edit existing product natures','2026-06-24 11:39:37','master_library','view',0),(139,'Delete Product Natures','delete_product_natures','Can delete product natures','2026-06-24 11:39:37','master_library','view',0),(140,'View Product Types','view_product_types','Can view product types list and details','2026-06-24 11:39:37','master_library','view',0),(141,'Create Product Types','create_product_types','Can create new product types','2026-06-24 11:39:37','master_library','view',0),(142,'Edit Product Types','edit_product_types','Can edit existing product types','2026-06-24 11:39:37','master_library','view',0),(143,'Delete Product Types','delete_product_types','Can delete product types','2026-06-24 11:39:37','master_library','view',0),(144,'View Garments Items','view_garments_items','Can view garments items list and details','2026-06-24 11:39:37','master_library','view',0),(145,'Create Garments Items','create_garments_items','Can create new garments items','2026-06-24 11:39:37','master_library','view',0),(146,'Edit Garments Items','edit_garments_items','Can edit existing garments items','2026-06-24 11:39:37','master_library','view',0),(147,'Delete Garments Items','delete_garments_items','Can delete garments items','2026-06-24 11:39:37','master_library','view',0),(148,'View UOMs','view_uoms','Can view unit of measure list and details','2026-07-14 14:17:55','master_library','view',0),(149,'Create UOMs','create_uoms','Can create new units of measure','2026-07-14 14:17:55','master_library','view',0),(150,'Edit UOMs','edit_uoms','Can edit existing units of measure','2026-07-14 14:17:55','master_library','view',0),(151,'Delete UOMs','delete_uoms','Can delete units of measure','2026-07-14 14:17:55','master_library','view',0),(152,'View Districts','view_districts','Can view districts list and details','2026-08-01 04:36:35','master_library','view',0),(153,'Create Districts','create_districts','Can create new districts','2026-08-01 04:36:35','master_library','view',0),(154,'Edit Districts','edit_districts','Can edit existing districts','2026-08-01 04:36:35','master_library','view',0),(155,'Delete Districts','delete_districts','Can delete districts','2026-08-01 04:36:35','master_library','view',0),(156,'View Sub-Districts','view_sub_districts','Can view sub-districts list and details','2026-08-01 04:36:35','master_library','view',0),(157,'Create Sub-Districts','create_sub_districts','Can create new sub-districts','2026-08-01 04:36:35','master_library','view',0),(158,'Edit Sub-Districts','edit_sub_districts','Can edit existing sub-districts','2026-08-01 04:36:35','master_library','view',0),(159,'Delete Sub-Districts','delete_sub_districts','Can delete sub-districts','2026-08-01 04:36:35','master_library','view',0),(160,'Bonus Re-process','view_bonus_reprocess','Can re-process bonus calculations','2026-08-01 05:21:59','hr','view',0),(161,'Cost Center Wise Salary Process','view_cost_center_salary','Can process salary by cost center','2026-08-01 05:21:59','hr','view',0),(162,'Earn Leave Monthly Process','view_earn_leave_monthly','Can process monthly earn leave payouts','2026-08-01 05:21:59','hr','view',0),(163,'Earn Leave Yearly Process','view_earn_leave_yearly','Can process yearly earn leave payouts','2026-08-01 05:21:59','hr','view',0),(164,'Employee Promotion Bulk','view_promotion_bulk','Can process bulk employee promotions','2026-08-01 05:21:59','hr','view',0),(165,'Final Settlement Process','view_final_settlement','Can process employee final settlement','2026-08-01 05:21:59','hr','view',0),(166,'Fraction Month Salary Re-process','view_fraction_salary_reprocess','Can re-process fraction month salary','2026-08-01 05:21:59','hr','view',0),(167,'Holiday Allowance Process','view_holiday_allowance','Can process holiday allowance','2026-08-01 05:21:59','hr','view',0),(168,'Increment Entry','view_increment_entry','Can enter employee increment','2026-08-01 05:21:59','hr','view',0),(169,'Increment Entry Bulk','view_increment_bulk','Can process bulk employee increments','2026-08-01 05:21:59','hr','view',0),(170,'Lay Off Employee','view_lay_off_employee','Can manage employee layoffs','2026-08-01 05:21:59','hr','view',0),(171,'Monthly Bill Process','view_monthly_bill_process','Can process monthly bills','2026-08-01 05:21:59','hr','view',0),(172,'Night Allowance Process','view_night_allowance','Can process night allowance','2026-08-01 05:21:59','hr','view',0),(173,'Promotion Entry','view_promotion_entry','Can enter employee promotion','2026-08-01 05:21:59','hr','view',0),(174,'Salary Adjustment Entry','view_salary_adjustment','Can enter salary adjustments','2026-08-01 05:21:59','hr','view',0),(175,'Salary Period Lock','view_salary_period_lock','Can lock/unlock salary periods','2026-08-01 05:21:59','hr','view',0),(176,'Tiffin Bill Process','view_tiffin_bill','Can process tiffin bills','2026-08-01 05:21:59','hr','view',0),(177,'Bulk Movement Entry','view_movement_bulk','Can enter bulk employee outdoor duty movements','2026-08-01 11:17:20','hr','view',0),(178,'Date Attendance Transfer','view_attendance_transfer','Can transfer attendance punches between dates','2026-08-01 11:17:20','hr','view',0),(179,'Define Holiday','view_define_holiday','Can define factory and government holidays','2026-08-01 11:17:20','hr','view',0),(180,'Define Weekend','view_define_weekend','Can configure weekly off days','2026-08-01 11:17:20','hr','view',0),(181,'Duty Roster Re-process','view_roster_reprocess','Can re-process duty rosters and shifts','2026-08-01 11:17:20','hr','view',0),(182,'Holiday Remove','view_holiday_remove','Can revoke or remove declared holidays','2026-08-01 11:17:20','hr','view',0),(183,'Manual Attendance Entry','view_manual_attendance','Can enter manual attendance and missed punches','2026-08-01 11:17:20','hr','view',0),(184,'Movement Register','view_movement_register','Can view outdoor movement register and logs','2026-08-01 11:17:20','hr','view',0),(185,'OT Requisition','view_ot_requisition','Can submit and approve overtime requisitions','2026-08-01 11:17:20','hr','view',0);
/*!40000 ALTER TABLE `permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `po_line_items`
--

DROP TABLE IF EXISTS `po_line_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `po_line_items` (
  `line_id` int NOT NULL AUTO_INCREMENT,
  `po_id` int DEFAULT NULL,
  `color` varchar(50) DEFAULT NULL,
  `inseam` varchar(20) DEFAULT NULL,
  `size` varchar(20) DEFAULT NULL,
  `quantity` int DEFAULT NULL,
  `quantity_ordered` int DEFAULT NULL,
  `quantity_produced` int DEFAULT '0',
  `unit_price` decimal(10,2) DEFAULT NULL,
  `total_price` decimal(12,2) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`line_id`),
  KEY `po_id` (`po_id`),
  CONSTRAINT `po_line_items_ibfk_1` FOREIGN KEY (`po_id`) REFERENCES `production_orders` (`po_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `po_line_items`
--

LOCK TABLES `po_line_items` WRITE;
/*!40000 ALTER TABLE `po_line_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `po_line_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `po_lines`
--

DROP TABLE IF EXISTS `po_lines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `po_lines` (
  `po_line_id` int NOT NULL AUTO_INCREMENT,
  `po_id` int DEFAULT NULL,
  `item_id` int DEFAULT NULL,
  `quantity_ordered` decimal(10,2) DEFAULT NULL,
  `unit_price` decimal(10,2) DEFAULT NULL,
  `total_price` decimal(12,2) DEFAULT NULL,
  `line_total` decimal(12,2) DEFAULT NULL,
  `received_quantity` decimal(10,2) DEFAULT '0.00',
  `quantity_received` decimal(10,2) DEFAULT '0.00',
  `status` enum('pending','partial','received','cancelled') DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`po_line_id`),
  KEY `po_id` (`po_id`),
  CONSTRAINT `po_lines_ibfk_1` FOREIGN KEY (`po_id`) REFERENCES `purchase_orders` (`po_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `po_lines`
--

LOCK TABLES `po_lines` WRITE;
/*!40000 ALTER TABLE `po_lines` DISABLE KEYS */;
/*!40000 ALTER TABLE `po_lines` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `po_transfer_details`
--

DROP TABLE IF EXISTS `po_transfer_details`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `po_transfer_details` (
  `detail_id` int NOT NULL AUTO_INCREMENT,
  `transfer_id` int NOT NULL,
  `line_item_id` int NOT NULL,
  `sku_id` int DEFAULT NULL,
  `quantity_transferred` int NOT NULL,
  PRIMARY KEY (`detail_id`),
  KEY `idx_transfer_id` (`transfer_id`),
  KEY `idx_line_item_id` (`line_item_id`),
  CONSTRAINT `po_transfer_details_ibfk_1` FOREIGN KEY (`transfer_id`) REFERENCES `po_transfers` (`transfer_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `po_transfer_details`
--

LOCK TABLES `po_transfer_details` WRITE;
/*!40000 ALTER TABLE `po_transfer_details` DISABLE KEYS */;
/*!40000 ALTER TABLE `po_transfer_details` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `po_transfers`
--

DROP TABLE IF EXISTS `po_transfers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `po_transfers` (
  `transfer_id` int NOT NULL AUTO_INCREMENT,
  `source_po_id` int NOT NULL,
  `target_po_id` int NOT NULL,
  `transferred_by` int NOT NULL,
  `transfer_date` datetime DEFAULT CURRENT_TIMESTAMP,
  `notes` text,
  PRIMARY KEY (`transfer_id`),
  KEY `idx_source_po` (`source_po_id`),
  KEY `idx_target_po` (`target_po_id`),
  KEY `idx_transfer_date` (`transfer_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `po_transfers`
--

LOCK TABLES `po_transfers` WRITE;
/*!40000 ALTER TABLE `po_transfers` DISABLE KEYS */;
/*!40000 ALTER TABLE `po_transfers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `positions`
--

DROP TABLE IF EXISTS `positions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `positions` (
  `position_id` int NOT NULL AUTO_INCREMENT,
  `position_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  PRIMARY KEY (`position_id`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `positions`
--

LOCK TABLES `positions` WRITE;
/*!40000 ALTER TABLE `positions` DISABLE KEYS */;
INSERT INTO `positions` VALUES (1,'Manager','active'),(2,'Developer','active'),(3,'Accountant','active'),(4,'Operator','active'),(5,'Driver','active'),(10,'Executive','active'),(11,'Jr. Officer MIS','active'),(12,'Senior Officer','active'),(13,'MIS Officer','active'),(14,'Sr. Manager','active'),(15,'Trainee MIS','active'),(16,'Jr. Officer','active'),(17,'Asst. Received Man','active'),(18,'Asst.','active'),(19,'Sewing Operator','active'),(20,'Quality Inspector','active'),(21,'Line Supervisor','active');
/*!40000 ALTER TABLE `positions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `procurement_carton_bookings`
--

DROP TABLE IF EXISTS `procurement_carton_bookings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `procurement_carton_bookings` (
  `booking_id` int NOT NULL AUTO_INCREMENT,
  `po_id` int NOT NULL,
  `vendor_id` int NOT NULL,
  `carton_type` varchar(128) DEFAULT NULL,
  `length_cm` decimal(8,2) DEFAULT '0.00',
  `width_cm` decimal(8,2) DEFAULT '0.00',
  `height_cm` decimal(8,2) DEFAULT '0.00',
  `weight_kg` decimal(10,3) DEFAULT '0.000',
  `quantity` int DEFAULT '0',
  `shipping_mark_line1` varchar(128) DEFAULT NULL,
  `shipping_mark_line2` varchar(128) DEFAULT NULL,
  `shipping_mark_line3` varchar(128) DEFAULT NULL,
  `shipping_mark_color` varchar(7) DEFAULT '#000000',
  `shipping_mark_bg_color` varchar(7) DEFAULT '#ffffff',
  `notes` text,
  `created_by` int NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`booking_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `procurement_carton_bookings`
--

LOCK TABLES `procurement_carton_bookings` WRITE;
/*!40000 ALTER TABLE `procurement_carton_bookings` DISABLE KEYS */;
/*!40000 ALTER TABLE `procurement_carton_bookings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `procurement_returns`
--

DROP TABLE IF EXISTS `procurement_returns`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `procurement_returns` (
  `id` int NOT NULL AUTO_INCREMENT,
  `return_no` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `po_id` int DEFAULT NULL,
  `grn_id` int DEFAULT NULL,
  `vendor_id` int DEFAULT NULL,
  `warehouse_id` int DEFAULT NULL,
  `return_date` date DEFAULT NULL,
  `qty_returned` decimal(12,2) NOT NULL DEFAULT '0.00',
  `debit_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
  `reason` text COLLATE utf8mb4_unicode_ci,
  `replace_goods` tinyint(1) NOT NULL DEFAULT '0' COMMENT 'supplier replaces: open on the PO again',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT 'draft',
  `settled_against` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'accrual (GRNI reversed) or bill (debit note on the GRN bill)',
  `bill_id` int DEFAULT NULL COMMENT 'grn_bills the debit note went against',
  `applied_to_bill` decimal(15,2) NOT NULL DEFAULT '0.00',
  `advance_amount` decimal(15,2) NOT NULL DEFAULT '0.00' COMMENT 'refund due from the supplier (1310)',
  `created_by` int DEFAULT NULL,
  `approved_by` int DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `return_no` (`return_no`),
  KEY `idx_pret_grn` (`grn_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `procurement_returns`
--

LOCK TABLES `procurement_returns` WRITE;
/*!40000 ALTER TABLE `procurement_returns` DISABLE KEYS */;
/*!40000 ALTER TABLE `procurement_returns` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `procurement_rfq_vendors`
--

DROP TABLE IF EXISTS `procurement_rfq_vendors`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `procurement_rfq_vendors` (
  `id` int NOT NULL AUTO_INCREMENT,
  `rfq_id` int NOT NULL,
  `vendor_id` int NOT NULL,
  `quoted_price` decimal(10,2) DEFAULT NULL,
  `delivery_lead_time` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payment_terms` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT 'pending',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `procurement_rfq_vendors`
--

LOCK TABLES `procurement_rfq_vendors` WRITE;
/*!40000 ALTER TABLE `procurement_rfq_vendors` DISABLE KEYS */;
/*!40000 ALTER TABLE `procurement_rfq_vendors` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `procurement_rfqs`
--

DROP TABLE IF EXISTS `procurement_rfqs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `procurement_rfqs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `rfq_no` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pr_id` int DEFAULT NULL,
  `item_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity` int NOT NULL DEFAULT '1',
  `rfq_date` date DEFAULT NULL,
  `deadline_date` date DEFAULT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT 'open',
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `rfq_no` (`rfq_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `procurement_rfqs`
--

LOCK TABLES `procurement_rfqs` WRITE;
/*!40000 ALTER TABLE `procurement_rfqs` DISABLE KEYS */;
/*!40000 ALTER TABLE `procurement_rfqs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_categories`
--

DROP TABLE IF EXISTS `product_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `product_categories` (
  `category_id` int NOT NULL AUTO_INCREMENT,
  `category_code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `category_code` (`category_code`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_categories`
--

LOCK TABLES `product_categories` WRITE;
/*!40000 ALTER TABLE `product_categories` DISABLE KEYS */;
INSERT INTO `product_categories` VALUES (1,'DEBUG001','Outwear','Created via script','active','2026-02-19 02:57:14','2026-06-24 12:00:52'),(4,'CAT-FINAL-2','Blazer','','active','2026-02-19 03:09:24','2026-06-24 12:01:31');
/*!40000 ALTER TABLE `product_categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_category_type`
--

DROP TABLE IF EXISTS `product_category_type`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `product_category_type` (
  `category_id` int NOT NULL,
  `type_id` int NOT NULL,
  PRIMARY KEY (`category_id`,`type_id`),
  KEY `fk_cattype_type` (`type_id`),
  CONSTRAINT `fk_cattype_category` FOREIGN KEY (`category_id`) REFERENCES `product_categories` (`category_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cattype_type` FOREIGN KEY (`type_id`) REFERENCES `product_types` (`type_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Junction table between Product Category and Product Type';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_category_type`
--

LOCK TABLES `product_category_type` WRITE;
/*!40000 ALTER TABLE `product_category_type` DISABLE KEYS */;
/*!40000 ALTER TABLE `product_category_type` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_departments`
--

DROP TABLE IF EXISTS `product_departments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `product_departments` (
  `department_id` int NOT NULL AUTO_INCREMENT,
  `department_code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `department_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`department_id`),
  UNIQUE KEY `department_code` (`department_code`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_departments`
--

LOCK TABLES `product_departments` WRITE;
/*!40000 ALTER TABLE `product_departments` DISABLE KEYS */;
INSERT INTO `product_departments` VALUES (1,'DEP-FINAL-2','Working Dept','','active','2026-02-19 03:09:38','2026-02-19 03:09:38');
/*!40000 ALTER TABLE `product_departments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_nature_category`
--

DROP TABLE IF EXISTS `product_nature_category`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `product_nature_category` (
  `nature_id` int NOT NULL,
  `category_id` int NOT NULL,
  PRIMARY KEY (`nature_id`,`category_id`),
  KEY `fk_natcat_category` (`category_id`),
  CONSTRAINT `fk_natcat_category` FOREIGN KEY (`category_id`) REFERENCES `product_categories` (`category_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_natcat_nature` FOREIGN KEY (`nature_id`) REFERENCES `product_natures` (`nature_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Junction table between Product Nature and Product Category';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_nature_category`
--

LOCK TABLES `product_nature_category` WRITE;
/*!40000 ALTER TABLE `product_nature_category` DISABLE KEYS */;
INSERT INTO `product_nature_category` VALUES (3,1),(3,4);
/*!40000 ALTER TABLE `product_nature_category` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_natures`
--

DROP TABLE IF EXISTS `product_natures`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `product_natures` (
  `nature_id` int NOT NULL AUTO_INCREMENT,
  `nature_code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Unique code e.g. WOVEN, KNIT, SWEATER',
  `nature_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Descriptive name e.g. Woven Wear',
  `description` text COLLATE utf8mb4_unicode_ci,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`nature_id`),
  UNIQUE KEY `nature_code` (`nature_code`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Stores product nature types';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_natures`
--

LOCK TABLES `product_natures` WRITE;
/*!40000 ALTER TABLE `product_natures` DISABLE KEYS */;
INSERT INTO `product_natures` VALUES (2,'KNIT','KNIT','','active','2026-06-24 11:53:24','2026-06-24 11:53:24'),(3,'WOVEN','WOVEN','','active','2026-06-24 11:54:23','2026-06-24 11:54:23');
/*!40000 ALTER TABLE `product_natures` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_type_garments_item`
--

DROP TABLE IF EXISTS `product_type_garments_item`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `product_type_garments_item` (
  `type_id` int NOT NULL,
  `item_id` int NOT NULL,
  PRIMARY KEY (`type_id`,`item_id`),
  KEY `fk_typeitem_item` (`item_id`),
  CONSTRAINT `fk_typeitem_item` FOREIGN KEY (`item_id`) REFERENCES `garments_items` (`item_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_typeitem_type` FOREIGN KEY (`type_id`) REFERENCES `product_types` (`type_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Junction table between Product Type and Garments Item';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_type_garments_item`
--

LOCK TABLES `product_type_garments_item` WRITE;
/*!40000 ALTER TABLE `product_type_garments_item` DISABLE KEYS */;
/*!40000 ALTER TABLE `product_type_garments_item` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `product_types`
--

DROP TABLE IF EXISTS `product_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `product_types` (
  `type_id` int NOT NULL AUTO_INCREMENT,
  `type_code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Unique code e.g. TS, POLO, SHIRT',
  `type_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Descriptive name e.g. T-Shirt',
  `description` text COLLATE utf8mb4_unicode_ci,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`type_id`),
  UNIQUE KEY `type_code` (`type_code`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Stores product type classifications';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `product_types`
--

LOCK TABLES `product_types` WRITE;
/*!40000 ALTER TABLE `product_types` DISABLE KEYS */;
INSERT INTO `product_types` VALUES (3,'TOP','TOP','','active','2026-06-24 12:02:35','2026-06-24 12:02:35'),(4,'BOTTOM','BOTTOM','','active','2026-06-24 12:03:05','2026-06-24 12:03:05');
/*!40000 ALTER TABLE `product_types` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `production_floors`
--

DROP TABLE IF EXISTS `production_floors`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `production_floors` (
  `floor_id` int NOT NULL AUTO_INCREMENT,
  `floor_code` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `floor_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `floor_incharge` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `factory_id` int NOT NULL,
  `rack_id` int DEFAULT NULL,
  `manager_id` int DEFAULT NULL,
  `area_sqft` decimal(10,2) DEFAULT NULL,
  `status` enum('active','inactive','maintenance') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`floor_id`),
  UNIQUE KEY `floor_code` (`floor_code`),
  KEY `idx_factory_id` (`factory_id`),
  KEY `idx_floor_rack_id` (`rack_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `production_floors`
--

LOCK TABLES `production_floors` WRITE;
/*!40000 ALTER TABLE `production_floors` DISABLE KEYS */;
INSERT INTO `production_floors` VALUES (2,'GF-01','Ground Floor','Sabbir Ahmed',3,5,NULL,NULL,'active','2026-06-25 10:11:43','2026-06-25 10:32:39');
/*!40000 ALTER TABLE `production_floors` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `production_lines`
--

DROP TABLE IF EXISTS `production_lines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `production_lines` (
  `production_line_id` int NOT NULL AUTO_INCREMENT,
  `floor_id` int DEFAULT NULL,
  `line_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `line_code` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `line_type` enum('lean','traditional') COLLATE utf8mb4_unicode_ci DEFAULT 'traditional',
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `capacity_per_day` int DEFAULT '1000',
  `manager_id` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`production_line_id`),
  KEY `manager_id` (`manager_id`),
  KEY `idx_line_floor_id` (`floor_id`),
  CONSTRAINT `production_lines_ibfk_1` FOREIGN KEY (`manager_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `production_lines`
--

LOCK TABLES `production_lines` WRITE;
/*!40000 ALTER TABLE `production_lines` DISABLE KEYS */;
INSERT INTO `production_lines` VALUES (2,NULL,'Line 2',NULL,'traditional','active',1000,NULL,'2026-01-27 09:06:58','2026-01-27 09:06:58'),(3,NULL,'Test Line D','TLD-04','lean','inactive',400,NULL,'2026-01-27 09:06:58','2026-01-27 09:06:58'),(4,NULL,'Test Line E','TLE-05','lean','active',500,NULL,'2026-01-27 09:06:58','2026-01-27 09:06:58'),(5,2,'Cutting1','CUT-1','lean','active',650,NULL,'2026-01-27 09:14:35','2026-06-25 10:40:15'),(7,NULL,'MIS_No Line','MIS_NO','traditional','active',800,NULL,'2026-07-31 10:44:25','2026-07-31 10:44:25'),(8,NULL,'MIS Worker','MISWOR','traditional','active',800,NULL,'2026-07-31 10:44:25','2026-07-31 10:44:25'),(9,NULL,'Line 01','LINE01','traditional','active',800,NULL,'2026-07-31 10:44:25','2026-07-31 10:44:25'),(10,NULL,'Line 02','LINE02','traditional','active',800,NULL,'2026-07-31 10:44:25','2026-07-31 10:44:25'),(11,NULL,'Cutting Line 1','CUTTIN','traditional','active',800,NULL,'2026-07-31 10:44:25','2026-07-31 10:44:25');
/*!40000 ALTER TABLE `production_lines` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `production_orders`
--

DROP TABLE IF EXISTS `production_orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `production_orders` (
  `po_id` int NOT NULL AUTO_INCREMENT,
  `po_number` varchar(50) DEFAULT NULL,
  `order_number` varchar(50) NOT NULL,
  `allocation_number` varchar(50) DEFAULT NULL,
  `style_id` int DEFAULT NULL,
  `buyer_id` int DEFAULT NULL,
  `country_id` int DEFAULT NULL,
  `city_id` int DEFAULT NULL,
  `size_range_id` int DEFAULT NULL,
  `size_range_name` varchar(100) DEFAULT NULL,
  `size_details` varchar(255) DEFAULT NULL,
  `factory_id` int DEFAULT NULL,
  `quantity` int NOT NULL,
  `quantity_ordered` int DEFAULT NULL,
  `completed_quantity` int DEFAULT '0',
  `unit_price` decimal(10,2) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `order_date` date DEFAULT NULL,
  `required_date` date DEFAULT NULL,
  `ex_factory_date` date DEFAULT NULL,
  `priority` enum('low','medium','high','urgent') DEFAULT 'medium',
  `status` varchar(50) NOT NULL DEFAULT 'draft',
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `currency_id` int DEFAULT NULL,
  `conversion_rate` decimal(10,4) DEFAULT NULL,
  `invoiced` tinyint(1) DEFAULT '0',
  `invoice_id` int DEFAULT NULL,
  PRIMARY KEY (`po_id`),
  UNIQUE KEY `order_number` (`order_number`),
  UNIQUE KEY `po_number` (`po_number`),
  KEY `style_id` (`style_id`),
  KEY `buyer_id` (`buyer_id`),
  KEY `fk_po_currency` (`currency_id`),
  CONSTRAINT `fk_po_currency` FOREIGN KEY (`currency_id`) REFERENCES `currencies` (`currency_id`) ON DELETE SET NULL,
  CONSTRAINT `production_orders_ibfk_1` FOREIGN KEY (`style_id`) REFERENCES `styles` (`style_id`),
  CONSTRAINT `production_orders_ibfk_2` FOREIGN KEY (`buyer_id`) REFERENCES `buyers` (`buyer_id`)
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `production_orders`
--

LOCK TABLES `production_orders` WRITE;
/*!40000 ALTER TABLE `production_orders` DISABLE KEYS */;
INSERT INTO `production_orders` VALUES (7,'PO20260208001','PO20260208001','AL-TEST-CLI',11,1,13,14,1,'Standard','S, M, L, XL',1,50,460,0,9.30,NULL,NULL,'2026-02-08','2026-03-22','2026-03-15','high','draft',1,'2026-02-08 11:56:38','2026-10-27 08:36:05',NULL,NULL,0,NULL),(11,'PO20260214001','PO20260214001',NULL,11,7,NULL,NULL,12,'Debug Range 1771058079','S, M, L',3,10,10,0,10.00,NULL,NULL,'2026-02-14','2026-03-16',NULL,'medium','draft',1,'2026-02-14 08:34:39','2026-10-27 08:36:05',NULL,NULL,0,NULL),(12,'PO20260214002','PO20260214002','ALLOC-FIX-001',11,7,NULL,NULL,12,'Debug Range 1771058079','S, M, L',3,10,155,0,10.00,NULL,NULL,'2026-02-14','2026-03-16',NULL,'medium','draft',1,'2026-02-14 08:34:39','2026-10-27 08:36:05',NULL,NULL,0,NULL),(15,'PO-TEST-1771063940','PO-TEST-1771063940','ALLOC-RAW',11,7,NULL,NULL,NULL,NULL,NULL,3,10,10,0,10.00,NULL,NULL,'2026-02-14','2026-03-16',NULL,'medium','draft',1,'2026-02-14 10:12:20','2026-02-14 04:12:20',NULL,NULL,0,NULL),(16,'PO20260214003','PO20260214003','ALLOC-DEBUG-001',11,7,NULL,NULL,15,'Debug Range 1771063940','S, M, L',3,10,10,0,10.00,NULL,NULL,'2026-02-14','2026-03-16',NULL,'medium','draft',1,'2026-02-14 10:12:20','2026-02-14 04:12:20',NULL,NULL,0,NULL),(17,'PO20260214004','PO20260214004','ALLOC-FINAL-003',11,7,2,NULL,1,'Standard','S, M, L, XL',3,125,125,0,12.50,NULL,NULL,'2026-02-14','2026-03-16','2026-03-09','medium','draft',1,'2026-02-14 10:17:12','2026-10-27 08:36:05',NULL,NULL,0,NULL),(19,'PO20260227001','PO20260227001','01/2026',11,1,13,14,1,'Standard','S, M, L, XL',1,0,630,0,14.60,NULL,NULL,'2026-02-27','2026-03-27','2026-03-20','medium','draft',1,'2026-02-27 10:41:17','2026-10-27 08:36:05',2,1.1800,0,NULL),(20,'PO20260313001','PO20260313001','02/2026',19,13,13,14,16,'8-18','8, 10, 12, 14, 16, 18',1,900,900,0,10.50,NULL,NULL,'2026-03-13','2026-05-13','2026-05-06','medium','draft',1,'2026-03-13 09:53:14','2026-10-27 08:36:05',1,1.0000,0,NULL),(21,'PO20260313002','PO20260313002','03/2026',17,3,38,12,6,'Standard S-XL','S, M, L, XL',1,3000,3000,0,8.50,NULL,NULL,'2026-03-13','2026-04-11','2026-04-04','medium','draft',1,'2026-03-13 10:12:44','2026-10-27 08:36:05',1,1.0000,0,NULL);
/*!40000 ALTER TABLE `production_orders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `production_plans`
--

DROP TABLE IF EXISTS `production_plans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `production_plans` (
  `id` int NOT NULL AUTO_INCREMENT,
  `plan_number` varchar(50) NOT NULL,
  `line_id` int NOT NULL,
  `style_id` int NOT NULL,
  `po_id` int DEFAULT NULL,
  `customer_id` int DEFAULT NULL,
  `planned_date` date NOT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `quantity` decimal(10,2) NOT NULL DEFAULT '0.00',
  `completed_quantity` decimal(10,2) NOT NULL DEFAULT '0.00',
  `status` enum('planned','in_progress','completed','cancelled') DEFAULT 'planned',
  `remarks` text,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `plan_number` (`plan_number`),
  KEY `line_id` (`line_id`),
  KEY `style_id` (`style_id`),
  KEY `customer_id` (`customer_id`),
  CONSTRAINT `production_plans_ibfk_1` FOREIGN KEY (`line_id`) REFERENCES `production_lines` (`production_line_id`),
  CONSTRAINT `production_plans_ibfk_2` FOREIGN KEY (`style_id`) REFERENCES `styles` (`style_id`),
  CONSTRAINT `production_plans_ibfk_3` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `production_plans`
--

LOCK TABLES `production_plans` WRITE;
/*!40000 ALTER TABLE `production_plans` DISABLE KEYS */;
INSERT INTO `production_plans` VALUES (1,'PLN-20260801-01',2,11,NULL,NULL,'2026-08-02','2026-08-02','2026-08-09',5500.00,0.00,'in_progress',NULL,NULL,'2026-08-05 09:22:29','2026-08-08 00:38:48'),(2,'PLN-20260801-02',3,14,NULL,NULL,'2026-08-03','2026-08-03','2026-08-10',4200.00,0.00,'planned',NULL,NULL,'2026-08-05 09:22:29','2026-08-05 09:22:29'),(3,'PLN-20260801-03',4,12,NULL,NULL,'2026-08-06','2026-08-06','2026-08-15',8000.00,0.00,'planned',NULL,NULL,'2026-08-05 09:22:29','2026-08-08 00:38:48'),(4,'PLN-20260805-3371',2,11,NULL,NULL,'2026-08-10','2026-08-10','2026-08-18',4500.00,0.00,'planned',NULL,NULL,'2026-08-05 09:23:34','2026-08-08 00:38:48'),(5,'PLN-20260808-8018',9,11,NULL,NULL,'2026-08-04','2026-08-04','2026-08-08',8000.00,0.00,'planned',NULL,NULL,'2026-08-08 00:10:08','2026-08-08 00:38:48'),(6,'PLN-20260808-5352',4,11,NULL,NULL,'2026-08-17','2026-08-17','2026-08-21',4500.00,0.00,'planned',NULL,NULL,'2026-08-08 00:10:35','2026-08-08 00:38:48'),(7,'PLN-20260808-6038',10,11,NULL,NULL,'2026-08-04','2026-08-04','2026-08-08',8000.00,0.00,'planned',NULL,NULL,'2026-08-08 00:10:35','2026-08-08 00:38:48'),(8,'PLN-20260808-1135',4,11,NULL,NULL,'2026-08-22','2026-08-22','2026-08-26',8000.00,0.00,'planned',NULL,NULL,'2026-08-08 00:11:14','2026-08-08 00:38:48'),(9,'PLN-20260808-6851',4,11,NULL,NULL,'2026-08-01','2026-08-01','2026-08-05',4500.00,0.00,'planned',NULL,NULL,'2026-08-08 00:11:14','2026-08-08 00:38:48'),(10,'PO-TEST-1771063940',2,11,15,NULL,'2026-08-19','2026-08-19','2026-08-23',10.00,0.00,'planned',NULL,NULL,'2026-08-08 00:26:16','2026-08-08 00:38:48'),(11,'PO20260214002',2,11,12,NULL,'2026-08-24','2026-08-24','2026-08-28',155.00,0.00,'planned',NULL,NULL,'2026-08-08 00:26:16','2026-08-08 00:38:48'),(12,'PO20260313002',4,17,21,NULL,'2026-08-27','2026-08-27','2026-08-31',3000.00,0.00,'planned',NULL,NULL,'2026-08-08 00:26:16','2026-08-08 00:38:48'),(13,'PO20260208001',9,11,7,NULL,'2026-08-09','2026-08-09','2026-08-13',460.00,0.00,'planned',NULL,NULL,'2026-08-08 00:26:16','2026-08-08 00:38:48'),(14,'PO20260214004',9,11,17,NULL,'2026-08-14','2026-08-14','2026-08-18',125.00,0.00,'planned',NULL,NULL,'2026-08-08 00:26:16','2026-08-08 00:38:48'),(15,'PO20260227001',9,11,19,NULL,'2026-08-19','2026-08-19','2026-08-23',630.00,0.00,'planned',NULL,NULL,'2026-08-08 00:26:16','2026-08-08 00:38:48'),(16,'PO20260313001',9,19,20,NULL,'2026-08-24','2026-08-24','2026-08-28',900.00,0.00,'planned',NULL,NULL,'2026-08-08 00:26:16','2026-08-08 00:38:48'),(17,'PO20260214001',10,11,11,NULL,'2026-08-09','2026-08-09','2026-08-13',10.00,0.00,'planned',NULL,NULL,'2026-08-08 00:26:16','2026-08-08 00:38:48'),(18,'PO20260214003',10,11,16,NULL,'2026-08-14','2026-08-14','2026-08-18',10.00,0.00,'planned',NULL,NULL,'2026-08-08 00:26:16','2026-08-08 00:38:48');
/*!40000 ALTER TABLE `production_plans` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `purchase_orders`
--

DROP TABLE IF EXISTS `purchase_orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `purchase_orders` (
  `po_id` int NOT NULL AUTO_INCREMENT,
  `po_number` varchar(50) NOT NULL,
  `vendor_id` int DEFAULT NULL,
  `order_date` date DEFAULT NULL,
  `po_date` date DEFAULT NULL,
  `delivery_date` date DEFAULT NULL,
  `required_date` date DEFAULT NULL,
  `total_amount` decimal(15,2) DEFAULT NULL,
  `payment_terms` text,
  `delivery_terms` text,
  `notes` text,
  `status` enum('draft','sent','confirmed','received','cancelled') DEFAULT 'draft',
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`po_id`),
  UNIQUE KEY `po_number` (`po_number`),
  KEY `vendor_id` (`vendor_id`),
  CONSTRAINT `purchase_orders_ibfk_1` FOREIGN KEY (`vendor_id`) REFERENCES `vendors` (`vendor_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `purchase_orders`
--

LOCK TABLES `purchase_orders` WRITE;
/*!40000 ALTER TABLE `purchase_orders` DISABLE KEYS */;
/*!40000 ALTER TABLE `purchase_orders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `purchase_requests`
--

DROP TABLE IF EXISTS `purchase_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `purchase_requests` (
  `pr_id` int NOT NULL AUTO_INCREMENT,
  `pr_number` varchar(50) NOT NULL,
  `style_id` int DEFAULT NULL,
  `item_name` varchar(200) DEFAULT NULL,
  `quantity` decimal(10,2) DEFAULT NULL,
  `unit` varchar(20) DEFAULT NULL,
  `unit_price` decimal(10,2) DEFAULT NULL,
  `total_price` decimal(12,2) DEFAULT NULL,
  `supplier` varchar(100) DEFAULT NULL,
  `required_date` date DEFAULT NULL,
  `department_id` int DEFAULT NULL,
  `status` enum('draft','submitted','approved','po_created','cancelled','rejected') DEFAULT 'draft',
  `notes` text,
  `created_by` int DEFAULT NULL,
  `created_date` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_date` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`pr_id`),
  UNIQUE KEY `pr_number` (`pr_number`),
  KEY `style_id` (`style_id`),
  CONSTRAINT `purchase_requests_ibfk_1` FOREIGN KEY (`style_id`) REFERENCES `styles` (`style_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `purchase_requests`
--

LOCK TABLES `purchase_requests` WRITE;
/*!40000 ALTER TABLE `purchase_requests` DISABLE KEYS */;
/*!40000 ALTER TABLE `purchase_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `qc_checks`
--

DROP TABLE IF EXISTS `qc_checks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `qc_checks` (
  `check_id` int NOT NULL AUTO_INCREMENT,
  `po_id` int DEFAULT NULL,
  `inspection_date` date NOT NULL,
  `inspector_id` int DEFAULT NULL,
  `quantity_checked` int DEFAULT NULL,
  `quantity_passed` int DEFAULT NULL,
  `quantity_failed` int DEFAULT NULL,
  `defect_type` varchar(100) DEFAULT NULL,
  `remarks` text,
  `status` enum('pending','completed') DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`check_id`),
  KEY `po_id` (`po_id`),
  KEY `inspector_id` (`inspector_id`),
  CONSTRAINT `qc_checks_ibfk_1` FOREIGN KEY (`po_id`) REFERENCES `production_orders` (`po_id`) ON DELETE CASCADE,
  CONSTRAINT `qc_checks_ibfk_2` FOREIGN KEY (`inspector_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `qc_checks`
--

LOCK TABLES `qc_checks` WRITE;
/*!40000 ALTER TABLE `qc_checks` DISABLE KEYS */;
/*!40000 ALTER TABLE `qc_checks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quality_audit`
--

DROP TABLE IF EXISTS `quality_audit`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `quality_audit` (
  `id` int NOT NULL AUTO_INCREMENT,
  `po_number` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `style_code` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `qty_ordered` int NOT NULL DEFAULT '0',
  `qty_inspected` int NOT NULL DEFAULT '0',
  `qty_defective` int NOT NULL DEFAULT '0',
  `aql_level` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT '2.5',
  `audit_status` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT 'pass',
  `auditor_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `audit_date` date DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quality_audit`
--

LOCK TABLES `quality_audit` WRITE;
/*!40000 ALTER TABLE `quality_audit` DISABLE KEYS */;
/*!40000 ALTER TABLE `quality_audit` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quality_capa`
--

DROP TABLE IF EXISTS `quality_capa`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `quality_capa` (
  `id` int NOT NULL AUTO_INCREMENT,
  `defect_type` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `root_cause` text COLLATE utf8mb4_unicode_ci,
  `corrective_action` text COLLATE utf8mb4_unicode_ci,
  `preventive_action` text COLLATE utf8mb4_unicode_ci,
  `assigned_to` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `target_date` date DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT 'open',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quality_capa`
--

LOCK TABLES `quality_capa` WRITE;
/*!40000 ALTER TABLE `quality_capa` DISABLE KEYS */;
/*!40000 ALTER TABLE `quality_capa` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quality_defects_library`
--

DROP TABLE IF EXISTS `quality_defects_library`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `quality_defects_library` (
  `id` int NOT NULL AUTO_INCREMENT,
  `defect_code` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `defect_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `defect_category` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `severity` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT 'major',
  `description` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  UNIQUE KEY `defect_code` (`defect_code`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quality_defects_library`
--

LOCK TABLES `quality_defects_library` WRITE;
/*!40000 ALTER TABLE `quality_defects_library` DISABLE KEYS */;
INSERT INTO `quality_defects_library` VALUES (1,'DF-001','Puckering','Sewing','major','Seam puckering due to tension or needle heat.'),(2,'DF-002','Skip Stitch','Sewing','major','Skipped stitches along seams.'),(3,'DF-003','Broken Stitch','Sewing','major','Stitch lines that have broken or come loose.'),(4,'DF-004','Uneven Hemming','Sewing','minor','Hemline width varies beyond tolerances.'),(5,'DF-005','Open Seam','Sewing','critical','Parts of seam are not joined, resulting in a hole.'),(6,'DF-006','Fabric Hole','Fabric','critical','Holes or slubs in the knit/woven fabric body.'),(7,'DF-007','Shade Variation','Fabric','major','Color variation between different panels.'),(8,'DF-008','Dirty Spot / Stain','Finishing','minor','Oil, dust, or grease stains from machinery.'),(9,'DF-009','Measurement Deviation','Cutting','major','Garment sizes out of buyer specified tolerance.');
/*!40000 ALTER TABLE `quality_defects_library` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quality_inline_qc`
--

DROP TABLE IF EXISTS `quality_inline_qc`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `quality_inline_qc` (
  `id` int NOT NULL AUTO_INCREMENT,
  `line_name` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `style_code` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `qty_inspected` int NOT NULL DEFAULT '0',
  `qty_defective` int NOT NULL DEFAULT '0',
  `defect_type` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `check_point` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `inspector_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `inspection_date` date DEFAULT NULL,
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quality_inline_qc`
--

LOCK TABLES `quality_inline_qc` WRITE;
/*!40000 ALTER TABLE `quality_inline_qc` DISABLE KEYS */;
/*!40000 ALTER TABLE `quality_inline_qc` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quotations`
--

DROP TABLE IF EXISTS `quotations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `quotations` (
  `quotation_id` int NOT NULL AUTO_INCREMENT,
  `quotation_no` varchar(50) NOT NULL,
  `customer_id` int DEFAULT NULL,
  `quotation_date` date DEFAULT NULL,
  `valid_until` date DEFAULT NULL,
  `reference_no` varchar(50) DEFAULT NULL,
  `attention_to` varchar(100) DEFAULT NULL,
  `subject` varchar(200) DEFAULT NULL,
  `terms_conditions` text,
  `currency` varchar(10) NOT NULL DEFAULT 'USD',
  `total_amount` decimal(15,2) DEFAULT NULL,
  `grand_total` decimal(15,2) DEFAULT NULL,
  `status` enum('draft','sent','accepted','rejected') DEFAULT 'draft',
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`quotation_id`),
  UNIQUE KEY `quotation_no` (`quotation_no`),
  KEY `customer_id` (`customer_id`),
  CONSTRAINT `quotations_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quotations`
--

LOCK TABLES `quotations` WRITE;
/*!40000 ALTER TABLE `quotations` DISABLE KEYS */;
/*!40000 ALTER TABLE `quotations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quotation_lines`
--

DROP TABLE IF EXISTS `quotation_lines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `quotation_lines` (
  `line_id` int NOT NULL AUTO_INCREMENT,
  `quotation_id` int NOT NULL,
  `line_number` int NOT NULL,
  `style_no` varchar(50) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `quantity` decimal(12,2) NOT NULL,
  `unit_price` decimal(12,4) NOT NULL DEFAULT '0.0000',
  `discount_percent` decimal(5,2) NOT NULL DEFAULT '0.00',
  `discount_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `delivery_date` date DEFAULT NULL,
  `remarks` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`line_id`),
  KEY `idx_ql_quotation` (`quotation_id`),
  CONSTRAINT `fk_quotation_lines_quotation` FOREIGN KEY (`quotation_id`) REFERENCES `quotations` (`quotation_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `racks`
--

DROP TABLE IF EXISTS `racks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `racks` (
  `rack_id` int NOT NULL AUTO_INCREMENT,
  `rack_code` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `rack_name` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `warehouse_id` int DEFAULT NULL,
  `zone` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `aisle` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `level` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bin` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `capacity_weight` decimal(10,2) DEFAULT NULL,
  `capacity_volume` decimal(10,2) DEFAULT NULL,
  `status` enum('active','inactive','maintenance') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`rack_id`),
  UNIQUE KEY `unique_rack` (`warehouse_id`,`rack_code`),
  KEY `idx_warehouse_id` (`warehouse_id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `racks`
--

LOCK TABLES `racks` WRITE;
/*!40000 ALTER TABLE `racks` DISABLE KEYS */;
INSERT INTO `racks` VALUES (5,'A-01','Fabric Store 1',1,NULL,NULL,NULL,NULL,NULL,NULL,'active','2026-06-25 06:45:56','2026-06-25 06:45:56');
/*!40000 ALTER TABLE `racks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `requisition_status`
--

DROP TABLE IF EXISTS `requisition_status`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `requisition_status` (
  `status_id` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `color_code` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`status_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `requisition_status`
--

LOCK TABLES `requisition_status` WRITE;
/*!40000 ALTER TABLE `requisition_status` DISABLE KEYS */;
INSERT INTO `requisition_status` VALUES ('approved','Approved','green'),('cancelled','Cancelled','gray'),('completed','Completed','blue'),('pending','Pending','orange'),('rejected','Rejected','red');
/*!40000 ALTER TABLE `requisition_status` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `role_permissions`
--

DROP TABLE IF EXISTS `role_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `role_permissions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `role_id` int NOT NULL,
  `module` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `page_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `can_view` tinyint(1) DEFAULT '0',
  `can_create` tinyint(1) DEFAULT '0',
  `can_edit` tinyint(1) DEFAULT '0',
  `can_delete` tinyint(1) DEFAULT '0',
  `can_approve` tinyint(1) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `role_id` (`role_id`),
  CONSTRAINT `role_permissions_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`role_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=1140 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `role_permissions`
--

LOCK TABLES `role_permissions` WRITE;
/*!40000 ALTER TABLE `role_permissions` DISABLE KEYS */;
INSERT INTO `role_permissions` VALUES (715,3,'Admin','user_permissions',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(716,3,'Admin','user_management',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(717,3,'Admin','role_permissions',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(718,3,'Admin','system_settings',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(719,3,'Admin','register',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(720,3,'Admin','admin/departments',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(721,3,'Admin','admin/roles',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(722,3,'Admin','admin/setup',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(723,3,'Admin','admin/setup/system-info',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(724,3,'Admin','admin/setup/configuration',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(725,3,'Admin','admin/setup/backup',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(726,3,'Admin','admin/setup/wizard',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(727,3,'Transport','vehicle_management',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(728,3,'Transport','vehicle_management/maintenance',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(729,3,'Transport','vehicle_routes',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(730,3,'Transport','vehicles',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(731,3,'Transport','employee_seat_allotment',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(732,3,'Transport','routes',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(733,3,'Transport','vehicle_requisition',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(734,3,'Production','production_planning',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(735,3,'Production','line_loading',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(736,3,'Production','capacity_planning',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(737,3,'Cutting','cutting_plans',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(738,3,'Cutting','bundle_generation',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(739,3,'Cutting','markers',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(740,3,'Sewing','sewing_lines',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(741,3,'Sewing','line_performance',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(742,3,'Sewing','qc_tracking',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(743,3,'Sewing','incentives',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(744,3,'Washing','wash_batch_management',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(745,3,'Washing','chemical_controls',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(746,3,'Packing','carton_management',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(747,3,'Packing','export_documents',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(748,3,'Packing','packing_plans',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(749,3,'Finance','accounts_payable',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(750,3,'Finance','accounts_receivable',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(751,3,'Finance','general_ledger',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(752,3,'HR','employee_master',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(753,3,'HR','attendance',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(754,3,'HR','payroll',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(755,3,'HR','leave_management',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(756,3,'merchandising','styles',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(757,3,'merchandising','bom',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(758,3,'merchandising','sampling',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(759,3,'merchandising','production_orders',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(760,3,'merchandising','bulk-costing',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(761,3,'merchandising','purchase_requests',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(762,3,'merchandising','transfer',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(763,3,'merchandising','buyers',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(764,3,'Procurement','purchase_orders',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(765,3,'Procurement','grn',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(766,3,'Procurement','grn_management',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(767,3,'Procurement','vendor_management',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(768,3,'Procurement','carton_booking',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(769,3,'Store Inventory','store_stock',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(770,3,'Store Inventory','stock_transfers',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(771,3,'Store Inventory','store_requisitions',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(772,3,'Visitor','visitor_log',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(773,3,'Visitor','add_visitor',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(774,3,'finance','view_finance',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(775,3,'finance','manage_accounts',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(776,3,'finance','view_accounts',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(777,3,'finance','create_voucher',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(778,3,'finance','view_vouchers',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(779,3,'finance','approve_voucher',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(780,3,'finance','view_reports',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(781,3,'master_library','View Countries',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(782,3,'master_library','Create Countries',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(783,3,'master_library','Edit Countries',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(784,3,'master_library','Delete Countries',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(785,3,'master_library','View Cities',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(786,3,'master_library','Create Cities',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(787,3,'master_library','Edit Cities',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(788,3,'master_library','Delete Cities',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(789,3,'master_library','View Banks',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(790,3,'master_library','Create Banks',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(791,3,'master_library','Edit Banks',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(792,3,'master_library','Delete Banks',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(793,3,'master_library','View Currencies',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(794,3,'master_library','Create Currencies',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(795,3,'master_library','Edit Currencies',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(796,3,'master_library','Delete Currencies',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(797,3,'master_library','View Factories',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(798,3,'master_library','Create Factories',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(799,3,'master_library','Edit Factories',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(800,3,'master_library','Delete Factories',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(801,3,'master_library','View Stores',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(802,3,'master_library','Create Stores',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(803,3,'master_library','Edit Stores',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(804,3,'master_library','Delete Stores',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(805,3,'master_library','View Racks',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(806,3,'master_library','Create Racks',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(807,3,'master_library','Edit Racks',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(808,3,'master_library','Delete Racks',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(809,3,'master_library','View Item Categories',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(810,3,'master_library','Create Item Categories',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(811,3,'master_library','Edit Item Categories',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(812,3,'master_library','Delete Item Categories',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(813,3,'master_library','View Production Floors',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(814,3,'master_library','Create Production Floors',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(815,3,'master_library','Edit Production Floors',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(816,3,'master_library','Delete Production Floors',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(817,3,'master_library','View Production Lines',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(818,3,'master_library','Create Production Lines',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(819,3,'master_library','Edit Production Lines',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(820,3,'master_library','Delete Production Lines',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(821,3,'master_library','View Master Library Dashboard',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(822,3,'master_library','Buyer Brands',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(823,3,'master_library','Product Categories',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(824,3,'master_library','Product Departments',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(825,3,'commercial','View Sales Contracts',1,1,1,1,0,'2026-03-17 05:37:57','2026-03-17 05:37:57'),(938,1,'Admin','user_permissions',1,1,1,1,0,'2026-04-23 19:42:38','2026-04-23 19:42:38'),(939,1,'Admin','user_management',1,1,1,1,0,'2026-04-23 19:42:38','2026-04-23 19:42:38'),(940,1,'Admin','role_permissions',1,1,1,1,0,'2026-04-23 19:42:38','2026-04-23 19:42:38'),(941,1,'Admin','system_settings',1,1,1,1,0,'2026-04-23 19:42:38','2026-04-23 19:42:38'),(942,1,'Admin','register',1,1,1,1,0,'2026-04-23 19:42:38','2026-04-23 19:42:38'),(943,1,'Admin','admin/departments',1,1,1,1,0,'2026-04-23 19:42:38','2026-04-23 19:42:38'),(944,1,'Admin','admin/roles',1,1,1,1,0,'2026-04-23 19:42:38','2026-04-23 19:42:38'),(945,1,'Admin','admin/setup',1,1,1,1,0,'2026-04-23 19:42:38','2026-04-23 19:42:38'),(946,1,'Admin','admin/setup/system-info',1,1,1,1,0,'2026-04-23 19:42:38','2026-04-23 19:42:38'),(947,1,'Admin','admin/setup/configuration',1,1,1,1,0,'2026-04-23 19:42:38','2026-04-23 19:42:38'),(948,1,'Admin','admin/setup/backup',1,1,1,1,0,'2026-04-23 19:42:38','2026-04-23 19:42:38'),(949,1,'Admin','admin/setup/wizard',1,1,1,1,0,'2026-04-23 19:42:38','2026-04-23 19:42:38'),(950,1,'Transport','vehicle_management',1,1,1,1,0,'2026-04-23 19:42:38','2026-04-23 19:42:38'),(951,1,'Transport','vehicle_management/maintenance',1,1,1,1,0,'2026-04-23 19:42:38','2026-04-23 19:42:38'),(952,1,'Transport','vehicle_routes',1,1,1,1,0,'2026-04-23 19:42:38','2026-04-23 19:42:38'),(953,1,'Transport','vehicles',1,1,1,1,0,'2026-04-23 19:42:38','2026-04-23 19:42:38'),(954,1,'Transport','employee_seat_allotment',1,1,1,1,0,'2026-04-23 19:42:38','2026-04-23 19:42:38'),(955,1,'Transport','routes',1,1,1,1,0,'2026-04-23 19:42:38','2026-04-23 19:42:38'),(956,1,'Transport','vehicle_requisition',1,1,1,1,0,'2026-04-23 19:42:38','2026-04-23 19:42:38'),(957,1,'Production','production_planning',1,1,1,1,0,'2026-04-23 19:42:38','2026-04-23 19:42:38'),(958,1,'Production','line_loading',1,1,1,1,0,'2026-04-23 19:42:38','2026-04-23 19:42:38'),(959,1,'Production','capacity_planning',1,1,1,1,0,'2026-04-23 19:42:38','2026-04-23 19:42:38'),(960,1,'Cutting','cutting_plans',1,1,1,1,0,'2026-04-23 19:42:38','2026-04-23 19:42:38'),(961,1,'Cutting','bundle_generation',1,1,1,1,0,'2026-04-23 19:42:38','2026-04-23 19:42:38'),(962,1,'Cutting','markers',1,1,1,1,0,'2026-04-23 19:42:38','2026-04-23 19:42:38'),(963,1,'Sewing','sewing_lines',1,1,1,1,0,'2026-04-23 19:42:38','2026-04-23 19:42:38'),(964,1,'Sewing','line_performance',1,1,1,1,0,'2026-04-23 19:42:38','2026-04-23 19:42:38'),(965,1,'Sewing','qc_tracking',1,1,1,1,0,'2026-04-23 19:42:38','2026-04-23 19:42:38'),(966,1,'Sewing','incentives',1,1,1,1,0,'2026-04-23 19:42:38','2026-04-23 19:42:38'),(967,1,'Washing','wash_batch_management',1,1,1,1,0,'2026-04-23 19:42:38','2026-04-23 19:42:38'),(968,1,'Washing','chemical_controls',1,1,1,1,0,'2026-04-23 19:42:38','2026-04-23 19:42:38'),(969,1,'Packing','carton_management',1,1,1,1,0,'2026-04-23 19:42:38','2026-04-23 19:42:38'),(970,1,'Packing','export_documents',1,1,1,1,0,'2026-04-23 19:42:38','2026-04-23 19:42:38'),(971,1,'Packing','packing_plans',1,1,1,1,0,'2026-04-23 19:42:38','2026-04-23 19:42:38'),(972,1,'Finance','accounts_payable',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(973,1,'Finance','accounts_receivable',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(974,1,'Finance','general_ledger',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(975,1,'HR','employee_master',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(976,1,'HR','attendance',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(977,1,'HR','payroll',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(978,1,'HR','leave_management',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(979,1,'merchandising','styles',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(980,1,'merchandising','bom',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(981,1,'merchandising','sampling',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(982,1,'merchandising','production_orders',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(983,1,'merchandising','bulk-costing',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(984,1,'merchandising','purchase_requests',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(985,1,'merchandising','transfer',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(986,1,'merchandising','buyers',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(987,1,'Procurement','purchase_orders',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(988,1,'Procurement','grn',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(989,1,'Procurement','grn_management',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(990,1,'Procurement','vendor_management',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(991,1,'Procurement','carton_booking',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(992,1,'Store Inventory','store_stock',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(993,1,'Store Inventory','stock_transfers',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(994,1,'Store Inventory','store_requisitions',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(995,1,'Store Inventory','Gate Passes',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(996,1,'Visitor','visitor_log',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(997,1,'Visitor','add_visitor',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(998,1,'finance','view_finance',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(999,1,'finance','manage_accounts',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1000,1,'finance','view_accounts',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1001,1,'finance','create_voucher',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1002,1,'finance','view_vouchers',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1003,1,'finance','approve_voucher',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1004,1,'finance','view_reports',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1005,1,'master_library','View Countries',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1006,1,'master_library','Create Countries',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1007,1,'master_library','Edit Countries',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1008,1,'master_library','Delete Countries',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1009,1,'master_library','View Cities',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1010,1,'master_library','Create Cities',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1011,1,'master_library','Edit Cities',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1012,1,'master_library','Delete Cities',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1013,1,'master_library','View Banks',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1014,1,'master_library','Create Banks',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1015,1,'master_library','Edit Banks',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1016,1,'master_library','Delete Banks',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1017,1,'master_library','View Currencies',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1018,1,'master_library','Create Currencies',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1019,1,'master_library','Edit Currencies',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1020,1,'master_library','Delete Currencies',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1021,1,'master_library','View Factories',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1022,1,'master_library','Create Factories',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1023,1,'master_library','Edit Factories',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1024,1,'master_library','Delete Factories',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1025,1,'master_library','View Stores',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1026,1,'master_library','Create Stores',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1027,1,'master_library','Edit Stores',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1028,1,'master_library','Delete Stores',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1029,1,'master_library','View Racks',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1030,1,'master_library','Create Racks',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1031,1,'master_library','Edit Racks',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1032,1,'master_library','Delete Racks',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1033,1,'master_library','View Item Categories',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1034,1,'master_library','Create Item Categories',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1035,1,'master_library','Edit Item Categories',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1036,1,'master_library','Delete Item Categories',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1037,1,'master_library','View Production Floors',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1038,1,'master_library','Create Production Floors',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1039,1,'master_library','Edit Production Floors',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1040,1,'master_library','Delete Production Floors',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1041,1,'master_library','View Production Lines',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1042,1,'master_library','Create Production Lines',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1043,1,'master_library','Edit Production Lines',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1044,1,'master_library','Delete Production Lines',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1045,1,'master_library','View Master Library Dashboard',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1046,1,'master_library','Buyer Brands',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1047,1,'master_library','Product Categories',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1048,1,'master_library','Product Departments',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1049,1,'master_library','View Trims Costing Template',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1050,1,'master_library','Create Trims Costing Template',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1051,1,'master_library','Edit Trims Costing Template',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1052,1,'master_library','Delete Trims Costing Template',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1053,1,'master_library','Copy Trims Costing Template',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1054,1,'commercial','View Sales Contracts',1,1,1,1,0,'2026-04-23 19:42:39','2026-04-23 19:42:39'),(1055,3,'master_library','view_employee_departments',1,1,1,1,1,'2026-06-23 18:05:35','2026-06-23 18:05:35'),(1056,2,'master_library','view_employee_departments',1,1,1,1,1,'2026-06-23 18:05:35','2026-06-23 18:05:35'),(1057,1,'master_library','view_employee_departments',1,1,1,1,1,'2026-06-23 18:05:35','2026-06-23 18:05:35'),(1058,3,'master_library','create_employee_departments',1,1,1,1,1,'2026-06-23 18:05:35','2026-06-23 18:05:35'),(1059,2,'master_library','create_employee_departments',1,1,1,1,1,'2026-06-23 18:05:35','2026-06-23 18:05:35'),(1060,1,'master_library','create_employee_departments',1,1,1,1,1,'2026-06-23 18:05:35','2026-06-23 18:05:35'),(1061,3,'master_library','edit_employee_departments',1,1,1,1,1,'2026-06-23 18:05:35','2026-06-23 18:05:35'),(1062,2,'master_library','edit_employee_departments',1,1,1,1,1,'2026-06-23 18:05:35','2026-06-23 18:05:35'),(1063,1,'master_library','edit_employee_departments',1,1,1,1,1,'2026-06-23 18:05:35','2026-06-23 18:05:35'),(1064,3,'master_library','delete_employee_departments',1,1,1,1,1,'2026-06-23 18:05:35','2026-06-23 18:05:35'),(1065,2,'master_library','delete_employee_departments',1,1,1,1,1,'2026-06-23 18:05:35','2026-06-23 18:05:35'),(1066,1,'master_library','delete_employee_departments',1,1,1,1,1,'2026-06-23 18:05:35','2026-06-23 18:05:35'),(1067,3,'master_library','view_employee_sections',1,1,1,1,1,'2026-06-23 18:05:35','2026-06-23 18:05:35'),(1068,2,'master_library','view_employee_sections',1,1,1,1,1,'2026-06-23 18:05:35','2026-06-23 18:05:35'),(1069,1,'master_library','view_employee_sections',1,1,1,1,1,'2026-06-23 18:05:35','2026-06-23 18:05:35'),(1070,3,'master_library','create_employee_sections',1,1,1,1,1,'2026-06-23 18:05:35','2026-06-23 18:05:35'),(1071,2,'master_library','create_employee_sections',1,1,1,1,1,'2026-06-23 18:05:35','2026-06-23 18:05:35'),(1072,1,'master_library','create_employee_sections',1,1,1,1,1,'2026-06-23 18:05:35','2026-06-23 18:05:35'),(1073,3,'master_library','edit_employee_sections',1,1,1,1,1,'2026-06-23 18:05:35','2026-06-23 18:05:35'),(1074,2,'master_library','edit_employee_sections',1,1,1,1,1,'2026-06-23 18:05:35','2026-06-23 18:05:35'),(1075,1,'master_library','edit_employee_sections',1,1,1,1,1,'2026-06-23 18:05:35','2026-06-23 18:05:35'),(1076,3,'master_library','delete_employee_sections',1,1,1,1,1,'2026-06-23 18:05:35','2026-06-23 18:05:35'),(1077,2,'master_library','delete_employee_sections',1,1,1,1,1,'2026-06-23 18:05:35','2026-06-23 18:05:35'),(1078,1,'master_library','delete_employee_sections',1,1,1,1,1,'2026-06-23 18:05:35','2026-06-23 18:05:35'),(1079,3,'master_library','view_employee_designations',1,1,1,1,1,'2026-06-23 18:27:56','2026-06-23 18:27:56'),(1080,2,'master_library','view_employee_designations',1,1,1,1,1,'2026-06-23 18:27:56','2026-06-23 18:27:56'),(1081,1,'master_library','view_employee_designations',1,1,1,1,1,'2026-06-23 18:27:56','2026-06-23 18:27:56'),(1082,3,'master_library','create_employee_designations',1,1,1,1,1,'2026-06-23 18:27:56','2026-06-23 18:27:56'),(1083,2,'master_library','create_employee_designations',1,1,1,1,1,'2026-06-23 18:27:56','2026-06-23 18:27:56'),(1084,1,'master_library','create_employee_designations',1,1,1,1,1,'2026-06-23 18:27:56','2026-06-23 18:27:56'),(1085,3,'master_library','edit_employee_designations',1,1,1,1,1,'2026-06-23 18:27:56','2026-06-23 18:27:56'),(1086,2,'master_library','edit_employee_designations',1,1,1,1,1,'2026-06-23 18:27:56','2026-06-23 18:27:56'),(1087,1,'master_library','edit_employee_designations',1,1,1,1,1,'2026-06-23 18:27:56','2026-06-23 18:27:56'),(1088,3,'master_library','delete_employee_designations',1,1,1,1,1,'2026-06-23 18:27:56','2026-06-23 18:27:56'),(1089,2,'master_library','delete_employee_designations',1,1,1,1,1,'2026-06-23 18:27:56','2026-06-23 18:27:56'),(1090,1,'master_library','delete_employee_designations',1,1,1,1,1,'2026-06-23 18:27:56','2026-06-23 18:27:56'),(1091,3,'master_library','create_garment_sample_types',1,1,1,0,0,'2026-06-24 06:46:13','2026-06-24 06:46:13'),(1092,3,'master_library','edit_garment_sample_types',1,1,1,0,0,'2026-06-24 06:46:13','2026-06-24 06:46:13'),(1093,3,'master_library','view_garment_sample_types',1,1,1,0,0,'2026-06-24 06:46:13','2026-06-24 06:46:13'),(1094,3,'master_library','create_garments_items',1,1,1,0,0,'2026-06-24 11:39:37','2026-06-24 11:39:37'),(1095,3,'master_library','create_product_natures',1,1,1,0,0,'2026-06-24 11:39:37','2026-06-24 11:39:37'),(1096,3,'master_library','create_product_types',1,1,1,0,0,'2026-06-24 11:39:37','2026-06-24 11:39:37'),(1097,3,'master_library','edit_garments_items',1,1,1,0,0,'2026-06-24 11:39:37','2026-06-24 11:39:37'),(1098,3,'master_library','edit_product_natures',1,1,1,0,0,'2026-06-24 11:39:37','2026-06-24 11:39:37'),(1099,3,'master_library','edit_product_types',1,1,1,0,0,'2026-06-24 11:39:37','2026-06-24 11:39:37'),(1100,3,'master_library','view_garments_items',1,1,1,0,0,'2026-06-24 11:39:37','2026-06-24 11:39:37'),(1101,3,'master_library','view_product_natures',1,1,1,0,0,'2026-06-24 11:39:37','2026-06-24 11:39:37'),(1102,3,'master_library','view_product_types',1,1,1,0,0,'2026-06-24 11:39:37','2026-06-24 11:39:37'),(1103,3,'master_library','create_uoms',1,1,1,0,0,'2026-07-14 14:17:55','2026-07-14 14:17:55'),(1104,3,'master_library','edit_uoms',1,1,1,0,0,'2026-07-14 14:17:55','2026-07-14 14:17:55'),(1105,3,'master_library','view_uoms',1,1,1,0,0,'2026-07-14 14:17:55','2026-07-14 14:17:55'),(1106,3,'master_library','create_districts',1,1,1,0,0,'2026-08-01 04:36:35','2026-08-01 04:36:35'),(1107,3,'master_library','create_sub_districts',1,1,1,0,0,'2026-08-01 04:36:35','2026-08-01 04:36:35'),(1108,3,'master_library','edit_districts',1,1,1,0,0,'2026-08-01 04:36:35','2026-08-01 04:36:35'),(1109,3,'master_library','edit_sub_districts',1,1,1,0,0,'2026-08-01 04:36:35','2026-08-01 04:36:35'),(1110,3,'master_library','view_districts',1,1,1,0,0,'2026-08-01 04:36:35','2026-08-01 04:36:35'),(1111,3,'master_library','view_sub_districts',1,1,1,0,0,'2026-08-01 04:36:35','2026-08-01 04:36:35'),(1113,1,'hr','view_attendance_transfer',1,1,1,1,1,'2026-08-01 11:17:20','2026-08-01 11:17:20'),(1114,2,'hr','view_attendance_transfer',1,1,1,1,1,'2026-08-01 11:17:20','2026-08-01 11:17:20'),(1115,3,'hr','view_attendance_transfer',1,1,1,1,1,'2026-08-01 11:17:20','2026-08-01 11:17:20'),(1116,1,'hr','view_define_holiday',1,1,1,1,1,'2026-08-01 11:17:20','2026-08-01 11:17:20'),(1117,2,'hr','view_define_holiday',1,1,1,1,1,'2026-08-01 11:17:20','2026-08-01 11:17:20'),(1118,3,'hr','view_define_holiday',1,1,1,1,1,'2026-08-01 11:17:20','2026-08-01 11:17:20'),(1119,1,'hr','view_define_weekend',1,1,1,1,1,'2026-08-01 11:17:20','2026-08-01 11:17:20'),(1120,2,'hr','view_define_weekend',1,1,1,1,1,'2026-08-01 11:17:20','2026-08-01 11:17:20'),(1121,3,'hr','view_define_weekend',1,1,1,1,1,'2026-08-01 11:17:20','2026-08-01 11:17:20'),(1122,1,'hr','view_holiday_remove',1,1,1,1,1,'2026-08-01 11:17:20','2026-08-01 11:17:20'),(1123,2,'hr','view_holiday_remove',1,1,1,1,1,'2026-08-01 11:17:20','2026-08-01 11:17:20'),(1124,3,'hr','view_holiday_remove',1,1,1,1,1,'2026-08-01 11:17:20','2026-08-01 11:17:20'),(1125,1,'hr','view_manual_attendance',1,1,1,1,1,'2026-08-01 11:17:20','2026-08-01 11:17:20'),(1126,2,'hr','view_manual_attendance',1,1,1,1,1,'2026-08-01 11:17:20','2026-08-01 11:17:20'),(1127,3,'hr','view_manual_attendance',1,1,1,1,1,'2026-08-01 11:17:20','2026-08-01 11:17:20'),(1128,1,'hr','view_movement_bulk',1,1,1,1,1,'2026-08-01 11:17:20','2026-08-01 11:17:20'),(1129,2,'hr','view_movement_bulk',1,1,1,1,1,'2026-08-01 11:17:20','2026-08-01 11:17:20'),(1130,3,'hr','view_movement_bulk',1,1,1,1,1,'2026-08-01 11:17:20','2026-08-01 11:17:20'),(1131,1,'hr','view_movement_register',1,1,1,1,1,'2026-08-01 11:17:20','2026-08-01 11:17:20'),(1132,2,'hr','view_movement_register',1,1,1,1,1,'2026-08-01 11:17:20','2026-08-01 11:17:20'),(1133,3,'hr','view_movement_register',1,1,1,1,1,'2026-08-01 11:17:20','2026-08-01 11:17:20'),(1134,1,'hr','view_ot_requisition',1,1,1,1,1,'2026-08-01 11:17:20','2026-08-01 11:17:20'),(1135,2,'hr','view_ot_requisition',1,1,1,1,1,'2026-08-01 11:17:20','2026-08-01 11:17:20'),(1136,3,'hr','view_ot_requisition',1,1,1,1,1,'2026-08-01 11:17:20','2026-08-01 11:17:20'),(1137,1,'hr','view_roster_reprocess',1,1,1,1,1,'2026-08-01 11:17:20','2026-08-01 11:17:20'),(1138,2,'hr','view_roster_reprocess',1,1,1,1,1,'2026-08-01 11:17:20','2026-08-01 11:17:20'),(1139,3,'hr','view_roster_reprocess',1,1,1,1,1,'2026-08-01 11:17:20','2026-08-01 11:17:20');
/*!40000 ALTER TABLE `role_permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `roles` (
  `role_id` int NOT NULL AUTO_INCREMENT,
  `role_name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `permissions` json DEFAULT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`role_id`),
  UNIQUE KEY `role_name` (`role_name`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `roles`
--

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,'System Administrator','Updated',NULL,'active','2026-01-04 07:02:33'),(2,'Supper Admin','Supper Admin',NULL,'active','2026-01-19 12:32:18'),(3,'Manager','System Manager',NULL,'active','2026-01-19 12:51:41');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `routes`
--

DROP TABLE IF EXISTS `routes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `routes` (
  `route_id` int NOT NULL AUTO_INCREMENT,
  `route_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `start_location` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `end_location` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `distance` decimal(10,2) DEFAULT '0.00',
  `duration` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `vehicle_id` int DEFAULT NULL,
  `driver_id` int DEFAULT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `created_by` int DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`route_id`),
  KEY `vehicle_id` (`vehicle_id`),
  CONSTRAINT `routes_ibfk_1` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`vehicle_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `routes`
--

LOCK TABLES `routes` WRITE;
/*!40000 ALTER TABLE `routes` DISABLE KEYS */;
/*!40000 ALTER TABLE `routes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `salary_adjustments`
--

DROP TABLE IF EXISTS `salary_adjustments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `salary_adjustments` (
  `adjustment_id` int NOT NULL AUTO_INCREMENT,
  `employee_id` int NOT NULL,
  `year_month` varchar(7) COLLATE utf8mb4_unicode_ci NOT NULL,
  `adjustment_type` enum('addition','deduction') COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('pending','applied') COLLATE utf8mb4_unicode_ci DEFAULT 'applied',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`adjustment_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `salary_adjustments`
--

LOCK TABLES `salary_adjustments` WRITE;
/*!40000 ALTER TABLE `salary_adjustments` DISABLE KEYS */;
INSERT INTO `salary_adjustments` VALUES (1,1,'2026-10','addition',500.00,'Attendance bonus allowance','applied','2026-10-30 10:19:40'),(2,1,'2026-10','addition',500.00,'Bonus','applied','2026-10-30 10:20:01'),(3,1,'2026-10','addition',500.00,'Attendance bonus allowance','applied','2026-10-30 10:30:33'),(4,1,'2026-10','addition',500.00,'Attendance bonus allowance','applied','2026-10-30 10:31:06');
/*!40000 ALTER TABLE `salary_adjustments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Temporary view structure for view `sales_contract_details`
--

DROP TABLE IF EXISTS `sales_contract_details`;
/*!50001 DROP VIEW IF EXISTS `sales_contract_details`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `sales_contract_details` AS SELECT 
 1 AS `so_id`,
 1 AS `contract_no`,
 1 AS `customer_id`,
 1 AS `contract_date`,
 1 AS `contract_delivery_date`,
 1 AS `reference_no`,
 1 AS `attention_to`,
 1 AS `shipping_address`,
 1 AS `billing_address`,
 1 AS `terms_conditions`,
 1 AS `currency`,
 1 AS `status`,
 1 AS `contract_type`,
 1 AS `total_production_orders`,
 1 AS `contract_value`,
 1 AS `customer_name`,
 1 AS `customer_code`,
 1 AS `linked_production_orders`,
 1 AS `total_po_value`,
 1 AS `production_order_numbers`*/;
SET character_set_client = @saved_cs_client;

--
-- Table structure for table `sales_contract_production_orders`
--

DROP TABLE IF EXISTS `sales_contract_production_orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sales_contract_production_orders` (
  `id` int NOT NULL AUTO_INCREMENT,
  `so_id` int NOT NULL,
  `po_id` int NOT NULL,
  `contract_unit_price` decimal(12,2) DEFAULT '0.00',
  `contract_quantity` int DEFAULT '0',
  `discount_percent` decimal(5,2) DEFAULT '0.00',
  `discount_amount` decimal(15,2) DEFAULT '0.00',
  `line_total` decimal(15,2) GENERATED ALWAYS AS (((`contract_quantity` * `contract_unit_price`) - `discount_amount`)) STORED,
  `delivery_date` date DEFAULT NULL,
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_so_po` (`so_id`,`po_id`),
  KEY `idx_so_id` (`so_id`),
  KEY `idx_po_id` (`po_id`),
  CONSTRAINT `sales_contract_production_orders_ibfk_1` FOREIGN KEY (`so_id`) REFERENCES `sales_orders` (`so_id`) ON DELETE CASCADE,
  CONSTRAINT `sales_contract_production_orders_ibfk_2` FOREIGN KEY (`po_id`) REFERENCES `production_orders` (`po_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sales_contract_production_orders`
--

LOCK TABLES `sales_contract_production_orders` WRITE;
/*!40000 ALTER TABLE `sales_contract_production_orders` DISABLE KEYS */;
/*!40000 ALTER TABLE `sales_contract_production_orders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sales_contracts`
--

DROP TABLE IF EXISTS `sales_contracts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sales_contracts` (
  `so_id` int NOT NULL AUTO_INCREMENT,
  `contract_no` varchar(50) NOT NULL,
  `customer_id` int NOT NULL,
  `contract_date` date NOT NULL,
  `valid_until` date DEFAULT NULL,
  `shipping_terms` text,
  `payment_terms` text,
  `currency` varchar(10) DEFAULT 'USD',
  `status` enum('draft','pending','active','completed','cancelled') DEFAULT 'draft',
  `total_amount` decimal(15,2) DEFAULT '0.00',
  `notes` text,
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`so_id`),
  UNIQUE KEY `contract_no` (`contract_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sales_contracts`
--

LOCK TABLES `sales_contracts` WRITE;
/*!40000 ALTER TABLE `sales_contracts` DISABLE KEYS */;
/*!40000 ALTER TABLE `sales_contracts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sales_orders`
--

DROP TABLE IF EXISTS `sales_orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sales_orders` (
  `so_id` int NOT NULL AUTO_INCREMENT,
  `so_no` varchar(50) NOT NULL,
  `customer_id` int DEFAULT NULL,
  `quotation_id` int DEFAULT NULL,
  `order_date` date DEFAULT NULL,
  `delivery_date` date DEFAULT NULL,
  `reference_no` varchar(50) DEFAULT NULL,
  `attention_to` varchar(100) DEFAULT NULL,
  `shipping_address` text,
  `billing_address` text,
  `terms_conditions` text,
  `total_amount` decimal(15,2) DEFAULT NULL,
  `discount_amount` decimal(15,2) DEFAULT '0.00',
  `tax_amount` decimal(15,2) DEFAULT '0.00',
  `grand_total` decimal(15,2) DEFAULT '0.00',
  `total_production_orders` int DEFAULT '0',
  `currency` varchar(10) DEFAULT 'USD',
  `status` enum('pending','confirmed','in_production','completed','cancelled') DEFAULT 'pending',
  `confirmed_at` datetime DEFAULT NULL,
  `confirmed_by` int DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `cancelled_by` int DEFAULT NULL,
  `cancel_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contract_type` enum('single','multiple') DEFAULT 'single',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL,
  PRIMARY KEY (`so_id`),
  UNIQUE KEY `so_no` (`so_no`),
  KEY `customer_id` (`customer_id`),
  KEY `quotation_id` (`quotation_id`),
  CONSTRAINT `sales_orders_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`),
  CONSTRAINT `sales_orders_ibfk_2` FOREIGN KEY (`quotation_id`) REFERENCES `quotations` (`quotation_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sales_orders`
--

LOCK TABLES `sales_orders` WRITE;
/*!40000 ALTER TABLE `sales_orders` DISABLE KEYS */;
/*!40000 ALTER TABLE `sales_orders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sample_production_tracking`
--

DROP TABLE IF EXISTS `sample_production_tracking`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sample_production_tracking` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tracking_date` date NOT NULL,
  `buyer_id` int DEFAULT NULL,
  `style_id` int DEFAULT NULL,
  `sample_id` int DEFAULT NULL,
  `pattern_master_id` int DEFAULT NULL,
  `sample_man_id` int DEFAULT NULL,
  `pattern_master_target` int DEFAULT '0',
  `pattern_master_achievement` int DEFAULT '0',
  `sample_man_target` int DEFAULT '0',
  `sample_man_achievement` int DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `target_qty` int DEFAULT '0',
  `actual_qty` int DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `buyer_id` (`buyer_id`),
  KEY `style_id` (`style_id`),
  KEY `fk_pat_mast` (`pattern_master_id`),
  KEY `fk_sam_man` (`sample_man_id`),
  KEY `sample_id` (`sample_id`),
  CONSTRAINT `fk_pat_mast` FOREIGN KEY (`pattern_master_id`) REFERENCES `employees` (`employee_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_sam_man` FOREIGN KEY (`sample_man_id`) REFERENCES `employees` (`employee_id`) ON DELETE SET NULL,
  CONSTRAINT `sample_production_tracking_ibfk_1` FOREIGN KEY (`buyer_id`) REFERENCES `buyers` (`buyer_id`) ON DELETE SET NULL,
  CONSTRAINT `sample_production_tracking_ibfk_2` FOREIGN KEY (`style_id`) REFERENCES `styles` (`style_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sample_production_tracking`
--

LOCK TABLES `sample_production_tracking` WRITE;
/*!40000 ALTER TABLE `sample_production_tracking` DISABLE KEYS */;
INSERT INTO `sample_production_tracking` VALUES (1,'2026-04-13',7,11,NULL,1,1,3,1,3,1,'2026-04-13 06:42:38','2026-04-13 07:03:53',0,0),(2,'2026-04-13',7,11,NULL,1,2,2,1,2,1,'2026-04-13 06:43:04','2026-04-13 06:43:04',0,0),(3,'2026-04-13',7,11,1,1,2,2,1,2,1,'2026-04-13 06:43:13','2026-04-13 06:43:13',0,0),(4,'2026-04-13',1,11,1,1,2,2,1,2,1,'2026-04-13 06:46:47','2026-04-13 06:46:47',0,0),(5,'2026-04-13',1,11,1,1,2,1,1,1,1,'2026-04-13 06:50:29','2026-04-13 06:50:29',0,0),(6,'2026-04-15',1,11,1,NULL,NULL,0,0,0,0,'2026-04-15 02:12:08','2026-04-15 02:13:15',3,2);
/*!40000 ALTER TABLE `sample_production_tracking` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sampling`
--

DROP TABLE IF EXISTS `sampling`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sampling` (
  `sample_id` int NOT NULL AUTO_INCREMENT,
  `requisition_no` varchar(50) DEFAULT NULL,
  `style_id` int DEFAULT NULL,
  `sample_type` varchar(50) DEFAULT NULL,
  `sample_size` varchar(20) DEFAULT NULL,
  `quantity` int DEFAULT NULL,
  `size_breakdown` text,
  `request_date` date DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `shell_fabric_available` tinyint(1) NOT NULL DEFAULT '0',
  `pocketing_available` tinyint(1) NOT NULL DEFAULT '0',
  `lining_interlining_available` tinyint(1) NOT NULL DEFAULT '0',
  `sewing_accessories_available` tinyint(1) NOT NULL DEFAULT '0',
  `finishing_accessories_available` tinyint(1) NOT NULL DEFAULT '0',
  `delivery_date` date DEFAULT NULL,
  `status` enum('requested','in_progress','sent','approved','rejected') DEFAULT 'requested',
  `approval_status` varchar(50) DEFAULT NULL,
  `remarks` text,
  `notes` text,
  `feedback` text,
  `created_date` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_date` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`sample_id`),
  UNIQUE KEY `requisition_no` (`requisition_no`),
  KEY `style_id` (`style_id`),
  CONSTRAINT `sampling_ibfk_1` FOREIGN KEY (`style_id`) REFERENCES `styles` (`style_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sampling`
--

LOCK TABLES `sampling` WRITE;
/*!40000 ALTER TABLE `sampling` DISABLE KEYS */;
INSERT INTO `sampling` VALUES (1,'SREQ-20260413-0001',11,'proto','M',5,'{\"M\":5}','2026-04-13','2026-04-20',0,0,0,0,0,NULL,'approved',NULL,NULL,'',NULL,'2026-04-13 06:38:02','2026-04-15 09:54:32','2026-04-13 12:38:02','2026-04-15 09:54:32'),(2,'SREQ-20260415-0001',11,'proto','S, M, L',10,'[{\"size\":\"S\",\"qty\":2},{\"size\":\"M\",\"qty\":3},{\"size\":\"L\",\"qty\":5}]','2026-04-15','2026-04-22',0,0,0,0,0,NULL,'requested',NULL,NULL,'',NULL,'2026-04-15 03:58:57','2026-04-15 03:58:57','2026-04-15 09:58:57','2026-04-15 09:58:57'),(3,'SREQ-20260415-0002',11,'proto','S, M, L',10,'[{\"size\":\"S\",\"qty\":2},{\"size\":\"M\",\"qty\":3},{\"size\":\"L\",\"qty\":5}]','2026-04-15','2026-04-22',1,1,1,1,0,NULL,'requested',NULL,NULL,'',NULL,'2026-04-15 03:59:46','2026-04-16 03:30:26','2026-04-15 09:59:46','2026-04-16 09:30:26');
/*!40000 ALTER TABLE `sampling` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `seat_allotments`
--

DROP TABLE IF EXISTS `seat_allotments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `seat_allotments` (
  `allotment_id` int NOT NULL AUTO_INCREMENT,
  `employee_id` int NOT NULL,
  `vehicle_id` int NOT NULL,
  `route_id` int NOT NULL,
  `seat_number` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `valid_from` date NOT NULL,
  `valid_to` date DEFAULT NULL,
  `status` enum('active','expired','cancelled') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `created_by` int DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`allotment_id`),
  KEY `vehicle_id` (`vehicle_id`),
  KEY `route_id` (`route_id`),
  CONSTRAINT `seat_allotments_ibfk_1` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`vehicle_id`) ON DELETE CASCADE,
  CONSTRAINT `seat_allotments_ibfk_2` FOREIGN KEY (`route_id`) REFERENCES `routes` (`route_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `seat_allotments`
--

LOCK TABLES `seat_allotments` WRITE;
/*!40000 ALTER TABLE `seat_allotments` DISABLE KEYS */;
/*!40000 ALTER TABLE `seat_allotments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sections`
--

DROP TABLE IF EXISTS `sections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sections` (
  `section_id` int NOT NULL AUTO_INCREMENT,
  `department_id` int DEFAULT NULL,
  `section_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  PRIMARY KEY (`section_id`),
  KEY `fk_sections_department_id` (`department_id`),
  CONSTRAINT `fk_sections_department_id` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sections`
--

LOCK TABLES `sections` WRITE;
/*!40000 ALTER TABLE `sections` DISABLE KEYS */;
INSERT INTO `sections` VALUES (1,4,'Section A','active'),(2,4,'Section B','active'),(7,7,'MIS','active'),(8,1,'HR & Welfare','active'),(9,8,'Sewing Section A','active'),(10,9,'Cutting Prep','active'),(11,10,'Washing Unit 1','active'),(12,11,'Poly & Carton Packing','active'),(13,12,'Inline QC','active');
/*!40000 ALTER TABLE `sections` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `settings`
--

DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `settings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `value` text,
  `created_by` int DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_by` int DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`),
  KEY `idx_key` (`setting_key`)
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `settings`
--

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES (1,'environment','development',NULL,'2026-01-27 18:54:19',NULL,NULL),(2,'company_name','RMG ERP Ltd.',NULL,'2026-01-27 18:54:19',1,'2026-02-20 08:14:31'),(3,'system_name','Aptech RMG ERP System',1,'2026-01-28 16:45:38',1,'2026-02-20 08:14:31'),(4,'company_email','admin@example.com',1,'2026-01-28 16:45:38',1,'2026-02-20 08:14:31'),(5,'company_phone','+8801755322063',1,'2026-01-28 16:45:38',1,'2026-02-20 08:14:31'),(6,'default_language','English',1,'2026-01-28 16:45:38',1,'2026-02-20 08:14:31'),(7,'timezone','Asia/Dhaka',1,'2026-01-28 16:45:38',1,'2026-02-20 08:14:31'),(8,'date_format','DD-MM-YYYY',1,'2026-01-28 16:45:38',1,'2026-02-20 08:14:31'),(9,'logo_url','',1,'2026-01-28 16:45:38',1,'2026-10-26 17:11:04'),(10,'favicon_url','',1,'2026-01-28 16:45:38',1,'2026-10-26 17:11:04'),(11,'footer_text','© 2026 AIP RMG ERP. All rights reserved.',1,'2026-01-28 16:45:38',1,'2026-02-20 08:14:31'),(12,'theme_mode','light',1,'2026-01-28 16:45:38',1,'2026-02-20 08:14:31'),(13,'primary_color','#11998e',1,'2026-01-28 16:45:38',1,'2026-02-20 08:14:31'),(14,'session_lifetime','60',1,'2026-01-28 16:45:38',1,'2026-02-20 08:14:31'),(15,'glass_effects','on',1,'2026-01-28 17:10:15',1,'2026-02-20 08:14:31'),(16,'hover_color','#38ef7d',1,'2026-01-28 17:10:15',1,'2026-02-20 08:14:31'),(17,'sidebar_header_bg','var(--white)',1,'2026-01-28 17:10:15',1,'2026-02-20 08:14:31'),(18,'sidebar_text_color','#334155',1,'2026-01-28 17:10:15',1,'2026-02-20 08:14:31'),(19,'glass_blur','20',1,'2026-01-28 17:10:15',1,'2026-02-20 08:14:31'),(20,'glass_opacity','80',1,'2026-01-28 17:10:15',1,'2026-02-20 08:14:31'),(21,'font_family','Inter',1,'2026-01-28 17:10:15',1,'2026-02-20 08:14:31'),(22,'border_radius','8',1,'2026-01-28 17:10:15',1,'2026-02-20 08:14:31'),(23,'animation_speed','fast',1,'2026-01-28 17:10:15',1,'2026-02-20 08:14:31'),(24,'pagination_limit','10',1,'2026-01-28 17:10:15',1,'2026-02-20 08:14:31'),(25,'active_theme_preset','forest',1,'2026-01-28 17:34:26',1,'2026-02-20 08:14:31');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `shifts`
--

DROP TABLE IF EXISTS `shifts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `shifts` (
  `shift_id` int NOT NULL AUTO_INCREMENT,
  `shift_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  PRIMARY KEY (`shift_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `shifts`
--

LOCK TABLES `shifts` WRITE;
/*!40000 ALTER TABLE `shifts` DISABLE KEYS */;
INSERT INTO `shifts` VALUES (1,'Morning','active'),(2,'Evening','active');
/*!40000 ALTER TABLE `shifts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `shipments`
--

DROP TABLE IF EXISTS `shipments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `shipments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `shipment_no` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `container_no` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `invoice_no` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `qty_cartons` int DEFAULT '0',
  `destination` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ship_date` date DEFAULT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT 'loaded',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_shipments_shipment_no` (`shipment_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `shipments`
--

LOCK TABLES `shipments` WRITE;
/*!40000 ALTER TABLE `shipments` DISABLE KEYS */;
/*!40000 ALTER TABLE `shipments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `size_breakdowns`
--

DROP TABLE IF EXISTS `size_breakdowns`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `size_breakdowns` (
  `breakdown_id` int NOT NULL AUTO_INCREMENT,
  `style_id` int DEFAULT NULL,
  `size_range_id` int DEFAULT NULL,
  `size_name` varchar(20) NOT NULL,
  `breakdown_name` varchar(100) DEFAULT NULL,
  `color` varchar(50) DEFAULT NULL,
  `size_quantities` text,
  `sort_order` int DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`breakdown_id`),
  KEY `size_range_id` (`size_range_id`),
  CONSTRAINT `size_breakdowns_ibfk_1` FOREIGN KEY (`size_range_id`) REFERENCES `size_ranges` (`size_range_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `size_breakdowns`
--

LOCK TABLES `size_breakdowns` WRITE;
/*!40000 ALTER TABLE `size_breakdowns` DISABLE KEYS */;
INSERT INTO `size_breakdowns` VALUES (2,11,1,'Standard',NULL,NULL,NULL,1,'2026-02-08 11:20:05','2026-02-08 11:20:05'),(3,1,10,'Test-Range','Test-Range-Debug-9157','General','{}',0,'2026-02-11 02:00:15','2026-02-11 08:00:15'),(4,11,6,'Standard S','Standard S-XL','General','{}',0,'2026-02-11 02:04:54','2026-02-11 08:04:54'),(5,1,11,'Debug Rang','Debug Range 1771058006','General','{}',0,'2026-02-14 02:33:26','2026-02-14 08:33:26'),(6,11,12,'Debug Rang','Debug Range 1771058079','General','{}',0,'2026-02-14 02:34:39','2026-02-14 08:34:39'),(7,11,13,'Update Tes','Update Test Range','General','{}',0,'2026-02-14 03:06:39','2026-02-14 09:06:39'),(8,1,14,'Debug Rang','Debug Range 1771063842','General','{}',0,'2026-02-14 04:10:42','2026-02-14 10:10:42'),(9,11,15,'Debug Rang','Debug Range 1771063940','General','{}',0,'2026-02-14 04:12:20','2026-02-14 10:12:20'),(10,14,16,'8-18','8-18','General','{}',0,'2026-03-13 03:50:46','2026-03-13 09:50:46'),(11,19,16,'8-18','8-18','General','{}',0,'2026-03-13 03:52:45','2026-03-13 09:52:45'),(12,17,6,'Standard S','Standard S-XL','General','{}',0,'2026-03-13 04:12:44','2026-03-13 10:12:44'),(13,46,17,'30-50','30-50','General','{}',0,'2026-10-27 02:18:03','2026-10-27 08:18:03');
/*!40000 ALTER TABLE `size_breakdowns` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `size_ranges`
--

DROP TABLE IF EXISTS `size_ranges`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `size_ranges` (
  `size_range_id` int NOT NULL AUTO_INCREMENT,
  `range_name` varchar(100) NOT NULL,
  `description` text,
  `sizes` text,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`size_range_id`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `size_ranges`
--

LOCK TABLES `size_ranges` WRITE;
/*!40000 ALTER TABLE `size_ranges` DISABLE KEYS */;
INSERT INTO `size_ranges` VALUES (1,'Standard',NULL,'[\"S\",\"M\",\"L\",\"XL\"]','active','2026-02-08 11:20:05','2026-02-08 11:20:05'),(6,'Standard S-XL','Standard S-XL Range','[\"S\",\"M\",\"L\",\"XL\"]','active','2026-02-08 04:56:24','2026-02-08 04:56:24'),(7,'XS-XXL','','[\"XS\",\"S\",\"M\",\"L\",\"XL\",\"XXL\"]','active','2026-02-11 07:45:46','2026-02-24 04:11:59'),(8,'Test-Range-Debug-7717',NULL,'[\"S\",\"M\",\"L\"]','active','2026-02-11 07:58:16','2026-02-11 07:58:16'),(9,'Test-Range-Debug-1227',NULL,'[\"S\",\"M\",\"L\"]','active','2026-02-11 07:59:03','2026-02-11 07:59:03'),(10,'Test-Range-Debug-9157',NULL,'[\"S\",\"M\",\"L\"]','active','2026-02-11 08:00:15','2026-02-11 08:00:15'),(11,'Debug Range 1771058006',NULL,'[\"S\",\"M\",\"L\"]','active','2026-02-14 08:33:26','2026-02-14 08:33:26'),(12,'Debug Range 1771058079',NULL,'[\"S\",\"M\",\"L\"]','active','2026-02-14 08:34:39','2026-02-14 08:34:39'),(13,'Update Test Range',NULL,'[\"S\",\"M\",\"L\",\"XL\"]','active','2026-02-14 09:06:39','2026-02-14 09:06:39'),(14,'Debug Range 1771063842',NULL,'[\"S\",\"M\",\"L\"]','active','2026-02-14 10:10:42','2026-02-14 10:10:42'),(15,'Debug Range 1771063940',NULL,'[\"S\",\"M\",\"L\"]','active','2026-02-14 10:12:20','2026-02-14 10:12:20'),(16,'8-18',NULL,'[\"8\",\"10\",\"12\",\"14\",\"16\",\"18\"]','active','2026-03-13 09:50:46','2026-03-13 09:50:46'),(17,'30-50',NULL,'[\"30\",\"42\",\"40\",\"42\",\"44\",\"46\",\"48\",\"50\"]','active','2026-10-27 08:18:03','2026-10-27 08:18:03');
/*!40000 ALTER TABLE `size_ranges` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `special_allowance_processes`
--

DROP TABLE IF EXISTS `special_allowance_processes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `special_allowance_processes` (
  `process_id` int NOT NULL AUTO_INCREMENT,
  `process_type` enum('night_allowance','tiffin_bill','holiday_allowance','monthly_bill') COLLATE utf8mb4_unicode_ci NOT NULL,
  `year_month` varchar(7) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_employees` int DEFAULT '0',
  `total_amount` decimal(12,2) DEFAULT '0.00',
  `processed_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`process_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `special_allowance_processes`
--

LOCK TABLES `special_allowance_processes` WRITE;
/*!40000 ALTER TABLE `special_allowance_processes` DISABLE KEYS */;
/*!40000 ALTER TABLE `special_allowance_processes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock`
--

DROP TABLE IF EXISTS `stock`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock` (
  `stock_id` int NOT NULL AUTO_INCREMENT,
  `item_id` int NOT NULL,
  `location_id` int DEFAULT NULL,
  `warehouse_id` int DEFAULT NULL,
  `quantity_on_hand` decimal(12,2) DEFAULT '0.00',
  `reserved_quantity` decimal(12,2) DEFAULT '0.00',
  `quantity_reserved` decimal(12,2) DEFAULT '0.00',
  `available_quantity` decimal(12,2) GENERATED ALWAYS AS ((`quantity_on_hand` - `reserved_quantity`)) STORED,
  `quantity_available` decimal(12,2) GENERATED ALWAYS AS ((`quantity_on_hand` - `quantity_reserved`)) STORED,
  `reorder_level` decimal(12,2) DEFAULT '0.00',
  `max_level` decimal(12,2) DEFAULT '0.00',
  `last_stock_date` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `last_updated` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`stock_id`),
  UNIQUE KEY `unique_item_location` (`item_id`,`location_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock`
--

LOCK TABLES `stock` WRITE;
/*!40000 ALTER TABLE `stock` DISABLE KEYS */;
/*!40000 ALTER TABLE `stock` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_adjustment_lines`
--

DROP TABLE IF EXISTS `stock_adjustment_lines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_adjustment_lines` (
  `line_id` int NOT NULL AUTO_INCREMENT,
  `adjustment_id` int NOT NULL,
  `item_id` int NOT NULL,
  `quantity_before` decimal(12,2) DEFAULT '0.00',
  `quantity_after` decimal(12,2) DEFAULT '0.00',
  `quantity_adjusted` decimal(12,2) GENERATED ALWAYS AS ((`quantity_after` - `quantity_before`)) STORED,
  `unit_cost_before` decimal(12,2) DEFAULT '0.00',
  `unit_cost_after` decimal(12,2) DEFAULT '0.00',
  `adjustment_value` decimal(15,2) DEFAULT '0.00',
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`line_id`),
  KEY `idx_adjustment_id` (`adjustment_id`),
  KEY `idx_item_id` (`item_id`),
  CONSTRAINT `stock_adjustment_lines_ibfk_1` FOREIGN KEY (`adjustment_id`) REFERENCES `stock_adjustments` (`adjustment_id`) ON DELETE CASCADE,
  CONSTRAINT `stock_adjustment_lines_ibfk_2` FOREIGN KEY (`item_id`) REFERENCES `items` (`item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_adjustment_lines`
--

LOCK TABLES `stock_adjustment_lines` WRITE;
/*!40000 ALTER TABLE `stock_adjustment_lines` DISABLE KEYS */;
/*!40000 ALTER TABLE `stock_adjustment_lines` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_count_lines`
--

DROP TABLE IF EXISTS `stock_count_lines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_count_lines` (
  `line_id` int NOT NULL AUTO_INCREMENT,
  `count_id` int NOT NULL,
  `item_id` int NOT NULL,
  `system_qty` decimal(12,2) NOT NULL COMMENT 'stock when the count was scheduled',
  `counted_qty` decimal(12,2) DEFAULT NULL,
  `unit_cost` decimal(12,2) NOT NULL DEFAULT '0.00',
  `adjustment_id` int DEFAULT NULL,
  PRIMARY KEY (`line_id`),
  UNIQUE KEY `uq_count_item` (`count_id`,`item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `stock_counts`
--

DROP TABLE IF EXISTS `stock_counts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_counts` (
  `count_id` int NOT NULL AUTO_INCREMENT,
  `count_no` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `location_id` int NOT NULL,
  `count_date` date NOT NULL,
  `status` enum('scheduled','counted','posted','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'scheduled',
  `notes` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` int DEFAULT NULL,
  `counted_by` int DEFAULT NULL,
  `counted_at` datetime DEFAULT NULL,
  `posted_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`count_id`),
  UNIQUE KEY `uq_count_no` (`count_no`),
  KEY `idx_count_location` (`location_id`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `stock_adjustments`
--

DROP TABLE IF EXISTS `stock_adjustments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_adjustments` (
  `adjustment_id` int NOT NULL AUTO_INCREMENT,
  `adjustment_no` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `location_id` int NOT NULL,
  `adjustment_date` date NOT NULL,
  `adjustment_type` enum('positive','negative','revalue') COLLATE utf8mb4_unicode_ci NOT NULL,
  `reason` enum('damage','expired','lost','found','count_difference','revaluation','other') COLLATE utf8mb4_unicode_ci NOT NULL,
  `reference_no` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('draft','pending','approved','posted','cancelled') COLLATE utf8mb4_unicode_ci DEFAULT 'draft',
  `total_adjustment_value` decimal(15,2) DEFAULT '0.00',
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `created_by` int DEFAULT NULL,
  `approved_by` int DEFAULT NULL,
  `approved_date` datetime DEFAULT NULL,
  `posted_date` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`adjustment_id`),
  UNIQUE KEY `adjustment_no` (`adjustment_no`),
  KEY `created_by` (`created_by`),
  KEY `approved_by` (`approved_by`),
  KEY `idx_adjustment_no` (`adjustment_no`),
  KEY `idx_location_id` (`location_id`),
  KEY `idx_adjustment_date` (`adjustment_date`),
  KEY `idx_status` (`status`),
  CONSTRAINT `stock_adjustments_ibfk_1` FOREIGN KEY (`location_id`) REFERENCES `store_locations` (`location_id`),
  CONSTRAINT `stock_adjustments_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`),
  CONSTRAINT `stock_adjustments_ibfk_3` FOREIGN KEY (`approved_by`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_adjustments`
--

LOCK TABLES `stock_adjustments` WRITE;
/*!40000 ALTER TABLE `stock_adjustments` DISABLE KEYS */;
/*!40000 ALTER TABLE `stock_adjustments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_movements`
--

DROP TABLE IF EXISTS `stock_movements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_movements` (
  `movement_id` int NOT NULL AUTO_INCREMENT,
  `location_id` int NOT NULL,
  `item_id` int NOT NULL,
  `movement_type` enum('in','out','transfer_in','transfer_out','adjustment','return') COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity` decimal(12,2) NOT NULL,
  `reference_type` enum('purchase','sales','transfer','requisition','adjustment','production','other') COLLATE utf8mb4_unicode_ci NOT NULL,
  `reference_id` int DEFAULT NULL,
  `reference_no` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `unit_cost` decimal(12,2) DEFAULT '0.00',
  `total_cost` decimal(15,2) GENERATED ALWAYS AS ((abs(`quantity`) * `unit_cost`)) STORED,
  `balance_before` decimal(12,2) DEFAULT '0.00',
  `balance_after` decimal(12,2) DEFAULT '0.00',
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`movement_id`),
  KEY `created_by` (`created_by`),
  KEY `idx_location_id` (`location_id`),
  KEY `idx_item_id` (`item_id`),
  KEY `idx_movement_type` (`movement_type`),
  KEY `idx_reference_type` (`reference_type`),
  KEY `idx_created_at` (`created_at`),
  CONSTRAINT `stock_movements_ibfk_1` FOREIGN KEY (`location_id`) REFERENCES `store_locations` (`location_id`),
  CONSTRAINT `stock_movements_ibfk_2` FOREIGN KEY (`item_id`) REFERENCES `items` (`item_id`),
  CONSTRAINT `stock_movements_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_movements`
--

LOCK TABLES `stock_movements` WRITE;
/*!40000 ALTER TABLE `stock_movements` DISABLE KEYS */;
/*!40000 ALTER TABLE `stock_movements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_transfer_lines`
--

DROP TABLE IF EXISTS `stock_transfer_lines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_transfer_lines` (
  `line_id` int NOT NULL AUTO_INCREMENT,
  `transfer_id` int NOT NULL,
  `item_id` int NOT NULL,
  `quantity_requested` decimal(12,2) DEFAULT '0.00',
  `quantity_approved` decimal(12,2) DEFAULT '0.00',
  `quantity_transferred` decimal(12,2) DEFAULT '0.00',
  `unit_cost` decimal(12,2) DEFAULT '0.00',
  `total_cost` decimal(15,2) GENERATED ALWAYS AS ((`quantity_transferred` * `unit_cost`)) STORED,
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`line_id`),
  KEY `idx_transfer_id` (`transfer_id`),
  KEY `idx_item_id` (`item_id`),
  CONSTRAINT `stock_transfer_lines_ibfk_1` FOREIGN KEY (`transfer_id`) REFERENCES `stock_transfer_requests` (`transfer_id`) ON DELETE CASCADE,
  CONSTRAINT `stock_transfer_lines_ibfk_2` FOREIGN KEY (`item_id`) REFERENCES `items` (`item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_transfer_lines`
--

LOCK TABLES `stock_transfer_lines` WRITE;
/*!40000 ALTER TABLE `stock_transfer_lines` DISABLE KEYS */;
/*!40000 ALTER TABLE `stock_transfer_lines` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_transfer_requests`
--

DROP TABLE IF EXISTS `stock_transfer_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_transfer_requests` (
  `transfer_id` int NOT NULL AUTO_INCREMENT,
  `transfer_no` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `from_location_id` int NOT NULL,
  `to_location_id` int NOT NULL,
  `request_date` date NOT NULL,
  `required_date` date DEFAULT NULL,
  `reference_no` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('draft','pending','approved','rejected','in_transit','completed','cancelled') COLLATE utf8mb4_unicode_ci DEFAULT 'draft',
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `requested_by` int DEFAULT NULL,
  `approved_by` int DEFAULT NULL,
  `approved_date` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`transfer_id`),
  UNIQUE KEY `transfer_no` (`transfer_no`),
  KEY `requested_by` (`requested_by`),
  KEY `approved_by` (`approved_by`),
  KEY `idx_transfer_no` (`transfer_no`),
  KEY `idx_from_location` (`from_location_id`),
  KEY `idx_to_location` (`to_location_id`),
  KEY `idx_request_date` (`request_date`),
  KEY `idx_status` (`status`),
  CONSTRAINT `stock_transfer_requests_ibfk_1` FOREIGN KEY (`from_location_id`) REFERENCES `store_locations` (`location_id`),
  CONSTRAINT `stock_transfer_requests_ibfk_2` FOREIGN KEY (`to_location_id`) REFERENCES `store_locations` (`location_id`),
  CONSTRAINT `stock_transfer_requests_ibfk_3` FOREIGN KEY (`requested_by`) REFERENCES `users` (`user_id`),
  CONSTRAINT `stock_transfer_requests_ibfk_4` FOREIGN KEY (`approved_by`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_transfer_requests`
--

LOCK TABLES `stock_transfer_requests` WRITE;
/*!40000 ALTER TABLE `stock_transfer_requests` DISABLE KEYS */;
/*!40000 ALTER TABLE `stock_transfer_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `store_locations`
--

DROP TABLE IF EXISTS `store_locations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `store_locations` (
  `location_id` int NOT NULL AUTO_INCREMENT,
  `location_code` varchar(50) NOT NULL,
  `location_name` varchar(100) NOT NULL,
  `factory_id` int DEFAULT NULL,
  `warehouse_id` int DEFAULT NULL,
  `location_type` varchar(50) DEFAULT NULL,
  `description` text,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`location_id`),
  UNIQUE KEY `location_code` (`location_code`),
  KEY `fk_store_locations_factory` (`factory_id`),
  KEY `idx_store_locations_warehouse` (`warehouse_id`),
  CONSTRAINT `fk_store_locations_factory` FOREIGN KEY (`factory_id`) REFERENCES `factories` (`factory_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `store_locations`
--

LOCK TABLES `store_locations` WRITE;
/*!40000 ALTER TABLE `store_locations` DISABLE KEYS */;
INSERT INTO `store_locations` VALUES (1,'MAIN-WH','Main Warehouse',3,1,'Raw Material',NULL,'active','2026-03-13 05:16:09'),(2,'FAB-STR','Fabric Store',1,NULL,'Raw Material',NULL,'active','2026-03-13 05:16:09');
/*!40000 ALTER TABLE `store_locations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `store_racks`
--

DROP TABLE IF EXISTS `store_racks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `store_racks` (
  `rack_id` int NOT NULL AUTO_INCREMENT,
  `rack_code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `rack_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `room_id` int NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('active','inactive') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`rack_id`),
  UNIQUE KEY `unique_rack_room` (`room_id`,`rack_code`),
  KEY `idx_room_id` (`room_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `store_racks`
--

LOCK TABLES `store_racks` WRITE;
/*!40000 ALTER TABLE `store_racks` DISABLE KEYS */;
INSERT INTO `store_racks` VALUES (2,'TEST-RCK-99','Test Rack',2,'Simulated via curl script','active','2026-06-25 10:51:32','2026-06-25 10:59:30');
/*!40000 ALTER TABLE `store_racks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `store_requisition_lines`
--

DROP TABLE IF EXISTS `store_requisition_lines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `store_requisition_lines` (
  `line_id` int NOT NULL AUTO_INCREMENT,
  `requisition_id` int NOT NULL,
  `item_id` int NOT NULL,
  `quantity_requested` int DEFAULT '0',
  `quantity_approved` int DEFAULT '0',
  `quantity_issued` int DEFAULT '0',
  `unit_cost` decimal(12,2) DEFAULT '0.00',
  `total_cost` decimal(15,2) GENERATED ALWAYS AS ((`quantity_issued` * `unit_cost`)) STORED,
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`line_id`),
  KEY `idx_requisition_id` (`requisition_id`),
  KEY `idx_item_id` (`item_id`),
  CONSTRAINT `store_requisition_lines_ibfk_1` FOREIGN KEY (`requisition_id`) REFERENCES `store_requisitions` (`requisition_id`) ON DELETE CASCADE,
  CONSTRAINT `store_requisition_lines_ibfk_2` FOREIGN KEY (`item_id`) REFERENCES `items` (`item_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `store_requisition_lines`
--

LOCK TABLES `store_requisition_lines` WRITE;
/*!40000 ALTER TABLE `store_requisition_lines` DISABLE KEYS */;
INSERT INTO `store_requisition_lines` (`line_id`, `requisition_id`, `item_id`, `quantity_requested`, `quantity_approved`, `quantity_issued`, `unit_cost`, `remarks`, `created_at`) VALUES (1,1,1,5,0,0,0.00,'Test requisition for verification with department','2026-03-12 23:29:13');
/*!40000 ALTER TABLE `store_requisition_lines` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `subcontract_bills`
--

DROP TABLE IF EXISTS `subcontract_bills`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `subcontract_bills` (
  `bill_id` int NOT NULL AUTO_INCREMENT,
  `wo_id` int NOT NULL,
  `bill_no` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'the subcontractor''s invoice number; the payable''s bill number',
  `bill_date` date NOT NULL,
  `due_date` date NOT NULL,
  `good_qty` int NOT NULL DEFAULT '0',
  `amount` decimal(15,2) NOT NULL COMMENT 'work order currency: good pieces x rate',
  `rate` decimal(15,6) NOT NULL DEFAULT '1.000000' COMMENT 'base currency per unit of the work order currency',
  `base_amount` decimal(15,2) NOT NULL,
  `debit_account_id` int DEFAULT NULL,
  `payable_id` int DEFAULT NULL COMMENT 'accounts_payable row',
  `status` enum('open','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cancel_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`bill_id`),
  KEY `idx_scb_wo` (`wo_id`),
  KEY `idx_scb_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `store_requisitions`
--

DROP TABLE IF EXISTS `store_requisitions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `store_requisitions` (
  `requisition_id` int NOT NULL AUTO_INCREMENT,
  `requisition_no` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `location_id` int NOT NULL,
  `department_id` int DEFAULT NULL,
  `requisition_date` date NOT NULL,
  `required_date` date DEFAULT NULL,
  `reference_no` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `purpose` text COLLATE utf8mb4_unicode_ci,
  `status` enum('draft','pending','approved','rejected','partial_issued','completed','cancelled') COLLATE utf8mb4_unicode_ci DEFAULT 'draft',
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `requested_by` int DEFAULT NULL,
  `approved_by` int DEFAULT NULL,
  `approved_date` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`requisition_id`),
  UNIQUE KEY `requisition_no` (`requisition_no`),
  KEY `department_id` (`department_id`),
  KEY `requested_by` (`requested_by`),
  KEY `approved_by` (`approved_by`),
  KEY `idx_requisition_no` (`requisition_no`),
  KEY `idx_location_id` (`location_id`),
  KEY `idx_requisition_date` (`requisition_date`),
  KEY `idx_status` (`status`),
  CONSTRAINT `store_requisitions_ibfk_1` FOREIGN KEY (`location_id`) REFERENCES `store_locations` (`location_id`),
  CONSTRAINT `store_requisitions_ibfk_2` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`),
  CONSTRAINT `store_requisitions_ibfk_3` FOREIGN KEY (`requested_by`) REFERENCES `users` (`user_id`),
  CONSTRAINT `store_requisitions_ibfk_4` FOREIGN KEY (`approved_by`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `store_requisitions`
--

LOCK TABLES `store_requisitions` WRITE;
/*!40000 ALTER TABLE `store_requisitions` DISABLE KEYS */;
INSERT INTO `store_requisitions` VALUES (1,'SRQ-2603-0001',2,3,'2026-03-13','2026-03-13','','','pending','',1,NULL,NULL,'2026-03-12 23:29:13','2026-03-13 05:29:13');
/*!40000 ALTER TABLE `store_requisitions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `subcontract_challan_lines`
--

DROP TABLE IF EXISTS `subcontract_challan_lines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `subcontract_challan_lines` (
  `id` int NOT NULL AUTO_INCREMENT,
  `challan_id` int NOT NULL,
  `line_id` int NOT NULL,
  `qty` int NOT NULL DEFAULT '0' COMMENT 'issued, or returned good',
  `reject_qty` int NOT NULL DEFAULT '0' COMMENT 'returned rejected',
  PRIMARY KEY (`id`),
  KEY `idx_sccl_challan` (`challan_id`),
  KEY `idx_sccl_line` (`line_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `store_rooms`
--

DROP TABLE IF EXISTS `store_rooms`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `store_rooms` (
  `room_id` int NOT NULL AUTO_INCREMENT,
  `room_code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `room_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `floor_id` int NOT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `status` enum('active','inactive') CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`room_id`),
  UNIQUE KEY `unique_room` (`floor_id`,`room_code`),
  KEY `idx_floor_id` (`floor_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `store_rooms`
--

LOCK TABLES `store_rooms` WRITE;
/*!40000 ALTER TABLE `store_rooms` DISABLE KEYS */;
INSERT INTO `store_rooms` VALUES (2,'RO-01','Test Room',2,'Testing','active','2026-06-25 10:41:57','2026-06-25 10:41:57');
/*!40000 ALTER TABLE `store_rooms` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `subcontract_challans`
--

DROP TABLE IF EXISTS `subcontract_challans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `subcontract_challans` (
  `challan_id` int NOT NULL AUTO_INCREMENT,
  `wo_id` int NOT NULL,
  `direction` enum('issue','receive') COLLATE utf8mb4_unicode_ci NOT NULL,
  `challan_no` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'issue: our number; receive: the subcontractor''s',
  `challan_date` date NOT NULL,
  `vehicle_no` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `carrier` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bill_id` int DEFAULT NULL,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`challan_id`),
  KEY `idx_scc_wo` (`wo_id`,`direction`),
  KEY `idx_scc_bill` (`bill_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `store_stock`
--

DROP TABLE IF EXISTS `store_stock`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `store_stock` (
  `stock_id` int NOT NULL AUTO_INCREMENT,
  `location_id` int NOT NULL,
  `item_id` int NOT NULL,
  `quantity_on_hand` int DEFAULT '0',
  `quantity_reserved` int DEFAULT '0',
  `quantity_available` int GENERATED ALWAYS AS ((`quantity_on_hand` - `quantity_reserved`)) STORED,
  `reorder_level` int DEFAULT '0',
  `max_level` int DEFAULT '0',
  `last_updated` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` int DEFAULT NULL,
  PRIMARY KEY (`stock_id`),
  UNIQUE KEY `unique_location_item` (`location_id`,`item_id`),
  KEY `updated_by` (`updated_by`),
  KEY `idx_location_id` (`location_id`),
  KEY `idx_item_id` (`item_id`),
  KEY `idx_quantity_available` (`quantity_available`),
  CONSTRAINT `store_stock_ibfk_1` FOREIGN KEY (`location_id`) REFERENCES `store_locations` (`location_id`),
  CONSTRAINT `store_stock_ibfk_2` FOREIGN KEY (`item_id`) REFERENCES `items` (`item_id`),
  CONSTRAINT `store_stock_ibfk_3` FOREIGN KEY (`updated_by`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `store_stock`
--

LOCK TABLES `store_stock` WRITE;
/*!40000 ALTER TABLE `store_stock` DISABLE KEYS */;
/*!40000 ALTER TABLE `store_stock` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `subcontract_order_lines`
--

DROP TABLE IF EXISTS `subcontract_order_lines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `subcontract_order_lines` (
  `line_id` int NOT NULL AUTO_INCREMENT,
  `wo_id` int NOT NULL,
  `color` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `size` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `qty` int NOT NULL DEFAULT '0',
  `issued_qty` int NOT NULL DEFAULT '0',
  `good_qty` int NOT NULL DEFAULT '0',
  `reject_qty` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`line_id`),
  KEY `idx_scol_wo` (`wo_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `styles`
--

DROP TABLE IF EXISTS `styles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `styles` (
  `style_id` int NOT NULL AUTO_INCREMENT,
  `style_code` varchar(50) NOT NULL,
  `style_name` varchar(200) NOT NULL,
  `article_number` varchar(50) DEFAULT NULL,
  `buyer_id` int DEFAULT NULL,
  `description` text,
  `style_description` text,
  `garment_type` varchar(100) DEFAULT NULL,
  `season` varchar(50) DEFAULT NULL,
  `price` decimal(12,2) DEFAULT '0.00',
  `category` varchar(50) DEFAULT NULL,
  `status` enum('draft','active','cancelled') DEFAULT 'draft',
  `photo_path` varchar(255) DEFAULT NULL,
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`style_id`),
  UNIQUE KEY `style_code` (`style_code`),
  KEY `buyer_id` (`buyer_id`),
  CONSTRAINT `styles_ibfk_1` FOREIGN KEY (`buyer_id`) REFERENCES `buyers` (`buyer_id`)
) ENGINE=InnoDB AUTO_INCREMENT=47 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `styles`
--

LOCK TABLES `styles` WRITE;
/*!40000 ALTER TABLE `styles` DISABLE KEYS */;
INSERT INTO `styles` VALUES (11,'ST-2026-001','Kids Overall','',1,'','Lightweight 100% cotton polo shirt for summer','','Summer 2026',25.50,'Tops','active','uploads/styles/style_69df1c4c1a6b86.70310762.png',NULL,1,'2026-01-07 08:41:28','2026-04-15 05:04:12'),(12,'ST-2026-002','Slim Fit Denim Jeans',NULL,2,NULL,'Indigo dyed slim fit jeans',NULL,'Spring 2026',45.00,'Bottoms','active',NULL,NULL,NULL,'2026-01-07 08:41:28','2026-01-07 08:41:28'),(13,'ST-2026-003','Windbreaker Jacket',NULL,3,NULL,'Water-resistant nylon windbreaker',NULL,'Fall 2026',65.00,'Outerwear','draft',NULL,NULL,NULL,'2026-01-07 08:41:28','2026-01-07 08:41:28'),(14,'ST-2026-004','Linen Blend Trousers',NULL,1,NULL,'Breathable linen/cotton blend trousers',NULL,'Summer 2026',35.00,'Bottoms','active',NULL,NULL,NULL,'2026-01-07 08:41:28','2026-01-07 08:41:28'),(15,'ST-2026-005','Graphic T-Shirt',NULL,4,NULL,'Premium jersey cotton tee with print',NULL,'Summer 2026',18.00,'Tops','active',NULL,NULL,NULL,'2026-01-07 08:41:28','2026-01-07 08:41:28'),(16,'ST-2026-006','Wool Blend Overcoat',NULL,2,NULL,'Classic charcoal overcoat',NULL,'Winter 2026',120.00,'Outerwear','draft',NULL,NULL,NULL,'2026-01-07 08:41:28','2026-01-07 08:41:28'),(17,'ST-2026-007','Chino Shorts',NULL,3,NULL,'Casual cotton twill shorts',NULL,'Summer 2026',28.00,'Bottoms','active',NULL,NULL,NULL,'2026-01-07 08:41:28','2026-01-07 08:41:28'),(18,'ST-2026-008','Performance Hoodie',NULL,5,NULL,'Moisture-wicking athletic hoodie',NULL,'Spring 2026',55.00,'Tops','active',NULL,NULL,NULL,'2026-01-07 08:41:28','2026-01-07 08:41:28'),(19,'ST-2026-009','Leather Belt',NULL,4,NULL,'Genuine leather classic belt',NULL,'All Season',22.00,'Accessories','active',NULL,NULL,NULL,'2026-01-07 08:41:28','2026-01-07 08:41:28'),(20,'ST-2026-010','Oxford Button-Down',NULL,5,NULL,'Classic white oxford shirt',NULL,'Fall 2026',38.00,'Tops','draft',NULL,NULL,NULL,'2026-01-07 08:41:28','2026-01-07 08:41:28'),(28,'STY-FIN-88','Final Style','ART-1234',10,'','Mens Hoodie','Hoodie','SS26',55.55,'Tops','active','uploads/styles/style_69aa76078c9fb4.84652297.jpg',NULL,1,'2026-02-02 14:10:01','2026-03-06 09:25:59'),(34,'ST-URL-TEST','URL Test Style','Art-0123',7,'','Mens Jacket','Jacket','SS26',100.00,'Tops','draft','uploads/styles/style_69aa75fa813938.67069165.jpg',1,1,'2026-02-03 00:58:04','2026-03-06 09:23:52'),(40,'ST-SYNC-TEST','Sync Test Style','ART-123',7,'','Test style for synchronization verification.','Shirt','FW25',500.00,'Shirt','active','uploads/styles/style_69aa7526c3c6c7.35323502.jpg',1,1,'2026-02-03 03:46:35','2026-03-06 06:33:10'),(46,'Style','Style 3454','122/2026',7,'','Leadis Long Pant','Denim Pant','Rainny',10.00,'Mens Shirt','active',NULL,9,NULL,'2026-10-27 08:11:25','2026-10-27 08:11:25');
/*!40000 ALTER TABLE `styles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `subcontract_orders`
--

DROP TABLE IF EXISTS `subcontract_orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `subcontract_orders` (
  `wo_id` int NOT NULL AUTO_INCREMENT,
  `wo_no` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `process` enum('printing','embroidery','washing','dyeing','sewing','finishing','other') COLLATE utf8mb4_unicode_ci NOT NULL,
  `process_details` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'e.g. front chest print, 4 colours',
  `vendor_id` int NOT NULL,
  `po_id` int NOT NULL COMMENT 'production_orders.po_id',
  `style_id` int DEFAULT NULL,
  `buyer_id` int DEFAULT NULL,
  `wo_date` date NOT NULL,
  `return_by` date DEFAULT NULL,
  `currency` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'USD',
  `rate` decimal(12,4) NOT NULL DEFAULT '0.0000' COMMENT 'per piece returned good',
  `reject_allowance_pct` decimal(5,2) NOT NULL DEFAULT '0.00',
  `order_qty` int NOT NULL DEFAULT '0',
  `amount` decimal(15,2) NOT NULL DEFAULT '0.00' COMMENT 'order_qty x rate',
  `status` enum('draft','approved','in_process','completed','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `approved_by` int DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `closed_by` int DEFAULT NULL,
  `closed_at` datetime DEFAULT NULL,
  `close_note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cancelled_by` int DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `cancel_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`wo_id`),
  UNIQUE KEY `uq_sco_no` (`wo_no`),
  KEY `idx_sco_order` (`po_id`,`process`),
  KEY `idx_sco_vendor` (`vendor_id`),
  KEY `idx_sco_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `sub_districts`
--

DROP TABLE IF EXISTS `sub_districts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sub_districts` (
  `sub_district_id` int NOT NULL AUTO_INCREMENT,
  `sub_district_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sub_district_name_bn` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sub_district_code` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `postal_code` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `district_id` int NOT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`sub_district_id`),
  KEY `idx_sub_districts_district` (`district_id`),
  KEY `idx_sub_districts_status` (`status`),
  CONSTRAINT `fk_sub_districts_district` FOREIGN KEY (`district_id`) REFERENCES `districts` (`district_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=32 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sub_districts`
--

LOCK TABLES `sub_districts` WRITE;
/*!40000 ALTER TABLE `sub_districts` DISABLE KEYS */;
INSERT INTO `sub_districts` VALUES (1,'Dhamrai','ধামরাই','DHM','1350',1,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(2,'Dohar','দোহার','DHR','1330',1,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(3,'Keraniganj','কেরানীগঞ্জ','KRG','1310',1,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(4,'Nawabganj','নবাবগঞ্জ','NWG','1320',1,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(5,'Savar','সাভার','SVR','1340',1,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(6,'Gulshan','গুলশান','GLS','1212',1,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(7,'Mirpur','মিরপুর','MRP','1216',1,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(8,'Uttara','উত্তরা','UTR','1230',1,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(9,'Tejgaon','তেজগাঁও','TJG','1215',1,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(10,'Dhanmondi','ধানমন্ডি','DHM','1205',1,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(11,'Gazipur Sadar','গাজীপুর সদর','GZS','1700',2,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(12,'Kaliakair','কালিয়াকৈর','KKR','1750',2,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(13,'Kaliganj','কালিগঞ্জ','KGJ','1720',2,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(14,'Kapasia','কাপাসিয়া','KPS','1730',2,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(15,'Sreepur','শ্রীপুর','SRP','1740',2,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(16,'Narayanganj Sadar','নারায়নগঞ্জ সদর','NJS','1400',3,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(17,'Araihazar','আড়াইহাজার','AHZ','1450',3,'active','2026-08-01 05:09:40','2026-08-01 05:17:15'),(18,'Bandar','বন্দর','BDR','1410',3,'active','2026-08-01 05:09:40','2026-08-01 05:17:16'),(19,'Rupganj','রূপগঞ্জ','RPG','1460',3,'active','2026-08-01 05:09:40','2026-08-01 05:17:16'),(20,'Sonargaon','সোনারগাঁ','SNG','1440',3,'active','2026-08-01 05:09:40','2026-08-01 05:17:16'),(21,'Anwara','আনোয়ারা','ANW','4370',14,'active','2026-08-01 05:09:40','2026-08-01 05:17:16'),(22,'Banshkhali','বাঁশখালী','BSK','4390',14,'active','2026-08-01 05:09:40','2026-08-01 05:17:16'),(23,'Boalkhali','বোয়ালখালী','BLK','4360',14,'active','2026-08-01 05:09:40','2026-08-01 05:17:16'),(24,'Chandanaish','চন্দনাইশ','CDN','4380',14,'active','2026-08-01 05:09:40','2026-08-01 05:17:16'),(25,'Fatikchhari','ফটিকছড়ি','FTK','4350',14,'active','2026-08-01 05:09:40','2026-08-01 05:17:16'),(26,'Hathazari','হাঠহাজারী','HTZ','4330',14,'active','2026-08-01 05:09:40','2026-08-01 05:17:16'),(27,'Mirsharai','মীরসরাই','MRS','4320',14,'active','2026-08-01 05:09:40','2026-08-01 05:17:16'),(28,'Patiya','পটিয়া','PTY','4370',14,'active','2026-08-01 05:09:40','2026-08-01 05:17:16'),(29,'Rangunia','রাঙ্গুনিয়া','RNG','4361',14,'active','2026-08-01 05:09:40','2026-08-01 05:17:16'),(30,'Raozan','রাউজান','RZN','4340',14,'active','2026-08-01 05:09:40','2026-08-01 05:17:16'),(31,'Sitakunda','সীতাকুণ্ড','STK','4310',14,'active','2026-08-01 05:09:40','2026-08-01 05:17:16');
/*!40000 ALTER TABLE `sub_districts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `system_configurations`
--

DROP TABLE IF EXISTS `system_configurations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `system_configurations` (
  `id` int NOT NULL AUTO_INCREMENT,
  `config_key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `config_value` text COLLATE utf8mb4_unicode_ci,
  `config_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'string',
  `description` text COLLATE utf8mb4_unicode_ci,
  `category` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT 'general',
  `is_encrypted` tinyint(1) DEFAULT '0',
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_config_key` (`config_key`),
  KEY `idx_category` (`category`)
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `system_configurations`
--

LOCK TABLES `system_configurations` WRITE;
/*!40000 ALTER TABLE `system_configurations` DISABLE KEYS */;
INSERT INTO `system_configurations` VALUES (1,'company_name','Transport ERP','string','Company name displayed in the application','general',0,NULL,NULL,'2026-01-19 19:19:48','2026-01-19 19:19:48'),(2,'company_email','admin@transporterp.com','string','Company email address','general',0,NULL,NULL,'2026-01-19 19:19:48','2026-01-19 19:19:48'),(3,'company_phone','+1234567890','string','Company phone number','general',0,NULL,NULL,'2026-01-19 19:19:48','2026-01-19 19:19:48'),(4,'company_address','123 Business St, City, Country','string','Company address','general',0,NULL,NULL,'2026-01-19 19:19:48','2026-01-19 19:19:48'),(5,'timezone','UTC','string','Default timezone for the application','general',0,NULL,NULL,'2026-01-19 19:19:48','2026-01-19 19:19:48'),(6,'date_format','Y-m-d','string','Default date format','general',0,NULL,NULL,'2026-01-19 19:19:48','2026-01-19 19:19:48'),(7,'time_format','H:i:s','string','Default time format','general',0,NULL,NULL,'2026-01-19 19:19:48','2026-01-19 19:19:48'),(8,'currency','USD','string','Default currency','general',0,NULL,NULL,'2026-01-19 19:19:48','2026-01-19 19:19:48'),(9,'items_per_page','20','number','Number of items displayed per page in tables','general',0,NULL,NULL,'2026-01-19 19:19:48','2026-01-19 19:19:48'),(10,'maintenance_mode','0','boolean','Enable maintenance mode','general',0,NULL,NULL,'2026-01-19 19:19:48','2026-01-19 19:19:48'),(11,'backup_auto_enabled','0','boolean','Enable automatic backups','backup',0,NULL,NULL,'2026-01-19 19:19:48','2026-01-19 19:19:48'),(12,'backup_frequency','weekly','string','Backup frequency (daily, weekly, monthly)','backup',0,NULL,NULL,'2026-01-19 19:19:48','2026-01-19 19:19:48'),(13,'backup_retention_days','30','number','Number of days to keep backups','backup',0,NULL,NULL,'2026-01-19 19:19:48','2026-01-19 19:19:48'),(14,'email_smtp_host','','string','SMTP host for email sending','email',0,NULL,NULL,'2026-01-19 19:19:48','2026-01-19 19:19:48'),(15,'email_smtp_port','587','number','SMTP port','email',0,NULL,NULL,'2026-01-19 19:19:48','2026-01-19 19:19:48'),(16,'email_smtp_username','','string','SMTP username','email',0,NULL,NULL,'2026-01-19 19:19:48','2026-01-19 19:19:48'),(17,'email_smtp_password','','string','SMTP password','email',0,NULL,NULL,'2026-01-19 19:19:48','2026-01-19 19:19:48'),(18,'email_smtp_encryption','tls','string','SMTP encryption (tls, ssl)','email',0,NULL,NULL,'2026-01-19 19:19:48','2026-01-19 19:19:48'),(19,'email_from_address','noreply@transporterp.com','string','Default from email address','email',0,NULL,NULL,'2026-01-19 19:19:48','2026-01-19 19:19:48'),(20,'email_from_name','Transport ERP','string','Default from name','email',0,NULL,NULL,'2026-01-19 19:19:48','2026-01-19 19:19:48'),(21,'security_session_timeout','30','number','Session timeout in minutes','security',0,NULL,NULL,'2026-01-19 19:19:48','2026-01-19 19:19:48'),(22,'security_max_login_attempts','5','number','Maximum login attempts before lockout','security',0,NULL,NULL,'2026-01-19 19:19:48','2026-01-19 19:19:48'),(23,'security_lockout_duration','15','number','Account lockout duration in minutes','security',0,NULL,NULL,'2026-01-19 19:19:48','2026-01-19 19:19:48'),(24,'security_password_min_length','8','number','Minimum password length','security',0,NULL,NULL,'2026-01-19 19:19:48','2026-01-19 19:19:48'),(25,'security_require_special_chars','1','boolean','Require special characters in passwords','security',0,NULL,NULL,'2026-01-19 19:19:48','2026-01-19 19:19:48'),(26,'performance_enable_cache','1','boolean','Enable application cache','performance',0,NULL,NULL,'2026-01-19 19:19:48','2026-01-19 19:19:48'),(27,'performance_cache_duration','3600','number','Cache duration in seconds','performance',0,NULL,NULL,'2026-01-19 19:19:48','2026-01-19 19:19:48'),(28,'performance_enable_query_log','0','boolean','Enable query logging for debugging','performance',0,NULL,NULL,'2026-01-19 19:19:48','2026-01-19 19:19:48');
/*!40000 ALTER TABLE `system_configurations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `transactions`
--

DROP TABLE IF EXISTS `transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `transactions` (
  `transaction_id` int NOT NULL AUTO_INCREMENT,
  `transaction_date` date NOT NULL,
  `voucher_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'Journal',
  `voucher_number` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `account_id` int NOT NULL,
  `debit` decimal(15,2) DEFAULT '0.00',
  `credit` decimal(15,2) DEFAULT '0.00',
  `reference` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `narration` text COLLATE utf8mb4_unicode_ci,
  `type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'Journal',
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`transaction_id`),
  KEY `account_id` (`account_id`),
  CONSTRAINT `transactions_ibfk_1` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`account_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `transactions`
--

LOCK TABLES `transactions` WRITE;
/*!40000 ALTER TABLE `transactions` DISABLE KEYS */;
INSERT INTO `transactions` VALUES (1,'2026-01-29','Payment','1',20,1500.00,0.00,NULL,NULL,'Office Rent Paid','Journal',NULL,'2026-01-29 12:44:29'),(2,'2026-01-29','Payment','2',20,1500.00,0.00,NULL,NULL,'Office Rent Paid - Full Transaction','Journal',NULL,'2026-01-29 12:46:35'),(3,'2026-01-29','Payment','2',20,200.00,0.00,NULL,NULL,'Verification Payment v2','Journal',NULL,'2026-01-29 12:52:16'),(4,'2026-01-29','Payment','2',21,0.00,200.00,NULL,NULL,'Verification Payment v2','Journal',NULL,'2026-01-29 12:52:16');
/*!40000 ALTER TABLE `transactions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `trims_costing_template_items`
--

DROP TABLE IF EXISTS `trims_costing_template_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `trims_costing_template_items` (
  `item_id` int NOT NULL AUTO_INCREMENT,
  `template_id` int NOT NULL,
  `user_code` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `trims_group` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `item_description` text COLLATE utf8mb4_unicode_ci,
  `consumption_uom` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'Pcs',
  `brand_supplier_ref` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `consumption_per_garment` decimal(10,4) DEFAULT '0.0000',
  `excess_percentage` decimal(5,2) DEFAULT '0.00',
  `total_consumption` decimal(10,4) DEFAULT '0.0000',
  `purchase_rate` decimal(10,4) DEFAULT '0.0000',
  `amount` decimal(10,4) DEFAULT '0.0000',
  `approval_required` enum('No','Yes') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'No',
  `supplier` int DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`item_id`),
  KEY `idx_template_id` (`template_id`),
  KEY `idx_trims_group` (`trims_group`),
  KEY `idx_supplier` (`supplier`),
  CONSTRAINT `fk_trims_item_supplier` FOREIGN KEY (`supplier`) REFERENCES `vendors` (`vendor_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_trims_item_template` FOREIGN KEY (`template_id`) REFERENCES `trims_costing_templates` (`template_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=30 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `trims_costing_template_items`
--

LOCK TABLES `trims_costing_template_items` WRITE;
/*!40000 ALTER TABLE `trims_costing_template_items` DISABLE KEYS */;
INSERT INTO `trims_costing_template_items` VALUES (8,3,'ZIP003','Zippers','Nylon Zipper 30cm','Pcs','SUP003',2.0000,3.00,2.0600,1.5000,3.0900,'Yes',NULL,'2026-04-23 19:40:05','2026-04-23 19:40:05'),(12,3,'ZIP003','Zippers','Nylon Zipper 30cm','Pcs','SUP003',2.0000,3.00,2.0600,1.5000,3.0900,'Yes',NULL,'2026-04-23 19:40:16','2026-04-23 19:40:16'),(28,2,'BTN002','Buttons','Metal Button 20mm','Pcs',NULL,8.0000,5.00,8.4000,1.2000,10.0800,'No',1,'2026-04-23 14:44:20','2026-04-23 14:44:20'),(29,2,'BTN002','Buttons','Metal Button 20mm','Pcs',NULL,8.0000,5.00,8.4000,1.2000,10.0800,'No',1,'2026-04-23 14:44:20','2026-04-23 14:44:20');
/*!40000 ALTER TABLE `trims_costing_template_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `trims_costing_templates`
--

DROP TABLE IF EXISTS `trims_costing_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `trims_costing_templates` (
  `template_id` int NOT NULL AUTO_INCREMENT,
  `template_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `related_buyers` int NOT NULL,
  `status` enum('Active','Inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`template_id`),
  KEY `idx_related_buyers` (`related_buyers`),
  KEY `idx_status` (`status`),
  CONSTRAINT `fk_trims_template_buyer` FOREIGN KEY (`related_buyers`) REFERENCES `buyers` (`buyer_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `trims_costing_templates`
--

LOCK TABLES `trims_costing_templates` WRITE;
/*!40000 ALTER TABLE `trims_costing_templates` DISABLE KEYS */;
INSERT INTO `trims_costing_templates` VALUES (2,'Pants Template Confirmation Test Real',1,'Active','2026-04-23 19:39:34','2026-04-23 14:44:20'),(3,'Jacket Template',2,'Active','2026-04-23 19:39:34','2026-04-23 19:39:34'),(4,'Basic Shirt Template',1,'Active','2026-04-23 19:40:05','2026-04-23 19:40:05'),(5,'Pants Template',1,'Active','2026-04-23 19:40:05','2026-04-23 19:40:05'),(6,'Jacket Template',2,'Active','2026-04-23 19:40:05','2026-04-23 19:40:05'),(7,'Basic Shirt Template',1,'Active','2026-04-23 19:40:16','2026-04-23 19:40:16'),(8,'Pants Template',1,'Active','2026-04-23 19:40:16','2026-04-23 19:40:16'),(9,'Jacket Template',2,'Active','2026-04-23 19:40:16','2026-04-23 19:40:16');
/*!40000 ALTER TABLE `trims_costing_templates` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `uoms`
--

DROP TABLE IF EXISTS `uoms`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `uoms` (
  `uom_id` int NOT NULL AUTO_INCREMENT,
  `uom_code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Unique short code e.g. PCS, YDS, KGS',
  `uom_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Descriptive name e.g. Pieces, Yards, Kilograms',
  `description` text COLLATE utf8mb4_unicode_ci,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`uom_id`),
  UNIQUE KEY `uom_code` (`uom_code`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Stores Unit of Measure (UOM) master records';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `uoms`
--

LOCK TABLES `uoms` WRITE;
/*!40000 ALTER TABLE `uoms` DISABLE KEYS */;
INSERT INTO `uoms` VALUES (1,'PCS','Pieces','Individual units/pieces count','active','2026-07-14 14:17:55','2026-07-14 14:17:55'),(2,'Yds','Yards','Length measurement in yards','active','2026-07-14 14:17:55','2026-07-14 14:17:55'),(3,'Kgs','Kilograms','Weight measurement in kilograms','active','2026-07-14 14:17:55','2026-07-14 14:17:55'),(4,'Mtr','Meters','Length measurement in meters','active','2026-07-14 14:17:55','2026-07-14 14:17:55'),(5,'Ltr','Liters','Volume measurement in liters','active','2026-07-14 14:17:55','2026-07-14 14:17:55'),(6,'Box','Box','Packaging units in boxes','active','2026-07-14 14:17:55','2026-07-14 14:17:55'),(7,'Dzn','Dozens','Set of 12 units','active','2026-07-14 14:17:55','2026-07-14 14:17:55'),(8,'Roll','Roll','Fabric or packaging materials in rolls','active','2026-07-14 14:17:55','2026-07-14 14:17:55'),(9,'Cone','Cone','Sewing thread or yarn on cones','active','2026-07-14 14:17:55','2026-07-14 14:17:55'),(10,'Grs','Gross','Set of 144 units','active','2026-07-14 14:32:34','2026-07-14 14:33:10');
/*!40000 ALTER TABLE `uoms` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_activity_logs`
--

DROP TABLE IF EXISTS `user_activity_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_activity_logs` (
  `activity_id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `activity_type` varchar(50) NOT NULL,
  `module` varchar(50) DEFAULT NULL,
  `description` text,
  `ip_address` varchar(45) DEFAULT NULL,
  `timestamp` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`activity_id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_timestamp` (`timestamp`),
  KEY `idx_module` (`module`),
  CONSTRAINT `user_activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=685 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_activity_logs`
--

LOCK TABLES `user_activity_logs` WRITE;
/*!40000 ALTER TABLE `user_activity_logs` DISABLE KEYS */;
INSERT INTO `user_activity_logs` VALUES (1,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-04 09:39:40'),(2,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-04 09:49:28'),(3,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-04 09:58:49'),(4,1,'logout',NULL,'User logged out',NULL,'2026-01-04 10:12:12'),(5,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-04 10:12:32'),(6,1,'logout',NULL,'User logged out',NULL,'2026-01-04 10:34:26'),(7,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-04 10:34:55'),(8,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-04 11:07:07'),(9,1,'logout',NULL,'User logged out',NULL,'2026-01-04 11:07:17'),(10,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-04 11:07:49'),(11,1,'logout',NULL,'User logged out',NULL,'2026-01-04 11:12:45'),(12,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-04 11:13:03'),(13,1,'logout',NULL,'User logged out',NULL,'2026-01-04 11:29:04'),(14,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-04 11:29:13'),(15,1,'logout',NULL,'User logged out',NULL,'2026-01-04 11:31:41'),(16,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-04 11:31:54'),(17,1,'logout',NULL,'User logged out',NULL,'2026-01-04 12:16:28'),(18,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-04 12:16:43'),(19,1,'logout',NULL,'User logged out',NULL,'2026-01-04 13:04:29'),(20,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-04 13:04:40'),(21,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-05 04:13:45'),(22,1,'logout',NULL,'User logged out',NULL,'2026-01-05 04:27:52'),(23,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-05 04:49:22'),(24,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-05 06:49:37'),(25,1,'logout',NULL,'User logged out',NULL,'2026-01-05 07:06:45'),(26,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-05 07:06:53'),(27,1,'logout',NULL,'User logged out',NULL,'2026-01-05 07:23:49'),(28,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-05 08:08:23'),(29,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-05 09:05:08'),(30,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-05 10:11:00'),(31,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-05 10:53:23'),(32,1,'logout',NULL,'User logged out',NULL,'2026-01-05 11:25:40'),(33,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-05 11:26:01'),(34,1,'logout',NULL,'User logged out',NULL,'2026-01-05 11:33:46'),(35,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-05 11:33:54'),(36,1,'logout',NULL,'User logged out',NULL,'2026-01-05 11:35:19'),(37,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-07 08:03:15'),(38,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-07 08:05:11'),(39,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-07 10:37:07'),(40,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-07 12:30:08'),(41,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-08 03:18:43'),(42,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-08 03:57:10'),(43,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-08 04:13:21'),(44,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-08 04:23:38'),(45,1,'logout',NULL,'User logged out',NULL,'2026-01-08 04:39:22'),(46,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-08 04:39:35'),(47,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-08 05:41:24'),(48,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-08 06:01:20'),(49,1,'logout',NULL,'User logged out',NULL,'2026-01-08 06:16:13'),(50,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-08 06:16:24'),(51,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-08 07:07:38'),(52,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-08 09:16:36'),(53,1,'logout',NULL,'User logged out',NULL,'2026-01-08 09:30:52'),(54,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-08 09:31:03'),(55,1,'logout',NULL,'User logged out',NULL,'2026-01-08 09:34:41'),(56,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-08 09:35:05'),(57,1,'logout',NULL,'User logged out',NULL,'2026-01-08 09:56:51'),(58,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-08 09:57:02'),(59,1,'logout',NULL,'User logged out',NULL,'2026-01-08 10:02:40'),(60,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-08 10:02:49'),(61,1,'logout',NULL,'User logged out',NULL,'2026-01-08 11:59:34'),(62,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-08 12:07:46'),(63,1,'logout',NULL,'User logged out',NULL,'2026-01-08 12:20:11'),(64,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-08 12:20:23'),(65,1,'logout',NULL,'User logged out',NULL,'2026-01-08 12:38:15'),(66,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-09 02:38:04'),(67,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-09 03:16:23'),(68,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-09 04:49:37'),(69,1,'logout',NULL,'User logged out',NULL,'2026-01-09 04:55:24'),(70,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-09 04:55:49'),(71,1,'logout',NULL,'User logged out',NULL,'2026-01-09 05:23:49'),(72,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-09 05:24:03'),(73,1,'logout',NULL,'User logged out',NULL,'2026-01-09 05:43:37'),(74,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-09 05:43:43'),(75,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-09 05:51:00'),(76,1,'logout',NULL,'User logged out',NULL,'2026-01-09 06:42:46'),(77,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-09 08:30:57'),(78,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-11 08:25:55'),(79,1,'logout',NULL,'User logged out',NULL,'2026-01-11 08:40:56'),(80,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-11 08:41:02'),(81,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-11 10:05:21'),(82,1,'logout',NULL,'User logged out',NULL,'2026-01-11 11:19:21'),(83,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-11 11:19:29'),(84,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-12 03:29:58'),(85,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-12 04:29:20'),(86,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-12 06:27:23'),(87,1,'logout',NULL,'User logged out',NULL,'2026-01-12 07:25:01'),(88,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-12 07:25:15'),(89,1,'logout',NULL,'User logged out',NULL,'2026-01-12 08:04:38'),(90,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-12 08:04:47'),(91,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-12 08:54:36'),(92,1,'logout',NULL,'User logged out',NULL,'2026-01-12 09:21:20'),(93,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-12 09:21:25'),(94,1,'logout',NULL,'User logged out',NULL,'2026-01-12 09:24:25'),(95,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-12 09:24:31'),(96,1,'logout',NULL,'User logged out',NULL,'2026-01-12 09:49:29'),(97,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-12 09:49:43'),(98,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-12 10:56:52'),(99,1,'logout',NULL,'User logged out',NULL,'2026-01-12 11:03:33'),(100,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-12 11:03:48'),(101,1,'logout',NULL,'User logged out',NULL,'2026-01-12 11:06:09'),(102,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-12 11:06:26'),(103,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-13 02:20:34'),(104,1,'logout',NULL,'User logged out',NULL,'2026-01-13 02:47:15'),(105,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-13 02:47:25'),(106,1,'logout',NULL,'User logged out',NULL,'2026-01-13 03:19:47'),(107,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-13 03:20:06'),(108,1,'logout',NULL,'User logged out',NULL,'2026-01-13 03:28:31'),(109,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-13 03:32:33'),(110,1,'logout',NULL,'User logged out',NULL,'2026-01-13 03:35:15'),(111,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-13 03:35:22'),(112,1,'logout',NULL,'User logged out',NULL,'2026-01-13 03:36:16'),(113,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-13 03:36:25'),(114,1,'logout',NULL,'User logged out',NULL,'2026-01-13 03:38:19'),(115,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-13 03:38:29'),(116,1,'logout',NULL,'User logged out',NULL,'2026-01-13 04:23:07'),(117,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-13 04:23:12'),(118,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-13 04:40:54'),(119,1,'logout',NULL,'User logged out',NULL,'2026-01-13 05:49:41'),(120,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-13 05:49:50'),(121,1,'logout',NULL,'User logged out',NULL,'2026-01-13 05:51:19'),(122,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-13 05:51:27'),(123,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-14 10:50:21'),(124,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-14 11:30:32'),(125,1,'logout',NULL,'User logged out',NULL,'2026-01-14 11:37:40'),(126,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-14 11:37:46'),(127,1,'logout',NULL,'User logged out',NULL,'2026-01-14 12:15:58'),(128,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-14 12:16:06'),(129,1,'logout',NULL,'User logged out',NULL,'2026-01-14 12:41:30'),(130,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-15 02:32:47'),(131,1,'logout',NULL,'User logged out',NULL,'2026-01-15 02:53:05'),(132,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-15 02:53:11'),(133,1,'logout',NULL,'User logged out',NULL,'2026-01-15 03:33:17'),(134,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-15 03:33:28'),(135,1,'logout',NULL,'User logged out',NULL,'2026-01-15 03:41:32'),(136,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-15 03:41:40'),(137,1,'logout',NULL,'User logged out',NULL,'2026-01-15 03:51:31'),(138,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-15 03:51:36'),(139,1,'logout',NULL,'User logged out',NULL,'2026-01-15 04:43:05'),(140,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-15 04:43:13'),(141,1,'logout',NULL,'User logged out',NULL,'2026-01-15 04:50:01'),(142,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-15 04:50:06'),(143,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-15 05:01:07'),(144,1,'logout',NULL,'User logged out',NULL,'2026-01-15 05:10:10'),(145,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-15 05:10:21'),(146,1,'logout',NULL,'User logged out',NULL,'2026-01-15 05:32:46'),(147,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-15 05:32:54'),(148,1,'logout',NULL,'User logged out',NULL,'2026-01-15 06:02:33'),(149,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-15 06:02:41'),(150,1,'logout',NULL,'User logged out',NULL,'2026-01-15 06:05:12'),(151,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-15 06:05:21'),(152,1,'logout',NULL,'User logged out',NULL,'2026-01-15 06:28:37'),(153,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-15 06:28:50'),(154,1,'logout',NULL,'User logged out',NULL,'2026-01-15 06:42:07'),(155,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-15 06:42:14'),(156,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-15 06:58:06'),(157,1,'logout',NULL,'User logged out',NULL,'2026-01-15 07:05:47'),(158,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-15 07:05:52'),(159,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-15 07:17:17'),(160,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-15 12:26:58'),(161,1,'logout',NULL,'User logged out',NULL,'2026-01-15 12:32:21'),(162,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-15 12:32:27'),(163,1,'logout',NULL,'User logged out',NULL,'2026-01-15 12:42:59'),(164,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-15 12:43:17'),(165,1,'logout',NULL,'User logged out',NULL,'2026-01-15 12:44:13'),(166,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-15 12:44:19'),(167,1,'logout',NULL,'User logged out',NULL,'2026-01-15 12:55:22'),(168,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-16 02:39:59'),(169,1,'logout',NULL,'User logged out',NULL,'2026-01-16 02:40:48'),(170,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-16 02:41:09'),(171,1,'logout',NULL,'User logged out',NULL,'2026-01-16 02:45:25'),(172,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-16 02:45:58'),(173,1,'logout',NULL,'User logged out',NULL,'2026-01-16 03:02:09'),(174,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-16 03:03:45'),(175,1,'logout',NULL,'User logged out',NULL,'2026-01-16 03:04:20'),(176,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-16 03:04:26'),(177,1,'logout',NULL,'User logged out',NULL,'2026-01-16 03:04:40'),(178,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-16 03:15:28'),(179,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-16 04:09:37'),(180,1,'logout',NULL,'User logged out',NULL,'2026-01-16 04:27:20'),(181,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-16 04:29:03'),(182,1,'logout',NULL,'User logged out',NULL,'2026-01-16 04:32:55'),(183,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-16 04:34:09'),(184,1,'logout',NULL,'User logged out',NULL,'2026-01-16 04:34:22'),(185,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-16 04:38:33'),(186,1,'logout',NULL,'User logged out',NULL,'2026-01-16 04:40:07'),(187,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-16 04:42:57'),(188,1,'logout',NULL,'User logged out',NULL,'2026-01-16 04:45:40'),(189,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-16 04:46:01'),(190,1,'logout',NULL,'User logged out',NULL,'2026-01-16 04:57:09'),(191,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-16 05:08:35'),(192,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-16 05:14:35'),(193,1,'logout',NULL,'User logged out',NULL,'2026-01-16 05:26:01'),(194,1,'logout',NULL,'User logged out',NULL,'2026-01-16 05:33:14'),(197,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-16 06:01:44'),(198,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-16 06:02:06'),(199,1,'logout',NULL,'User logged out',NULL,'2026-01-16 06:05:48'),(200,1,'logout',NULL,'User logged out',NULL,'2026-01-16 06:07:55'),(201,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-16 06:08:21'),(202,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-16 08:24:59'),(203,1,'logout',NULL,'User logged out',NULL,'2026-01-16 08:34:03'),(204,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-16 08:34:18'),(205,1,'logout',NULL,'User logged out',NULL,'2026-01-16 08:55:59'),(206,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-16 08:56:08'),(207,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-16 10:46:17'),(208,1,'logout',NULL,'User logged out',NULL,'2026-01-16 11:11:11'),(209,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-17 02:44:56'),(210,1,'logout',NULL,'User logged out',NULL,'2026-01-17 03:14:47'),(211,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-17 03:15:05'),(212,1,'logout',NULL,'User logged out',NULL,'2026-01-17 03:16:04'),(213,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-17 03:16:12'),(214,1,'logout',NULL,'User logged out',NULL,'2026-01-17 03:49:09'),(215,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-17 03:54:35'),(216,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-17 05:10:32'),(217,1,'logout',NULL,'User logged out',NULL,'2026-01-17 05:26:56'),(218,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-17 05:27:52'),(219,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-17 06:08:45'),(220,1,'logout',NULL,'User logged out',NULL,'2026-01-17 06:20:39'),(221,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-17 06:20:47'),(222,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-17 11:31:27'),(223,1,'logout',NULL,'User logged out',NULL,'2026-01-17 12:42:16'),(224,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-17 12:42:23'),(225,1,'logout',NULL,'User logged out',NULL,'2026-01-17 12:43:53'),(226,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-18 05:07:26'),(227,1,'logout',NULL,'User logged out',NULL,'2026-01-18 05:23:42'),(228,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-18 05:24:26'),(229,1,'logout',NULL,'User logged out',NULL,'2026-01-18 05:54:42'),(230,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-18 05:54:50'),(231,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-18 07:38:33'),(232,1,'logout',NULL,'User logged out',NULL,'2026-01-18 08:29:51'),(233,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-18 08:29:58'),(234,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-18 09:52:39'),(235,1,'logout',NULL,'User logged out',NULL,'2026-01-18 10:58:09'),(236,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-19 03:17:47'),(237,1,'logout',NULL,'User logged out',NULL,'2026-01-19 03:18:37'),(238,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-19 03:18:54'),(239,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-19 04:46:20'),(240,1,'logout',NULL,'User logged out',NULL,'2026-01-19 05:16:31'),(241,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-19 05:16:45'),(242,1,'logout',NULL,'User logged out',NULL,'2026-01-19 07:04:54'),(243,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-19 07:06:16'),(244,1,'logout',NULL,'User logged out',NULL,'2026-01-19 07:29:54'),(245,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-19 08:48:13'),(246,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-19 09:49:27'),(247,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-19 10:02:32'),(248,1,'logout',NULL,'User logged out',NULL,'2026-01-19 13:00:27'),(249,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-19 17:46:04'),(250,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-19 19:01:01'),(251,1,'logout',NULL,'User logged out',NULL,'2026-01-19 19:49:49'),(252,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-19 19:50:02'),(253,1,'logout',NULL,'User logged out',NULL,'2026-01-19 19:54:52'),(254,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-19 19:55:08'),(255,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-19 19:59:59'),(256,1,'logout',NULL,'User logged out',NULL,'2026-01-19 20:23:55'),(257,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-20 03:14:05'),(258,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-20 04:07:14'),(259,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-20 05:05:36'),(260,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-20 06:11:34'),(261,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-20 06:56:21'),(262,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-20 07:49:31'),(263,1,'logout',NULL,'User logged out',NULL,'2026-01-20 07:50:26'),(264,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-20 09:19:55'),(265,1,'logout',NULL,'User logged out',NULL,'2026-01-20 09:53:05'),(266,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-20 09:53:13'),(267,1,'logout',NULL,'User logged out',NULL,'2026-01-20 09:57:02'),(272,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-20 10:00:55'),(273,1,'logout',NULL,'User logged out',NULL,'2026-01-20 10:44:02'),(274,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-20 10:44:11'),(275,1,'logout',NULL,'User logged out',NULL,'2026-01-20 11:10:22'),(276,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-21 05:26:24'),(277,1,'logout',NULL,'User logged out',NULL,'2026-01-21 05:26:39'),(278,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-21 05:37:34'),(279,1,'logout',NULL,'User logged out',NULL,'2026-01-21 05:40:07'),(280,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-21 05:40:57'),(281,1,'logout',NULL,'User logged out',NULL,'2026-01-21 05:50:58'),(282,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-21 05:51:04'),(283,1,'logout',NULL,'User logged out',NULL,'2026-01-21 05:57:29'),(284,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-21 06:02:06'),(285,1,'logout',NULL,'User logged out',NULL,'2026-01-21 06:08:44'),(286,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-21 06:09:37'),(287,1,'logout',NULL,'User logged out',NULL,'2026-01-21 06:27:47'),(288,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-21 08:30:08'),(289,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-21 09:33:27'),(290,1,'logout',NULL,'User logged out',NULL,'2026-01-21 10:13:05'),(291,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-21 10:14:53'),(292,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-21 11:14:45'),(293,1,'logout',NULL,'User logged out',NULL,'2026-01-21 12:14:46'),(294,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-21 12:23:57'),(295,1,'logout',NULL,'User logged out',NULL,'2026-01-21 12:33:08'),(296,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-22 02:27:10'),(297,1,'logout',NULL,'User logged out',NULL,'2026-01-22 03:54:32'),(298,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-22 03:54:56'),(299,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-22 05:46:35'),(300,1,'logout',NULL,'User logged out',NULL,'2026-01-22 05:59:25'),(301,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-22 06:28:39'),(302,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-22 06:52:24'),(303,1,'logout',NULL,'User logged out',NULL,'2026-01-22 06:52:51'),(304,1,'logout',NULL,'User logged out',NULL,'2026-01-22 07:36:50'),(305,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-22 07:36:56'),(306,1,'logout',NULL,'User logged out',NULL,'2026-01-22 11:26:56'),(307,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-22 16:32:49'),(308,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-22 18:18:03'),(309,1,'logout',NULL,'User logged out',NULL,'2026-01-22 18:32:24'),(310,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-22 18:32:45'),(312,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-23 02:19:09'),(313,1,'logout',NULL,'User logged out',NULL,'2026-01-23 02:26:39'),(314,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-23 02:26:48'),(315,1,'logout',NULL,'User logged out',NULL,'2026-01-23 02:58:34'),(316,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-23 03:09:28'),(317,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-23 04:36:55'),(318,1,'logout',NULL,'User logged out',NULL,'2026-01-23 04:45:04'),(319,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-23 04:50:23'),(320,1,'logout',NULL,'User logged out',NULL,'2026-01-23 05:37:27'),(321,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-23 05:37:33'),(322,1,'logout',NULL,'User logged out',NULL,'2026-01-23 06:43:44'),(323,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-23 08:26:21'),(324,1,'logout',NULL,'User logged out',NULL,'2026-01-23 09:47:25'),(325,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-23 09:47:33'),(326,1,'logout',NULL,'User logged out',NULL,'2026-01-23 10:54:40'),(327,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-23 10:54:53'),(328,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-23 18:14:03'),(329,1,'logout',NULL,'User logged out',NULL,'2026-01-23 18:52:38'),(330,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-23 18:53:03'),(331,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-23 19:25:14'),(332,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-01-23 19:37:10'),(333,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-23 19:37:20'),(334,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-01-23 19:45:33'),(335,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-23 19:45:53'),(336,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-23 20:46:55'),(337,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-25 04:13:42'),(338,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-01-25 04:21:13'),(339,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-25 04:21:27'),(340,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-25 08:00:19'),(341,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-01-25 08:06:30'),(345,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-25 08:33:34'),(346,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-01-25 08:45:46'),(347,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-25 09:07:43'),(348,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-01-25 10:21:48'),(349,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-25 10:22:17'),(350,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-01-25 11:20:32'),(351,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-25 11:20:50'),(352,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-01-25 11:42:19'),(353,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-26 03:00:45'),(354,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-26 03:12:19'),(355,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-26 04:26:19'),(356,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-01-26 04:35:46'),(357,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-26 05:47:07'),(358,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-01-26 06:59:55'),(359,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-26 08:04:09'),(360,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-01-26 10:23:15'),(361,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-26 10:23:21'),(362,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-01-26 11:11:29'),(363,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-26 11:11:49'),(364,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-01-26 11:22:57'),(365,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-26 11:23:06'),(366,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-01-26 12:01:52'),(367,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-26 12:02:44'),(368,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-01-26 12:05:36'),(369,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-26 12:05:46'),(370,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-01-26 12:12:28'),(371,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-26 12:29:07'),(372,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-01-26 13:08:16'),(373,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-26 13:08:28'),(374,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-01-26 13:28:07'),(375,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-26 13:31:25'),(376,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-26 14:54:14'),(377,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-26 15:07:17'),(378,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-27 02:42:23'),(379,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-28 02:17:48'),(380,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-01-28 02:22:57'),(381,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-28 02:23:11'),(382,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-01-28 05:00:08'),(383,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-28 06:55:11'),(384,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-01-28 09:49:02'),(385,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-28 09:49:20'),(386,1,'login',NULL,'User logged in from IP: 127.0.0.1',NULL,'2026-01-28 12:15:54'),(387,1,'logout',NULL,'User logged out from IP: 127.0.0.1',NULL,'2026-01-28 12:16:52'),(390,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-01-28 12:21:02'),(393,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-28 12:39:39'),(394,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-01-28 12:46:50'),(395,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-28 15:56:45'),(396,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-01-28 17:58:12'),(397,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-29 02:17:21'),(398,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-01-29 05:51:27'),(399,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-29 14:48:08'),(400,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-01-29 15:39:45'),(401,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-29 15:39:59'),(402,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-01-29 16:42:53'),(403,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-29 16:45:40'),(404,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-01-29 18:19:10'),(405,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-29 18:19:24'),(406,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-01-29 19:03:54'),(407,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-30 02:52:00'),(408,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-01-30 03:40:30'),(409,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-30 03:40:39'),(410,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-01-30 06:39:22'),(411,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-30 10:55:34'),(412,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-01-30 11:35:20'),(413,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-30 11:37:52'),(414,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-01-30 11:49:55'),(415,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-30 11:50:48'),(416,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-01-30 12:41:38'),(417,7,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-30 12:42:03'),(418,7,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-01-30 12:45:16'),(419,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-30 12:45:21'),(420,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-01-30 12:49:25'),(421,7,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-30 12:49:39'),(422,7,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-01-30 12:49:47'),(423,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-30 12:49:53'),(424,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-01-30 13:31:19'),(425,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-31 07:14:16'),(426,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-01-31 07:49:35'),(427,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-31 07:49:43'),(428,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-31 08:14:15'),(429,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-31 08:27:18'),(430,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-01-31 08:35:30'),(431,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-01-31 08:58:12'),(432,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-02 03:59:39'),(433,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-02-02 07:24:25'),(434,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-02 11:14:00'),(435,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-02 11:33:44'),(436,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-02-02 12:19:26'),(437,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-02 18:32:14'),(438,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-03 05:05:48'),(439,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-02-03 05:22:53'),(440,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-03 05:23:00'),(441,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-02-03 05:29:36'),(442,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-03 05:29:46'),(443,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-02-03 05:31:32'),(444,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-03 05:33:42'),(445,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-02-03 05:35:25'),(446,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-03 05:36:36'),(447,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-02-03 05:37:32'),(448,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-03 05:38:46'),(449,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-02-03 05:40:06'),(450,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-03 05:40:45'),(451,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-03 09:55:25'),(452,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-02-03 10:02:56'),(453,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-03 10:52:12'),(454,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-02-03 11:40:49'),(455,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-03 18:19:50'),(456,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-03 19:25:01'),(457,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-02-03 19:28:56'),(458,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-03 19:29:20'),(459,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-02-03 19:46:56'),(460,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-03 19:49:20'),(461,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-02-03 20:29:48'),(462,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-05 16:11:45'),(463,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-02-05 20:11:03'),(464,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-06 03:15:35'),(465,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-06 05:07:38'),(466,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-06 09:48:40'),(467,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-02-06 10:07:08'),(468,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-06 10:10:25'),(469,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-02-06 10:35:15'),(470,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-06 10:35:46'),(471,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-02-06 10:55:38'),(472,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-06 10:55:54'),(473,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-02-06 11:05:41'),(474,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-06 11:05:59'),(475,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-02-06 11:33:49'),(476,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-06 11:39:05'),(477,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-06 11:47:24'),(478,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-06 13:13:59'),(479,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-07 07:44:27'),(480,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-07 19:49:56'),(481,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-08 08:02:49'),(482,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-08 08:53:23'),(483,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-09 02:50:11'),(484,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-02-09 11:09:53'),(485,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-11 06:19:57'),(486,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-12 04:31:29'),(487,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-14 03:03:14'),(488,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-02-14 03:20:10'),(489,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-14 03:20:19'),(490,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-14 03:20:59'),(491,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-02-14 06:04:49'),(492,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-14 06:05:22'),(493,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-14 06:46:12'),(494,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-02-14 11:21:17'),(495,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-15 06:29:10'),(496,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-02-15 09:55:11'),(497,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-15 09:55:22'),(498,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-17 02:35:17'),(499,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-02-17 02:52:51'),(500,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-17 02:53:01'),(501,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-02-17 05:49:38'),(502,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-17 06:04:33'),(503,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-02-17 08:35:32'),(504,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-17 09:01:56'),(505,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-19 02:31:35'),(506,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-20 04:37:34'),(507,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-20 05:02:41'),(508,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-20 08:59:25'),(509,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-23 10:11:00'),(510,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-02-23 10:52:07'),(511,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-24 04:48:12'),(512,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-02-24 06:21:49'),(513,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-24 08:30:55'),(514,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-02-24 10:15:06'),(515,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-25 05:07:56'),(516,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-02-25 08:59:20'),(517,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-25 10:02:32'),(518,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-02-25 10:06:43'),(519,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-26 02:27:06'),(520,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-02-26 09:54:47'),(521,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-27 06:13:31'),(522,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-27 06:27:36'),(523,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-27 10:09:51'),(524,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-27 10:49:21'),(525,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-02-27 10:51:43'),(526,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-02-28 02:53:20'),(527,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-02-28 09:52:30'),(528,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-03-03 10:04:01'),(529,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-03-03 11:02:15'),(530,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-03-06 06:21:34'),(531,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-03-06 10:20:05'),(532,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-03-10 10:05:57'),(533,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-03-10 10:09:10'),(534,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-03-11 03:11:52'),(535,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-03-11 10:17:49'),(536,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-03-11 10:17:58'),(537,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-03-11 10:51:32'),(538,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-03-13 04:30:26'),(539,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-03-13 05:33:30'),(540,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-03-13 06:11:50'),(541,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-03-13 06:44:44'),(542,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-03-13 09:25:04'),(543,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-03-13 10:06:56'),(544,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-03-13 10:07:06'),(545,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-03-13 10:20:44'),(546,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-03-13 10:21:00'),(547,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-03-13 10:21:50'),(548,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-03-14 04:24:44'),(549,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-03-14 10:10:18'),(550,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-03-17 03:51:32'),(551,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-03-17 06:45:05'),(552,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-03-17 09:57:22'),(553,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-03-17 10:06:52'),(554,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-03-18 06:13:34'),(555,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-03-18 07:32:09'),(556,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-04-03 04:58:29'),(557,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-04-03 05:16:01'),(558,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-04-03 05:25:28'),(559,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-04-03 05:25:41'),(560,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-04-03 06:09:13'),(561,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-04-03 06:09:47'),(562,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-04-03 06:10:07'),(563,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-04-03 11:09:32'),(564,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-04-04 03:11:16'),(565,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-04-04 12:00:19'),(566,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-04-06 06:12:19'),(567,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-04-10 02:53:46'),(568,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-04-10 06:22:07'),(569,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-04-10 09:51:48'),(570,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-04-10 09:52:08'),(571,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-04-11 09:45:16'),(572,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-04-11 09:52:27'),(573,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-04-13 10:52:52'),(574,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-04-13 13:04:30'),(575,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-04-15 02:29:00'),(576,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-04-15 07:09:35'),(577,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-04-15 08:01:53'),(578,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-04-15 09:25:27'),(579,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-04-15 09:25:46'),(580,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-04-15 12:20:56'),(581,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-04-16 02:33:21'),(582,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-04-16 10:29:33'),(583,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-04-16 10:29:54'),(584,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-04-16 11:50:44'),(585,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-04-16 11:51:12'),(586,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-04-16 11:57:40'),(587,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-04-17 02:41:20'),(588,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-04-17 09:20:30'),(589,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-04-18 03:47:39'),(590,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-04-18 12:10:10'),(591,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-04-20 10:47:14'),(592,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-04-20 11:18:41'),(593,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-04-21 04:33:07'),(594,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-04-22 04:02:10'),(595,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-04-22 11:21:09'),(596,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-04-23 05:10:06'),(597,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-04-23 07:02:08'),(598,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-04-23 19:05:02'),(599,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-04-23 19:56:13'),(600,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-04-23 20:59:55'),(601,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-05-18 08:30:12'),(602,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-06-09 18:04:22'),(603,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-06-13 18:48:45'),(604,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-06-13 19:00:23'),(605,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-06-14 09:40:40'),(606,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-06-14 10:33:43'),(607,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-06-14 10:34:03'),(608,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-06-14 13:22:32'),(609,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-06-23 16:44:46'),(610,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-06-23 18:24:06'),(611,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-06-23 18:25:07'),(612,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-06-23 18:32:18'),(613,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-06-24 03:25:51'),(614,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-06-24 12:03:47'),(615,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-06-25 02:56:56'),(616,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-06-25 11:31:27'),(617,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-07-12 12:43:50'),(618,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-07-12 12:52:21'),(619,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-07-12 12:57:36'),(620,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-07-12 17:16:47'),(621,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-07-14 14:01:28'),(622,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-07-14 17:24:48'),(623,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-07-15 08:36:07'),(624,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-07-15 11:45:24'),(625,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-07-16 03:19:05'),(626,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-07-16 10:32:32'),(627,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-07-16 10:32:49'),(628,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-07-16 11:13:05'),(629,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-07-16 11:55:57'),(630,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-07-17 02:57:04'),(631,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-07-17 06:25:47'),(632,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-07-17 06:35:53'),(633,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-07-17 06:36:00'),(634,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-07-17 08:40:26'),(635,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-07-17 09:06:26'),(637,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-07-17 11:26:21'),(638,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-07-31 03:29:11'),(639,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-07-31 10:54:21'),(640,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-08-01 03:31:14'),(641,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-08-01 11:26:50'),(642,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-08-03 05:37:12'),(643,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-08-03 06:53:05'),(644,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-08-03 11:52:22'),(645,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-08-03 12:18:39'),(646,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-08-04 06:11:13'),(647,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-08-04 11:52:30'),(648,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-08-05 06:55:41'),(649,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-08-05 09:29:32'),(650,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-08-08 03:21:17'),(651,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-08-08 11:47:46'),(652,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-08-10 16:39:59'),(653,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-08-10 17:59:21'),(654,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-08-11 02:49:13'),(655,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-08-11 08:46:09'),(656,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-08-11 09:24:01'),(657,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-08-11 12:28:05'),(658,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-08-14 02:51:36'),(659,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-08-14 11:04:01'),(660,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-08-15 04:36:41'),(661,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-08-15 04:46:25'),(662,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-09-12 06:12:38'),(663,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-09-12 06:24:07'),(664,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-09-17 04:43:58'),(665,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-09-17 05:49:45'),(666,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-10-04 03:32:07'),(667,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-10-04 03:55:30'),(668,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-10-26 09:58:50'),(669,9,'login',NULL,'User logged in from IP: ::1',NULL,'2026-10-26 10:58:46'),(670,7,'login',NULL,'User logged in from IP: ::1',NULL,'2026-10-26 10:59:29'),(671,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-10-26 11:02:47'),(672,7,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-10-26 11:16:14'),(673,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-10-26 12:13:05'),(674,9,'login',NULL,'User logged in from IP: ::1',NULL,'2026-10-27 02:42:49'),(675,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-10-27 02:49:15'),(676,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-10-27 03:02:27'),(677,9,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-10-27 03:37:05'),(678,9,'login',NULL,'User logged in from IP: ::1',NULL,'2026-10-27 03:37:18'),(679,9,'login',NULL,'User logged in from IP: ::1',NULL,'2026-10-27 06:26:41'),(680,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-10-27 11:51:41'),(681,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-10-27 11:53:01'),(682,9,'login',NULL,'User logged in from IP: ::1',NULL,'2026-10-28 06:32:27'),(683,1,'login',NULL,'User logged in from IP: ::1',NULL,'2026-10-30 08:52:51'),(684,1,'logout',NULL,'User logged out from IP: ::1',NULL,'2026-10-30 11:19:00');
/*!40000 ALTER TABLE `user_activity_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_permissions`
--

DROP TABLE IF EXISTS `user_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_permissions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `module` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `page_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `can_view` tinyint(1) DEFAULT '0',
  `can_create` tinyint(1) DEFAULT '0',
  `can_edit` tinyint(1) DEFAULT '0',
  `can_delete` tinyint(1) DEFAULT '0',
  `can_approve` tinyint(1) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_module_page` (`user_id`,`module`,`page_name`),
  CONSTRAINT `user_permissions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3873 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_permissions`
--

LOCK TABLES `user_permissions` WRITE;
/*!40000 ALTER TABLE `user_permissions` DISABLE KEYS */;
INSERT INTO `user_permissions` VALUES (2689,7,'Admin','user_permissions',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2690,7,'Admin','user_management',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2691,7,'Admin','role_permissions',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2692,7,'Admin','system_settings',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2693,7,'Admin','register',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2694,7,'Admin','admin/departments',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2695,7,'Admin','admin/roles',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2696,7,'Admin','admin/setup',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2697,7,'Admin','admin/setup/system-info',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2698,7,'Admin','admin/setup/configuration',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2699,7,'Admin','admin/setup/backup',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2700,7,'Admin','admin/setup/wizard',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2701,7,'Transport','vehicle_management',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2702,7,'Transport','vehicle_management/maintenance',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2703,7,'Transport','vehicle_routes',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2704,7,'Transport','vehicles',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2705,7,'Transport','employee_seat_allotment',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2706,7,'Transport','routes',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2707,7,'Transport','vehicle_requisition',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2708,7,'Production','production_planning',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2709,7,'Production','line_loading',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2710,7,'Production','capacity_planning',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2711,7,'Cutting','cutting_plans',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2712,7,'Cutting','bundle_generation',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2713,7,'Cutting','markers',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2714,7,'Sewing','sewing_lines',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2715,7,'Sewing','line_performance',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2716,7,'Sewing','qc_tracking',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2717,7,'Sewing','incentives',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2718,7,'Washing','wash_batch_management',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2719,7,'Washing','chemical_controls',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2720,7,'Packing','carton_management',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2721,7,'Packing','export_documents',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2722,7,'Packing','packing_plans',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2723,7,'Finance','accounts_payable',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2724,7,'Finance','accounts_receivable',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2725,7,'Finance','general_ledger',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2726,7,'HR','employee_master',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2727,7,'HR','attendance',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2728,7,'HR','payroll',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2729,7,'HR','leave_management',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2730,7,'merchandising','styles',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2731,7,'merchandising','bom',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2732,7,'merchandising','sampling',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2733,7,'merchandising','production_orders',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2734,7,'merchandising','bulk-costing',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2735,7,'merchandising','purchase_requests',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2736,7,'merchandising','transfer',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2737,7,'merchandising','buyers',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2738,7,'Procurement','purchase_orders',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2739,7,'Procurement','grn',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2740,7,'Procurement','grn_management',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2741,7,'Procurement','vendor_management',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2742,7,'Procurement','carton_booking',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2743,7,'Store Inventory','store_stock',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2744,7,'Store Inventory','stock_transfers',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2745,7,'Store Inventory','store_requisitions',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2746,7,'Visitor','visitor_log',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2747,7,'Visitor','add_visitor',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2748,7,'finance','view_finance',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2749,7,'finance','manage_accounts',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2750,7,'finance','view_accounts',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2751,7,'finance','create_voucher',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2752,7,'finance','view_vouchers',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2753,7,'finance','approve_voucher',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2754,7,'finance','view_reports',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2755,7,'master_library','View Countries',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2756,7,'master_library','Create Countries',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2757,7,'master_library','Edit Countries',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2758,7,'master_library','Delete Countries',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2759,7,'master_library','View Cities',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2760,7,'master_library','Create Cities',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2761,7,'master_library','Edit Cities',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2762,7,'master_library','Delete Cities',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2763,7,'master_library','View Banks',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2764,7,'master_library','Create Banks',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2765,7,'master_library','Edit Banks',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2766,7,'master_library','Delete Banks',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2767,7,'master_library','View Currencies',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2768,7,'master_library','Create Currencies',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2769,7,'master_library','Edit Currencies',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2770,7,'master_library','Delete Currencies',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2771,7,'master_library','View Factories',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2772,7,'master_library','Create Factories',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2773,7,'master_library','Edit Factories',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2774,7,'master_library','Delete Factories',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2775,7,'master_library','View Stores',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2776,7,'master_library','Create Stores',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2777,7,'master_library','Edit Stores',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2778,7,'master_library','Delete Stores',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2779,7,'master_library','View Racks',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2780,7,'master_library','Create Racks',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2781,7,'master_library','Edit Racks',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2782,7,'master_library','Delete Racks',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2783,7,'master_library','View Item Categories',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2784,7,'master_library','Create Item Categories',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2785,7,'master_library','Edit Item Categories',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2786,7,'master_library','Delete Item Categories',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2787,7,'master_library','View Production Floors',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2788,7,'master_library','Create Production Floors',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2789,7,'master_library','Edit Production Floors',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2790,7,'master_library','Delete Production Floors',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2791,7,'master_library','View Production Lines',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2792,7,'master_library','Create Production Lines',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2793,7,'master_library','Edit Production Lines',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2794,7,'master_library','Delete Production Lines',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2795,7,'master_library','View Master Library Dashboard',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2796,7,'master_library','Buyer Brands',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2797,7,'master_library','Product Categories',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(2798,7,'master_library','Product Departments',1,1,1,1,0,'2026-03-17 05:25:22','2026-03-17 05:25:22'),(3348,1,'Admin','user_permissions',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3349,1,'Admin','user_management',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3350,1,'Admin','role_permissions',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3351,1,'Admin','system_settings',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3352,1,'Admin','register',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3353,1,'Admin','admin/departments',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3354,1,'Admin','admin/roles',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3355,1,'Admin','admin/setup',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3356,1,'Admin','admin/setup/system-info',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3357,1,'Admin','admin/setup/configuration',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3358,1,'Admin','admin/setup/backup',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3359,1,'Admin','admin/setup/wizard',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3360,1,'Transport','vehicle_management',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3361,1,'Transport','vehicle_management/maintenance',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3362,1,'Transport','vehicle_routes',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3363,1,'Transport','vehicles',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3364,1,'Transport','employee_seat_allotment',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3365,1,'Transport','routes',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3366,1,'Transport','vehicle_requisition',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3367,1,'Production','production_planning',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3368,1,'Production','line_loading',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3369,1,'Production','capacity_planning',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3370,1,'Cutting','cutting_plans',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3371,1,'Cutting','bundle_generation',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3372,1,'Cutting','markers',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3373,1,'Sewing','sewing_lines',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3374,1,'Sewing','line_performance',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3375,1,'Sewing','qc_tracking',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3376,1,'Sewing','incentives',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3377,1,'Washing','wash_batch_management',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3378,1,'Washing','chemical_controls',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3379,1,'Packing','carton_management',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3380,1,'Packing','export_documents',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3381,1,'Packing','packing_plans',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3382,1,'Finance','accounts_payable',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3383,1,'Finance','accounts_receivable',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3384,1,'Finance','general_ledger',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3385,1,'HR','employee_master',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3386,1,'HR','attendance',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3387,1,'HR','payroll',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3388,1,'HR','leave_management',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3389,1,'merchandising','styles',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3390,1,'merchandising','bom',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3391,1,'merchandising','sampling',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3392,1,'merchandising','production_orders',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3393,1,'merchandising','bulk-costing',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3394,1,'merchandising','purchase_requests',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3395,1,'merchandising','transfer',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3396,1,'merchandising','buyers',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3397,1,'Procurement','purchase_orders',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3398,1,'Procurement','grn',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3399,1,'Procurement','grn_management',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3400,1,'Procurement','vendor_management',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3401,1,'Procurement','carton_booking',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3402,1,'Store Inventory','store_stock',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3403,1,'Store Inventory','stock_transfers',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3404,1,'Store Inventory','store_requisitions',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3405,1,'Store Inventory','Gate Passes',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3406,1,'Visitor','visitor_log',1,1,1,1,0,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3407,1,'Visitor','add_visitor',1,1,1,1,0,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3408,1,'finance','view_finance',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3409,1,'finance','manage_accounts',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3410,1,'finance','view_accounts',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3411,1,'finance','create_voucher',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3412,1,'finance','view_vouchers',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3413,1,'finance','approve_voucher',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3414,1,'finance','view_reports',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3415,1,'master_library','View Countries',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3416,1,'master_library','Create Countries',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3417,1,'master_library','Edit Countries',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3418,1,'master_library','Delete Countries',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3419,1,'master_library','View Cities',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3420,1,'master_library','Create Cities',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3421,1,'master_library','Edit Cities',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3422,1,'master_library','Delete Cities',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3423,1,'master_library','View Banks',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3424,1,'master_library','Create Banks',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3425,1,'master_library','Edit Banks',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3426,1,'master_library','Delete Banks',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3427,1,'master_library','View Currencies',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3428,1,'master_library','Create Currencies',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3429,1,'master_library','Edit Currencies',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3430,1,'master_library','Delete Currencies',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3431,1,'master_library','View Factories',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3432,1,'master_library','Create Factories',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3433,1,'master_library','Edit Factories',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3434,1,'master_library','Delete Factories',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3435,1,'master_library','View Stores',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3436,1,'master_library','Create Stores',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3437,1,'master_library','Edit Stores',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3438,1,'master_library','Delete Stores',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3439,1,'master_library','View Racks',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3440,1,'master_library','Create Racks',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3441,1,'master_library','Edit Racks',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3442,1,'master_library','Delete Racks',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3443,1,'master_library','View Item Categories',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3444,1,'master_library','Create Item Categories',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3445,1,'master_library','Edit Item Categories',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3446,1,'master_library','Delete Item Categories',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3447,1,'master_library','View Production Floors',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3448,1,'master_library','Create Production Floors',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3449,1,'master_library','Edit Production Floors',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3450,1,'master_library','Delete Production Floors',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3451,1,'master_library','View Production Lines',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3452,1,'master_library','Create Production Lines',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3453,1,'master_library','Edit Production Lines',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3454,1,'master_library','Delete Production Lines',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3455,1,'master_library','View Master Library Dashboard',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3456,1,'master_library','Buyer Brands',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3457,1,'master_library','Product Categories',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3458,1,'master_library','Product Departments',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3459,1,'master_library','View Trims Costing Template',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3460,1,'master_library','Create Trims Costing Template',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3461,1,'master_library','Edit Trims Costing Template',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3462,1,'master_library','Delete Trims Costing Template',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3463,1,'master_library','Copy Trims Costing Template',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3464,1,'master_library','View Employee Departments',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3465,1,'master_library','Create Employee Departments',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3466,1,'master_library','Edit Employee Departments',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3467,1,'master_library','Delete Employee Departments',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3468,1,'master_library','View Employee Sections',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3469,1,'master_library','Create Employee Sections',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3470,1,'master_library','Edit Employee Sections',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3471,1,'master_library','Delete Employee Sections',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3472,1,'master_library','View Employee Designations',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3473,1,'master_library','Create Employee Designations',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3474,1,'master_library','Edit Employee Designations',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3475,1,'master_library','Delete Employee Designations',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3476,1,'master_library','View Garment Sample Types',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3477,1,'master_library','Create Garment Sample Types',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3478,1,'master_library','Edit Garment Sample Types',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3479,1,'master_library','Delete Garment Sample Types',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3480,1,'master_library','View Product Natures',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3481,1,'master_library','Create Product Natures',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3482,1,'master_library','Edit Product Natures',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3483,1,'master_library','Delete Product Natures',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3484,1,'master_library','View Product Types',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3485,1,'master_library','Create Product Types',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3486,1,'master_library','Edit Product Types',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3487,1,'master_library','Delete Product Types',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3488,1,'master_library','View Garments Items',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3489,1,'master_library','Create Garments Items',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3490,1,'master_library','Edit Garments Items',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3491,1,'master_library','Delete Garments Items',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3492,1,'master_library','View UOMs',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3493,1,'master_library','Create UOMs',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3494,1,'master_library','Edit UOMs',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3495,1,'master_library','Delete UOMs',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3496,1,'master_library','View Districts',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3497,1,'master_library','Create Districts',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3498,1,'master_library','Edit Districts',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3499,1,'master_library','Delete Districts',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3500,1,'master_library','View Sub-Districts',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3501,1,'master_library','Create Sub-Districts',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3502,1,'master_library','Edit Sub-Districts',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3503,1,'master_library','Delete Sub-Districts',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3504,1,'commercial','View Sales Contracts',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3505,1,'hr','Bonus Re-process',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3506,1,'hr','Cost Center Wise Salary Process',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3507,1,'hr','Earn Leave Monthly Process',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3508,1,'hr','Earn Leave Yearly Process',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3509,1,'hr','Employee Promotion Bulk',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3510,1,'hr','Final Settlement Process',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3511,1,'hr','Fraction Month Salary Re-process',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3512,1,'hr','Holiday Allowance Process',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3513,1,'hr','Increment Entry',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3514,1,'hr','Increment Entry Bulk',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3515,1,'hr','Lay Off Employee',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3516,1,'hr','Monthly Bill Process',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3517,1,'hr','Night Allowance Process',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3518,1,'hr','Promotion Entry',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3519,1,'hr','Salary Adjustment Entry',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3520,1,'hr','Salary Period Lock',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3521,1,'hr','Tiffin Bill Process',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3522,1,'hr','Bulk Movement Entry',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3523,1,'hr','Date Attendance Transfer',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3524,1,'hr','Define Holiday',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3525,1,'hr','Define Weekend',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3526,1,'hr','Duty Roster Re-process',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3527,1,'hr','Holiday Remove',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3528,1,'hr','Manual Attendance Entry',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3529,1,'hr','Movement Register',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3530,1,'hr','OT Requisition',1,1,1,1,1,'2026-10-27 03:33:01','2026-10-27 03:33:01'),(3702,9,'Transport','vehicle_management',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3703,9,'Transport','vehicle_management/maintenance',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3704,9,'Transport','vehicle_routes',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3705,9,'Transport','vehicles',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3706,9,'Transport','employee_seat_allotment',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3707,9,'Transport','routes',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3708,9,'Transport','vehicle_requisition',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3709,9,'Production','production_planning',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3710,9,'Production','line_loading',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3711,9,'Production','capacity_planning',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3712,9,'Cutting','cutting_plans',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3713,9,'Cutting','bundle_generation',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3714,9,'Cutting','markers',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3715,9,'Sewing','sewing_lines',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3716,9,'Sewing','line_performance',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3717,9,'Sewing','qc_tracking',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3718,9,'Sewing','incentives',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3719,9,'Washing','wash_batch_management',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3720,9,'Washing','chemical_controls',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3721,9,'Packing','carton_management',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3722,9,'Packing','export_documents',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3723,9,'Packing','packing_plans',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3724,9,'Finance','accounts_payable',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3725,9,'Finance','accounts_receivable',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3726,9,'Finance','general_ledger',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3727,9,'HR','employee_master',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3728,9,'HR','attendance',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3729,9,'HR','payroll',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3730,9,'HR','leave_management',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3731,9,'merchandising','styles',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3732,9,'merchandising','bom',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3733,9,'merchandising','sampling',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3734,9,'merchandising','production_orders',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3735,9,'merchandising','bulk-costing',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3736,9,'merchandising','purchase_requests',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3737,9,'merchandising','transfer',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3738,9,'merchandising','buyers',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3739,9,'Procurement','purchase_orders',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3740,9,'Procurement','grn',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3741,9,'Procurement','grn_management',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3742,9,'Procurement','vendor_management',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3743,9,'Procurement','carton_booking',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3744,9,'Store Inventory','store_stock',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3745,9,'Store Inventory','stock_transfers',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3746,9,'Store Inventory','store_requisitions',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3747,9,'Store Inventory','Gate Passes',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3748,9,'Visitor','visitor_log',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3749,9,'Visitor','add_visitor',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3750,9,'finance','view_finance',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3751,9,'finance','manage_accounts',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3752,9,'finance','view_accounts',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3753,9,'finance','create_voucher',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3754,9,'finance','view_vouchers',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3755,9,'finance','approve_voucher',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3756,9,'finance','view_reports',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3757,9,'master_library','View Countries',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3758,9,'master_library','Create Countries',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3759,9,'master_library','Edit Countries',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3760,9,'master_library','Delete Countries',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3761,9,'master_library','View Cities',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3762,9,'master_library','Create Cities',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3763,9,'master_library','Edit Cities',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3764,9,'master_library','Delete Cities',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3765,9,'master_library','View Banks',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3766,9,'master_library','Create Banks',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3767,9,'master_library','Edit Banks',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3768,9,'master_library','Delete Banks',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3769,9,'master_library','View Currencies',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3770,9,'master_library','Create Currencies',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3771,9,'master_library','Edit Currencies',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3772,9,'master_library','Delete Currencies',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3773,9,'master_library','View Factories',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3774,9,'master_library','Create Factories',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3775,9,'master_library','Edit Factories',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3776,9,'master_library','Delete Factories',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3777,9,'master_library','View Stores',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3778,9,'master_library','Create Stores',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3779,9,'master_library','Edit Stores',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3780,9,'master_library','Delete Stores',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3781,9,'master_library','View Racks',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3782,9,'master_library','Create Racks',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3783,9,'master_library','Edit Racks',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3784,9,'master_library','Delete Racks',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3785,9,'master_library','View Item Categories',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3786,9,'master_library','Create Item Categories',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3787,9,'master_library','Edit Item Categories',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3788,9,'master_library','Delete Item Categories',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3789,9,'master_library','View Production Floors',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3790,9,'master_library','Create Production Floors',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3791,9,'master_library','Edit Production Floors',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3792,9,'master_library','Delete Production Floors',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3793,9,'master_library','View Production Lines',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3794,9,'master_library','Create Production Lines',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3795,9,'master_library','Edit Production Lines',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3796,9,'master_library','Delete Production Lines',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3797,9,'master_library','View Master Library Dashboard',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3798,9,'master_library','Buyer Brands',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3799,9,'master_library','Product Categories',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3800,9,'master_library','Product Departments',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3801,9,'master_library','View Trims Costing Template',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3802,9,'master_library','Create Trims Costing Template',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3803,9,'master_library','Edit Trims Costing Template',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3804,9,'master_library','Delete Trims Costing Template',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3805,9,'master_library','Copy Trims Costing Template',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3806,9,'master_library','View Employee Departments',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3807,9,'master_library','Create Employee Departments',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3808,9,'master_library','Edit Employee Departments',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3809,9,'master_library','Delete Employee Departments',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3810,9,'master_library','View Employee Sections',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3811,9,'master_library','Create Employee Sections',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3812,9,'master_library','Edit Employee Sections',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3813,9,'master_library','Delete Employee Sections',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3814,9,'master_library','View Employee Designations',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3815,9,'master_library','Create Employee Designations',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3816,9,'master_library','Edit Employee Designations',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3817,9,'master_library','Delete Employee Designations',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3818,9,'master_library','View Garment Sample Types',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3819,9,'master_library','Create Garment Sample Types',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3820,9,'master_library','Edit Garment Sample Types',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3821,9,'master_library','Delete Garment Sample Types',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3822,9,'master_library','View Product Natures',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3823,9,'master_library','Create Product Natures',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3824,9,'master_library','Edit Product Natures',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3825,9,'master_library','Delete Product Natures',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3826,9,'master_library','View Product Types',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3827,9,'master_library','Create Product Types',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3828,9,'master_library','Edit Product Types',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3829,9,'master_library','Delete Product Types',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3830,9,'master_library','View Garments Items',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3831,9,'master_library','Create Garments Items',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3832,9,'master_library','Edit Garments Items',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3833,9,'master_library','Delete Garments Items',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3834,9,'master_library','View UOMs',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3835,9,'master_library','Create UOMs',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3836,9,'master_library','Edit UOMs',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3837,9,'master_library','Delete UOMs',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3838,9,'master_library','View Districts',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3839,9,'master_library','Create Districts',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3840,9,'master_library','Edit Districts',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3841,9,'master_library','Delete Districts',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3842,9,'master_library','View Sub-Districts',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3843,9,'master_library','Create Sub-Districts',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3844,9,'master_library','Edit Sub-Districts',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3845,9,'master_library','Delete Sub-Districts',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3846,9,'commercial','View Sales Contracts',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3847,9,'hr','Bonus Re-process',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3848,9,'hr','Cost Center Wise Salary Process',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3849,9,'hr','Earn Leave Monthly Process',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3850,9,'hr','Earn Leave Yearly Process',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3851,9,'hr','Employee Promotion Bulk',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3852,9,'hr','Final Settlement Process',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3853,9,'hr','Fraction Month Salary Re-process',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3854,9,'hr','Holiday Allowance Process',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3855,9,'hr','Increment Entry',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3856,9,'hr','Increment Entry Bulk',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3857,9,'hr','Lay Off Employee',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3858,9,'hr','Monthly Bill Process',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3859,9,'hr','Night Allowance Process',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3860,9,'hr','Promotion Entry',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3861,9,'hr','Salary Adjustment Entry',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3862,9,'hr','Salary Period Lock',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3863,9,'hr','Tiffin Bill Process',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3864,9,'hr','Bulk Movement Entry',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3865,9,'hr','Date Attendance Transfer',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3866,9,'hr','Define Holiday',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3867,9,'hr','Define Weekend',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3868,9,'hr','Duty Roster Re-process',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3869,9,'hr','Holiday Remove',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3870,9,'hr','Manual Attendance Entry',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3871,9,'hr','Movement Register',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44'),(3872,9,'hr','OT Requisition',1,1,1,1,1,'2026-10-27 04:00:44','2026-10-27 04:00:44');
/*!40000 ALTER TABLE `user_permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `user_id` int NOT NULL AUTO_INCREMENT,
  `employee_code` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `first_name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role_id` int DEFAULT NULL,
  `department_id` int DEFAULT NULL,
  `designation` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date_of_joining` date DEFAULT NULL,
  `salary` decimal(12,2) DEFAULT NULL,
  `status` enum('active','inactive','suspended') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `employee_code` (`employee_code`),
  KEY `idx_status` (`status`),
  KEY `idx_email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,NULL,'admin','System','Administrator','admin@example.com',NULL,'$2y$10$ahl2tElejuITgZpmDtshwOh2V3YJ/geIE938/RbiHhetdLbd9aXB.',1,NULL,NULL,NULL,NULL,'active',NULL,'2026-01-04 07:02:33','2026-02-12 05:19:09'),(7,NULL,'test','User','2','test@example.com',NULL,'$2y$10$xaHX3u2Ttu6hp3CCiOzNBel34BTQqiJPTgguNSFgiZJsrV5QwwFZq',3,NULL,NULL,NULL,NULL,'active',NULL,'2026-01-30 06:12:53','2026-10-26 04:30:38'),(9,NULL,'rubel.mis','Rubel','Ahmed','rubel.mis@aptechdesingsltd.com',NULL,'$2y$10$4W7VkYLXGEtcrObf56Tak.SCziVZshQL.KRma2OQJf4rQhQR/hZQO',3,NULL,NULL,NULL,NULL,'active',NULL,'2026-10-26 04:57:59','2026-10-26 04:57:59');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `vehicle_requisitions`
--

DROP TABLE IF EXISTS `vehicle_requisitions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `vehicle_requisitions` (
  `requisition_id` int NOT NULL AUTO_INCREMENT,
  `requisition_number` varchar(30) DEFAULT NULL,
  `vehicle_id` int DEFAULT NULL,
  `requested_by` int DEFAULT NULL,
  `requisition_date` date NOT NULL,
  `purpose` varchar(200) DEFAULT NULL,
  `trip_type` varchar(20) NOT NULL DEFAULT 'official',
  `priority` varchar(10) NOT NULL DEFAULT 'medium',
  `preferred_vehicle_type` varchar(20) NOT NULL DEFAULT 'any',
  `origin_location` varchar(200) DEFAULT NULL,
  `destination_location` varchar(200) DEFAULT NULL,
  `departure_date` date DEFAULT NULL,
  `departure_time` time DEFAULT NULL,
  `return_date` date DEFAULT NULL,
  `return_time` time DEFAULT NULL,
  `estimated_distance_km` decimal(8,2) DEFAULT '0.00',
  `required_seats` int NOT NULL DEFAULT '1',
  `total_passengers` int NOT NULL DEFAULT '1',
  `passenger_names` text,
  `special_requirements` text,
  `status` enum('pending','approved','rejected','completed','cancelled') DEFAULT 'pending',
  `estimated_cost` decimal(10,2) DEFAULT '0.00',
  `approved_by` int DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `vehicle_assigned_by` int DEFAULT NULL,
  `vehicle_assigned_at` datetime DEFAULT NULL,
  `completed_by` int DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`requisition_id`),
  UNIQUE KEY `requisition_number` (`requisition_number`),
  KEY `vehicle_id` (`vehicle_id`),
  KEY `requested_by` (`requested_by`),
  KEY `approved_by` (`approved_by`),
  CONSTRAINT `vehicle_requisitions_ibfk_1` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`vehicle_id`) ON DELETE SET NULL,
  CONSTRAINT `vehicle_requisitions_ibfk_2` FOREIGN KEY (`requested_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  CONSTRAINT `vehicle_requisitions_ibfk_3` FOREIGN KEY (`approved_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vehicle_requisitions`
--

LOCK TABLES `vehicle_requisitions` WRITE;
/*!40000 ALTER TABLE `vehicle_requisitions` DISABLE KEYS */;
/*!40000 ALTER TABLE `vehicle_requisitions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `vehicle_routes`
--

DROP TABLE IF EXISTS `vehicle_routes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `vehicle_routes` (
  `route_id` int NOT NULL AUTO_INCREMENT,
  `vehicle_id` int NOT NULL,
  `route_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `from_location` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `to_location` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `distance_km` decimal(10,2) NOT NULL,
  `estimated_time` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `route_code` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `stop_locations` text COLLATE utf8mb4_unicode_ci,
  `manager_id` int DEFAULT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`route_id`),
  KEY `vehicle_id` (`vehicle_id`),
  CONSTRAINT `vehicle_routes_ibfk_1` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`vehicle_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vehicle_routes`
--

LOCK TABLES `vehicle_routes` WRITE;
/*!40000 ALTER TABLE `vehicle_routes` DISABLE KEYS */;
/*!40000 ALTER TABLE `vehicle_routes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `vehicle_routs`
--

DROP TABLE IF EXISTS `vehicle_routs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `vehicle_routs` (
  `route_id` int NOT NULL AUTO_INCREMENT,
  `vehicle_id` int NOT NULL,
  `route_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `from_location` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `to_location` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `distance_km` decimal(10,2) NOT NULL,
  `estimated_time` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `route_code` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `stop_locations` text COLLATE utf8mb4_unicode_ci,
  `manager_id` int DEFAULT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`route_id`),
  KEY `idx_vehicle_id` (`vehicle_id`),
  KEY `idx_status` (`status`),
  CONSTRAINT `vehicle_routs_ibfk_1` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`vehicle_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vehicle_routs`
--

LOCK TABLES `vehicle_routs` WRITE;
/*!40000 ALTER TABLE `vehicle_routs` DISABLE KEYS */;
INSERT INTO `vehicle_routs` VALUES (2,1,'Morning Route - Dhaka to Gazipur','Dhaka','Gazipur',35.50,'45 mins','VR001','Uttara, Banani, Mohakhali',NULL,'active','2026-01-04 10:47:17','2026-01-04 10:47:17'),(4,1,'Morning Route - Dhaka to Gazipur','Dhaka','Gazipur',35.50,'45 mins','VR001','Uttara, Banani, Mohakhali',NULL,'active','2026-01-04 10:48:57','2026-01-04 10:48:57'),(5,1,'Evening Route - Gazipur to Dhaka','Gazipur','Dhaka',35.50,'45 mins','VR002','Mohakhali, Banani, Uttara',NULL,'active','2026-01-04 10:48:57','2026-01-04 10:48:57'),(6,1,'Airport Route - Dhaka to Airport','Dhaka','Airport',20.00,'35 mins','VR003','Mohakhali, Tejgaon',NULL,'active','2026-01-04 10:48:57','2026-01-09 05:57:24'),(7,1,'Industrial Route - Dhaka to Savar','Dhaka','Savar',24.00,'40 mins','VR004','Dhanmondi, Mohammadpur, Gabtoli',NULL,'active','2026-01-04 10:48:57','2026-01-04 10:48:57'),(8,1,'Night Route - Dhaka to Narayanganj','Dhaka','Narayanganj',28.00,'50 mins','VR005','Jatrabari, Kanchpur, Siddhirganj',NULL,'active','2026-01-04 10:48:57','2026-01-04 10:48:57');
/*!40000 ALTER TABLE `vehicle_routs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `vehicle_status`
--

DROP TABLE IF EXISTS `vehicle_status`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `vehicle_status` (
  `status_id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `color_code` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT 'gray',
  PRIMARY KEY (`status_id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vehicle_status`
--

LOCK TABLES `vehicle_status` WRITE;
/*!40000 ALTER TABLE `vehicle_status` DISABLE KEYS */;
INSERT INTO `vehicle_status` VALUES (1,'Active',NULL,'green'),(2,'Maintenance',NULL,'orange'),(3,'Repair',NULL,'red'),(4,'Inactive',NULL,'gray');
/*!40000 ALTER TABLE `vehicle_status` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `vehicle_types`
--

DROP TABLE IF EXISTS `vehicle_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `vehicle_types` (
  `vehicle_type_id` int NOT NULL AUTO_INCREMENT,
  `type_name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`vehicle_type_id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vehicle_types`
--

LOCK TABLES `vehicle_types` WRITE;
/*!40000 ALTER TABLE `vehicle_types` DISABLE KEYS */;
INSERT INTO `vehicle_types` VALUES (1,'Sedan','Standard 4-door passenger car','2026-01-28 11:46:56'),(2,'SUV','Sports Utility Vehicle','2026-01-28 11:46:56'),(3,'Van','Passenger or Cargo Van','2026-01-28 11:46:56'),(4,'Truck','Cargo Truck','2026-01-28 11:46:56'),(5,'Bus','Passenger Bus','2026-01-28 11:46:56'),(6,'Motorcycle','Two-wheeled vehicle','2026-01-28 11:46:56');
/*!40000 ALTER TABLE `vehicle_types` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `vehicles`
--

DROP TABLE IF EXISTS `vehicles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `vehicles` (
  `vehicle_id` int NOT NULL AUTO_INCREMENT,
  `vehicle_number` varchar(50) DEFAULT NULL,
  `vehicle_type_id` int DEFAULT NULL,
  `registration_number` varchar(50) NOT NULL,
  `make` varchar(50) DEFAULT NULL,
  `model` varchar(50) DEFAULT NULL,
  `year` int DEFAULT NULL,
  `license_plate` varchar(50) DEFAULT NULL,
  `capacity` varchar(50) DEFAULT NULL,
  `status` int DEFAULT '1',
  `total_seats` int DEFAULT '0',
  `current_mileage` int DEFAULT '0',
  `status_legacy` enum('active','inactive','maintenance') DEFAULT 'active',
  `last_registration_date` date DEFAULT NULL,
  `registration_due_date` date DEFAULT NULL,
  `token_number` varchar(50) DEFAULT NULL,
  `last_token_renewal_date` date DEFAULT NULL,
  `token_renewal_due_date` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `image_filename` varchar(255) DEFAULT NULL,
  `vehicle_type` varchar(50) DEFAULT 'van',
  `assigned_driver` varchar(255) DEFAULT NULL,
  `payload_capacity` decimal(10,2) DEFAULT NULL,
  `load_volume` decimal(10,2) DEFAULT NULL,
  `load_length` decimal(10,2) DEFAULT NULL,
  `load_width` decimal(10,2) DEFAULT NULL,
  `load_height` decimal(10,2) DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`vehicle_id`),
  UNIQUE KEY `registration_number` (`registration_number`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vehicles`
--

LOCK TABLES `vehicles` WRITE;
/*!40000 ALTER TABLE `vehicles` DISABLE KEYS */;
INSERT INTO `vehicles` VALUES (1,'DUMMY-01',1,'DUMMY-01','Toyota','HIACE',0,'DUMMY-01',NULL,1,12,0,'active',NULL,NULL,'',NULL,NULL,'2026-01-04 10:46:20','car_placeholder.png','van','',NULL,NULL,NULL,NULL,NULL,'2026-01-28 11:52:31'),(2,'NOAH',1,'NOAH','Toyota','Noah-1',0,'NOAH',NULL,1,6,0,'active',NULL,NULL,'',NULL,NULL,'2026-01-08 04:45:35','car_placeholder.png','van',NULL,NULL,NULL,NULL,NULL,NULL,'2026-01-28 11:52:31'),(3,'000123',1,'000123','Mitsubishi','Office Bus',0,'000123',NULL,1,40,0,'active','2026-01-11','2027-01-11','TOK1234','2027-01-11','2027-01-11','2026-01-11 10:39:30',NULL,'van','Mr. Driver',NULL,NULL,NULL,NULL,NULL,'2026-01-28 11:52:31'),(4,'TEST-999-UPDATED',1,'TEST-999-UPDATED','TestMakeUpdated','TestModelUpdated',2024,'TEST-PLATE-999','15',1,0,0,'active',NULL,NULL,NULL,NULL,NULL,'2026-01-28 12:41:54',NULL,'van',NULL,NULL,NULL,NULL,NULL,NULL,'2026-01-28 12:42:41'),(5,'LAYOUT-TEST-03',5,'LAYOUT-TEST-03','','',2024,'LAYOUT-TEST-03','12',1,0,0,'active','2024-01-01','2025-01-01','TOKEN-X','2024-06-01','2025-06-01','2026-01-29 04:18:33',NULL,'van','2',NULL,NULL,NULL,NULL,NULL,'2026-01-29 04:18:33');
/*!40000 ALTER TABLE `vehicles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `vendors`
--

DROP TABLE IF EXISTS `vendors`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `vendors` (
  `vendor_id` int NOT NULL AUTO_INCREMENT,
  `vendor_code` varchar(50) NOT NULL,
  `vendor_name` varchar(200) NOT NULL,
  `vendor_type` varchar(50) DEFAULT NULL,
  `company_name` varchar(200) DEFAULT NULL,
  `contact_person` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text,
  `city` varchar(50) DEFAULT NULL,
  `province` varchar(50) DEFAULT NULL,
  `postal_code` varchar(20) DEFAULT NULL,
  `country` varchar(50) DEFAULT NULL,
  `payment_terms` text,
  `lead_time_days` int DEFAULT NULL,
  `tax_id` varchar(50) DEFAULT NULL,
  `status` enum('active','inactive','blacklisted') DEFAULT 'active',
  `notes` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`vendor_id`),
  UNIQUE KEY `vendor_code` (`vendor_code`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vendors`
--

LOCK TABLES `vendors` WRITE;
/*!40000 ALTER TABLE `vendors` DISABLE KEYS */;
INSERT INTO `vendors` VALUES (1,'YF','Y-Front',NULL,'Y-Front','Mr. Nazrul','','9876543210','','','','','','',0,'','active',NULL,'2026-01-28 00:56:39','2026-01-28 00:56:39');
/*!40000 ALTER TABLE `vendors` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `visitor_log`
--

DROP TABLE IF EXISTS `visitor_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `visitor_log` (
  `visitor_id` int NOT NULL AUTO_INCREMENT,
  `visitor_name` varchar(100) NOT NULL,
  `company` varchar(100) DEFAULT NULL,
  `purpose` varchar(200) DEFAULT NULL,
  `person_to_meet` varchar(100) DEFAULT NULL,
  `check_in_time` datetime NOT NULL,
  `check_out_time` datetime DEFAULT NULL,
  `contact_number` varchar(20) DEFAULT NULL,
  `vehicle_number` varchar(20) DEFAULT NULL,
  `remarks` text,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`visitor_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `visitor_log_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `visitor_log`
--

LOCK TABLES `visitor_log` WRITE;
/*!40000 ALTER TABLE `visitor_log` DISABLE KEYS */;
/*!40000 ALTER TABLE `visitor_log` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `visitors`
--

DROP TABLE IF EXISTS `visitors`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `visitors` (
  `id` int NOT NULL AUTO_INCREMENT,
  `visitor_id` varchar(20) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `category` varchar(50) DEFAULT 'Visitor',
  `company_name` varchar(100) DEFAULT NULL,
  `purpose` varchar(100) NOT NULL,
  `meet_person` varchar(100) NOT NULL,
  `department` varchar(100) DEFAULT NULL,
  `id_type` varchar(50) DEFAULT NULL,
  `id_number` varchar(50) DEFAULT NULL,
  `card_number` varchar(50) DEFAULT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `check_in_time` datetime DEFAULT NULL,
  `check_out_time` datetime DEFAULT NULL,
  `status` enum('Checked In','Checked Out') NOT NULL DEFAULT 'Checked In',
  `notes` text,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `visitors`
--

LOCK TABLES `visitors` WRITE;
/*!40000 ALTER TABLE `visitors` DISABLE KEYS */;
/*!40000 ALTER TABLE `visitors` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `warehouse_user_access`
--

DROP TABLE IF EXISTS `warehouse_user_access`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `warehouse_user_access` (
  `user_id` int NOT NULL,
  `warehouse_id` int NOT NULL,
  `granted_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`,`warehouse_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `vouchers`
--

DROP TABLE IF EXISTS `vouchers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `vouchers` (
  `id` int NOT NULL AUTO_INCREMENT,
  `voucher_number` varchar(50) NOT NULL,
  `voucher_type` varchar(50) NOT NULL,
  `transaction_date` date NOT NULL,
  `debit_account_id` int NOT NULL,
  `credit_account_id` int NOT NULL,
  `cost_center_id` int DEFAULT NULL,
  `amount` decimal(15,2) NOT NULL,
  `description` text,
  `status` varchar(30) NOT NULL DEFAULT 'pending_approval',
  `posted_to_gl` tinyint(1) DEFAULT '0',
  `created_by` int DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `voucher_number` (`voucher_number`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vouchers`
--

LOCK TABLES `vouchers` WRITE;
/*!40000 ALTER TABLE `vouchers` DISABLE KEYS */;
INSERT INTO `vouchers` (`id`, `voucher_number`, `voucher_type`, `transaction_date`, `debit_account_id`, `credit_account_id`, `amount`, `description`, `status`, `posted_to_gl`, `created_by`, `created_at`, `updated_at`) VALUES (1,'PV-2026-0102','Payment','2026-07-12',38,3,5400.00,'Supplier transport bills release','posted',1,1,'2026-08-11 03:28:48','2026-08-11 03:48:04'),(2,'JV-2026-0044','Journal','2026-07-12',38,21,28000.00,'Factory electricity accrual adjustments','rejected',0,1,'2026-08-11 03:28:48','2026-08-11 03:48:14'),(3,'RV-2026-0012','Receipt','2026-07-10',3,27,45000.00,'Advance payment export order #HM-9912','posted',1,1,'2026-08-11 03:28:48','2026-08-11 03:28:48'),(4,'PV-2026-0098','Payment','2026-07-08',18,3,12400.00,'Textile supplier settlement','posted',1,1,'2026-08-11 03:28:48','2026-08-11 03:28:48');
/*!40000 ALTER TABLE `vouchers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `warehouses`
--

DROP TABLE IF EXISTS `warehouses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `warehouses` (
  `warehouse_id` int NOT NULL AUTO_INCREMENT,
  `warehouse_name` varchar(100) NOT NULL,
  `warehouse_code` varchar(50) NOT NULL,
  `location` varchar(255) DEFAULT NULL,
  `capacity_units` decimal(14,2) DEFAULT NULL COMMENT 'storage capacity in stock units',
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`warehouse_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `warehouses`
--

LOCK TABLES `warehouses` WRITE;
/*!40000 ALTER TABLE `warehouses` DISABLE KEYS */;
INSERT INTO `warehouses` (`warehouse_id`, `warehouse_name`, `warehouse_code`, `location`, `status`, `created_at`) VALUES (1,'Main Warehouse','WH-001','Factory Complex A','active','2026-01-19 06:16:27');
/*!40000 ALTER TABLE `warehouses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `wash_batches`
--

DROP TABLE IF EXISTS `wash_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `wash_batches` (
  `batch_id` int NOT NULL AUTO_INCREMENT,
  `batch_number` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `order_id` int NOT NULL,
  `style_id` int NOT NULL,
  `wash_type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `recipe_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `total_quantity` int NOT NULL,
  `machine_no` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `wash_date` date NOT NULL,
  `start_time` time DEFAULT NULL,
  `washing_line` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `supervisor_id` int DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` int DEFAULT NULL,
  `status` enum('pending','in_progress','completed','washing','extracting','drying','qc_passed','qc_failed') COLLATE utf8mb4_unicode_ci DEFAULT 'pending',
  `completed_quantity` int DEFAULT '0',
  `rejection_quantity` int DEFAULT '0',
  `actual_completion_date` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`batch_id`),
  UNIQUE KEY `uq_wash_batches_batch_number` (`batch_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `wash_batches`
--

LOCK TABLES `wash_batches` WRITE;
/*!40000 ALTER TABLE `wash_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `wash_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `wash_chemicals`
--

DROP TABLE IF EXISTS `wash_chemicals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `wash_chemicals` (
  `chemical_id` int NOT NULL AUTO_INCREMENT,
  `batch_id` int NOT NULL,
  `chemical_name` varchar(100) NOT NULL,
  `quantity` decimal(10,2) NOT NULL,
  `unit` varchar(20) NOT NULL,
  PRIMARY KEY (`chemical_id`),
  KEY `batch_id` (`batch_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `wash_chemicals`
--

LOCK TABLES `wash_chemicals` WRITE;
/*!40000 ALTER TABLE `wash_chemicals` DISABLE KEYS */;
/*!40000 ALTER TABLE `wash_chemicals` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `wash_qc_logs`
--

DROP TABLE IF EXISTS `wash_qc_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `wash_qc_logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `batch_id` int DEFAULT NULL,
  `batch_number` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `shade_status` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT 'pass',
  `ph_level` decimal(4,2) DEFAULT '7.00',
  `shrinkage_status` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT 'pass',
  `inspector_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `qc_date` date DEFAULT NULL,
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `wash_qc_logs`
--

LOCK TABLES `wash_qc_logs` WRITE;
/*!40000 ALTER TABLE `wash_qc_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `wash_qc_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `wash_recipes`
--

DROP TABLE IF EXISTS `wash_recipes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `wash_recipes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `recipe_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `wash_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `temp_c` int DEFAULT '40',
  `duration_mins` int DEFAULT '30',
  `liquor_ratio` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT '1:10',
  `chemical_formula` text COLLATE utf8mb4_unicode_ci,
  `instructions` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `wash_recipes`
--

LOCK TABLES `wash_recipes` WRITE;
/*!40000 ALTER TABLE `wash_recipes` DISABLE KEYS */;
/*!40000 ALTER TABLE `wash_recipes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Final view structure for view `sales_contract_details`
--

/*!50001 DROP VIEW IF EXISTS `sales_contract_details`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `sales_contract_details` AS select `so`.`so_id` AS `so_id`,`so`.`so_no` AS `contract_no`,`so`.`customer_id` AS `customer_id`,`so`.`order_date` AS `contract_date`,`so`.`delivery_date` AS `contract_delivery_date`,`so`.`reference_no` AS `reference_no`,`so`.`attention_to` AS `attention_to`,`so`.`shipping_address` AS `shipping_address`,`so`.`billing_address` AS `billing_address`,`so`.`terms_conditions` AS `terms_conditions`,`so`.`currency` AS `currency`,`so`.`status` AS `status`,`so`.`contract_type` AS `contract_type`,`so`.`total_production_orders` AS `total_production_orders`,`so`.`grand_total` AS `contract_value`,`c`.`customer_name` AS `customer_name`,`c`.`customer_code` AS `customer_code`,count(`sc`.`po_id`) AS `linked_production_orders`,sum(`sc`.`line_total`) AS `total_po_value`,group_concat(distinct `po`.`po_number` order by `po`.`po_number` ASC separator ', ') AS `production_order_numbers` from (((`sales_orders` `so` left join `customers` `c` on((`so`.`customer_id` = `c`.`customer_id`))) left join `sales_contract_production_orders` `sc` on((`so`.`so_id` = `sc`.`so_id`))) left join `production_orders` `po` on((`sc`.`po_id` = `po`.`po_id`))) group by `so`.`so_id` */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-10 21:58:09
