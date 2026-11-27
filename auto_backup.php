<?php
/**
 * ELMS Auto Backup Script
 * Run this via cron job or manually
 * 
 * Usage:
 * - Manual: php auto_backup.php
 * - Cron: 0 2 * * * /usr/bin/php /path/to/auto_backup.php
 */

$backup_dir = __DIR__ . '/backups';

// Create backup directory if not exists
if (!is_dir($backup_dir)) {
    mkdir($backup_dir, 0755, true);
}

// Database credentials (central config)
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'elms';

$deploy_cfg = dirname(__FILE__) . '/db_config.php';
if (file_exists($deploy_cfg)) {
    $cfg = include $deploy_cfg;
    if (is_array($cfg)) {
        if (!empty($cfg['host'])) $db_host = $cfg['host'];
        if (!empty($cfg['user'])) $db_user = $cfg['user'];
        if (array_key_exists('pass', $cfg)) $db_pass = $cfg['pass'];
        if (!empty($cfg['name'])) $db_name = $cfg['name'];
    }
}

// Connect to database
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$backup_file = $backup_dir . '/elms_auto_backup_' . date('Y-m-d_H-i-s') . '.sql';

$output = "-- ELMS Auto Backup\n";
$output .= "-- Generated: " . date('Y-m-d H:i:s') . "\n";
$output .= "-- Database: $db_name\n\n";
$output .= "SET FOREIGN_KEY_CHECKS = 0;\n\n";

// Get all tables
$result = $conn->query("SHOW TABLES");
$tables = array();
while ($row = $result->fetch_array()) {
    $tables[] = $row[0];
}

foreach ($tables as $table) {
    // Get create table statement
    $create_result = $conn->query("SHOW CREATE TABLE `$table`");
    if ($create_result) {
        $create_row = $create_result->fetch_assoc();
        $output .= "\n-- Table: $table\n";
        $output .= "DROP TABLE IF EXISTS `$table`;\n";
        $output .= $create_row['Create Table'] . ";\n";
        
        // Get table data
        $data_result = $conn->query("SELECT * FROM `$table`");
        if ($data_result && $data_result->num_rows > 0) {
            while ($data_row = $data_result->fetch_assoc()) {
                $values = array();
                foreach ($data_row as $value) {
                    $values[] = $value === null ? "NULL" : "'" . mysqli_real_escape_string($conn, $value) . "'";
                }
                $output .= "INSERT INTO `$table` VALUES (" . implode(", ", $values) . ");\n";
            }
        }
    }
}

$output .= "\nSET FOREIGN_KEY_CHECKS = 1;\n";

// Save backup file
file_put_contents($backup_file, $output);

// Compress to zip
$zip_file = $backup_dir . '/elms_backup_' . date('Y-m-d') . '.zip';
if (class_exists('ZipArchive')) {
    $zip = new ZipArchive();
    if ($zip->open($zip_file, ZipArchive::CREATE) === TRUE) {
        $zip->addFile($backup_file, basename($backup_file));
        $zip->close();
        
        // Delete original sql file
        unlink($backup_file);
        
        echo "Backup created: $zip_file\n";
    } else {
        echo "Backup saved: $backup_file\n";
    }
} else {
    echo "Backup saved: $backup_file\n";
}

// Clean old backups (keep last 7)
$files = glob($backup_dir . '/*.zip');
if (count($files) > 7) {
    usort($files, function($a, $b) { return filemtime($b) - filemtime($a); });
    for ($i = 7; $i < count($files); $i++) {
        unlink($files[$i]);
    }
}

$conn->close();
echo "Backup completed successfully!\n";
?>