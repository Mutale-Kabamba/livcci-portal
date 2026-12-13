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
-- Table structure for table `board_members`
--

DROP TABLE IF EXISTS `board_members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `board_members` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `position` varchar(50) NOT NULL,
  `portfolio` varchar(255) DEFAULT NULL,
  `gender` varchar(10) DEFAULT NULL,
  `contact` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`contact`)),
  `photo_url` varchar(255) DEFAULT NULL,
  `term_start` date DEFAULT NULL,
  `term_end` date DEFAULT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `sort` int(10) unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `board_members_user_id_foreign` (`user_id`),
  KEY `board_members_position_index` (`position`),
  CONSTRAINT `board_members_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `board_members`
--

LOCK TABLES `board_members` WRITE;
/*!40000 ALTER TABLE `board_members` DISABLE KEYS */;
INSERT INTO `board_members` VALUES (1,'Banwell Mwila','president',NULL,'male',NULL,NULL,'2024-11-01','2026-11-30',NULL,0,1,'2026-12-10 19:55:09','2026-12-10 19:55:09'),(2,'Anthony Ranjan','vice_president_admin',NULL,'male',NULL,NULL,'2024-11-01','2026-11-30',NULL,1,1,'2026-12-10 19:55:09','2026-12-10 19:55:09'),(3,'Peggy M. Hamukoma','vice_president_commerce',NULL,'female',NULL,NULL,'2024-11-01','2026-11-30',NULL,2,1,'2026-12-10 19:55:09','2026-12-10 19:55:09'),(4,'Kennedy Chaile','treasurer',NULL,'male',NULL,NULL,'2024-11-01','2026-11-30',NULL,3,1,'2026-12-10 19:55:09','2026-12-10 19:55:09'),(5,'Peter Katebe','council_secretary',NULL,'male',NULL,NULL,'2024-11-01','2026-11-30',NULL,4,1,'2026-12-10 19:55:09','2026-12-10 19:55:09'),(6,'Steven Mwiinga','member_at_large','Vice Secretary','male',NULL,NULL,'2024-11-01','2026-11-30',NULL,5,1,'2026-12-10 19:55:09','2026-12-10 19:55:09'),(7,'Petronella Mbesha','member_at_large','Marketing','female',NULL,NULL,'2024-11-01','2026-11-30',NULL,6,1,'2026-12-10 19:55:09','2026-12-10 19:55:09'),(8,'Isaac Kapya','member_at_large','Membership','male',NULL,NULL,'2024-11-01','2026-11-30',NULL,7,1,'2026-12-10 19:55:09','2026-12-10 19:55:09'),(9,'Diana Chipasha','member_at_large','Research','female',NULL,NULL,'2024-11-01','2026-11-30',NULL,8,1,'2026-12-10 19:55:09','2026-12-10 19:55:09'),(10,'Nyambe Mwangala','trustee',NULL,'male',NULL,NULL,'2024-11-01','2026-11-30',NULL,9,1,'2026-12-10 19:55:09','2026-12-10 19:55:09'),(11,'Dickson Mwika','trustee',NULL,'male',NULL,NULL,'2024-11-01','2026-11-30',NULL,10,1,'2026-12-10 19:55:09','2026-12-10 19:55:09'),(12,'Ruth Hansen','trustee',NULL,'female',NULL,NULL,'2024-11-01','2026-11-30',NULL,11,1,'2026-12-10 19:55:09','2026-12-10 19:55:09');
/*!40000 ALTER TABLE `board_members` ENABLE KEYS */;
UNLOCK TABLES;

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
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business_payments`
--

LOCK TABLES `business_payments` WRITE;
/*!40000 ALTER TABLE `business_payments` DISABLE KEYS */;
INSERT INTO `business_payments` VALUES (1,1,NULL,18000.00,'Cash','manual',NULL,'verified',NULL,'receipts/profile-1-payment-1.pdf',NULL,NULL,NULL,NULL,NULL,NULL,'2026-06-24','2026-06-24 03:06:24','2026-06-24 03:06:31'),(2,2,NULL,1800.00,'Bank Transfer','manual',NULL,'verified',NULL,'receipts/profile-2-payment-2.pdf',NULL,NULL,NULL,NULL,NULL,NULL,'2026-07-07','2026-07-07 05:11:20','2026-07-07 05:11:21'),(8,4,4,5.00,'Mobile Money','manual',NULL,'verified',NULL,'receipts/profile-4-payment-8.pdf',NULL,NULL,2,'2026-12-11 05:50:08',NULL,NULL,'2026-12-11','2026-12-11 05:50:08','2026-12-11 05:50:10');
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
  `membership_tier_id` bigint(20) unsigned DEFAULT NULL,
  `membership_class` varchar(30) NOT NULL DEFAULT 'chamber',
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
  `verification_status` varchar(30) NOT NULL DEFAULT 'pending',
  `verification_feedback` text DEFAULT NULL,
  `verification_issues` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`verification_issues`)),
  `verified_at` timestamp NULL DEFAULT NULL,
  `verified_by` bigint(20) unsigned DEFAULT NULL,
  `resubmitted_at` timestamp NULL DEFAULT NULL,
  `standing` varchar(30) NOT NULL DEFAULT 'pending',
  `voting_suspended_at` timestamp NULL DEFAULT NULL,
  `suspended_at` timestamp NULL DEFAULT NULL,
  `default_notice_at` timestamp NULL DEFAULT NULL,
  `terminated_at` timestamp NULL DEFAULT NULL,
  `reinstatement_deadline` date DEFAULT NULL,
  `payment_plan_until` date DEFAULT NULL,
  `payment_plan_approved_by` bigint(20) unsigned DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 0,
  `last_payment_date` date DEFAULT NULL,
  `subscription_expiry` date DEFAULT NULL,
  `membership_id` varchar(255) DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `business_profiles_membership_id_unique` (`membership_id`),
  UNIQUE KEY `business_profiles_slug_unique` (`slug`),
  KEY `business_profiles_user_id_foreign` (`user_id`),
  KEY `business_profiles_membership_tier_id_foreign` (`membership_tier_id`),
  KEY `business_profiles_payment_plan_approved_by_foreign` (`payment_plan_approved_by`),
  KEY `business_profiles_standing_index` (`standing`),
  KEY `business_profiles_verified_by_foreign` (`verified_by`),
  KEY `business_profiles_verification_status_index` (`verification_status`),
  CONSTRAINT `business_profiles_membership_tier_id_foreign` FOREIGN KEY (`membership_tier_id`) REFERENCES `membership_tiers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `business_profiles_payment_plan_approved_by_foreign` FOREIGN KEY (`payment_plan_approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `business_profiles_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `business_profiles_verified_by_foreign` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `business_profiles`
--

LOCK TABLES `business_profiles` WRITE;
/*!40000 ALTER TABLE `business_profiles` DISABLE KEYS */;
INSERT INTO `business_profiles` VALUES (1,3,'ORI STUDIO limited','ori-studio-limited','Corporate','Category A: Up to 10 employees','[\"Software Development\",\"IT Support & Networking\",\"Graphic Design\",\"Photography & Video\",\"Digital Marketing\",\"Printing & Stationery\"]',NULL,1,'chamber',1800.00,18000.00,'invoices/profile-1-20260624045732.pdf',NULL,'{\"certificate_of_incorporation\":\"documents\\/WFBETTuBNYOz84SGzS8wOFEGePGUGk3Kqwq1bY9M.pdf\",\"tpin_certificate\":\"documents\\/meJQgKC4i5D8zRAX2jwoTkrSneSkj6QfIBg81bVW.pdf\",\"zra_tax_clearance\":\"documents\\/D3Do07jhCmnQJrDDKuRSpAYNq7pxbGWIRTBT14Qf.pdf\",\"company_profile\":\"documents\\/EOh2k7T7FLLUQA1Fc2eaduVUmAO3Qiuqm8vaZsa8.pdf\"}','1234567890','123456789009','We blend cutting-edge technology with strategic marketing to create digital experiences that captivate audiences and drive business growth.','IT & Creative Media',NULL,'thinker.net01@gmail.com','+260772640546','10A Off Natwange Road','Kabamba Mutale','+260772640546','Bracious Mukuka','+260974802824','ORI STUDIO limited',NULL,NULL,3,500000.00,'https://oristudiozm.com/','[]','/storage/logos/s3v3SIq6nShGKw0dnqyvNckwDpYWH8jDK3ogNS9d.png','2026-06-24 02:57:32','2026-12-10 19:55:10','approved','approved',NULL,NULL,'2026-12-10 19:55:10',NULL,NULL,'good_standing',NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-06-24','2026-12-31',NULL,NULL),(2,6,'Mexxy Express Services Limited','mexxy-express-services-limited','Ordinary','Category A: Up to 10 employees','[\"Graphic Design\",\"Photography & Video\",\"Printing & Stationery\",\"Brand Strategy\",\"Digital Marketing\"]',NULL,1,'chamber',1800.00,1800.00,'invoices/profile-2-20260707070840.pdf',NULL,'{\"certificate_of_incorporation\":\"documents\\/SLUlPK4jhZ1nji5JcscOnJJLQOlYX0P0s277dpHB.pdf\",\"tpin_certificate\":\"documents\\/SroMNCfLRgsAJiIncAulj0s5O7NNRnYsEyU9Hhjh.pdf\",\"zra_tax_clearance\":\"documents\\/UPqpkOBTqg2emslV1Gvg5yYku3zMYNNKQqCbJUR6.pdf\",\"company_profile\":\"documents\\/e97xdAFh4rba6z7PX66JMetrhOmj9TX4uCdbnrXa.pdf\"}','1111111111','111111111111','Mexxy Express Services Limited is a Zambian company based in Livingstone, committed to delivering','IT & Creative Media',NULL,'mexxyexpress22@gmail.com','+260976466263','Notti Broad','ALEX MUKETOI','+260976466263',NULL,NULL,NULL,NULL,NULL,5,500000.00,NULL,'[]','/storage/logos/WsyK7q0ugvgd6GGmI0WoAzBMZaV8cJFC6hPKwYOA.png','2026-07-07 05:08:40','2026-12-10 19:55:10','approved','approved',NULL,NULL,'2026-12-10 19:55:10',NULL,NULL,'good_standing',NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,'2026-07-07','2026-12-31',NULL,NULL),(3,8,'Thinker Creative Studio','thinker-creative-studio','Corporate','Category A: Up to 10 employees','[\"IT Support & Networking\",\"Digital Marketing\",\"Cybersecurity Services\",\"Telecommunications\",\"Software Development\",\"Web & App Hosting\"]',NULL,1,'chamber',1800.00,0.00,'invoices/profile-3-20261204064714.pdf',NULL,'{\"certificate_of_incorporation\":\"documents\\/BFx6ka9su1QwYv6kDwDIjUMFDV94DRbMvoItmlkn.png\",\"tpin_certificate\":\"documents\\/WEA5b7NSoJqFTK22o1tMw7CWzeFokLAkwjVf8rIN.png\",\"zra_tax_clearance\":\"documents\\/jhUNWJ8HZX2qGxGkrAKhV9in1P9YSUuNVSiFpHCA.png\",\"company_profile\":\"documents\\/qOL0NBgeYZKYoVGLf6tFt7K9PcaA0tY2X6kPkpUU.pdf\"}','1002445978','120251026361','Thinker Creative Studio is an information technology company specializing in software development, IT infrastructure management, cybersecurity, and technology consulting. We help businesses design, implement, and maintain reliable digital systems that improve efficiency, protect data, and support growth. Through tailored software solutions, cloud services, and ongoing technical support, we deliver scalable technology strategies built around each client\'s operational needs.','IT & Creative Media',NULL,'oristudio.01@gmail.com','+260976085160','SHOP 5','Kabamba Mutale','+260977757184',NULL,NULL,'120251026361',NULL,NULL,4,500000.00,'https://livcci.org/','[]','/storage/logos/BPnVQ6TJ5bLJ6RgHFSc0unSXDJSlEtpZ8otysj7m.png','2026-12-04 04:41:42','2026-12-10 19:55:10','pending','pending',NULL,NULL,NULL,NULL,NULL,'pending',NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,'2026-12-04','2027-12-04',NULL,NULL),(4,2,'Zambezi Trading Ltd','zambezi-trading-ltd','Ordinary','Category A: Up to 10 employees','[]',NULL,1,'chamber',5.00,5.00,'invoices/profile-4-20261211062332.pdf',NULL,'{\"certificate_of_incorporation\":\"documents\\/QmdZNHGctKZjVR307KTjptZ0lHpD2t73ZiLaM3G8.pdf\",\"tpin_certificate\":\"documents\\/QzY2HvDMduhc9kFCYa5skrCnMZUTGl0E8bO8ucZN.pdf\",\"zra_tax_clearance\":\"documents\\/0I5SZNEiaiApZnlO3liJe6oH221kuM9Grh5TiXG0.pdf\",\"company_profile\":\"documents\\/VDp1xmJTXm5xwzvLeGfcA3IBFBCcajTD4QwtI2Qw.pdf\"}','1256098724','124578098763','Zambezi Trading Ltd is a full-service construction and general contracting firm delivering residential, commercial, and light civil projects on time and within budget. Backed by experienced engineers, project managers, and skilled tradespeople, we focus on clear communication, strict site safety, and durable workmanship from initial planning to final handover.','Construction & Engineering',NULL,'admin@livcci.local','+260761089770','SOUTHERN PROVINCE','Kabamba Mutale','0977757184','MWAKA NAMWAWA','0976085160',NULL,'177266','24453667',8,300000.00,'https://thinkerhub.online',NULL,'http://localhost:8000/storage/logos/9PyYvqzImIuDEGMffIiUMytG3VuEaYhUrtk4V8mP.jpg','2026-12-11 04:23:31','2026-12-11 05:50:08','approved','approved',NULL,NULL,'2026-12-11 04:57:52',NULL,NULL,'good_standing',NULL,NULL,NULL,NULL,NULL,'2026-12-31',2,1,'2026-12-11','2026-12-31',NULL,NULL);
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
-- Table structure for table `committees`
--

DROP TABLE IF EXISTS `committees`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `committees` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `chairperson` varchar(255) DEFAULT NULL,
  `terms_of_reference` text DEFAULT NULL,
  `members` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`members`)),
  `sort` int(10) unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `committees_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `committees`
--

LOCK TABLES `committees` WRITE;
/*!40000 ALTER TABLE `committees` DISABLE KEYS */;
INSERT INTO `committees` VALUES (1,'Finance Committee','finance-committee',NULL,'Oversees budgets, financial policy, books of account and the Chamber\'s financial sustainability targets.',NULL,10,1,'2026-12-10 19:55:09','2026-12-10 19:55:09'),(2,'Membership Committee','membership-committee',NULL,'Drives recruitment and retention, investigates subscription arrears after 31 March and makes recommendations to the Board (7.7.2).',NULL,20,1,'2026-12-10 19:55:09','2026-12-10 19:55:09'),(3,'Health and Environment Committee','health-and-environment-committee',NULL,'Promotes green initiatives: waste management, energy efficiency and environmental conservation.',NULL,30,1,'2026-12-10 19:55:09','2026-12-10 19:55:09'),(4,'Tourism Committee','tourism-committee',NULL,'Represents the tourism sector and promotes sustainable, eco-friendly tourism practices.',NULL,40,1,'2026-12-10 19:55:09','2026-12-10 19:55:09'),(5,'IT and Marketing Committee','it-and-marketing-committee',NULL,'Leads Chamber branding, the website, social media and member communication.',NULL,50,1,'2026-12-10 19:55:09','2026-12-10 19:55:09'),(6,'Research Committee','research-committee',NULL,'Builds evidence-based policy and business research to support lobby and advocacy.',NULL,60,1,'2026-12-10 19:55:10','2026-12-10 19:55:10'),(7,'Agriculture Committee','agriculture-committee',NULL,'Represents agricultural businesses and cooperatives and promotes agri-value chains.',NULL,70,1,'2026-12-10 19:55:10','2026-12-10 19:55:10'),(8,'Trade and Services Committee','trade-and-services-committee',NULL,'Represents trade, retail, wholesale and services businesses, including cross-border trade.',NULL,80,1,'2026-12-10 19:55:10','2026-12-10 19:55:10');
/*!40000 ALTER TABLE `committees` ENABLE KEYS */;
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
  `status` enum('Unpaid','Pending Verification','Partially Paid','Paid') NOT NULL DEFAULT 'Unpaid',
  `invoice_number` varchar(255) NOT NULL,
  `due_date` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoices_invoice_number_unique` (`invoice_number`),
  KEY `invoices_profile_id_foreign` (`profile_id`),
  CONSTRAINT `invoices_profile_id_foreign` FOREIGN KEY (`profile_id`) REFERENCES `business_profiles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoices`
--

LOCK TABLES `invoices` WRITE;
/*!40000 ALTER TABLE `invoices` DISABLE KEYS */;
INSERT INTO `invoices` VALUES (1,1,1800.00,'Paid','INV-2026-001','2026-07-24','2026-06-24 02:57:32','2026-06-24 11:02:23'),(2,2,1800.00,'Paid','INV-2026-002','2026-08-06','2026-07-07 05:08:40','2026-07-07 05:10:34'),(3,3,1800.00,'Unpaid','INV-2026-003','2027-01-03','2026-12-04 04:41:42','2026-12-04 07:31:58'),(4,4,5.00,'Paid','INV-2026-004','2027-01-10','2026-12-11 04:23:31','2026-12-11 05:50:09');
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
-- Table structure for table `membership_subscriptions`
--

DROP TABLE IF EXISTS `membership_subscriptions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `membership_subscriptions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `business_profile_id` bigint(20) unsigned NOT NULL,
  `year` smallint(5) unsigned NOT NULL,
  `due_date` date DEFAULT NULL,
  `amount_due` decimal(12,2) NOT NULL DEFAULT 0.00,
  `amount_paid` decimal(12,2) NOT NULL DEFAULT 0.00,
  `paid_in_full_at` timestamp NULL DEFAULT NULL,
  `invoice_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `membership_subscriptions_business_profile_id_year_unique` (`business_profile_id`,`year`),
  KEY `membership_subscriptions_invoice_id_foreign` (`invoice_id`),
  CONSTRAINT `membership_subscriptions_business_profile_id_foreign` FOREIGN KEY (`business_profile_id`) REFERENCES `business_profiles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `membership_subscriptions_invoice_id_foreign` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `membership_subscriptions`
--

LOCK TABLES `membership_subscriptions` WRITE;
/*!40000 ALTER TABLE `membership_subscriptions` DISABLE KEYS */;
INSERT INTO `membership_subscriptions` VALUES (1,1,2026,'2026-01-01',1800.00,1800.00,'2026-06-23 22:00:00',1,'2026-12-10 19:55:10','2026-12-10 19:55:10'),(2,2,2026,'2026-01-01',1800.00,1800.00,'2026-07-06 22:00:00',2,'2026-12-10 19:55:10','2026-12-10 19:55:10'),(3,3,2026,'2026-01-01',1800.00,0.00,NULL,3,'2026-12-10 19:55:10','2026-12-10 19:55:10'),(4,4,2026,'2026-12-11',5.00,5.00,'2026-12-11 05:50:08',4,'2026-12-11 04:23:31','2026-12-11 05:50:08');
/*!40000 ALTER TABLE `membership_subscriptions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `membership_tiers`
--

DROP TABLE IF EXISTS `membership_tiers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `membership_tiers` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `class` varchar(30) NOT NULL,
  `code` varchar(20) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `employee_band` varchar(255) DEFAULT NULL,
  `min_employees` int(10) unsigned DEFAULT NULL,
  `max_employees` int(10) unsigned DEFAULT NULL,
  `annual_fee` decimal(12,2) NOT NULL DEFAULT 0.00,
  `benefits` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`benefits`)),
  `has_voting_rights` tinyint(1) NOT NULL DEFAULT 1,
  `board_eligible` tinyint(1) NOT NULL DEFAULT 1,
  `sort` int(10) unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `membership_tiers_code_unique` (`code`),
  KEY `membership_tiers_class_index` (`class`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `membership_tiers`
--

LOCK TABLES `membership_tiers` WRITE;
/*!40000 ALTER TABLE `membership_tiers` DISABLE KEYS */;
INSERT INTO `membership_tiers` VALUES (1,'chamber','chamber-a','Category A','Individuals, companies, corporations or organisations engaged in industry, commerce or professional business (Constitution 7.1.1).','Up to 10 employees',0,10,10.00,'[\"Certificate of Membership and listing in the member register (7.4)\",\"Listing in the online Member Directory\",\"Annual Reports and Chamber publications free or at a reduced rate (7.6.1)\",\"Bring any matter before the Board, with a response within 14 days (7.6.2)\",\"Attend and take part in all General Meetings (14.3)\",\"Vote at the AGM after two years fully paid up in good standing (9.1)\",\"Eligible for election to the Board after three years fully paid up (10.1.4)\",\"Access to business development services, networking and Chamber events\"]',1,1,10,1,'2026-12-10 19:55:09','2026-12-11 04:14:25'),(2,'chamber','chamber-b','Category B','Individuals, companies, corporations or organisations engaged in industry, commerce or professional business (Constitution 7.1.1).','11 – 30 employees',11,30,3000.00,'[\"Certificate of Membership and listing in the member register (7.4)\",\"Listing in the online Member Directory\",\"Annual Reports and Chamber publications free or at a reduced rate (7.6.1)\",\"Bring any matter before the Board, with a response within 14 days (7.6.2)\",\"Attend and take part in all General Meetings (14.3)\",\"Vote at the AGM after two years fully paid up in good standing (9.1)\",\"Eligible for election to the Board after three years fully paid up (10.1.4)\",\"Access to business development services, networking and Chamber events\"]',1,1,20,1,'2026-12-10 19:55:09','2026-12-10 19:55:09'),(3,'chamber','chamber-c','Category C','Individuals, companies, corporations or organisations engaged in industry, commerce or professional business (Constitution 7.1.1).','31 – 50 employees',31,50,3600.00,'[\"Certificate of Membership and listing in the member register (7.4)\",\"Listing in the online Member Directory\",\"Annual Reports and Chamber publications free or at a reduced rate (7.6.1)\",\"Bring any matter before the Board, with a response within 14 days (7.6.2)\",\"Attend and take part in all General Meetings (14.3)\",\"Vote at the AGM after two years fully paid up in good standing (9.1)\",\"Eligible for election to the Board after three years fully paid up (10.1.4)\",\"Access to business development services, networking and Chamber events\"]',1,1,30,1,'2026-12-10 19:55:09','2026-12-10 19:55:09'),(4,'chamber','chamber-d','Category D','Individuals, companies, corporations or organisations engaged in industry, commerce or professional business (Constitution 7.1.1).','Above 50 employees',51,NULL,6000.00,'[\"Certificate of Membership and listing in the member register (7.4)\",\"Listing in the online Member Directory\",\"Annual Reports and Chamber publications free or at a reduced rate (7.6.1)\",\"Bring any matter before the Board, with a response within 14 days (7.6.2)\",\"Attend and take part in all General Meetings (14.3)\",\"Vote at the AGM after two years fully paid up in good standing (9.1)\",\"Eligible for election to the Board after three years fully paid up (10.1.4)\",\"Access to business development services, networking and Chamber events\"]',1,1,40,1,'2026-12-10 19:55:09','2026-12-10 19:55:09'),(5,'associate_affiliate','associate-affiliate','Associate & Affiliate','Trade or professional associations, institutions or bodies with objectives wholly or partly similar to those of the Chamber (Constitution 7.1.2).',NULL,NULL,NULL,1800.00,'[\"Receive notices of and attend General Meetings (6.2)\",\"Annual Reports and Chamber publications\",\"Partnership and networking platforms for member businesses\",\"Not eligible for elective positions and does not vote (10.1.4(d))\"]',0,0,50,1,'2026-12-10 19:55:09','2026-12-10 19:55:09'),(6,'honorary','honorary','Honorary','Chamber Members elected at the AGM in recognition of their services to the Chamber. Membership is for life (Constitution 7.1.3).',NULL,NULL,NULL,0.00,'[\"Life membership, no annual subscription\",\"Attend General Meetings\",\"Does not carry a vote (9.1.2) and is not eligible for elective positions (10.1.4(d))\"]',0,0,60,1,'2026-12-10 19:55:09','2026-12-10 19:55:09');
/*!40000 ALTER TABLE `membership_tiers` ENABLE KEYS */;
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
) ENGINE=InnoDB AUTO_INCREMENT=42 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_03_09_125351_create_business_profiles_table',1),(5,'2026_03_09_150002_add_is_admin_to_users_table',1),(6,'2026_03_09_150042_add_status_to_business_profiles_table',1),(7,'2026_03_09_150059_create_chamber_events_table',1),(8,'2026_03_09_181007_add_member_fields_to_business_profiles_table',1),(9,'2026_03_09_193934_add_image_to_chamber_events_table',1),(10,'2026_03_10_000001_add_external_link_to_chamber_events_table',1),(11,'2026_03_11_103637_drop_phone_number_from_business_profiles_table',1),(12,'2026_03_11_120000_add_soft_deletes_to_business_profiles_table',1),(13,'2026_03_11_140000_create_site_contents_table',1),(14,'2026_03_12_000001_add_membership_fields_to_business_profiles_table',1),(15,'2026_03_12_000002_create_invoices_table',1),(16,'2026_03_12_000003_create_settings_table',1),(17,'2026_03_12_000004_add_business_activities_to_business_profiles_table',1),(18,'2026_03_12_000005_create_business_payments_table',1),(19,'2026_03_12_000006_add_is_active_to_business_profiles_table',1),(20,'2026_03_12_000007_add_financial_health_columns_to_business_profiles_table',1),(21,'2026_03_12_000008_add_reference_to_business_payments_table',1),(22,'2026_03_12_000009_add_financial_document_paths_to_profiles_and_payments',1),(23,'2026_03_12_000010_add_social_links_to_business_profiles_table',1),(24,'2026_03_13_203500_add_role_to_users_table',1),(25,'2026_03_14_084717_add_google_fields_to_users_table',1),(26,'2026_03_14_090000_add_slug_and_proof_of_payment_to_business_profiles_table',1),(27,'2026_06_09_120000_add_document_paths_to_business_profiles_table',1),(28,'2026_06_23_000001_add_application_fields_to_business_profiles_table',2),(29,'2026_06_25_000001_add_event_end_date_to_chamber_events_table',3),(30,'2026_06_25_105620_add_event_end_date_to_chamber_events_table',3),(31,'2026_12_04_064010_change_short_description_to_text_on_business_profiles_table',4),(32,'2026_12_04_083419_create_portal_documents_table',5),(33,'2026_12_04_092624_add_gateway_and_verification_fields_to_business_payments_table',6),(34,'2026_12_10_100000_create_membership_tiers_table',7),(35,'2026_12_10_100100_add_standing_fields_to_business_profiles_table',7),(36,'2026_12_10_100200_create_membership_subscriptions_table',7),(37,'2026_12_10_100300_create_board_members_table',7),(38,'2026_12_10_100400_create_strategic_pillars_table',7),(39,'2026_12_10_100500_add_due_date_to_membership_subscriptions_table',8),(40,'2026_12_10_100600_extend_invoice_status_enum',9),(41,'2026_12_12_100000_add_verification_to_business_profiles_table',10);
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
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `portal_documents`
--

LOCK TABLES `portal_documents` WRITE;
/*!40000 ALTER TABLE `portal_documents` DISABLE KEYS */;
INSERT INTO `portal_documents` VALUES (1,'LivCCI Constitution (2026)','chamber','Policy',NULL,NULL,'portal-documents/livcci-constitution-2026.pdf','Final draft by the Constitution Review Committee: membership, governance, meetings and finances of the Chamber.','2026-12-10',1,'2026-12-10 19:55:49','2026-12-10 19:55:49'),(2,'LivCCI Strategic Plan 2027 – 2030','chamber','Policy',NULL,NULL,'portal-documents/livcci-strategic-plan-2027-2030.pdf','The four strategic pillars, situational analysis and implementation plan for 2027 – 2030.','2026-12-10',1,'2026-12-10 19:55:49','2026-12-10 19:55:49');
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
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `settings`
--

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES (1,'membership.registration_fee','100','2026-12-10 19:55:09','2026-12-10 19:55:09'),(2,'membership.reinstatement_fee','0','2026-12-10 19:55:09','2026-12-10 19:55:09'),(3,'membership.activation_threshold','0.5','2026-12-10 19:55:09','2026-12-10 19:55:09'),(4,'strategic_plan.period','2027–2030','2026-12-10 19:55:09','2026-12-10 19:55:09'),(5,'strategic_plan.self_funding_target','45','2026-12-10 19:55:09','2026-12-10 19:55:09');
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
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `site_contents`
--

LOCK TABLES `site_contents` WRITE;
/*!40000 ALTER TABLE `site_contents` DISABLE KEYS */;
INSERT INTO `site_contents` VALUES (1,'home','member_spotlight','{\"title\":\"Member (Business Profile) Spotlight\",\"subtitle\":\"Featured chamber member of the week\",\"blurb\":\"Discover outstanding member businesses and connect with trusted companies in our network.\",\"cta_text\":\"View Full Profile\",\"profile_id\":2}','2026-07-07 05:12:50','2026-07-07 05:12:50'),(2,'about','hero','{\"badge\":\"Our Story\",\"title\":\"About the Chamber\",\"description\":\"Representing businesses in Livingstone and the surrounding area since 2011, as part of the Zambia Chamber of Commerce and Industry.\"}','2026-12-10 19:55:09','2026-12-10 19:55:09'),(3,'about','mission','{\"title\":\"Our Mission\",\"text\":\"To facilitate business through lobbying, advocacy and networking for social and economic development in Livingstone.\"}','2026-12-10 19:55:09','2026-12-10 19:55:09'),(4,'about','vision','{\"title\":\"Our Vision\",\"text\":\"To attain a thriving business community and contribute to the Grow Zambia Agenda.\"}','2026-12-10 19:55:09','2026-12-10 19:55:09'),(5,'about','who_we_are','{\"title\":\"Who We Are\",\"paragraph_one\":\"The Livingstone Chamber of Commerce and Industry (LivCCI) is an organisation representing businesses in Livingstone under the umbrella of the Zambia Chamber of Commerce and Industry (ZACCI). ZACCI was established in 1933 and registered on 11 October 1990 under the Registrar of Societies Act, with the mandate of advocating for a business environment that promotes business growth.\",\"paragraph_two\":\"LivCCI\'s mandate is to create an enabling business environment through the promotion and enhancement of a vibrant private sector: through effective interest representation, service delivery, and cooperation between the public and private sectors in building an economy that creates employment and equitable wealth.\"}','2026-12-10 19:55:09','2026-12-10 19:55:09'),(6,'about','key_initiatives','{\"title\":\"What We Do\",\"items\":[{\"title\":\"Business Support\",\"text\":\"Advice, networking opportunities and capacity-building programmes that help businesses, especially SMEs, to thrive.\"},{\"title\":\"Stakeholder Engagement\",\"text\":\"Engagement with government departments and agencies such as the Bank of Zambia, ZRA, the Ministry of Commerce and Industry, the Ministry of Small and Medium Enterprise, ZDA, CEEC and NGOs.\"},{\"title\":\"Community Engagement\",\"text\":\"Community initiatives, including EXPOs and projects that benefit local residents and businesses.\"},{\"title\":\"Lobby & Advocacy\",\"text\":\"Monitoring policy issues that shape the business environment and taking appropriate policy and operational interventions through Public-Private Dialogue.\"}]}','2026-12-10 19:55:09','2026-12-10 19:55:09'),(7,'about','headquarters','{\"address\":\"Room 1, Old Civic Centre, Mosi-oa-Tunya Road, Livingstone\",\"postal\":\"PO Box 4037, Livingstone\",\"email\":\"livcci@yahoo.com\",\"phone\":\"+260 977 105068 \\/ +260 977 885959\"}','2026-12-10 19:55:09','2026-12-10 19:55:09'),(8,'strategic-goals','hero','{\"badge\":\"2027 \\u2013 2030\",\"title\":\"Strategic Plan 2027 \\u2013 2030\",\"description\":\"Transforming LivCCI from a project-dependent operational model into a self-sustaining, growth-oriented Chamber that provides innovative, value-adding business development services through strategic public and private partnerships.\"}','2026-12-10 19:55:09','2026-12-10 19:55:09'),(9,'strategic-goals','overall_objective','{\"title\":\"Overall Strategic Objective\",\"text\":\"Establish a self-sustaining and growth-oriented Chamber that will be able to provide innovative and value-adding business development services through strategic public and private partnerships.\"}','2026-12-10 19:55:09','2026-12-10 19:55:09'),(10,'strategic-goals','implementation','{\"title\":\"Implementation\",\"items\":[\"2027 is a transitional year towards a full Budget Support model of funding and operation, while ongoing activities and projects continue.\",\"Expected outputs and activities are set by Chamber management in an annual work plan for each year.\",\"Key performance indicators are set for each expected output and outcome to make monitoring straightforward.\",\"Every annual work plan must contribute to the overall strategic objective and the five intermediate outcome objectives.\"]}','2026-12-10 19:55:09','2026-12-10 19:55:09'),(11,'leadership','hero','{\"badge\":\"Elected November 2024\",\"title\":\"Chamber Leadership\",\"description\":\"The Board manages the business of the Chamber between Council meetings, supported by its sub-committees and the Secretariat.\"}','2026-12-10 19:55:09','2026-12-10 19:55:09'),(12,'leadership','governance','{\"title\":\"How the Chamber is Governed\",\"items\":[{\"title\":\"Council\",\"text\":\"The entire membership and the Board acting together: the highest decision-making body. It meets at least once a year at the Annual General Meeting.\"},{\"title\":\"The Board\",\"text\":\"The President, two Vice Presidents, the Immediate Past President, the Treasurer, the Council Secretary and four Members at Large. It meets at least six times a year.\"},{\"title\":\"Trustees\",\"text\":\"Three Trustees, nominated by the Board and ratified at the AGM, for a two-year term.\"},{\"title\":\"Secretariat\",\"text\":\"Led by the Administrative Secretary, who runs day-to-day administration, finance and personnel and reports to the Board.\"}]}','2026-12-10 19:55:09','2026-12-10 19:55:09'),(13,'leadership','terms','{\"title\":\"Terms of Office\",\"items\":[\"All elected officers and Members at Large serve a two-year term (8.2).\",\"The President may serve no more than two consecutive two-year terms (8.3.1).\",\"Candidates must have been fully paid up for the past three years and be in good standing (10.1.4).\",\"Presidential candidates must have served on the Board for at least two years (8.2).\",\"The Treasurer must hold an appropriate accountancy qualification (8.3.3).\"]}','2026-12-10 19:55:09','2026-12-10 19:55:09'),(14,'membership','hero','{\"badge\":\"Join the Chamber\",\"title\":\"Membership\",\"description\":\"Value-based membership: the benefits, privileges and services you receive correspond to your membership tier.\"}','2026-12-10 19:55:09','2026-12-10 19:55:09'),(15,'membership','classes','{\"title\":\"Classes of Membership\",\"items\":[{\"title\":\"Chamber Members\",\"text\":\"Individuals, companies, corporations or organisations engaged in industry, commerce or professional business enterprises.\"},{\"title\":\"Associate & Affiliate Members\",\"text\":\"Trade or professional associations, institutions or bodies whose objectives are wholly or partly similar to those of the Chamber.\"},{\"title\":\"Honorary Members\",\"text\":\"Chamber Members elected at the AGM in recognition of their service to the Chamber. Honorary membership is for life.\"}]}','2026-12-10 19:55:09','2026-12-10 19:55:09'),(16,'membership','rules','{\"title\":\"Subscriptions & Good Standing\",\"items\":[{\"title\":\"Due date\",\"text\":\"Annual subscriptions are fixed at the AGM and are payable by 1 January each year. The financial year runs from 1 January to 31 December.\"},{\"title\":\"Good standing\",\"text\":\"A member in good standing has fully paid the current annual subscription, has up-to-date details in the register, and is not under any suspension or disciplinary action.\"},{\"title\":\"Voting\",\"text\":\"Members who have not paid within 30 days of the due date lose the right to vote. To vote at the AGM a member must be in good standing and fully paid up for at least two years.\"},{\"title\":\"Suspension\",\"text\":\"A subscription still unpaid on 31 March leads to suspension. The member is notified and given one further month to pay before membership terminates.\"},{\"title\":\"Reinstatement\",\"text\":\"A terminated member may apply for reinstatement within 90 days by paying all outstanding subscriptions and the reinstatement fee.\"},{\"title\":\"Payment plans\",\"text\":\"In exceptional circumstances the Board may allow subscriptions to be paid over up to 12 months, during which membership is not suspended.\"},{\"title\":\"Resignation\",\"text\":\"Resignations must be made in writing before 31 December, otherwise the next year\'s subscription is payable.\"}]}','2026-12-10 19:55:09','2026-12-10 19:55:09');
/*!40000 ALTER TABLE `site_contents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `strategic_pillars`
--

DROP TABLE IF EXISTS `strategic_pillars`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `strategic_pillars` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `number` tinyint(3) unsigned DEFAULT NULL,
  `slug` varchar(255) NOT NULL,
  `title` varchar(255) NOT NULL,
  `objective` varchar(255) NOT NULL,
  `tagline` varchar(255) DEFAULT NULL,
  `summary` text DEFAULT NULL,
  `hero_image` varchar(255) DEFAULT NULL,
  `outcomes` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`outcomes`)),
  `focus_areas` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`focus_areas`)),
  `kpis` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`kpis`)),
  `progress` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `is_cross_cutting` tinyint(1) NOT NULL DEFAULT 0,
  `sort` int(10) unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `strategic_pillars_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `strategic_pillars`
--

LOCK TABLES `strategic_pillars` WRITE;
/*!40000 ALTER TABLE `strategic_pillars` DISABLE KEYS */;
INSERT INTO `strategic_pillars` VALUES (1,1,'public-policy-influencing','Public Policy Influencing','Enabling policy and business environment','Advocating for predictable, private sector-friendly policies that reduce the cost of doing business.','Responsive policy frameworks and an enabling business environment are critical to the success of this plan. Top of the Chamber\'s lobby agenda is the need for predictable private sector and MSME-friendly policies that reduce the current high cost of doing business and ensure broad-based wealth creation that spills over to the vulnerable in society.','https://images.unsplash.com/photo-1522202176988-66273c2fd55f?auto=format&fit=crop&w=1800&q=80','[\"Predictable, private sector and MSME-friendly policies.\",\"A reduced cost of doing business in Livingstone and Zambia.\",\"Evidence-based research that strengthens the Chamber\'s lobby for a conducive policy environment.\"]','[{\"title\":\"Strategic lobby & advocacy partnerships\",\"description\":\"Engage public and private sector stakeholders to secure responsive policy frameworks and an enabling business environment.\"},{\"title\":\"Policy & business research capacity\",\"description\":\"Improve the Chamber\'s in-house policy and business development research to produce evidence-based results.\"},{\"title\":\"Local-level advocacy skills\",\"description\":\"Improve local-level lobby and advocacy skills among members.\"},{\"title\":\"Public-Private Dialogue\",\"description\":\"Strengthen PPD and liaison with senior levels of government and state agencies through the policy and advocacy unit.\"}]','[{\"label\":\"Policy submissions \\/ position papers\",\"target\":\"Set in annual work plan\"},{\"label\":\"Public-Private Dialogue engagements\",\"target\":\"Set in annual work plan\"},{\"label\":\"Research briefs published\",\"target\":\"Set in annual work plan\"}]',0,0,10,1,'2026-12-10 19:55:09','2026-12-10 19:55:09'),(2,2,'msme-competitiveness','MSME Competitiveness','Increased value-adding services and enhanced delivery','Designing innovative business support services that are as quick and creative as the businesses they serve.','Designing and providing value-adding services, and changing how efficiently business support is delivered, will be the hallmark of this plan. The Chamber will design new business support services and improved delivery processes that make businesses more competitive.','https://images.unsplash.com/photo-1521737604893-d14cc237f11d?auto=format&fit=crop&w=1800&q=80','[\"Increased value-adding services for the business community.\",\"Improved service delivery for enhanced profitability and competitiveness.\",\"Greater member resilience and retention.\"]','[{\"title\":\"Tailored financial products\",\"description\":\"Fairly priced, tailor-made MSME and industry-specific financial products.\"},{\"title\":\"Brand development & promotion\",\"description\":\"Bringing about brand-led businesses among MSMEs.\"},{\"title\":\"Business incubation\",\"description\":\"Physical and virtual incubation services for MSMEs.\"},{\"title\":\"Market linkages\",\"description\":\"Market linkage and market facilitation services.\"},{\"title\":\"Capacity building & mentorship\",\"description\":\"Entrepreneurial capacity building and mentorships.\"},{\"title\":\"MSME clusters\",\"description\":\"Clusters for pooled services and economies of scale and scope.\"},{\"title\":\"One-stop shop\",\"description\":\"A facility where MSMEs access services from partner business-facilitation agencies.\"},{\"title\":\"ICT for business\",\"description\":\"Promote e-payments, e-learning, e-procurement and internet use to reduce the cost of doing business.\"},{\"title\":\"In-house staff capacity\",\"description\":\"Upgrade staff skills and add key dedicated expertise.\"}]','[{\"label\":\"New business development services launched\",\"target\":\"Set in annual work plan\"},{\"label\":\"MSMEs reached through BDS & training\",\"target\":\"Set in annual work plan\"},{\"label\":\"Member retention rate\",\"target\":\"Set in annual work plan\"}]',0,0,20,1,'2026-12-10 19:55:09','2026-12-10 19:55:09'),(3,3,'partnership-for-sustainable-development','Partnership for Sustainable Development','Established strategic business partnerships','Strategic alliances that drive investment and access to services and markets.','Fostering and nurturing strategic business partnerships and alliances cuts across every area of this plan. It will be achieved by establishing business exposure and networking platforms for each business cluster, and by promoting joint investment ventures among MSMEs and with large corporate companies.','https://images.unsplash.com/photo-1552664730-d307ca884978?auto=format&fit=crop&w=1800&q=80','[\"Increased investment and access to services and markets.\",\"Joint ventures between MSMEs and large corporates in earmarked industries.\",\"Easier member access to financial, capacity-building and regulatory institutions.\"]','[{\"title\":\"Exposure & networking platforms\",\"description\":\"A home for every business cluster to share ideas and best practices and build fellowship.\"},{\"title\":\"Joint investment ventures\",\"description\":\"In tourism, renewable energy, manufacturing, agriculture, forestry, environmental conservation, creative arts and infrastructure.\"},{\"title\":\"Institutional alliances\",\"description\":\"Partnerships with financial, capacity-building and business regulatory institutions.\"},{\"title\":\"Public sector & development partners\",\"description\":\"Partnerships with local authorities, central government, corporates and development agencies.\"}]','[{\"label\":\"Active partnership agreements (MoUs)\",\"target\":\"Set in annual work plan\"},{\"label\":\"Cluster networking platforms established\",\"target\":\"Set in annual work plan\"},{\"label\":\"Joint ventures facilitated\",\"target\":\"Set in annual work plan\"}]',0,0,30,1,'2026-12-10 19:55:09','2026-12-10 19:55:09'),(4,4,'institutional-strengthening','Institutional Strengthening','Improved organisational structures and management capacity','Professional governance and management for effective service delivery and accountability.','Improved organisational structures and management capacity are key drivers of the new business model. The Chamber will reconfigure its organisational and management structure to optimise service delivery and its management and technical capabilities.','https://images.unsplash.com/photo-1504711434969-e33886168f5c?auto=format&fit=crop&w=1800&q=80','[\"Sound organisational structures and improved corporate governance.\",\"The right skills and the right people in the right staff positions.\",\"Enhanced transparency and accountability.\"]','[{\"title\":\"Revival of affiliates & members\",\"description\":\"Facilitate democratic elections that bring in visionary leaders committed to the new business model.\"},{\"title\":\"Governance structures\",\"description\":\"Strict adherence to governance ethics, administrative procedures, plans and results.\"},{\"title\":\"Official business premises\",\"description\":\"Help affiliates and members secure premises for access, visibility and local policy influence.\"},{\"title\":\"Staff establishment\",\"description\":\"Move towards the proposed structure: CEO with Administration, Finance, BDS, Membership, Programmes, Marketing & Publicity and Research functions.\"},{\"title\":\"Member expertise\",\"description\":\"Use the business development skills that already exist among members for the benefit of other non-competing businesses.\"},{\"title\":\"Systems & policies\",\"description\":\"A financial system policy and accounting manual, a management information system (dashboard), a website and member communication.\"}]','[{\"label\":\"Board meetings held (minimum 6 per year)\",\"target\":\"6 \\/ year\"},{\"label\":\"Key staff positions filled\",\"target\":\"Set in annual work plan\"},{\"label\":\"Policies & manuals adopted\",\"target\":\"Set in annual work plan\"}]',0,0,40,1,'2026-12-10 19:55:09','2026-12-10 19:55:09'),(5,NULL,'financial-sustainability','Enhanced Financial Sustainability','45% of the annual budget from own income by 2030','A cross-cutting objective: moving from project dependence to a self-sustaining Chamber.','A key driver of the strategic and business model shift is the need for the Chamber to invest innovatively in business ventures that improve its income and build its asset base. The aim is to raise the Chamber\'s sustainability index to about 45% of its annual budget by 2030.','https://images.unsplash.com/photo-1554224155-8d04cb21cd6c?auto=format&fit=crop&w=1800&q=80','[\"45% of the annual budget generated through own services and investments by 2030.\",\"A diversified income base and a growing asset base.\",\"Selected investment initiatives promoted among affiliates and members.\"]','[{\"title\":\"Adjusted membership fees\",\"description\":\"Revised fees, set by margins that keep membership within reach of the majority of members.\"},{\"title\":\"Cost recovery & service charges\",\"description\":\"Design and promotion of cost-sharing, cost-recovery and commission\\/service charges.\"},{\"title\":\"Membership growth\",\"description\":\"Membership campaigns, recruitment of corporates, and member retention.\"},{\"title\":\"Fundraising & sponsorship\",\"description\":\"Fundraising, member sponsorship and donor-funded projects.\"}]','[{\"label\":\"Share of annual budget from own income\",\"target\":\"45% by 2030\"},{\"label\":\"Paid-up members in good standing\",\"target\":\"Set in annual work plan\"},{\"label\":\"Non-subscription income streams\",\"target\":\"Set in annual work plan\"}]',0,1,50,1,'2026-12-10 19:55:09','2026-12-10 19:55:09');
/*!40000 ALTER TABLE `strategic_pillars` ENABLE KEYS */;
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
INSERT INTO `users` VALUES (1,'Test User','test@example.com',NULL,NULL,'2026-06-09 16:58:18','$2y$12$CoAWNWrJ0hFBWp/s7H7Dy.VnSK7wrHEqQWRCUapqdlZcMjnuWv6t2',0,NULL,'dUBt92wbqfMzNasV7c0S3s269ZhycogjWVCRRCqCPSJlOgS0TupibNV4v4Hy','2026-06-09 16:58:19','2026-12-10 19:33:42'),(2,'Admin User','admin@livcci.local',NULL,NULL,'2026-06-09 16:58:19','$2y$12$/Mx4PV1HPwONqBpm9lmer.8yTKjVyrXbaISDY8CLQqcLM/QMkDySS',1,'super_admin','L7Zq5oz3LQANVQWbMhztrXmuDzhMzxqEUYAB4MedZgHblP7zIEGY3MDlhCAF','2026-06-09 16:58:19','2026-12-10 19:33:42'),(3,'Kabamba Mutale','oristudio.01@gmail.com',NULL,NULL,NULL,'$2y$12$A5gJNGRaJTzeM6LeiMr5T.uNIstVwA4zS0o1FT4VDF0Z1esuC7gPS',0,NULL,'O1gZpbORgZHLyjPaGWyduPbKnZOgSnvnVVs2trGTmz3IlFmd4o0XKKOcnRbN','2026-06-24 02:57:31','2026-12-10 19:33:43'),(6,'ALEX MUKETOI','alex@livcci.local',NULL,NULL,NULL,'$2y$12$Tw2RcM2KEJxtaNF.d28r4uDApXRI0CKc/z28ms0rTKm4CcLk4RfYG',0,NULL,'v1kUNZAi7HQLNQ8CP2hE2hlURtUmesFhoxbLDlHjTVlKPjsO500ANmGKqwnQ','2026-07-07 05:08:40','2026-12-10 19:33:43'),(8,'MUTALE KABAMBA','tester@thinkerhub.online',NULL,NULL,NULL,'$2y$12$oYsTKrRpS4YseCx4kg3G4u4Yl0.VVLVM3gMUFCm6o/TVH2Xu5QKcG',0,NULL,'bLU3cLoZ0oAbLX2YoyEipCSbMZSxMqaqLTWFwxwzZUlsufbJRl4bfEdSnTTQ','2026-12-04 04:41:42','2026-12-10 19:33:44');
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

-- Dump completed on 2026-12-11 16:30:34
