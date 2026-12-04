-- MySQL dump 10.13  Distrib 8.4.3, for Win64 (x86_64)
--
-- Host: localhost    Database: modhupur_db
-- ------------------------------------------------------
-- Server version	8.4.3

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
-- Table structure for table `admins`
--

DROP TABLE IF EXISTS `admins`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `admins` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `full_name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admins`
--

LOCK TABLES `admins` WRITE;
/*!40000 ALTER TABLE `admins` DISABLE KEYS */;
INSERT INTO `admins` VALUES (1,'admin','মাইনুল ইসলাম (অ্যাডমিন)','$2y$10$WhTlotZHVAwmxqROgZeWFuNLC6.mTx1XBpcdfEFY0j.eJrGMAvmY2','2026-12-04 09:01:14');
/*!40000 ALTER TABLE `admins` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bkash_transactions`
--

DROP TABLE IF EXISTS `bkash_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bkash_transactions` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `payment_id` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `invoice_number` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `project_id` int unsigned NOT NULL,
  `member_name` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `trx_id` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `customer_msisdn` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('Initiated','Completed','Failed','Cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Initiated',
  `error_code` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `error_message` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contribution_id` int unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_payment_id` (`payment_id`),
  KEY `idx_invoice` (`invoice_number`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bkash_transactions`
--

LOCK TABLES `bkash_transactions` WRITE;
/*!40000 ALTER TABLE `bkash_transactions` DISABLE KEYS */;
INSERT INTO `bkash_transactions` VALUES (1,'TR0011Xjp15Qg1796377898943','MD_1796377897_7534',1,'Mynul','01709095666',100.00,NULL,NULL,NULL,'Initiated',NULL,NULL,NULL,'2026-12-04 09:51:38','2026-12-04 09:51:38'),(2,'TR0011udNUAQT1796399631133','MD_1796399630_1168',1,'Mynul','01716879925',500.00,NULL,NULL,NULL,'Initiated',NULL,NULL,NULL,'2026-12-04 15:53:51','2026-12-04 15:53:51'),(3,'TR0011EP8xoMB1796399884272','MD_1796399883_9113',1,'Mynul','01716879925',500.00,NULL,NULL,NULL,'Initiated',NULL,NULL,NULL,'2026-12-04 15:58:04','2026-12-04 15:58:04');
/*!40000 ALTER TABLE `bkash_transactions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `contributions`
--

DROP TABLE IF EXISTS `contributions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `contributions` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `project_id` int unsigned NOT NULL,
  `serial_no` int unsigned NOT NULL DEFAULT '0',
  `member_name` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `status` enum('জমা','বকেয়া') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'বকেয়া',
  `phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payment_method` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `trx_id` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `source` enum('admin','online') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'admin',
  `approval_status` enum('অনুমোদিত','অপেক্ষমাণ','বাতিল') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'অনুমোদিত',
  `paid_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_project_status` (`project_id`,`status`),
  CONSTRAINT `fk_contributions_project` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=41 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `contributions`
--

LOCK TABLES `contributions` WRITE;
/*!40000 ALTER TABLE `contributions` DISABLE KEYS */;
INSERT INTO `contributions` VALUES (1,1,1,'মোঃ মাহবুব (মাবুল)',500.00,'জমা',NULL,NULL,NULL,NULL,'admin','অনুমোদিত','2026-12-04','2026-12-04 09:06:14','2026-12-04 09:06:14'),(2,1,2,'হাফেজ আব্দুল আলিম',500.00,'বকেয়া',NULL,NULL,NULL,NULL,'admin','অনুমোদিত','2026-12-04','2026-12-04 09:06:14','2026-12-04 09:59:10'),(3,1,3,'মোঃ আইয়ুব আলী',1000.00,'বকেয়া',NULL,NULL,NULL,NULL,'admin','অনুমোদিত','2026-12-04','2026-12-04 09:06:14','2026-12-04 09:59:10'),(4,1,4,'মোঃ মিঠু',500.00,'বকেয়া',NULL,NULL,NULL,NULL,'admin','অনুমোদিত','2026-12-04','2026-12-04 09:06:14','2026-12-04 09:59:10'),(5,1,5,'মোঃ রতন',500.00,'বকেয়া',NULL,NULL,NULL,NULL,'admin','অনুমোদিত','2026-12-04','2026-12-04 09:06:14','2026-12-04 09:59:10'),(6,1,6,'মোঃ মোস্তফা',500.00,'বকেয়া',NULL,NULL,NULL,NULL,'admin','অনুমোদিত','2026-12-04','2026-12-04 09:06:14','2026-12-04 09:59:10'),(7,1,7,'মোঃ সেলিম হোসেন সুইট',500.00,'বকেয়া',NULL,NULL,NULL,NULL,'admin','অনুমোদিত','2026-12-04','2026-12-04 09:06:14','2026-12-04 09:59:10'),(8,1,8,'মোঃ রজব আলী',100.00,'জমা',NULL,NULL,NULL,NULL,'admin','অনুমোদিত','2026-12-04','2026-12-04 09:06:14','2026-12-04 09:21:43'),(9,1,9,'মোঃ আব্দুল আউয়াল',500.00,'বকেয়া',NULL,NULL,NULL,NULL,'admin','অনুমোদিত','2026-12-04','2026-12-04 09:06:14','2026-12-04 09:59:10'),(10,1,10,'মোঃ মানিক হোসেন',200.00,'জমা',NULL,NULL,NULL,NULL,'admin','অনুমোদিত','2026-12-04','2026-12-04 09:06:14','2026-12-04 09:21:43'),(11,1,11,'মোঃ মিজানুর রহমান মিলন',1000.00,'বকেয়া',NULL,NULL,NULL,NULL,'admin','অনুমোদিত','2026-12-04','2026-12-04 09:06:14','2026-12-04 09:59:10'),(12,1,12,'মোঃ শহীদুল্লাহ',200.00,'বকেয়া',NULL,NULL,NULL,NULL,'admin','অনুমোদিত','2026-12-04','2026-12-04 09:06:14','2026-12-04 09:59:10'),(13,1,13,'মোঃ আল মাহমুদ',200.00,'বকেয়া',NULL,NULL,NULL,NULL,'admin','অনুমোদিত','2026-12-04','2026-12-04 09:06:14','2026-12-04 09:59:10'),(14,1,14,'মোঃ বাবু (বিলপাড়া)',100.00,'বকেয়া',NULL,NULL,NULL,NULL,'admin','অনুমোদিত','2026-12-04','2026-12-04 09:06:14','2026-12-04 09:59:10'),(15,1,15,'মোঃ তারিকুল ইসলাম',1000.00,'বকেয়া',NULL,NULL,NULL,NULL,'admin','অনুমোদিত','2026-12-04','2026-12-04 09:06:14','2026-12-04 09:59:10'),(16,1,16,'মোঃ শিহাব',1000.00,'বকেয়া',NULL,NULL,NULL,NULL,'admin','অনুমোদিত','2026-12-04','2026-12-04 09:06:14','2026-12-04 09:59:10'),(17,1,17,'মোঃ রাসেল',500.00,'বকেয়া',NULL,NULL,NULL,NULL,'admin','অনুমোদিত','2026-12-04','2026-12-04 09:06:14','2026-12-04 09:59:10'),(18,1,18,'মোঃ রুমন',500.00,'বকেয়া',NULL,NULL,NULL,NULL,'admin','অনুমোদিত','2026-12-04','2026-12-04 09:06:14','2026-12-04 09:59:10'),(19,1,19,'মোঃ চাঁদ আলী',500.00,'বকেয়া',NULL,NULL,NULL,NULL,'admin','অনুমোদিত','2026-12-04','2026-12-04 09:06:14','2026-12-04 09:59:10'),(20,1,20,'মোঃ রমজান আলী',1000.00,'বকেয়া',NULL,NULL,NULL,NULL,'admin','অনুমোদিত','2026-12-04','2026-12-04 09:06:14','2026-12-04 09:59:10'),(21,1,21,'মোঃ সাইদুল হোসেন',500.00,'বকেয়া',NULL,NULL,NULL,NULL,'admin','অনুমোদিত','2026-12-04','2026-12-04 09:06:14','2026-12-04 09:59:10'),(22,1,22,'মোঃ হালিম',100.00,'বকেয়া',NULL,NULL,NULL,NULL,'admin','অনুমোদিত','2026-12-04','2026-12-04 09:06:14','2026-12-04 09:59:10'),(23,1,23,'মোঃ মাসুদ (ডাক্তার)',1000.00,'বকেয়া',NULL,NULL,NULL,NULL,'admin','অনুমোদিত','2026-12-04','2026-12-04 09:06:14','2026-12-04 09:59:10'),(24,1,24,'মোঃ মালেক',500.00,'বকেয়া',NULL,NULL,NULL,NULL,'admin','অনুমোদিত','2026-12-04','2026-12-04 09:06:14','2026-12-04 09:59:10'),(25,1,25,'মোঃ সেকেন্দার',100.00,'বকেয়া',NULL,NULL,NULL,NULL,'admin','অনুমোদিত','2026-12-04','2026-12-04 09:06:14','2026-12-04 09:59:10'),(26,1,26,'মোঃ আব্দুল জলিল',500.00,'বকেয়া',NULL,NULL,NULL,NULL,'admin','অনুমোদিত','2026-12-04','2026-12-04 09:06:14','2026-12-04 09:59:10'),(27,1,27,'মোঃ টুটুল',200.00,'বকেয়া',NULL,NULL,NULL,NULL,'admin','অনুমোদিত','2026-12-04','2026-12-04 09:06:14','2026-12-04 09:59:10'),(28,1,28,'মোঃ আব্দুস সাত্তার',100.00,'বকেয়া',NULL,NULL,NULL,NULL,'admin','অনুমোদিত','2026-12-04','2026-12-04 09:06:14','2026-12-04 09:59:10'),(29,1,29,'মোঃ আব্দুস সালাম (সাংবাদিক)',1000.00,'বকেয়া',NULL,NULL,NULL,NULL,'admin','অনুমোদিত','2026-12-04','2026-12-04 09:06:14','2026-12-04 09:59:10'),(30,1,30,'মোঃ মাইনুল ইসলাম',1000.00,'বকেয়া',NULL,NULL,NULL,NULL,'admin','অনুমোদিত','2026-12-04','2026-12-04 09:06:14','2026-12-04 09:59:10'),(31,1,31,'মোঃ হাবিব সজীব',1000.00,'বকেয়া',NULL,NULL,NULL,NULL,'admin','অনুমোদিত','2026-12-04','2026-12-04 09:06:14','2026-12-04 09:59:10'),(32,1,32,'মোঃ মারুফ',500.00,'জমা',NULL,NULL,NULL,NULL,'admin','অনুমোদিত','2026-12-04','2026-12-04 09:06:14','2026-12-04 09:06:14'),(33,1,33,'মোঃ শাহরিয়ার অন্তর',500.00,'বকেয়া',NULL,NULL,NULL,NULL,'admin','অনুমোদিত','2026-12-04','2026-12-04 09:06:14','2026-12-04 09:59:10'),(34,1,34,'মোঃ আব্দুল গাফফার',500.00,'বকেয়া',NULL,NULL,NULL,NULL,'admin','অনুমোদিত','2026-12-04','2026-12-04 09:06:14','2026-12-04 09:59:10'),(35,1,35,'মোঃ রাকিব',500.00,'বকেয়া',NULL,NULL,NULL,NULL,'admin','অনুমোদিত','2026-12-04','2026-12-04 09:06:14','2026-12-04 09:59:10');
/*!40000 ALTER TABLE `contributions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `expenses`
--

DROP TABLE IF EXISTS `expenses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `expenses` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `project_id` int unsigned NOT NULL,
  `title` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `expense_date` date NOT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_expense_project` (`project_id`),
  CONSTRAINT `fk_expenses_project` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `expenses`
--

LOCK TABLES `expenses` WRITE;
/*!40000 ALTER TABLE `expenses` DISABLE KEYS */;
/*!40000 ALTER TABLE `expenses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `projects`
--

DROP TABLE IF EXISTS `projects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `projects` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `short_title` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `category` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'উন্নয়ন কর্মকাণ্ড',
  `description` text COLLATE utf8mb4_unicode_ci,
  `target_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `status` enum('চলমান','সম্পন্ন','পরিকল্পিত') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'চলমান',
  `implementation_stage` tinyint unsigned NOT NULL DEFAULT '1',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `projects`
--

LOCK TABLES `projects` WRITE;
/*!40000 ALTER TABLE `projects` DISABLE KEYS */;
INSERT INTO `projects` VALUES (1,'রাস্তায় সিসি ক্যামেরা স্থাপন প্রকল্প','সিসি ক্যামেরা','নিরাপত্তা ও সিসি ক্যামেরা','মধুপুর দক্ষিণপাড়া, পাবনা এলাকার গুরুত্বপূর্ণ রাস্তা ও মোড়গুলোতে সিসি ক্যামেরা স্থাপন এবং রক্ষণাবেক্ষণ কার্যক্রম।',30000.00,'চলমান',1,'2026-12-04 09:01:14');
/*!40000 ALTER TABLE `projects` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `site_settings`
--

DROP TABLE IF EXISTS `site_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `site_settings` (
  `setting_key` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `setting_value` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `site_settings`
--

LOCK TABLES `site_settings` WRITE;
/*!40000 ALTER TABLE `site_settings` DISABLE KEYS */;
INSERT INTO `site_settings` VALUES ('area_name','মধুপুর দক্ষিণপাড়া, পাবনা','2026-12-04 09:01:14'),('auto_approve_online','0','2026-12-04 09:25:54'),('payment_info','বিকাশ / নগদ (পার্সোনাল): অনুগ্রহ করে তহবিল সংগ্রাহকের নম্বরে সেন্ড মানি করে নিচের ফর্মে ট্রানজ্যাকশন আইডি দিন।','2026-12-04 09:25:54'),('site_subtitle','এলাকার সার্বিক উন্নয়ন কর্মকাণ্ডে স্বচ্ছ তহবিল ব্যবস্থাপনা','2026-12-04 09:25:54'),('site_title','মধুপুর দক্ষিণপাড়া উন্নয়ন তহবিল','2026-12-04 09:25:54');
/*!40000 ALTER TABLE `site_settings` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-04 22:24:23
