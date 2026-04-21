-- ระบบบันทึกข้อมูลก๊าซเรือนกระจก UP Net Zero
-- Database: upnetzero

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

-- --------------------------------------------------------
-- 1. สร้าง Database
-- --------------------------------------------------------
CREATE DATABASE IF NOT EXISTS `upnetzero` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `upnetzero`;

-- --------------------------------------------------------
-- 2. ตาราง affiliation_id (หน่วยงาน / คณะ)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `affiliation_id` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `affiliation_item` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ข้อมูลตัวอย่างหน่วยงาน (19 คณะ/หน่วยงาน)
INSERT INTO `affiliation_id` (`affiliation_item`) VALUES
('คณะเกษตรศาสตร์และทรัพยากรธรรมชาติ'),
('คณะเทคโนโลยีสารสนเทศและการสื่อสาร'),
('คณะนิติศาสตร์'),
('คณะพยาบาลศาสตร์'),
('คณะพลังงานและสิ่งแวดล้อม'),
('คณะแพทยศาสตร์'),
('คณะเภสัชศาสตร์'),
('คณะรัฐศาสตร์และสังคมศาสตร์'),
('คณะวิทยาศาสตร์'),
('คณะวิทยาศาสตร์การแพทย์'),
('คณะวิศวกรรมศาสตร์'),
('คณะศิลปศาสตร์'),
('คณะสถาปัตยกรรมศาสตร์และศิลปกรรมศาสตร์'),
('คณะสหเวชศาสตร์'),
('คณะสาธารณสุขศาสตร์'),
('วิทยาลัยการจัดการ'),
('วิทยาลัยการศึกษา'),
('คณะบริหารธุรกิจและนิเทศศาสตร์'),
('โรงเรียนสาธิตมหาวิทยาลัยพะเยา');

-- --------------------------------------------------------
-- 3. ตาราง users (บัญชีผู้ใช้งาน)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL UNIQUE,
  `password` varchar(50) NOT NULL, -- เก็บเป็น Plain text ตาม README (แนะนำให้อัปเกรดภายหลัง)
  `firstname` varchar(100) DEFAULT NULL,
  `lastname` varchar(100) DEFAULT NULL,
  `role` enum('admin','user','admin_c','user_n') NOT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `Affiliation` int(11) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL UNIQUE,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`Affiliation`) REFERENCES `affiliation_id`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- บัญชีทดสอบ (Test Accounts จาก README)
INSERT INTO `users` (`username`, `password`, `role`, `firstname`, `lastname`, `email`) VALUES
('user1', '1234', 'admin', 'Admin', 'System', 'admin@up.ac.th'),
('user2', '1234', 'user', 'User', 'One', 'user1@up.ac.th'),
('user3', '1234', 'user', 'User', 'Two', 'user2@up.ac.th');

-- --------------------------------------------------------
-- 4. ตาราง admin_g (กลุ่ม Scope)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admin_g` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `scope` int(11) NOT NULL COMMENT '1=Scope1, 2=Scope2, 3=Scope3',
  `name_tiem` varchar(255) NOT NULL UNIQUE,
  `order_num` int(11) DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ข้อมูลกลุ่ม Scope เบื้องต้น
INSERT INTO `admin_g` (`scope`, `name_tiem`, `order_num`) VALUES
(1, 'การเผาไหม้อยู่กับที่', 1),
(1, 'On Road', 2),
(1, 'Off Road', 3),
(2, 'การใช้ไฟฟ้า', 1),
(3, 'การซื้อวัตถุดิบ', 1),
(3, 'สินค้าทุน', 2);

-- --------------------------------------------------------
-- 5. ตาราง admin_year (ปีงบประมาณ)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admin_year` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `year` int(11) NOT NULL UNIQUE,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ปีงบประมาณเริ่มต้น
INSERT INTO `admin_year` (`year`) VALUES (2566), (2567);

-- --------------------------------------------------------
-- 6. ตาราง admin_item (รายการ Emission Factor)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admin_item` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `year_id` int(11) NOT NULL,
  `scope` int(11) NOT NULL,
  `name_tiem` varchar(255) NOT NULL,
  `unit` varchar(255) NOT NULL,
  `AD` float NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_item` (`year_id`, `scope`, `name_tiem`),
  FOREIGN KEY (`year_id`) REFERENCES `admin_year`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`scope`) REFERENCES `admin_g`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- 7. ตาราง user_item (ข้อมูลที่ User กรอก)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `user_item` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `admin_item_id` int(11) NOT NULL,
  `affiliation_id` int(11) NOT NULL,
  `year_id` int(11) NOT NULL,
  `Vol` decimal(13,4) NOT NULL DEFAULT 0.0000,
  `pdf_import` text DEFAULT NULL,
  `create_year` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_user_data` (`admin_item_id`, `affiliation_id`, `year_id`),
  FOREIGN KEY (`admin_item_id`) REFERENCES `admin_item`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`affiliation_id`) REFERENCES `affiliation_id`(`id`),
  FOREIGN KEY (`year_id`) REFERENCES `admin_year`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
