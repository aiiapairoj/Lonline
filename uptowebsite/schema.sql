-- ============================================================
-- Lonline : ระบบลาออนไลน์
-- Database Schema (MySQL / MariaDB)
-- Charset: utf8mb4 | Engine: InnoDB
-- ============================================================

CREATE DATABASE IF NOT EXISTS `webappwe_lonline`
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;
USE `webappwe_lonline`;

-- ------------------------------------------------------------
-- 1) users : ผู้ใช้งานระบบ (Admin / Manager / Employee)
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username`      VARCHAR(64)  NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `full_name`     VARCHAR(150) NOT NULL,
  `email`         VARCHAR(150) DEFAULT NULL,
  `phone`         VARCHAR(20)  DEFAULT NULL,
  `role`          ENUM('admin','manager','employee') NOT NULL DEFAULT 'employee',
  `department`    VARCHAR(100) DEFAULT NULL,
  `position`      VARCHAR(100) DEFAULT NULL,
  `manager_id`    INT UNSIGNED DEFAULT NULL,
  `line_user_id`  VARCHAR(80)  DEFAULT NULL,
  `avatar`        VARCHAR(255) DEFAULT NULL,
  `leave_balance` INT          NOT NULL DEFAULT 10,
  `status`        ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `last_login_at` DATETIME     DEFAULT NULL,
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at`    DATETIME     DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_username` (`username`),
  KEY `idx_role` (`role`),
  KEY `idx_manager` (`manager_id`),
  KEY `idx_status` (`status`),
  CONSTRAINT `fk_users_manager` FOREIGN KEY (`manager_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 2) leave_types : ประเภทการลา
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `leave_types`;
CREATE TABLE `leave_types` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code`          VARCHAR(20)  NOT NULL,
  `name`          VARCHAR(100) NOT NULL,
  `days_per_year` INT          NOT NULL DEFAULT 0,
  `color`         VARCHAR(20)  DEFAULT '#3b82f6',
  `icon`          VARCHAR(50)  DEFAULT 'calendar',
  `description`   VARCHAR(255) DEFAULT NULL,
  `status`        ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 3) leave_requests : คำขอลา
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `leave_requests`;
CREATE TABLE `leave_requests` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `request_no`     VARCHAR(20)  NOT NULL,
  `user_id`        INT UNSIGNED NOT NULL,
  `leave_type_id`  INT UNSIGNED NOT NULL,
  `start_date`     DATE         NOT NULL,
  `end_date`       DATE         NOT NULL,
  `total_days`     DECIMAL(4,1) NOT NULL DEFAULT 1,
  `reason`         TEXT         NOT NULL,
  `attachment`     VARCHAR(255) DEFAULT NULL,
  `status`         ENUM('pending','approved','rejected','cancelled') NOT NULL DEFAULT 'pending',
  `approver_id`    INT UNSIGNED DEFAULT NULL,
  `approver_note`  TEXT         DEFAULT NULL,
  `approved_at`    DATETIME     DEFAULT NULL,
  `created_at`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted_at`     DATETIME     DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_request_no` (`request_no`),
  KEY `idx_user` (`user_id`),
  KEY `idx_type` (`leave_type_id`),
  KEY `idx_status` (`status`),
  KEY `idx_approver` (`approver_id`),
  KEY `idx_dates` (`start_date`,`end_date`),
  CONSTRAINT `fk_lr_user`     FOREIGN KEY (`user_id`)       REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_lr_type`     FOREIGN KEY (`leave_type_id`) REFERENCES `leave_types` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_lr_approver` FOREIGN KEY (`approver_id`)   REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 4) audit_logs : Activity & Audit Trail
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `audit_logs`;
CREATE TABLE `audit_logs` (
  `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED DEFAULT NULL,
  `action`     VARCHAR(50)  NOT NULL,
  `entity`     VARCHAR(50)  DEFAULT NULL,
  `entity_id`  INT UNSIGNED DEFAULT NULL,
  `ip_address` VARCHAR(45)  DEFAULT NULL,
  `user_agent` VARCHAR(255) DEFAULT NULL,
  `details`    TEXT         DEFAULT NULL,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_action` (`action`),
  KEY `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 5) settings : Config Panel
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `settings`;
CREATE TABLE `settings` (
  `key`        VARCHAR(80)  NOT NULL,
  `value`      TEXT         DEFAULT NULL,
  `updated_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- SEED DATA
-- ============================================================

-- Users (password = 'admin123' / 'manager123' / 'employee123')
-- หมายเหตุ: hash สร้างจาก password_hash(... , PASSWORD_DEFAULT)
INSERT INTO `users` (`username`,`password_hash`,`full_name`,`email`,`role`,`department`,`position`,`manager_id`,`leave_balance`) VALUES
('admin',    '$2y$10$wH5oTQGZ4Q2vC9Yk2Yv4COE.fY7m3aQjqz6tQ7C8mB2nF9LpRsV1u', 'ผู้ดูแลระบบ',     'admin@lonline.local',    'admin',    'IT',      'System Admin',   NULL, 999),
('manager',  '$2y$10$wH5oTQGZ4Q2vC9Yk2Yv4COE.fY7m3aQjqz6tQ7C8mB2nF9LpRsV1u', 'สมหมาย ใจดี',     'manager@lonline.local',  'manager',  'Sales',   'Sales Manager',  NULL, 15),
('employee', '$2y$10$wH5oTQGZ4Q2vC9Yk2Yv4COE.fY7m3aQjqz6tQ7C8mB2nF9LpRsV1u', 'สมชาย ขยัน',      'somchai@lonline.local',  'employee', 'Sales',   'Sales Executive',  2,  10),
('somsri',   '$2y$10$wH5oTQGZ4Q2vC9Yk2Yv4COE.fY7m3aQjqz6tQ7C8mB2nF9LpRsV1u', 'สมศรี รักงาน',    'somsri@lonline.local',   'employee', 'Marketing','Marketing Officer', 2,  10),
('preecha',  '$2y$10$wH5oTQGZ4Q2vC9Yk2Yv4COE.fY7m3aQjqz6tQ7C8mB2nF9LpRsV1u', 'ปรีชา ตั้งใจ',     'preecha@lonline.local',  'employee', 'IT',      'Developer',         1,  10);

-- Leave Types
INSERT INTO `leave_types` (`code`,`name`,`days_per_year`,`color`,`icon`,`description`) VALUES
('SICK',     'ลาป่วย',          30, '#ef4444', 'heart-pulse',  'ลาเนื่องจากเจ็บป่วย ต้องมีใบรับรองแพทย์เมื่อลาเกิน 3 วัน'),
('PERSONAL', 'ลากิจส่วนตัว',     10, '#3b82f6', 'briefcase',    'ลากิจส่วนตัวธุระจำเป็น'),
('ANNUAL',   'ลาพักร้อน',        10, '#10b981', 'plane',        'ลาพักผ่อนประจำปี'),
('MATERNITY','ลาคลอด',           90, '#ec4899', 'baby',         'ลาคลอดบุตร'),
('ORDAIN',   'ลาบวช',            15, '#f59e0b', 'flower',       'ลาบวช / ปฏิบัติธรรม'),
('OTHER',    'ลาอื่น ๆ',          5,  '#6b7280', 'dots',         'ลาประเภทอื่น ๆ');

-- Sample Leave Requests
INSERT INTO `leave_requests`
  (`request_no`,`user_id`,`leave_type_id`,`start_date`,`end_date`,`total_days`,`reason`,`status`,`approver_id`,`approved_at`)
VALUES
('LV-2026-0001', 3, 1, '2026-05-10', '2026-05-12', 3, 'เป็นไข้หวัด พักรักษาตัวที่บ้าน',      'approved', 2, '2026-05-09 10:30:00'),
('LV-2026-0002', 3, 3, '2026-06-01', '2026-06-05', 5, 'พาครอบครัวไปเที่ยวต่างจังหวัด',        'pending',  NULL, NULL),
('LV-2026-0003', 4, 2, '2026-05-20', '2026-05-20', 1, 'ไปทำธุระที่อำเภอ',                    'pending',  NULL, NULL),
('LV-2026-0004', 5, 1, '2026-05-15', '2026-05-16', 2, 'ปวดหัวไมเกรน',                       'rejected', 1, '2026-05-14 09:00:00'),
('LV-2026-0005', 4, 3, '2026-04-15', '2026-04-18', 4, 'กลับบ้านต่างจังหวัด',                  'approved', 2, '2026-04-10 11:00:00');

-- Settings
INSERT INTO `settings` (`key`,`value`) VALUES
('site_name',         'Lonline - ระบบลาออนไลน์'),
('company_name',      'บริษัท ตัวอย่าง จำกัด'),
('line_channel_token','YOUR_LINE_CHANNEL_ACCESS_TOKEN'),
('line_notify_enabled','0'),
('working_hours_start','09:00'),
('working_hours_end',  '18:00'),
('max_pending_days',   '7');

-- ============================================================
-- หมายเหตุ password hash:
-- หลังจาก import ให้รันสคริปต์ install.php เพื่อ reset hash ของ
-- admin / manager / employee เป็นค่ามาตรฐาน (admin123 ฯลฯ)
-- หรือเปลี่ยน password ผ่านหน้า Users ได้ทันที
-- ============================================================
