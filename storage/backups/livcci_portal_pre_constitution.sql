-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: livcci_portal
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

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
-- Table structure for table `business_payments`
--

DROP TABLE IF EXISTS `business_payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business_payments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `profile_id` bigint(20) unsigned NOT NULL,
  `invoice_id` bigint(20) unsigned DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `payment_method` varchar(50) NOT NULL,
  `gateway` varchar(30) NOT NULL DEFAULT 'manual',
  `gateway_reference` varchar(255) DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'verified',
  `reference` varchar(255) DEFAULT NULL,
  `receipt_pdf_path` varchar(255) DEFAULT NULL,
  `proof_of_payment_path` varchar(255) DEFAULT NULL,
  `gateway_payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`gateway_payload`)),
  `verified_by` bigint(20) unsigned DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `reference_number` varchar(255) DEFAULT NULL,
  `payment_date` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `business_payments_gateway_reference_unique` (`gateway_reference`),
  KEY `business_payments_profile_id_foreign` (`profile_id`),
  KEY `business_payments_invoice_id_foreign` (`invoice_id`),
  KEY `business_payments_verified_by_foreign` (`verified_by`),
  KEY `business_payments_gateway_index` (`gateway`),
  KEY `business_payments_status_index` (`status`),
  CONSTRAINT `business_payments_invoice_id_foreign` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE SET NULL,
  CONSTRAINT `business_payments_profile_id_foreign` FOREIGN KEY (`profile_id`) REFERENCES `business_profiles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `business_payments_verified_by_foreign` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business_payments`
--

LOCK TABLES `business_payments` WRITE;
/*!40000 ALTER TABLE `business_payments` DISABLE KEYS */;
INSERT INTO `business_payments` VALUES (1,1,NULL,18000.00,'Cash','manual',NULL,'verified',NULL,'receipts/profile-1-payment-1.pdf',NULL,NULL,NULL,NULL,NULL,NULL,'2026-06-24','2026-06-24 03:06:24','2026-06-24 03:06:31'),(2,2,NULL,1800.00,'Bank Transfer','manual',NULL,'verified',NULL,'receipts/profile-2-payment-2.pdf',NULL,NULL,NULL,NULL,NULL,NULL,'2026-07-07','2026-07-07 05:11:20','2026-07-07 05:11:21');
/*!40000 ALTER TABLE `business_payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `business_profiles`
--

DROP TABLE IF EXISTS `business_profiles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `business_profiles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `company_name` varchar(255) NOT NULL,
  `slug` varchar(255) DEFAULT NULL,
  `member_type` varchar(255) NOT NULL,
  `member_category` varchar(255) NOT NULL,
  `business_activities` text DEFAULT NULL,
  `membership_type` enum('Corporate','Ordinary','Associate','Cooperative') DEFAULT NULL,
  `annual_fee` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_paid` decimal(12,2) NOT NULL DEFAULT 0.00,
  `invoice_pdf_path` varchar(255) DEFAULT NULL,
  `proof_of_payment_path` varchar(255) DEFAULT NULL,
  `document_paths` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'JSON storage for certificate uploads' CHECK (json_valid(`document_paths`)),
  `tpin` varchar(255) NOT NULL,
  `pacra_reg_no` varchar(255) DEFAULT NULL,
  `short_description` text NOT NULL,
  `industry_sector` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `contact_email` varchar(255) NOT NULL,
  `phone` varchar(255) NOT NULL,
  `address` text DEFAULT NULL,
  `owner_director_name` varchar(255) DEFAULT NULL,
  `owner_director_phone` varchar(255) DEFAULT NULL,
  `contact_person_name` varchar(255) DEFAULT NULL,
  `contact_person_phone` varchar(255) DEFAULT NULL,
  `business_reg_number` varchar(255) DEFAULT NULL,
  `napsa_reg_number` varchar(255) DEFAULT NULL,
  `wcfcb_number` varchar(255) DEFAULT NULL,
  `number_of_employees` int(10) unsigned DEFAULT NULL,
  `annual_turnover` decimal(15,2) DEFAULT NULL,
  `website_url` varchar(255) DEFAULT NULL,
  `social_links` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`social_links`)),
  `logo_url` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'pending',
  `is_active` tinyint(1) NOT NULL DEFAULT 0,
  `last_payment_date` date DEFAULT NULL,
  `subscription_expiry` date DEFAULT NULL,
  `membership_id` varchar(255) DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `business_profiles_membership_id_unique` (`membership_id`),
  UNIQUE KEY `business_profiles_slug_unique` (`slug`),
  KEY `business_profiles_user_id_foreign` (`user_id`),
  CONSTRAINT `business_profiles_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business_profiles`
--

LOCK TABLES `business_profiles` WRITE;
/*!40000 ALTER TABLE `business_profiles` DISABLE KEYS */;
INSERT INTO `business_profiles` VALUES (1,3,'ORI STUDIO limited','ori-studio-limited','Corporate','Category A: Up to 10 employees','[\"Software Development\",\"IT Support & Networking\",\"Graphic Design\",\"Photography & Video\",\"Digital Marketing\",\"Printing & Stationery\"]',NULL,1800.00,18000.00,'invoices/profile-1-20260624045732.pdf',NULL,'{\"certificate_of_incorporation\":\"documents\\/WFBETTuBNYOz84SGzS8wOFEGePGUGk3Kqwq1bY9M.pdf\",\"tpin_certificate\":\"documents\\/meJQgKC4i5D8zRAX2jwoTkrSneSkj6QfIBg81bVW.pdf\",\"zra_tax_clearance\":\"documents\\/D3Do07jhCmnQJrDDKuRSpAYNq7pxbGWIRTBT14Qf.pdf\",\"company_profile\":\"documents\\/EOh2k7T7FLLUQA1Fc2eaduVUmAO3Qiuqm8vaZsa8.pdf\"}','1234567890','123456789009','We blend cutting-edge technology with strategic marketing to create digital experiences that captivate audiences and drive business growth.','IT & Creative Media',NULL,'thinker.net01@gmail.com','+260772640546','10A Off Natwange Road','Kabamba Mutale','+260772640546','Bracious Mukuka','+260974802824','ORI STUDIO limited',NULL,NULL,3,500000.00,'https://oristudiozm.com/','[]','/storage/logos/s3v3SIq6nShGKw0dnqyvNckwDpYWH8jDK3ogNS9d.png','2026-06-24 02:57:32','2026-06-24 11:02:23','approved',1,'2026-06-24','2027-06-24',NULL,NULL),(2,6,'Mexxy Express Services Limited','mexxy-express-services-limited','Ordinary','Category A: Up to 10 employees','[\"Graphic Design\",\"Photography & Video\",\"Printing & Stationery\",\"Brand Strategy\",\"Digital Marketing\"]',NULL,1800.00,1800.00,'invoices/profile-2-20260707070840.pdf',NULL,'{\"certificate_of_incorporation\":\"documents\\/SLUlPK4jhZ1nji5JcscOnJJLQOlYX0P0s277dpHB.pdf\",\"tpin_certificate\":\"documents\\/SroMNCfLRgsAJiIncAulj0s5O7NNRnYsEyU9Hhjh.pdf\",\"zra_tax_clearance\":\"documents\\/UPqpkOBTqg2emslV1Gvg5yYku3zMYNNKQqCbJUR6.pdf\",\"company_profile\":\"documents\\/e97xdAFh4rba6z7PX66JMetrhOmj9TX4uCdbnrXa.pdf\"}','1111111111','111111111111','Mexxy Express Services Limited is a Zambian company based in Livingstone, committed to delivering','IT & Creative Media',NULL,'mexxyexpress22@gmail.com','+260976466263','Notti Broad','ALEX MUKETOI','+260976466263',NULL,NULL,NULL,NULL,NULL,5,500000.00,NULL,'[]','/storage/logos/WsyK7q0ugvgd6GGmI0WoAzBMZaV8cJFC6hPKwYOA.png','2026-07-07 05:08:40','2026-07-07 05:11:42','approved',1,'2026-07-07','2027-07-07',NULL,NULL),(3,8,'Thinker Creative Studio','thinker-creative-studio','Corporate','Category A: Up to 10 employees','[\"IT Support & Networking\",\"Digital Marketing\",\"Cybersecurity Services\",\"Telecommunications\",\"Software Development\",\"Web & App Hosting\"]',NULL,1800.00,0.00,'invoices/profile-3-20261204064714.pdf',NULL,'{\"certificate_of_incorporation\":\"documents\\/BFx6ka9su1QwYv6kDwDIjUMFDV94DRbMvoItmlkn.png\",\"tpin_certificate\":\"documents\\/WEA5b7NSoJqFTK22o1tMw7CWzeFokLAkwjVf8rIN.png\",\"zra_tax_clearance\":\"documents\\/jhUNWJ8HZX2qGxGkrAKhV9in1P9YSUuNVSiFpHCA.png\",\"company_profile\":\"documents\\/qOL0NBgeYZKYoVGLf6tFt7K9PcaA0tY2X6kPkpUU.pdf\"}','1002445978','120251026361','Thinker Creative Studio is an information technology company specializing in software development, IT infrastructure management, cybersecurity, and technology consulting. We help businesses design, implement, and maintain reliable digital systems that improve efficiency, protect data, and support growth. Through tailored software solutions, cloud services, and ongoing technical support, we deliver scalable technology strategies built around each client\'s operational needs.','IT & Creative Media',NULL,'oristudio.01@gmail.com','+260976085160','SHOP 5','Kabamba Mutale','+260977757184',NULL,NULL,'120251026361',NULL,NULL,4,500000.00,'https://livcci.org/','[]','/storage/logos/BPnVQ6TJ5bLJ6RgHFSc0unSXDJSlEtpZ8otysj7m.png','2026-12-04 04:41:42','2026-12-04 06:07:40','pending',0,'2026-12-04','2027-12-04',NULL,NULL);
/*!40000 ALTER TABLE `business_profiles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache_locks`
--

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `chamber_events`
--

DROP TABLE IF EXISTS `chamber_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `chamber_events` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `type` varchar(255) NOT NULL,
  `event_date` date DEFAULT NULL,
  `event_end_date` date DEFAULT NULL,
  `description` text NOT NULL,
  `image_url` varchar(255) DEFAULT NULL,
  `external_link` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `chamber_events`
--

LOCK TABLES `chamber_events` WRITE;
/*!40000 ALTER TABLE `chamber_events` DISABLE KEYS */;
INSERT INTO `chamber_events` VALUES (1,'2026 SME DAY EXHIBITION','Expo','2026-06-25',NULL,'Only 10 days left to secure your FREE spot at the 2026 SME & Cooperative Day Exhibition! Showcase your business to Livingstone alongside the Ministry of SMEs and LivCCI. Spaces are filling up fast.','events/NH3GxEn7OEVPxURUlKb857nPyzMapSVoeX5Rq0r1.png','https://oristudiozm.com/exhibit','2026-06-24 20:04:13','2026-06-24 20:04:13'),(2,'PUBLIC DIALOGUE: GF-CCM ZAMBIA','Workshop','2026-07-07','2026-07-10','The Global Fund Country Coordinating Mechanism Zambia (GF-CCM Zambia) will be holding a provincial dialogue and consensus-building meeting from 6th to 10th July, 2026 in\r\nLivingstone, Southern Province.\r\nThe purpose of this stakeholder consultation is to obtain feedback for current and future grant cycles. The specific objectives are:\r\n- To provide updates on the GF-CCM Zambia.\r\n- To highlight NAC\'s role in the HIV response.\r\n- To review disease program implementation.\r\n- To assess the quality of healthcare services.','events/vFmCMVlz283bnLBD8Elh2bzWlJ6nsy5iErjSbtu6.jpg','https://www.theglobalfund.org/en/','2026-07-07 04:54:43','2026-07-07 04:54:43');
/*!40000 ALTER TABLE `chamber_events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `failed_jobs`
--

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `invoices`
--

DROP TABLE IF EXISTS `invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `invoices` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `profile_id` bigint(20) unsigned NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `status` enum('Unpaid','Paid') NOT NULL DEFAULT 'Unpaid',
  `invoice_number` varchar(255) NOT NULL,
  `due_date` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoices_invoice_number_unique` (`invoice_number`),
  KEY `invoices_profile_id_foreign` (`profile_id`),
  CONSTRAINT `invoices_profile_id_foreign` FOREIGN KEY (`profile_id`) REFERENCES `business_profiles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoices`
--

LOCK TABLES `invoices` WRITE;
/*!40000 ALTER TABLE `invoices` DISABLE KEYS */;
INSERT INTO `invoices` VALUES (1,1,1800.00,'Paid','INV-2026-001','2026-07-24','2026-06-24 02:57:32','2026-06-24 11:02:23'),(2,2,1800.00,'Paid','INV-2026-002','2026-08-06','2026-07-07 05:08:40','2026-07-07 05:10:34'),(3,3,1800.00,'Unpaid','INV-2026-003','2027-01-03','2026-12-04 04:41:42','2026-12-04 07:31:58');
/*!40000 ALTER TABLE `invoices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `job_batches`
--

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jobs`
--

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=34 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_03_09_125351_create_business_profiles_table',1),(5,'2026_03_09_150002_add_is_admin_to_users_table',1),(6,'2026_03_09_150042_add_status_to_business_profiles_table',1),(7,'2026_03_09_150059_create_chamber_events_table',1),(8,'2026_03_09_181007_add_member_fields_to_business_profiles_table',1),(9,'2026_03_09_193934_add_image_to_chamber_events_table',1),(10,'2026_03_10_000001_add_external_link_to_chamber_events_table',1),(11,'2026_03_11_103637_drop_phone_number_from_business_profiles_table',1),(12,'2026_03_11_120000_add_soft_deletes_to_business_profiles_table',1),(13,'2026_03_11_140000_create_site_contents_table',1),(14,'2026_03_12_000001_add_membership_fields_to_business_profiles_table',1),(15,'2026_03_12_000002_create_invoices_table',1),(16,'2026_03_12_000003_create_settings_table',1),(17,'2026_03_12_000004_add_business_activities_to_business_profiles_table',1),(18,'2026_03_12_000005_create_business_payments_table',1),(19,'2026_03_12_000006_add_is_active_to_business_profiles_table',1),(20,'2026_03_12_000007_add_financial_health_columns_to_business_profiles_table',1),(21,'2026_03_12_000008_add_reference_to_business_payments_table',1),(22,'2026_03_12_000009_add_financial_document_paths_to_profiles_and_payments',1),(23,'2026_03_12_000010_add_social_links_to_business_profiles_table',1),(24,'2026_03_13_203500_add_role_to_users_table',1),(25,'2026_03_14_084717_add_google_fields_to_users_table',1),(26,'2026_03_14_090000_add_slug_and_proof_of_payment_to_business_profiles_table',1),(27,'2026_06_09_120000_add_document_paths_to_business_profiles_table',1),(28,'2026_06_23_000001_add_application_fields_to_business_profiles_table',2),(29,'2026_06_25_000001_add_event_end_date_to_chamber_events_table',3),(30,'2026_06_25_105620_add_event_end_date_to_chamber_events_table',3),(31,'2026_12_04_064010_change_short_description_to_text_on_business_profiles_table',4),(32,'2026_12_04_083419_create_portal_documents_table',5),(33,'2026_12_04_092624_add_gateway_and_verification_fields_to_business_payments_table',6);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_tokens`
--

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `portal_documents`
--

DROP TABLE IF EXISTS `portal_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `portal_documents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `scope` varchar(20) NOT NULL DEFAULT 'chamber',
  `category` varchar(60) NOT NULL,
  `business_profile_id` bigint(20) unsigned DEFAULT NULL,
  `uploaded_by` bigint(20) unsigned DEFAULT NULL,
  `file_path` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `document_date` date DEFAULT NULL,
  `is_public` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `portal_documents_business_profile_id_foreign` (`business_profile_id`),
  KEY `portal_documents_uploaded_by_foreign` (`uploaded_by`),
  KEY `portal_documents_scope_index` (`scope`),
  KEY `portal_documents_category_index` (`category`),
  CONSTRAINT `portal_documents_business_profile_id_foreign` FOREIGN KEY (`business_profile_id`) REFERENCES `business_profiles` (`id`) ON DELETE SET NULL,
  CONSTRAINT `portal_documents_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `portal_documents`
--

LOCK TABLES `portal_documents` WRITE;
/*!40000 ALTER TABLE `portal_documents` DISABLE KEYS */;
/*!40000 ALTER TABLE `portal_documents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `settings`
--

DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(255) NOT NULL,
  `value` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `settings_key_unique` (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `settings`
--

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `site_contents`
--

DROP TABLE IF EXISTS `site_contents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `site_contents` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `page` varchar(255) NOT NULL,
  `section` varchar(255) NOT NULL,
  `content` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`content`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `site_contents_page_section_unique` (`page`,`section`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `site_contents`
--

LOCK TABLES `site_contents` WRITE;
/*!40000 ALTER TABLE `site_contents` DISABLE KEYS */;
INSERT INTO `site_contents` VALUES (1,'home','member_spotlight','{\"title\":\"Member (Business Profile) Spotlight\",\"subtitle\":\"Featured chamber member of the week\",\"blurb\":\"Discover outstanding member businesses and connect with trusted companies in our network.\",\"cta_text\":\"View Full Profile\",\"profile_id\":2}','2026-07-07 05:12:50','2026-07-07 05:12:50');
/*!40000 ALTER TABLE `site_contents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `google_id` varchar(255) DEFAULT NULL,
  `avatar_url` varchar(255) DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `is_admin` tinyint(1) NOT NULL DEFAULT 0,
  `role` varchar(255) DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_google_id_unique` (`google_id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Test User','test@example.com',NULL,NULL,'2026-06-09 16:58:18','$2y$12$CoAWNWrJ0hFBWp/s7H7Dy.VnSK7wrHEqQWRCUapqdlZcMjnuWv6t2',0,NULL,'dUBt92wbqfMzNasV7c0S3s269ZhycogjWVCRRCqCPSJlOgS0TupibNV4v4Hy','2026-06-09 16:58:19','2026-12-10 19:33:42'),(2,'Admin User','admin@livcci.local',NULL,NULL,'2026-06-09 16:58:19','$2y$12$/Mx4PV1HPwONqBpm9lmer.8yTKjVyrXbaISDY8CLQqcLM/QMkDySS',1,'super_admin','onlLK4qWh3cM6AsKjOXOrWXQv6Rpx8Z2aFKR6GYXty0NRu7SxJNmqlo5Swc0','2026-06-09 16:58:19','2026-12-10 19:33:42'),(3,'Kabamba Mutale','oristudio.01@gmail.com',NULL,NULL,NULL,'$2y$12$A5gJNGRaJTzeM6LeiMr5T.uNIstVwA4zS0o1FT4VDF0Z1esuC7gPS',0,NULL,'EtY1XyfQNq3ufanuEen4PO5uQCrDAE99dylfk9kg72v2Z7OQ2HT54TNyE5t0','2026-06-24 02:57:31','2026-12-10 19:33:43'),(6,'ALEX MUKETOI','alex@livcci.local',NULL,NULL,NULL,'$2y$12$Tw2RcM2KEJxtaNF.d28r4uDApXRI0CKc/z28ms0rTKm4CcLk4RfYG',0,NULL,'v1kUNZAi7HQLNQ8CP2hE2hlURtUmesFhoxbLDlHjTVlKPjsO500ANmGKqwnQ','2026-07-07 05:08:40','2026-12-10 19:33:43'),(8,'MUTALE KABAMBA','tester@thinkerhub.online',NULL,NULL,NULL,'$2y$12$oYsTKrRpS4YseCx4kg3G4u4Yl0.VVLVM3gMUFCm6o/TVH2Xu5QKcG',0,NULL,'bLU3cLoZ0oAbLX2YoyEipCSbMZSxMqaqLTWFwxwzZUlsufbJRl4bfEdSnTTQ','2026-12-04 04:41:42','2026-12-10 19:33:44');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-10 23:51:49
