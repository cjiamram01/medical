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
  `register_date` datetime DEFAULT NULL,
  `created_date` datetime DEFAULT NULL,
  `status` tinyint(4) DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

/*Data for the table `company_profiles` */

insert  into `company_profiles`(`id`,`code`,`company_name`,`company_profile`,`address`,`logo`,`register_date`,`created_date`,`status`) values (2,'COM-6A19BBC9CFC1C','Srinakorn','','','/uploads/companies/user_2_1780110383.jpg','2026-05-29 00:00:00','2026-05-29 16:16:09',1),(3,'COM-6A1A55075A033','ประจักษ์อุตสาหกรรม','','123544',NULL,'2026-05-30 00:00:00','2026-05-30 03:09:59',1);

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
  `unit_price` decimal(18,2) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `drugs_store` */

insert  into `drugs_store`(`id`,`drug_code`,`drug_name`,`drug_type`,`unit`,`min_stock`,`updated_date`,`created_date`,`stock`,`bar_code`,`expire_day`,`unit_price`) values (1,'DRG-63BDFD70','Chlofeniramine','D01','เม็ด',100,'2026-05-30 14:05:37','2026-05-22 15:46:47',100,'xxxx0101',100,'1.00'),(2,'DRG-B265BA15','Paracetamol','D01','แผง',100,'2026-05-31 13:22:12','2026-05-22 15:53:10',58,'xxxx0102',100,'35.00'),(3,'DRG-5390904D','Peniciline','D01','แผง',100,'2026-05-30 14:08:11','2026-05-22 15:53:45',100,'xxxx0103',100,'60.00'),(4,'DRG-2CBF57F7','Amoxicillin','D03','แผง',100,'2026-05-30 14:30:43','2026-05-25 03:05:52',96,'XDX00123',100,'100.00'),(5,'DRG-56B73FDD','Milk of Magnesia','D03','ขวด',100,'2026-06-01 13:14:08','2026-05-27 07:30:30',99,'DA123XC',50,'80.00'),(6,'DRG-C684E03F','Antihistamine (Non-drowsy, e.g., Loratadine','D03','แผง',50,'2026-05-30 14:26:45','2026-05-27 07:33:52',99,'XD00102s',100,'80.00'),(7,'DRG-BA3FBB8A','Antihistamine (Non-drowsy)','D03','แผง',100,'2026-05-30 14:09:39','2026-05-27 07:35:01',100,'HS123445',100,'60.00'),(8,'DRG-0BC1D2B3','Antacid / Carminative Tablets','D03','แผง',100,'2026-06-01 13:14:08','2026-05-27 07:36:19',99,'DG00234',100,'100.00'),(9,'DRG-957E3B60','Oral Rehydration Salts (ORS)','D03','ซอง',100,'2026-05-31 13:18:46','2026-05-27 07:37:14',85,'DFFE001',100,'40.00'),(10,'DRG-EAEF08C0','Activated Charcoal','D03','แผง',100,'2026-06-01 13:14:08','2026-05-27 07:37:59',99,'DSEEEE001',100,'90.00'),(11,'DRG-D9ECC3F7','Cough Syrup / Mucolytic','D03','ขวด',100,'2026-05-30 14:02:48','2026-05-27 07:39:20',0,'DET12001',100,'80.00'),(12,'DRG-2B7B6730','Normal Saline Solution (NSS)','D02','ขวด',200,'2026-05-30 14:01:23','2026-05-27 07:40:05',0,'FE00123',100,'40.00'),(13,'DRG-C588FDD7','Ethyl Alcohol (70%)','D02','ขวด',50,'2026-05-30 14:03:53','2026-05-27 07:49:54',50,'ETH0012',100,'50.00'),(14,'DRG-DBE85775','Calamine Lotion','D02','ขวด',50,'2026-05-30 14:11:25','2026-05-27 07:50:36',100,'CAL00122',100,'99.99'),(15,'DRG-9BB4ACB6','Hydrocortisone Cream','D02','หลอด',20,'2026-05-30 14:12:03','2026-05-27 07:51:47',100,'CRM001',100,'100.00');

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
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `notifications` */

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
  `symptom` text DEFAULT NULL,
  `suggestion` text DEFAULT NULL,
  `charge` decimal(18,0) DEFAULT NULL,
  `document_path` varchar(500) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

/*Data for the table `opd` */

insert  into `opd`(`id`,`patient_code`,`admiss_date`,`admiss_time`,`shift_type`,`reason`,`bp`,`temperature`,`pulse`,`symtomp_group`,`symtomp_type`,`rest_from`,`rest_to`,`is_transfer`,`hospital`,`issue_start`,`issue_end`,`is_issue`,`symptom`,`suggestion`,`charge`,`document_path`) values (14,'PAT-6A100FA0091DC','2026-05-30','21:21:00','S01','R01',120,37,90,'A09','T01',NULL,NULL,0,'',NULL,NULL,0,'อาการติดเชื้อในลำใส้','กินน้ำเยอะๆ งดนำ น้ำตาล',NULL,'/uploads/opd-docs/opd_14_1780319648.pdf'),(15,'PAT-6A165FB58682D','2026-05-30','21:23:00','S01','R01',120,37,90,'G43','T02',NULL,NULL,0,'',NULL,NULL,0,'ปวดหัวหนักมา','กินยาแล้วนอนพัก','100',NULL),(16,'PAT-6A166048BCBCA','2026-05-30','21:24:00','S01','R01',120,37,90,'H10.9','T01',NULL,NULL,0,'',NULL,NULL,0,'ปวดตา','นอนพักกินยา','200',NULL),(17,'PAT-6A165FB58682D','2026-05-30','21:26:00','S02','R03',120,37,90,'A01','T01',NULL,NULL,0,'',NULL,NULL,0,'ปวดหลังกระดูกทับเส้น','นอนพัก','100',NULL),(18,'PAT-6A100FA0091DC','2026-05-30','21:29:00','S01','R03',120,37,90,'A02','T01',NULL,NULL,0,'',NULL,NULL,0,'ตัวร้อน','นอนพัก','100',NULL),(19,'PAT-6A100FA0091DC','2026-05-31','19:55:00','S01','R03',120,37,90,'A01','T01',NULL,NULL,0,'',NULL,NULL,0,'xxxx','xxxxx','0','/uploads/opd-docs/opd_19_1780233052.pdf'),(20,'PAT-6A100FA0091DC','2026-05-31','19:55:00','S01','R03',120,37,90,'A01','T01',NULL,NULL,0,'',NULL,NULL,0,'xxxx','xxxxx','0','/uploads/opd-docs/opd_20_1780233074.jpg'),(21,'PAT-6A100FA0091DC','2026-05-31','20:11:00','S03','R01',120,37,90,'A09','T02',NULL,NULL,0,'',NULL,NULL,0,'Dehydration','Dring more water','0',NULL),(22,'PAT-6A100FA0091DC','2026-05-31','19:55:00','S01','R03',120,37,90,'A01','T01',NULL,NULL,0,'',NULL,NULL,0,'xxxx','xxxxx','0','/uploads/opd-docs/opd_22_1780233545.jpg'),(23,'PAT-6A100FA0091DC','2026-05-31','12:42:00','S02','R01',120,37,90,'G43','T01',NULL,NULL,0,'',NULL,NULL,0,'ปวดหัว','นอนพัก','0','/uploads/opd-docs/opd_23_1780233732.pdf');

/*Table structure for table `opd_drugs_trans` */

DROP TABLE IF EXISTS `opd_drugs_trans`;

CREATE TABLE `opd_drugs_trans` (
  `id` bigint(20) NOT NULL AUTO_INCREMENT,
  `opd_no` bigint(20) DEFAULT NULL,
  `drug_code` varchar(20) DEFAULT NULL,
  `quantity` int(11) DEFAULT NULL,
  `created_date` datetime DEFAULT NULL,
  `total_price` decimal(18,2) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=58 DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

/*Data for the table `opd_drugs_trans` */

insert  into `opd_drugs_trans`(`id`,`opd_no`,`drug_code`,`quantity`,`created_date`,`total_price`) values (25,15,'DRG-B265BA15',1,'2026-05-30 14:24:43','35.00'),(26,16,'DRG-C684E03F',1,'2026-05-30 14:26:45','80.00'),(27,17,'DRG-2CBF57F7',3,'2026-05-30 14:28:18','300.00'),(28,18,'DRG-B265BA15',1,'2026-05-30 14:30:43','35.00'),(29,18,'DRG-2CBF57F7',1,'2026-05-30 14:30:43','35.00'),(45,20,'DRG-B265BA15',10,'2026-05-31 13:11:13',NULL),(50,19,'DRG-B265BA15',10,'2026-05-31 13:17:42',NULL),(51,21,'DRG-957E3B60',15,'2026-05-31 13:18:46',NULL),(53,22,'DRG-B265BA15',10,'2026-05-31 13:19:05',NULL),(54,23,'DRG-B265BA15',10,'2026-05-31 13:22:12',NULL),(55,14,'DRG-56B73FDD',1,'2026-06-01 13:14:08',NULL),(56,14,'DRG-0BC1D2B3',1,'2026-06-01 13:14:08',NULL),(57,14,'DRG-EAEF08C0',1,'2026-06-01 13:14:08',NULL);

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
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

/*Data for the table `patients` */

insert  into `patients`(`id`,`code`,`first_name`,`last_name`,`department`,`position`,`gender`,`birth_date`,`customer_code`,`created_date`) values (2,'PAT-6A100FA0091DC','chatchai','jiamram','D01','Programer','M','2026-05-22 00:00:00','COM-6A19BBC9CFC1C','2026-05-22 08:11:12'),(3,'PAT-6A165FB58682D','Sompol','Skolthee','D03','Manager','M','1976-01-01 00:00:00','COM-6A1A55075A033','2026-05-27 03:06:29'),(4,'PAT-6A165FE1E0E2E','Mana','Karapapan','D01','IT Manager','M','2005-06-05 00:00:00','COM-6A19BBC9CFC1C','2026-05-27 03:07:13'),(5,'PAT-6A166048BCBCA','Sakoltee','Srimano','D02','Production Engineer','F','2010-03-01 00:00:00','COM-6A1A55075A033','2026-05-27 03:08:56');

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
  `receive_stock` int(11) DEFAULT NULL,
  `unit_price` decimal(18,2) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

/*Data for the table `stock_in` */

insert  into `stock_in`(`id`,`drug_code`,`lot_number`,`qty`,`created_date`,`supplier`,`received_date`,`expired_date`,`updated_date`,`receive_stock`,`unit_price`) values (23,'DRG-C588FDD7','LOT-527D44E8322E2B69',50,'2026-05-30 00:00:00','SUP-324FD69F','2026-05-30 00:00:00','2026-09-07 00:00:00','2026-05-30 14:03:53',50,'80.00'),(24,'DRG-C684E03F','LOT-54CCB0E873C2B552',100,'2026-05-30 00:00:00','SUP-385662EC','2026-05-30 00:00:00','2026-09-07 00:00:00','2026-05-30 14:04:29',100,'60.00'),(25,'DRG-2CBF57F7','LOT-C2E709D3802C0F6A',100,'2026-05-30 00:00:00','SUP-F8A494FF','2026-05-30 00:00:00','2026-09-07 00:00:00','2026-05-30 14:04:59',100,'70.00'),(26,'DRG-63BDFD70','LOT-A24B76D538B655F6',100,'2026-05-30 00:00:00','SUP-0D198F30','2026-05-30 00:00:00','2026-09-07 00:00:00','2026-05-30 14:05:37',100,'60.00'),(27,'DRG-EAEF08C0','LOT-E5FEF9EA93B9654B',100,'2026-05-30 00:00:00','SUP-0D198F30','2026-05-30 00:00:00','2026-09-07 00:00:00','2026-05-30 14:06:07',100,'90.00'),(28,'DRG-B265BA15','LOT-565561C61D410848',100,'2026-05-30 00:00:00','SUP-F8A494FF','2026-05-30 00:00:00','2026-09-07 00:00:00','2026-05-30 14:07:43',100,'60.00'),(29,'DRG-5390904D','LOT-D7DDC3E111F16416',100,'2026-05-30 00:00:00','SUP-0D198F30','2026-05-30 00:00:00','2026-09-07 00:00:00','2026-05-30 14:08:11',100,'60.00'),(30,'DRG-56B73FDD','LOT-0BD3D707BCB76F56',100,'2026-05-30 00:00:00','SUP-C4F1F400','2026-05-30 00:00:00','2026-07-19 00:00:00','2026-05-30 14:08:58',100,'80.00'),(31,'DRG-BA3FBB8A','LOT-44355BB89C7F95C0',100,'2026-05-30 00:00:00','SUP-F8A494FF','2026-05-30 00:00:00','2026-09-07 00:00:00','2026-05-30 14:09:39',100,'60.00'),(32,'DRG-0BC1D2B3','LOT-1375F09615E4FFE8',100,'2026-05-30 00:00:00','SUP-385662EC','2026-05-30 00:00:00','2026-09-07 00:00:00','2026-05-30 14:10:13',100,'85.00'),(33,'DRG-957E3B60','LOT-4238921E905B8B5C',100,'2026-05-30 00:00:00','SUP-385662EC','2026-05-30 00:00:00','2026-09-07 00:00:00','2026-05-30 14:10:43',100,'60.00'),(34,'DRG-DBE85775','LOT-3424C6AEE1EEAD8A',100,'2026-05-30 00:00:00','SUP-C4F1F400','2026-05-30 00:00:00','2026-09-07 00:00:00','2026-05-30 14:11:25',100,'90.00'),(35,'DRG-9BB4ACB6','LOT-C8701EDDEA3CF1E2',100,'2026-05-30 00:00:00','SUP-F8A494FF','2026-05-30 00:00:00','2026-09-07 00:00:00','2026-05-30 14:12:03',100,'90.00');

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
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

/*Data for the table `suppliers` */

insert  into `suppliers`(`id`,`code`,`supplier_name`,`address`,`district`,`province`,`tel_no`,`email`,`created_date`) values (1,'SUP-F8A494FF','Srontep Chemical ','string','เมือง','นครราชสีมา','00832302608','sronthep@gmail.com','2026-05-23 02:11:52'),(2,'SUP-324FD69F','Sirichanya Phamacy','153','เมือง','บุรึรัมย','0445688825','sririchanya@gmail.com','2026-05-23 09:58:51'),(3,'SUP-C4F1F400','Chemistech Phamacy','152/3 M 5 T Pruyai A Meuang P Nakhornrachasima','เมือง','นครราชสีมา','0832302608','Chemistech@gmail.com','2026-05-23 09:59:29'),(4,'SUP-385662EC','Mana phesaj','15/4 maung rajburi','Maung','Samuthparkan','036458899','mana01@gmail.com','2026-05-27 07:53:44'),(5,'SUP-0D198F30','Amara Liquid Clean Co.,ltd','155','Bangkwang','Bangkok','02-5568825','AmaraCC@gmail.com','2026-05-27 07:54:43');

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
  `company` varchar(30) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

/*Data for the table `users` */

insert  into `users`(`id`,`user_name`,`staff_name`,`description`,`password`,`photo_profile`,`created_date`,`role`,`certificate_no`,`department`,`duty`,`company`) values (1,'chatchai.j','chatchai jiamram','-','$2y$10$ndpS8DJsKDyBzbOzuzGY7.KV6fUFmV75pGrXmytyUHzN.2XGTFyrG','/uploads/profiles/user_1_1779849731.jpg','2026-05-22','admin','CERT-0125569','D01','Programmer','COM-6A19BBC9CFC1C'),(2,'clerk.@','somporn srinakorn','xxx','$2y$10$vdI2NDJAsi94Y5CXFvq3KOwr/d77ukdCgdtFwMUQ.ufWrqJwH7566','','2026-06-02','staff','','D04','','COM-6A19BBC9CFC1C');

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;
