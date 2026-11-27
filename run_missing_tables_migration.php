<?php
/**
 * ELMS Missing Tables Migration - PHP 5.6 compatible
 * Creates only tables that have NO existing equivalent.
 * Safe: uses CREATE TABLE IF NOT EXISTS, preserves existing data.
 */
require_once __DIR__ . '/db.php';

$tables = array();

// 1. Director settings (school-wide config for director portal)
$tables['director_settings'] = "
CREATE TABLE IF NOT EXISTS `director_settings` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` TEXT,
  `setting_type` VARCHAR(20) DEFAULT 'text',
  `updated_by` INT(11) DEFAULT NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uni_setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

// 2. School budgets (accountant/director budget oversight)
$tables['school_budgets'] = "
CREATE TABLE IF NOT EXISTS `school_budgets` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `budget_code` VARCHAR(50) DEFAULT NULL,
  `title` VARCHAR(255) NOT NULL,
  `category` VARCHAR(100) DEFAULT NULL,
  `academic_year_id` INT(11) DEFAULT NULL,
  `allocated_amount` DECIMAL(12,2) DEFAULT 0.00,
  `spent_amount` DECIMAL(12,2) DEFAULT 0.00,
  `status` VARCHAR(20) DEFAULT 'active',
  `created_by` INT(11) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_academic_year` (`academic_year_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

// 3. Lesson plan reviews (vice director review workflow)
$tables['lesson_plan_reviews'] = "
CREATE TABLE IF NOT EXISTS `lesson_plan_reviews` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `lesson_plan_id` INT(11) DEFAULT NULL,
  `teacher_id` INT(11) DEFAULT NULL,
  `class_id` INT(11) DEFAULT NULL,
  `subject_id` INT(11) DEFAULT NULL,
  `reviewed_by` INT(11) DEFAULT NULL,
  `review_date` DATE DEFAULT NULL,
  `status` VARCHAR(20) DEFAULT 'pending',
  `comments` TEXT,
  `correction_requested` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_teacher` (`teacher_id`),
  KEY `idx_status` (`status`),
  KEY `idx_lesson_plan` (`lesson_plan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

// 4. Financial approvals (accountant/director approval workflow)
$tables['financial_approvals'] = "
CREATE TABLE IF NOT EXISTS `financial_approvals` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `reference_no` VARCHAR(50) DEFAULT NULL,
  `request_type` VARCHAR(50) DEFAULT NULL,
  `amount` DECIMAL(12,2) DEFAULT 0.00,
  `requested_by` INT(11) DEFAULT NULL,
  `requested_by_type` VARCHAR(30) DEFAULT NULL,
  `approved_by` INT(11) DEFAULT NULL,
  `status` VARCHAR(20) DEFAULT 'pending',
  `approval_date` DATETIME DEFAULT NULL,
  `comments` TEXT,
  `related_id` INT(11) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uni_reference` (`reference_no`),
  KEY `idx_status` (`status`),
  KEY `idx_requested_by` (`requested_by`),
  KEY `idx_type` (`request_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

$ok = true;
foreach ($tables as $table => $sql) {
    $r = $conn->query($sql);
    if ($r === false) {
        echo "FAILED: $table - " . $conn->error . PHP_EOL;
        $ok = false;
    } else {
        echo "OK: $table" . PHP_EOL;
    }
}

echo $ok ? "\nAll migrations applied successfully.\n" : "\nSome migrations failed.\n";
