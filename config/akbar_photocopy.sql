/*M!999999\- enable the sandbox mode */ 
-- MariaDB dump 10.19-11.8.1-MariaDB, for debian-linux-gnu (x86_64)
--
-- Host: localhost    Database: akbar_photocopy
-- ------------------------------------------------------
-- Server version	11.8.1-MariaDB-2

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*M!100616 SET @OLD_NOTE_VERBOSITY=@@NOTE_VERBOSITY, NOTE_VERBOSITY=0 */;

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
set autocommit=0;
INSERT INTO `categories` VALUES
(1,'Alat Tulis','Berbagai macam alat tulis berkualitas','active','2025-07-07 14:51:09'),
(2,'Fotokopi & Print','Layanan fotokopi dan print dokumen','active','2025-07-07 14:51:09'),
(3,'Perlengkapan Kantor','Perlengkapan kantor dan administrasi','active','2025-07-07 14:51:09'),
(4,'Buku & Kertas','Buku tulis dan berbagai jenis kertas','active','2025-07-07 14:51:09');
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;
commit;

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `products` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(200) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `stock` int(11) DEFAULT 0,
  `unit` varchar(20) DEFAULT 'pcs',
  `status` enum('in_stock','out_of_stock','coming_soon') DEFAULT 'in_stock',
  `image` varchar(255) DEFAULT NULL,
  `is_featured` tinyint(1) DEFAULT 0,
  `is_bestseller` tinyint(1) DEFAULT 0,
  `is_promo` tinyint(1) DEFAULT 0,
  `promo_price` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `category_id` (`category_id`),
  CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `products`
--

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
set autocommit=0;
INSERT INTO `products` VALUES
(1,'Buku Tulis A4',4,'Buku tulis berkualitas dengan kertas HVS',15000.00,300,'pcs','in_stock','https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?w=300&h=200&fit=crop',1,1,0,NULL,'2025-07-07 14:51:10'),
(2,'Pulpen Premium',1,'Pulpen tinta gel berkualitas tinggi',5000.00,200,'pcs','in_stock','https://images.unsplash.com/photo-1586953208448-b95a79798f07?w=300&h=200&fit=crop',1,0,1,7000.00,'2025-07-07 14:51:10'),
(3,'Fotokopi A4',2,'Fotokopi hitam putih berkualitas tinggi',300.00,999,'lembar','in_stock','https://images.unsplash.com/photo-1554224155-8d04cb21cd6c?w=300&h=200&fit=crop',1,0,0,NULL,'2025-07-07 14:51:10'),
(4,'Pensil 2B',1,'Pensil kayu berkualitas untuk menulis',2000.00,180,'pcs','in_stock','https://images.unsplash.com/photo-1581833971358-2c8b550f87b3?w=300&h=200&fit=crop',0,0,0,NULL,'2025-07-07 14:51:10'),
(5,'Map Plastik',3,'Map plastik transparan untuk dokumen',3000.00,120,'pcs','in_stock','https://images.unsplash.com/photo-1606092195730-5d7b9af1efc5?w=300&h=200&fit=crop',1,1,0,NULL,'2025-07-07 14:51:10'),
(6,'Kertas A4 HVS',4,'Kertas HVS 70gsm untuk fotokopi',50000.00,80,'rim','in_stock','https://images.unsplash.com/photo-1589829085413-56de8ae18c73?w=300&h=200&fit=crop',1,0,1,55000.00,'2025-07-07 14:51:10'),
(7,'Spidol Whiteboard',1,'Spidol untuk papan tulis putih',8000.00,90,'pcs','in_stock','https://images.unsplash.com/photo-1513475382585-d06e58bcb0e0?w=300&h=200&fit=crop',0,0,0,NULL,'2025-07-07 14:51:10'),
(8,'Stabilo Highlighter',1,'Stabilo penanda warna-warni',6000.00,75,'pcs','in_stock','https://images.unsplash.com/photo-1513475382585-d06e58bcb0e0?w=300&h=200&fit=crop',0,0,0,NULL,'2025-07-07 14:51:10'),
(9,'Binder Clip',3,'Klip binder berbagai ukuran',1500.00,200,'pack','in_stock','https://images.unsplash.com/photo-1606092195730-5d7b9af1efc5?w=300&h=200&fit=crop',0,0,0,NULL,'2025-07-07 14:51:10'),
(10,'Amplop Coklat',3,'Amplop coklat ukuran A4',500.00,300,'pcs','in_stock','https://images.unsplash.com/photo-1589829085413-56de8ae18c73?w=300&h=200&fit=crop',0,0,0,NULL,'2025-07-07 14:51:10');
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;
commit;

--
-- Table structure for table `services`
--

DROP TABLE IF EXISTS `services`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `services` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `unit` varchar(20) DEFAULT 'lembar',
  `status` enum('active','inactive') DEFAULT 'active',
  `icon` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `services`
--

LOCK TABLES `services` WRITE;
/*!40000 ALTER TABLE `services` DISABLE KEYS */;
set autocommit=0;
INSERT INTO `services` VALUES
(1,'Fotokopi Hitam Putih','Fotokopi dokumen hitam putih berkualitas tinggi',300.00,'lembar','active','fas fa-copy','2025-07-07 14:51:10'),
(2,'Fotokopi Berwarna','Fotokopi dokumen berwarna dengan kualitas terbaik',1500.00,'lembar','active','fas fa-copy','2025-07-07 14:51:10'),
(3,'Print Dokumen','Print dokumen dari file digital',500.00,'lembar','active','fas fa-print','2025-07-07 14:51:10'),
(4,'Jilid Dokumen','Jilid dokumen spiral atau ring',5000.00,'dokumen','active','fas fa-book','2025-07-07 14:51:10'),
(5,'Laminasi','Laminasi dokumen untuk perlindungan',2000.00,'lembar','active','fas fa-layer-group','2025-07-07 14:51:10');
/*!40000 ALTER TABLE `services` ENABLE KEYS */;
UNLOCK TABLES;
commit;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
set autocommit=0;
INSERT INTO `users` VALUES
(1,'admin','admin@akbarphotocopy.com','$2y$12$W1pyJtU4we2SrXs361hhvehAOZUy.JqGWpPlgh0eOD52CYkpmCFV2','2025-07-07 14:51:09','2025-07-10 16:54:36');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
commit;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*M!100616 SET NOTE_VERBOSITY=@OLD_NOTE_VERBOSITY */;

-- Dump completed on 2025-07-11  0:13:18
