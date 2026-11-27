<?php
/**
 * ELMS - Create all database tables
 *
 * Idempotent maintenance script. It scans the database/*.sql schema and
 * migration files and creates any table (and additive column) that is
 * missing from the configured database. It never drops or truncates data.
 *
 * Run from CLI:   php create_all_tables.php
 * Or open:        http://localhost/ELMS/create_all_tables.php
 */

$is_cli = (PHP_SAPI === 'cli');

require_once __DIR__ . '/includes/elms_db_bootstrap.php';

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'elms';

$deploy_cfg = __DIR__ . '/db_config.php';
if (file_exists($deploy_cfg)) {
    $cfg = include $deploy_cfg;
    if (is_array($cfg)) {
        if (!empty($cfg['host'])) $db_host = $cfg['host'];
        if (!empty($cfg['user'])) $db_user = $cfg['user'];
        if (array_key_exists('pass', $cfg)) $db_pass = $cfg['pass'];
        if (!empty($cfg['name'])) $db_name = $cfg['name'];
    }
}

$connect_error = null;
$conn = elms_connect_database($db_host, $db_user, $db_pass, $db_name, $connect_error);

if (!$conn) {
    $msg = 'Database connection failed: ' . $connect_error;
    if ($is_cli) {
        echo $msg . PHP_EOL;
        exit(1);
    }
    die('<div style="padding:20px;color:#c62828;font-family:Segoe UI,sans-serif;">' . htmlspecialchars($msg) . '</div>');
}

// Base schema first, then every migration/feature file alphabetically.
$files = array();
$base_file = __DIR__ . '/database/elms.sql';
if (is_file($base_file)) {
    $files[] = $base_file;
}
$all_files = glob(__DIR__ . '/database/*.sql');
sort($all_files);
foreach ($all_files as $file) {
    if (realpath($file) === realpath($base_file)) {
        continue;
    }
    $files[] = $file;
}

$created_tables = array();
$added_columns = array();
$executed = 0;

$conn->query("SET FOREIGN_KEY_CHECKS=0");
$conn->query("SET UNIQUE_CHECKS=0");

foreach ($files as $file) {
    $sql = file_get_contents($file);
    if ($sql === false || trim($sql) === '') {
        continue;
    }
    $statements = elms_sql_split_statements($sql);
    foreach ($statements as $stmt) {
        $stmt = trim($stmt);
        if ($stmt === '') {
            continue;
        }
        $stmt = elms_sql_mariadb_compat($stmt);

        // Create missing tables only.
        if (preg_match('/^CREATE\s+(?:TEMPORARY\s+)?TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`?([A-Za-z0-9_]+)`?/i', $stmt, $m)) {
            $table = $m[1];
            if (elms_db_has_table($conn, $table)) {
                continue;
            }
            @$conn->query($stmt);
            $executed++;
            if (elms_db_has_table($conn, $table)) {
                $created_tables[] = $table;
            }
            continue;
        }

        // Add missing columns (additive only; never drop/modify/rename).
        if (preg_match('/^ALTER\s+TABLE\s+`?([A-Za-z0-9_]+)`?\s+(.+)$/is', $stmt, $m)) {
            $table = $m[1];
            $clauses = $m[2];
            if (!elms_db_has_table($conn, $table)) {
                continue;
            }
            if (preg_match('/\b(DROP|MODIFY|CHANGE|RENAME)\b/i', $clauses)) {
                continue;
            }
            if (preg_match('/\bADD\s+(INDEX|KEY|UNIQUE|CONSTRAINT|PRIMARY|FOREIGN|FULLTEXT|SPATIAL)\b/i', $clauses)) {
                continue;
            }
            if (!preg_match('/\bADD\b/i', $clauses)) {
                continue;
            }
            @$conn->query($stmt);
            $executed++;
        }
    }
}

$conn->query("SET UNIQUE_CHECKS=1");
$conn->query("SET FOREIGN_KEY_CHECKS=1");

// Runtime tables/columns that are created by the application itself.
$GLOBALS['conn'] = $conn;
require_once __DIR__ . '/includes/elms_ensure_tables.php';
if (function_exists('elms_ensure_core_tables')) {
    elms_ensure_core_tables();
}

// Final verification against every SQL file.
$declared = array();
foreach ($files as $file) {
    $sql = file_get_contents($file);
    if ($sql === false) {
        continue;
    }
    foreach (elms_sql_split_statements($sql) as $stmt) {
        if (preg_match('/^CREATE\s+(?:TEMPORARY\s+)?TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?`?([A-Za-z0-9_]+)`?/i', $stmt, $m)) {
            $declared[strtolower($m[1])] = $m[1];
        }
    }
}
$missing = array();
foreach ($declared as $lower => $name) {
    if (!elms_db_has_table($conn, $name)) {
        $missing[] = $name;
    }
}
sort($missing);

$created_tables = array_values(array_unique($created_tables));
sort($created_tables);

if ($is_cli) {
    echo "ELMS database: $db_name" . PHP_EOL;
    echo "Statements executed: $executed" . PHP_EOL;
    echo "Tables created: " . count($created_tables) . PHP_EOL;
    foreach ($created_tables as $t) {
        echo "  + $t" . PHP_EOL;
    }
    echo "Missing tables after run: " . count($missing) . PHP_EOL;
    foreach ($missing as $t) {
        echo "  ! $t" . PHP_EOL;
    }
    echo "Done." . PHP_EOL;
    exit(empty($missing) ? 0 : 2);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ELMS - Create All Tables</title>
    <style>
        body { font-family:'Segoe UI',Tahoma,sans-serif; background:#f0f2f5; padding:30px; color:#1a1a2e; }
        .card { max-width:760px; margin:0 auto; background:#fff; border-radius:14px; padding:28px; box-shadow:0 4px 24px rgba(0,0,0,.1); }
        h1 { font-size:22px; margin-bottom:6px; }
        .sub { color:#666; font-size:13px; margin-bottom:20px; }
        .ok { background:#d4edda; color:#155724; border-left:4px solid #28a745; padding:12px 16px; border-radius:8px; margin-bottom:16px; }
        .warn { background:#fff3cd; color:#856404; border-left:4px solid #ffc107; padding:12px 16px; border-radius:8px; margin-bottom:16px; }
        .err { background:#f8d7da; color:#721c24; border-left:4px solid #dc3545; padding:12px 16px; border-radius:8px; margin-bottom:16px; }
        ul { margin:8px 0 16px 20px; font-size:13px; }
        code { background:#f1f3f5; padding:1px 5px; border-radius:4px; }
        .note { margin-top:18px; font-size:12px; color:#856404; background:#fff3cd; padding:12px 16px; border-radius:8px; }
        a.btn { display:inline-block; margin-top:8px; padding:10px 18px; background:#6c5ce7; color:#fff; text-decoration:none; border-radius:8px; font-weight:600; }
    </style>
</head>
<body>
<div class="card">
    <h1>ELMS - Create All Tables</h1>
    <p class="sub">Database: <code><?php echo htmlspecialchars($db_name); ?></code></p>

    <?php if (empty($missing)): ?>
        <div class="ok">All declared tables exist. <?php echo (int)$executed; ?> statement(s) processed, <?php echo count($created_tables); ?> new table(s) created.</div>
    <?php else: ?>
        <div class="warn"><?php echo (int)$executed; ?> statement(s) processed, <?php echo count($created_tables); ?> new table(s) created. <?php echo count($missing); ?> table(s) still missing.</div>
        <ul><?php foreach ($missing as $t): ?><li><code><?php echo htmlspecialchars($t); ?></code></li><?php endforeach; ?></ul>
    <?php endif; ?>

    <?php if (!empty($created_tables)): ?>
        <strong>New tables</strong>
        <ul><?php foreach ($created_tables as $t): ?><li><code><?php echo htmlspecialchars($t); ?></code></li><?php endforeach; ?></ul>
    <?php endif; ?>

    <a class="btn" href="index.php">Go to Home</a>

    <div class="note"><strong>Security:</strong> Delete this file after setup is complete.</div>
</div>
</body>
</html>
