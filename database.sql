-- =====================================================================
-- ICAN Online Grievance Management System - database schema
-- Database : onlinegrievancesystem
-- Target   : MySQL 5.7+ / 8.x and MariaDB 10.4+ (XAMPP)
-- Import   : phpMyAdmin -> Import, or:  mysql -u root < database.sql
-- Notes    : No administrator account is created here. Create the first
--            administrator with scripts/create_admin.php (see README.md).
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `onlinegrievancesystem`
  DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `onlinegrievancesystem`;

-- ---------------------------------------------------------------------
-- Module 3: Administrators
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admins` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username`      VARCHAR(50)  NOT NULL,
  `email`         VARCHAR(100) NOT NULL,
  `password`      VARCHAR(255) NOT NULL COMMENT 'password_hash() output',
  `is_active`     TINYINT(1)   NOT NULL DEFAULT 1,
  `last_login_at` TIMESTAMP    NULL DEFAULT NULL,
  `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admins_username` (`username`),
  UNIQUE KEY `uq_admins_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Module 1: Students
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `stud_students` (
  `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name`         VARCHAR(100) NOT NULL,
  `gender`            ENUM('Male','Female','Other') NOT NULL,
  `enrollment_number` VARCHAR(50)  NOT NULL,
  `mobile_number`     VARCHAR(15)  NOT NULL,
  `course`            VARCHAR(20)  NOT NULL,
  `username`          VARCHAR(50)  NOT NULL,
  `email`             VARCHAR(100) NOT NULL,
  `password`          VARCHAR(255) NOT NULL COMMENT 'password_hash() output',
  `status`            TINYINT(1)   NOT NULL DEFAULT 1 COMMENT '1 = active, 0 = deactivated',
  `notify_email`      TINYINT(1)   NOT NULL DEFAULT 1 COMMENT 'student opted in to e-mail updates',
  `created_at`        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_students_username` (`username`),
  UNIQUE KEY `uq_students_email` (`email`),
  UNIQUE KEY `uq_students_enrollment` (`enrollment_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Module 2: Staff (grievance handlers; one grievance category each)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`           VARCHAR(100) NOT NULL,
  `username`       VARCHAR(50)  NOT NULL,
  `password`       VARCHAR(255) NOT NULL COMMENT 'password_hash() output',
  `branch`         VARCHAR(50)  NOT NULL DEFAULT 'General',
  `email`          VARCHAR(100) NOT NULL,
  `mobile`         VARCHAR(15)  NOT NULL,
  `designation`    VARCHAR(100) NOT NULL,
  `grievance_type` ENUM('academic','infrastructure','faculty','administrative','other') NOT NULL
                   COMMENT 'the ONLY category this staff member may handle',
  `status`         TINYINT(1)   NOT NULL DEFAULT 1 COMMENT '1 = active, 0 = deactivated',
  `created_at`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_category` (`grievance_type`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Grievances (owned by a student through student_id)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `grievances` (
  `id`                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `grievance_ref`        VARCHAR(30)  NULL DEFAULT NULL COMMENT 'public reference, e.g. GRV-20261220-00042',
  `student_id`           INT UNSIGNED NOT NULL,
  `grievance_type`       ENUM('academic','infrastructure','faculty','administrative','other') NOT NULL,
  `title`                VARCHAR(255) NOT NULL,
  `description`          TEXT         NOT NULL,
  `attachment_path`      VARCHAR(100) NULL DEFAULT NULL COMMENT 'random stored file name inside storage/uploads',
  `attachment_original`  VARCHAR(255) NULL DEFAULT NULL,
  `attachment_mime`      VARCHAR(100) NULL DEFAULT NULL,
  `anonymous_submission` TINYINT(1)   NOT NULL DEFAULT 0 COMMENT 'identity hidden from staff',
  `status`               ENUM('pending','in_progress','resolved') NOT NULL DEFAULT 'pending',
  `resolved_at`          TIMESTAMP    NULL DEFAULT NULL,
  `created_at`           TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`           TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_grievances_ref` (`grievance_ref`),
  KEY `idx_grievances_student` (`student_id`, `created_at`),
  KEY `idx_grievances_cat_status` (`grievance_type`, `status`),
  KEY `idx_grievances_status` (`status`),
  KEY `idx_grievances_created` (`created_at`),
  CONSTRAINT `fk_grievances_student` FOREIGN KEY (`student_id`) REFERENCES `stud_students` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Public responses from staff/administrators (visible to the student)
CREATE TABLE IF NOT EXISTS `grievance_responses` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `grievance_id` INT UNSIGNED NOT NULL,
  `author_role`  ENUM('staff','admin') NOT NULL,
  `staff_id`     INT UNSIGNED NULL DEFAULT NULL,
  `admin_id`     INT UNSIGNED NULL DEFAULT NULL,
  `author_name`  VARCHAR(100) NOT NULL,
  `response`     TEXT NOT NULL,
  `created_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_responses_grievance` (`grievance_id`, `created_at`),
  CONSTRAINT `fk_responses_grievance` FOREIGN KEY (`grievance_id`) REFERENCES `grievances` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_responses_staff` FOREIGN KEY (`staff_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_responses_admin` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Internal notes (staff/administrators only - never shown to students)
CREATE TABLE IF NOT EXISTS `grievance_comments` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `grievance_id` INT UNSIGNED NOT NULL,
  `author_role`  ENUM('staff','admin') NOT NULL,
  `staff_id`     INT UNSIGNED NULL DEFAULT NULL,
  `admin_id`     INT UNSIGNED NULL DEFAULT NULL,
  `author_name`  VARCHAR(100) NOT NULL,
  `comment`      TEXT NOT NULL,
  `created_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_comments_grievance` (`grievance_id`, `created_at`),
  CONSTRAINT `fk_comments_grievance` FOREIGN KEY (`grievance_id`) REFERENCES `grievances` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_comments_staff` FOREIGN KEY (`staff_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_comments_admin` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Audit trail / timeline of each grievance
CREATE TABLE IF NOT EXISTS `grievance_history` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `grievance_id` INT UNSIGNED NOT NULL,
  `actor_role`   ENUM('student','staff','admin') NOT NULL,
  `actor_name`   VARCHAR(100) NOT NULL,
  `action`       ENUM('submitted','status_changed','response_added','reassigned') NOT NULL,
  `old_status`   ENUM('pending','in_progress','resolved') NULL DEFAULT NULL,
  `new_status`   ENUM('pending','in_progress','resolved') NULL DEFAULT NULL,
  `note`         VARCHAR(255) NULL DEFAULT NULL,
  `created_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_history_grievance` (`grievance_id`, `created_at`),
  KEY `idx_history_created` (`created_at`),
  CONSTRAINT `fk_history_grievance` FOREIGN KEY (`grievance_id`) REFERENCES `grievances` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Notifications (students and staff)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `notifications` (
  `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `recipient_type` ENUM('student','staff') NOT NULL,
  `recipient_id`   INT UNSIGNED NOT NULL,
  `grievance_id`   INT UNSIGNED NULL DEFAULT NULL,
  `message`        VARCHAR(255) NOT NULL,
  `is_read`        TINYINT(1) NOT NULL DEFAULT 0,
  `created_at`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notifications_recipient` (`recipient_type`, `recipient_id`, `is_read`, `created_at`),
  CONSTRAINT `fk_notifications_grievance` FOREIGN KEY (`grievance_id`) REFERENCES `grievances` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- E-mail log (administrator e-mail page + student notifications)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `email_logs` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `recipient_email`  VARCHAR(100) NOT NULL,
  `subject`          VARCHAR(255) NOT NULL,
  `message`          TEXT NOT NULL,
  `status`           ENUM('success','failed') NOT NULL,
  `error_message`    VARCHAR(255) NULL DEFAULT NULL,
  `action`           VARCHAR(50) NOT NULL DEFAULT 'manual',
  `sent_by_admin_id` INT UNSIGNED NULL DEFAULT NULL,
  `sent_at`          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_email_logs_sent` (`sent_at`),
  CONSTRAINT `fk_email_logs_admin` FOREIGN KEY (`sent_by_admin_id`) REFERENCES `admins` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Administrator-editable application settings
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `app_settings` (
  `setting_key`   VARCHAR(50)  NOT NULL,
  `setting_value` VARCHAR(255) NOT NULL DEFAULT '',
  `updated_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `app_settings` (`setting_key`, `setting_value`) VALUES
  ('allow_student_registration', '1'),
  ('email_notifications', '0'),
  ('max_upload_mb', '5'),
  ('contact_email', '');
