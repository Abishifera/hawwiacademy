<?php
/**
 * ELMS Document Management Migration - PHP 5.6 compatible
 * Creates document_folders and document_files tables (idempotent).
 * Safe: uses CREATE TABLE IF NOT EXISTS, preserves existing data.
 */
require_once __DIR__ . '/db.php';

$tables = array();

$tables['elms_document_folders'] = "
CREATE TABLE IF NOT EXISTS `elms_document_folders` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `parent_id` INT(11) DEFAULT NULL,
  `created_by` INT(11) NOT NULL,
  `created_by_type` VARCHAR(30) NOT NULL DEFAULT '',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_parent` (`parent_id`),
  KEY `idx_creator` (`created_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

$tables['elms_document_files'] = "
CREATE TABLE IF NOT EXISTS `elms_document_files` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `folder_id` INT(11) DEFAULT NULL,
  `original_name` VARCHAR(255) NOT NULL,
  `stored_name` VARCHAR(255) NOT NULL,
  `file_path` VARCHAR(500) NOT NULL,
  `file_size` INT(11) NOT NULL DEFAULT 0,
  `mime_type` VARCHAR(100) DEFAULT NULL,
  `file_extension` VARCHAR(20) DEFAULT NULL,
  `uploaded_by` INT(11) NOT NULL,
  `uploaded_by_type` VARCHAR(30) NOT NULL DEFAULT '',
  `uploaded_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `is_public` TINYINT(1) NOT NULL DEFAULT 0,
  `access_roles` TEXT,
  PRIMARY KEY (`id`),
  KEY `idx_folder` (`folder_id`),
  KEY `idx_uploader` (`uploaded_by`),
  KEY `idx_ext` (`file_extension`),
  KEY `idx_uploaded` (`uploaded_at`)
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

echo $ok ? "\nDocument migration applied successfully.\n" : "\nSome migrations failed.\n";
