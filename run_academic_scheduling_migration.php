<?php
/**
 * Hawwi Academy ELMS - Academic Scheduling Migration Runner
 * ---------------------------------------------------------
 * Safe, idempotent runner for database/academic_scheduling_migration.sql
 * Existing records are never deleted. Can be run from CLI or the browser.
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);

$cfg = array('host' => 'localhost', 'user' => 'root', 'pass' => '', 'name' => 'elms');
$cfg_file = __DIR__ . '/db_config.php';
if (file_exists($cfg_file)) {
    $loaded = include $cfg_file;
    if (is_array($loaded)) {
        $cfg = array_merge($cfg, $loaded);
    }
}

$conn = @new mysqli($cfg['host'], $cfg['user'], $cfg['pass'], $cfg['name']);
if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}
$conn->set_charset('utf8mb4');

$log = array();
$errors = array();

function asm_column_exists($conn, $table, $column) {
    $table = $conn->real_escape_string($table);
    $column = $conn->real_escape_string($column);
    $q = $conn->query("SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '$table' AND COLUMN_NAME = '$column' LIMIT 1");
    return $q && $q->num_rows > 0;
}

function asm_index_exists($conn, $table, $index) {
    $table = $conn->real_escape_string($table);
    $index = $conn->real_escape_string($index);
    $q = $conn->query("SELECT 1 FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '$table' AND INDEX_NAME = '$index' LIMIT 1");
    return $q && $q->num_rows > 0;
}

function asm_run($conn, $sql, $label, &$log, &$errors) {
    if ($conn->query($sql)) {
        $log[] = '[OK] ' . $label;
        return true;
    }
    $errors[] = '[ERROR] ' . $label . ': ' . $conn->error;
    return false;
}

if (!$conn->query("SHOW TABLES LIKE 'timetable'") || $conn->query("SHOW TABLES LIKE 'timetable'")->num_rows === 0) {
    die('The core `timetable` table was not found. Aborting to protect existing data.');
}

$columns = array(
    'academic_year'   => "VARCHAR(20) DEFAULT NULL",
    'term_id'         => "INT(11) DEFAULT NULL",
    'section_id'      => "INT(11) DEFAULT NULL",
    'period_id'       => "INT(11) DEFAULT NULL",
    'period_number'   => "INT(11) DEFAULT NULL",
    'lesson_duration' => "INT(11) DEFAULT NULL",
    'break_time'      => "VARCHAR(50) DEFAULT NULL",
    'status'          => "VARCHAR(20) NOT NULL DEFAULT 'active'",
    'created_by'      => "INT(11) DEFAULT NULL",
    'updated_by'      => "INT(11) DEFAULT NULL",
    'notes'           => "TEXT NULL",
    'updated_at'      => "TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP"
);

foreach ($columns as $column => $definition) {
    if (asm_column_exists($conn, 'timetable', $column)) {
        $log[] = '[SKIP] timetable.' . $column . ' already exists';
    } else {
        asm_run($conn, "ALTER TABLE `timetable` ADD COLUMN `$column` $definition", 'Add timetable.' . $column, $log, $errors);
    }
}

$indexes = array(
    'idx_tt_academic_year' => '`academic_year`',
    'idx_tt_class_slot'    => '`class_id`, `section_id`, `weekday`, `start_time`',
    'idx_tt_teacher_slot'  => '`teacher_id`, `weekday`, `start_time`',
    'idx_tt_room_slot'     => '`room`, `weekday`, `start_time`',
    'idx_tt_term_status'   => '`term_name`, `status`'
);

foreach ($indexes as $index => $cols) {
    if (asm_index_exists($conn, 'timetable', $index)) {
        $log[] = '[SKIP] index ' . $index . ' already exists';
    } else {
        asm_run($conn, "ALTER TABLE `timetable` ADD INDEX `$index` ($cols)", 'Add index ' . $index, $log, $errors);
    }
}

$create_assessment = "CREATE TABLE IF NOT EXISTS student_assessment_marks (
    id INT(11) NOT NULL AUTO_INCREMENT,
    student_id INT(11) NOT NULL,
    class_id INT(11) NOT NULL DEFAULT 0,
    section_id INT(11) DEFAULT NULL,
    subject_id INT(11) NOT NULL DEFAULT 0,
    teacher_id INT(11) NOT NULL DEFAULT 0,
    exam_id INT(11) NOT NULL DEFAULT 0,
    assessment_type_id INT(11) NOT NULL DEFAULT 0,
    assessment_name VARCHAR(120) NOT NULL DEFAULT '',
    academic_year VARCHAR(20) NOT NULL DEFAULT '',
    term_name VARCHAR(100) NOT NULL DEFAULT '',
    score DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    max_score DECIMAL(6,2) NOT NULL DEFAULT 100.00,
    weight_percent DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    status VARCHAR(20) NOT NULL DEFAULT 'draft',
    remarks TEXT NULL,
    entered_by_type VARCHAR(30) NOT NULL DEFAULT '',
    entered_by_id INT(11) NOT NULL DEFAULT 0,
    submitted_at DATETIME DEFAULT NULL,
    approved_by_type VARCHAR(30) NOT NULL DEFAULT '',
    approved_by_id INT(11) NOT NULL DEFAULT 0,
    approved_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_assessment_mark (student_id, class_id, subject_id, assessment_type_id, academic_year, term_name),
    KEY idx_sam_class (class_id, section_id),
    KEY idx_sam_subject (subject_id),
    KEY idx_sam_teacher (teacher_id),
    KEY idx_sam_status (status),
    KEY idx_sam_year_term (academic_year, term_name),
    KEY idx_sam_exam (exam_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

$create_audit = "CREATE TABLE IF NOT EXISTS student_mark_audit (
    id INT(11) NOT NULL AUTO_INCREMENT,
    mark_id INT(11) NOT NULL DEFAULT 0,
    student_id INT(11) NOT NULL DEFAULT 0,
    class_id INT(11) NOT NULL DEFAULT 0,
    subject_id INT(11) NOT NULL DEFAULT 0,
    assessment_type_id INT(11) NOT NULL DEFAULT 0,
    action VARCHAR(60) NOT NULL DEFAULT '',
    old_score DECIMAL(6,2) DEFAULT NULL,
    new_score DECIMAL(6,2) DEFAULT NULL,
    old_status VARCHAR(20) DEFAULT NULL,
    new_status VARCHAR(20) DEFAULT NULL,
    reason VARCHAR(255) DEFAULT '',
    changed_by_type VARCHAR(30) NOT NULL DEFAULT '',
    changed_by_id INT(11) NOT NULL DEFAULT 0,
    changed_by_name VARCHAR(200) DEFAULT '',
    ip_address VARCHAR(50) DEFAULT '',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_sma_mark (mark_id),
    KEY idx_sma_student (student_id),
    KEY idx_sma_class (class_id, subject_id),
    KEY idx_sma_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

asm_run($conn, $create_assessment, 'Create student_assessment_marks table', $log, $errors);
asm_run($conn, $create_audit, 'Create student_mark_audit table', $log, $errors);

// Record the migration for auditability (does not affect existing data).
$conn->query("CREATE TABLE IF NOT EXISTS elms_migrations (
    id INT(11) NOT NULL AUTO_INCREMENT,
    migration VARCHAR(190) NOT NULL,
    applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_migration (migration)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->query("INSERT IGNORE INTO elms_migrations (migration) VALUES ('academic_scheduling_v1')");

$is_cli = (php_sapi_name() === 'cli');
if ($is_cli) {
    foreach ($log as $line) echo $line . PHP_EOL;
    foreach ($errors as $line) echo $line . PHP_EOL;
    echo 'Done. ' . count($log) . ' step(s) OK, ' . count($errors) . ' error(s).' . PHP_EOL;
} else {
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Academic Scheduling Migration</title>';
    echo '<style>body{font-family:Segoe UI,Arial,sans-serif;background:#f0f4ff;padding:30px;color:#0f172a}'
       . '.card{max-width:900px;margin:0 auto;background:#fff;border-radius:14px;padding:24px;box-shadow:0 8px 30px rgba(30,64,175,.12)}'
       . 'h1{font-size:20px;color:#1e40af}pre{background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:16px;overflow:auto;font-size:12px;line-height:1.6}'
       . '.ok{color:#047857}.err{color:#b91c1c}</style></head><body><div class="card">';
    echo '<h1>Academic Scheduling Migration</h1><pre>';
    foreach ($log as $line) echo '<span class="ok">' . htmlspecialchars($line) . "</span>\n";
    foreach ($errors as $line) echo '<span class="err">' . htmlspecialchars($line) . "</span>\n";
    echo '</pre><p>Done. ' . count($log) . ' step(s) OK, ' . count($errors) . ' error(s).</p>';
    echo '<p><a href="admin/timetable.php">Open Timetable Management</a></p></div></body></html>';
}
$conn->close();
