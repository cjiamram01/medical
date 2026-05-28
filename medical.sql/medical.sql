/*
SQLyog Ultimate v8.82 
MySQL - 5.5.5-10.4.34-MariaDB-1:10.4.34+maria~ubu2004 : Database - db_medical
*********************************************************************
*/

/*!40101 SET NAMES utf8 */;

/*!40101 SET SQL_MODE=''*/;

/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
CREATE DATABASE /*!32312 IF NOT EXISTS*/`db_medical` /*!40100 DEFAULT CHARACTER SET latin1 COLLATE latin1_swedish_ci */;

USE `db_medical`;

/*Table structure for table `case_adjusts` */

DROP TABLE IF EXISTS `case_adjusts`;

CREATE TABLE `case_adjusts` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `code` varchar(50) DEFAULT NULL,
  `reason_name_th` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reason_name_en` varchar(200) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

/*Data for the table `case_adjusts` */

insert  into `case_adjusts`(`id`,`code`,`reason_name_th`,`reason_name_en`) values (5,'SR01','ชำรุด/แตกหัก','Damaged'),(6,'SR02','หมดอายุ','Expired'),(7,'SR03','สูญหาย/ของขาด','Lost'),(8,'SR04','ปรับยอดตรวจนับ','Correction');

/*Table structure for table `company_profiles` */

DROP TABLE IF EXISTS `company_profiles`;

CREATE TABLE `company_profiles` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `code` varchar(200) DEFAULT NULL,
  `company_name` varchar(200) DEFAULT NULL,
  `company_profile` text DEFAULT NULL,
  `address` text DEFAULT NULL,
  `logo` varchar(200) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

/*Data for the table `company_profiles` */

/*Table structure for table `departments` */

DROP TABLE IF EXISTS `departments`;

CREATE TABLE `departments` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `code` varchar(20) DEFAULT NULL,
  `department_name` varchar(200) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

/*Data for the table `departments` */

insert  into `departments`(`id`,`code`,`department_name`) values (1,'D01','IT'),(2,'D02','Production'),(3,'D03','Store Warehouse'),(4,'D04','HR');

/*Table structure for table `drug_type` */

DROP TABLE IF EXISTS `drug_type`;

CREATE TABLE `drug_type` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `code` varchar(10) DEFAULT NULL,
  `drug_type` varchar(200) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `drug_type` */

insert  into `drug_type`(`id`,`code`,`drug_type`) values (1,'D01','เวชภัณฑ์'),(2,'D02','ยาภายนอก'),(3,'D03','ยาภายใน');

/*Table structure for table `drugs_store` */

DROP TABLE IF EXISTS `drugs_store`;

CREATE TABLE `drugs_store` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `drug_code` varchar(20) DEFAULT NULL,
  `drug_name` varchar(200) DEFAULT NULL,
  `drug_type` varchar(10) DEFAULT NULL,
  `unit` varchar(10) DEFAULT NULL,
  `min_stock` int(11) DEFAULT NULL,
  `updated_date` datetime DEFAULT NULL,
  `created_date` datetime DEFAULT NULL,
  `stock` int(11) DEFAULT NULL,
  `bar_code` varchar(200) DEFAULT NULL,
  `expire_day` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `drugs_store` */

insert  into `drugs_store`(`id`,`drug_code`,`drug_name`,`drug_type`,`unit`,`min_stock`,`updated_date`,`created_date`,`stock`,`bar_code`,`expire_day`) values (1,'DRG-63BDFD70','Chlofeniramine','D01','เม็ด',100,'2026-05-23 07:16:21','2026-05-22 15:46:47',0,'xxxx0101',100),(2,'DRG-B265BA15','Paracetamol','D01','เม็ด',100,'2026-05-26 03:42:05','2026-05-22 15:53:10',70,'xxxx0102',100),(3,'DRG-5390904D','Peniciline','D01','เม็ด',100,'2026-05-25 03:04:08','2026-05-22 15:53:45',0,'xxxx0103',100),(4,'DRG-2CBF57F7','Amoxicillin','D03','เม็ด',100,'2026-05-25 07:35:11','2026-05-25 03:05:52',100,'XDX00123',100);

/*Table structure for table `notifications` */

DROP TABLE IF EXISTS `notifications`;

CREATE TABLE `notifications` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `drug_code` varchar(20) DEFAULT NULL,
  `lot_number` varchar(100) DEFAULT NULL,
  `qty` int(11) DEFAULT NULL,
  `stock` int(11) DEFAULT NULL,
  `created_date` datetime DEFAULT NULL,
  `updated_date` datetime DEFAULT NULL,
  `reason` varchar(20) DEFAULT NULL,
  `description` mediumtext DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `notifications` */

insert  into `notifications`(`id`,`drug_code`,`lot_number`,`qty`,`stock`,`created_date`,`updated_date`,`reason`,`description`) values (4,'DRG-B265BA15','LOT-CFDB640C0A538B93',30,70,'2026-05-26 03:42:05','2026-05-26 03:42:05','SR02','หมดอายุไป 30');

/*Table structure for table `opd` */

DROP TABLE IF EXISTS `opd`;

CREATE TABLE `opd` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `patient_code` varchar(20) DEFAULT NULL,
  `admiss_date` date DEFAULT NULL,
  `admiss_time` time DEFAULT NULL,
  `shift_type` varchar(10) DEFAULT NULL,
  `reason` varchar(10) DEFAULT NULL,
  `bp` int(11) DEFAULT NULL,
  `temperature` float DEFAULT NULL,
  `pulse` float DEFAULT NULL,
  `symtomp_group` varchar(10) DEFAULT NULL,
  `symtomp_type` varchar(10) DEFAULT NULL,
  `rest_from` time DEFAULT NULL,
  `rest_to` time DEFAULT NULL,
  `is_transfer` tinyint(1) DEFAULT NULL,
  `hospital` varchar(300) DEFAULT NULL,
  `issue_start` datetime DEFAULT NULL,
  `issue_end` datetime DEFAULT NULL,
  `is_issue` tinyint(1) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

/*Data for the table `opd` */

/*Table structure for table `opd_drugs_trans` */

DROP TABLE IF EXISTS `opd_drugs_trans`;

CREATE TABLE `opd_drugs_trans` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `opd_no` bigint(20) DEFAULT NULL,
  `drug_code` varchar(20) DEFAULT NULL,
  `quantity` int(11) DEFAULT NULL,
  `created_date` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

/*Data for the table `opd_drugs_trans` */

insert  into `opd_drugs_trans`(`id`,`opd_no`,`drug_code`,`quantity`,`created_date`) values (2,3,'DRG-B265BA15',1,'2026-05-23 02:26:28'),(3,3,'DRG-63BDFD70',1,'2026-05-23 02:26:28');

/*Table structure for table `patients` */

DROP TABLE IF EXISTS `patients`;

CREATE TABLE `patients` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `code` varchar(50) DEFAULT NULL,
  `first_name` varchar(200) DEFAULT NULL,
  `last_name` varchar(200) DEFAULT NULL,
  `department` varchar(20) DEFAULT NULL,
  `position` varchar(20) DEFAULT NULL,
  `gender` varchar(2) DEFAULT NULL,
  `birth_date` datetime DEFAULT NULL,
  `customer_code` varchar(20) DEFAULT NULL,
  `created_date` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

/*Data for the table `patients` */

insert  into `patients`(`id`,`code`,`first_name`,`last_name`,`department`,`position`,`gender`,`birth_date`,`customer_code`,`created_date`) values (2,'PAT-6A100FA0091DC','chatchai','jiamram','GR001','GR002','M','2026-05-22 00:00:00','DTC001','2026-05-22 08:11:12');

/*Table structure for table `reasons` */

DROP TABLE IF EXISTS `reasons`;

CREATE TABLE `reasons` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `code` varchar(10) NOT NULL,
  `reason_name` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

/*Data for the table `reasons` */

insert  into `reasons`(`id`,`code`,`reason_name`) values (1,'R01','เจ็บป่วยทั่วไป'),(2,'R02','อุบัติเหตุ'),(3,'R03','ขอรับยาอย่างเดียว'),(4,'R04','นัดดูอาการ/ล้างแผล'),(5,'R05','รับเข้ากล่องยา');

/*Table structure for table `shift_types` */

DROP TABLE IF EXISTS `shift_types`;

CREATE TABLE `shift_types` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `code` varchar(200) NOT NULL,
  `shift_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

/*Data for the table `shift_types` */

insert  into `shift_types`(`id`,`code`,`shift_name`) values (1,'S01','เช้า (Day Shift)'),(2,'S02','ดึก (Night Shift)'),(3,'S03','ล่วงเวลา (OT)');

/*Table structure for table `stock_in` */

DROP TABLE IF EXISTS `stock_in`;

CREATE TABLE `stock_in` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `drug_code` varchar(20) DEFAULT NULL,
  `lot_number` varchar(20) DEFAULT NULL,
  `qty` int(11) DEFAULT NULL,
  `created_date` datetime DEFAULT NULL,
  `supplier` varchar(20) DEFAULT NULL,
  `received_date` datetime DEFAULT NULL,
  `expired_date` datetime DEFAULT NULL,
  `updated_date` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

/*Data for the table `stock_in` */

insert  into `stock_in`(`id`,`drug_code`,`lot_number`,`qty`,`created_date`,`supplier`,`received_date`,`expired_date`,`updated_date`) values (9,'DRG-2CBF57F7','LOT-5A9E3CDB98FA334F',100,'2026-05-25 00:00:00','SUP-324FD69F','2026-05-25 00:00:00','2026-09-02 00:00:00',NULL),(10,'DRG-B265BA15','LOT-CFDB640C0A538B93',100,'2026-05-25 00:00:00','SUP-C4F1F400','2026-05-25 00:00:00','2026-09-02 00:00:00',NULL);

/*Table structure for table `suppliers` */

DROP TABLE IF EXISTS `suppliers`;

CREATE TABLE `suppliers` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `code` varchar(20) DEFAULT NULL,
  `supplier_name` varchar(200) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `district` varchar(100) DEFAULT NULL,
  `province` varchar(100) DEFAULT NULL,
  `tel_no` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `created_date` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

/*Data for the table `suppliers` */

insert  into `suppliers`(`id`,`code`,`supplier_name`,`address`,`district`,`province`,`tel_no`,`email`,`created_date`) values (1,'SUP-F8A494FF','Srontep Chemical ','string','string','string','string','sronthep@gmail.com','2026-05-23 02:11:52'),(2,'SUP-324FD69F','Sirichanya Phamacy','153','เมือง','บุรึรัมย','0445688825','sririchanya@gmail.com','2026-05-23 09:58:51'),(3,'SUP-C4F1F400','Chemistech Phamacy','152/3 M 5 T Pruyai A Meuang P Nakhornrachasima','เมือง','นครราชสีมา','0832302608','Chemistech@gmail.com','2026-05-23 09:59:29');

/*Table structure for table `symtom_groups` */

DROP TABLE IF EXISTS `symtom_groups`;

CREATE TABLE `symtom_groups` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `code` varchar(20) NOT NULL,
  `name_th` varchar(200) NOT NULL,
  `name_en` varchar(200) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `status` smallint(6) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=40 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `symtom_groups` */

insert  into `symtom_groups`(`id`,`code`,`name_th`,`name_en`,`description`,`status`) values (2,'A01','ปวดหลัง','Low back pain',NULL,NULL),(3,'A02','รับยาเข้ากล่อง','',NULL,NULL),(4,'A09','ท้องเสีย / อาหารเป็นพิษ','Diarrhea',NULL,NULL),(5,'G43','ไมเกรน','Migraine',NULL,NULL),(6,'H10','ระคายเคืองตา','Eye Irritation',NULL,NULL),(7,'H10.9','ตาอักเสบ / ตาแดง','Conjunctivitis',NULL,NULL),(8,'H92','ปวดหู / หูอื้อ','Earache',NULL,NULL),(9,'J00','ไข้หวัด','Common Cold',NULL,NULL),(10,'J02','คออักเสบ / เจ็บคอ','Pharyngitis',NULL,NULL),(11,'J11','ไข้หวัดใหญ่','Influenza',NULL,NULL),(12,'J30','แพ้อากาศ / น้ำมูกไหล','Rhinitis',NULL,NULL),(13,'K29','โรคกระเพาะอาหาร','Gastritis',NULL,NULL),(14,'K30','ท้องอืด / อาหารไม่ย่อย','Dyspepsia',NULL,NULL),(15,'K59.0','ท้องผูก','Constipation',NULL,NULL),(16,'L23','ผื่นคัน / ผิวหนังอักเสบ','Dermatitis',NULL,NULL),(17,'L50','ผื่นแพ้ / ลมพิษ','Urticaria',NULL,NULL),(18,'M54.2','ปวดคอ / คอเคล็ด','Neck Pain',NULL,NULL),(19,'M54.5','ปวดหลัง','Back Pain',NULL,NULL),(20,'M65.3','นิ้วล็อค','Trigger Finger',NULL,NULL),(21,'M79.1','ปวดกล้ามเนื้อ','Myalgia',NULL,NULL),(22,'M79.5','สิ่งแปลกปลอมตำ / ฝังในเนื้อ','Foreign Body',NULL,NULL),(23,'M79.7','ออฟฟิศซินโดรม','Office Syndrome',NULL,NULL),(24,'N94.6','ปวดประจำเดือน','Dysmenorrhea',NULL,NULL),(25,'R05','ไอ','Cough',NULL,NULL),(26,'R10','ปวดท้อง / จุกเสียด','Abdominal Pain',NULL,NULL),(27,'R42','วิงเวียนศีรษะ / บ้านหมุน','Dizziness',NULL,NULL),(28,'R50','ไข้ / ตัวร้อน','Fever',NULL,NULL),(29,'R51','ปวดศีรษะ','Headache',NULL,NULL),(30,'R53','อ่อนเพลีย','Fatigue',NULL,NULL),(31,'R55','หน้ามืด / เป็นลม','Syncope',NULL,NULL),(32,'T00','แผลถลอก','Abrasion',NULL,NULL),(33,'T14.0','ฟกช้ำ','Contusion',NULL,NULL),(34,'T14.1','แผลเปิด / แผลมีคมบาด','Open Wound',NULL,NULL),(35,'T14.3','กล้ามเนื้ออักเสบ / เคล็ดขัดยอก','Strain',NULL,NULL),(36,'T15','สิ่งแปลกปลอมเข้าตา','Foreign Body in Eye',NULL,NULL),(37,'T30','แผลไฟไหม้ / น้ำร้อนลวก','Burn',NULL,NULL),(38,'T63.4','แมลงสัตว์กัดต่อย','Insect Bite',NULL,NULL),(39,'T79.3','บาดแผลติดเชื้อ','Infect Wound',NULL,NULL);

/*Table structure for table `users` */

DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `user_name` varchar(150) NOT NULL,
  `staff_name` varchar(300) NOT NULL,
  `description` text NOT NULL,
  `password` varchar(600) NOT NULL,
  `photo_profile` varchar(200) NOT NULL,
  `created_date` date NOT NULL,
  `role` varchar(50) NOT NULL,
  `certificate_no` varchar(50) DEFAULT NULL,
  `department` varchar(20) DEFAULT NULL,
  `duty` varchar(200) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

/*Data for the table `users` */

insert  into `users`(`id`,`user_name`,`staff_name`,`description`,`password`,`photo_profile`,`created_date`,`role`,`certificate_no`,`department`,`duty`) values (1,'cjiamram','chatchai jiamram','-','$2y$10$ndpS8DJsKDyBzbOzuzGY7.KV6fUFmV75pGrXmytyUHzN.2XGTFyrG','','2026-05-22','admin','CERT-0125569','D01','Programmer');

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;
