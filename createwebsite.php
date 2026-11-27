<?php
session_start();
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['admin_id']) && !isset($_SESSION['owner_id'])) {
    header("Location: admin/login.php");
    exit();
}

$current_page = 'wb_preview';

/* ── Schema bootstrap (IF NOT EXISTS keeps existing tables safe) ── */
$schema_statements = array(
    'courses' => "CREATE TABLE IF NOT EXISTS courses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        course_name VARCHAR(255) NOT NULL,
        course_code VARCHAR(50) UNIQUE NOT NULL,
        description TEXT,
        instructor VARCHAR(100),
        start_date DATE,
        end_date DATE,
        max_students INT DEFAULT 100,
        status ENUM('draft', 'published', 'archived') DEFAULT 'draft',
        category VARCHAR(100),
        price DECIMAL(10,2) DEFAULT 0.00,
        is_featured TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        created_by INT,
        INDEX idx_status (status),
        INDEX idx_course_code (course_code)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    'users' => "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        role ENUM('admin', 'instructor', 'student') DEFAULT 'student',
        status ENUM('active', 'inactive') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    'categories' => "CREATE TABLE IF NOT EXISTS categories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) UNIQUE NOT NULL,
        description TEXT,
        status ENUM('active', 'inactive') DEFAULT 'active',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    'activity_logs' => "CREATE TABLE IF NOT EXISTS activity_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        action TEXT,
        ip_address VARCHAR(45),
        timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_user_id (user_id),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
);

$schema_results = array();
foreach ($schema_statements as $name => $sql) {
    $ok = $conn->query($sql);
    $schema_results[$name] = array(
        'ok' => (bool)$ok,
        'error' => $ok ? '' : $conn->error,
    );
}

/* ── Gather live table info ── */
$table_info = array();
foreach (array_keys($schema_statements) as $t) {
    $cnt = 0; $cols = array();
    $r = $conn->query("SELECT COUNT(*) c FROM `$t`");
    if ($r) { $row = $r->fetch_assoc(); $cnt = intval($row['c']); }
    $r = $conn->query("SHOW COLUMNS FROM `$t`");
    if ($r) { while ($row = $r->fetch_assoc()) $cols[] = $row['Field']; }
    $table_info[$t] = array('count' => $cnt, 'columns' => $cols);
}

include __DIR__ . '/admin/includes/admin_nav.php';
?>
<div class="main-content shared-main-content">
<style>
.cw-wrap{max-width:1000px;margin:0 auto}
.cw-hero{background:linear-gradient(135deg,#2563eb,#1d4ed8);color:#fff;border-radius:16px;padding:24px 28px;margin-bottom:20px;display:flex;align-items:center;gap:16px;box-shadow:0 10px 30px rgba(37,99,235,.25)}
.cw-hero i{font-size:32px;color:#fbbf24}
.cw-hero h1{font-size:20px;font-weight:800}
.cw-hero p{font-size:13px;opacity:.85;margin-top:3px}
.cw-card{background:#fff;border-radius:14px;box-shadow:0 1px 3px rgba(0,0,0,.06);overflow:hidden;margin-bottom:20px}
.cw-card .head{padding:16px 24px;border-bottom:1px solid #f1f5f9}
.cw-card .head h2{font-size:15px;font-weight:800;display:flex;align-items:center;gap:8px}
.cw-card .head h2 i{color:#2563eb}
.cw-card .body{padding:20px 24px}
.cw-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:14px;margin-bottom:20px}
.cw-stat{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:16px 18px;display:flex;align-items:center;gap:12px}
.cw-stat .ic{width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:18px;color:#fff;background:linear-gradient(135deg,#2563eb,#3b82f6);flex-shrink:0}
.cw-stat .val{font-size:22px;font-weight:800;color:#0f172a;line-height:1.1}
.cw-stat .lbl{font-size:11px;color:#64748b;font-weight:600;text-transform:uppercase;letter-spacing:.4px;margin-top:3px}
.cw-table{width:100%;border-collapse:collapse}
.cw-table th{background:#f1f5f9;color:#1e3a8a;padding:11px 12px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;border-bottom:2px solid #e2e8f0}
.cw-table td{padding:11px 12px;border-bottom:1px solid #eef1f5;font-size:13px;color:#334155;vertical-align:middle}
.cw-badge{display:inline-block;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:700}
.cw-badge.ok{background:#dcfce7;color:#15803d}
.cw-badge.err{background:#fee2e2;color:#dc2626}
.cw-badge.gray{background:#f1f5f9;color:#64748b}
.cw-code{font-family:'Consolas','Courier New',monospace;font-size:11px;color:#475569;background:#f8fafc;padding:1px 6px;border-radius:5px;border:1px solid #e2e8f0;white-space:nowrap}
.cw-btn{padding:11px 22px;border:none;border-radius:10px;background:#2563eb;color:#fff;font-weight:700;font-size:13px;cursor:pointer;display:inline-flex;align-items:center;gap:8px;font-family:inherit;text-decoration:none;transition:all .2s}
.cw-btn:hover{background:#1d4ed8;transform:translateY(-2px)}
.cw-note{font-size:12px;color:#64748b;margin-top:10px;line-height:1.6}
@media(max-width:700px){.cw-grid{grid-template-columns:1fr 1fr}}
</style>

    <div class="cw-wrap">
        <div class="cw-hero">
            <i class="fas fa-globe"></i>
            <div><h1>Create Website — Schema Setup</h1><p>Course management tables for the public website are checked and auto-created on every load (existing tables are preserved).</p></div>
        </div>

        <div class="cw-grid">
            <div class="cw-stat"><div class="ic"><i class="fas fa-book-open"></i></div><div><div class="val"><?php echo $table_info['courses']['count']; ?></div><div class="lbl">Courses</div></div></div>
            <div class="cw-stat"><div class="ic"><i class="fas fa-users"></i></div><div><div class="val"><?php echo $table_info['users']['count']; ?></div><div class="lbl">Users</div></div></div>
            <div class="cw-stat"><div class="ic"><i class="fas fa-tags"></i></div><div><div class="val"><?php echo $table_info['categories']['count']; ?></div><div class="lbl">Categories</div></div></div>
            <div class="cw-stat"><div class="ic"><i class="fas fa-history"></i></div><div><div class="val"><?php echo $table_info['activity_logs']['count']; ?></div><div class="lbl">Activity Logs</div></div></div>
        </div>

        <div class="cw-card">
            <div class="head"><h2><i class="fas fa-table"></i> Database Table Status</h2></div>
            <div class="body">
                <table class="cw-table">
                    <thead><tr><th>Table</th><th>Status</th><th>Rows</th><th>Columns</th></tr></thead>
                    <tbody>
                        <?php foreach ($table_info as $name => $info):
                            $res = $schema_results[$name];
                        ?>
                        <tr>
                            <td><b><i class="fas fa-table" style="color:#2563eb;margin-right:6px;"></i><?php echo $name; ?></b></td>
                            <td>
                                <?php if ($res['ok']): ?>
                                    <span class="cw-badge ok"><i class="fas fa-check-circle"></i> Ready</span>
                                <?php else: ?>
                                    <span class="cw-badge err" title="<?php echo htmlspecialchars($res['error']); ?>"><i class="fas fa-exclamation-circle"></i> Error</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $info['count']; ?></td>
                            <td><span class="cw-code"><?php echo htmlspecialchars(implode(', ', array_slice($info['columns'], 0, 6))); ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php if (!empty($res['error'])): ?>
                    <p class="cw-note" style="color:#dc2626;"><i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($res['error']); ?></p>
                <?php endif; ?>
                <p class="cw-note"><i class="fas fa-info-circle" style="color:#2563eb;"></i> The schema uses <b>CREATE TABLE IF NOT EXISTS</b>. Tables already present in the database (e.g. <span class="cw-code">courses</span>, <span class="cw-code">activity_logs</span> from other modules) are preserved untouched.</p>
                <div style="margin-top:16px;">
                    <a class="cw-btn" href="createwebsite.php"><i class="fas fa-sync-alt"></i> Re-check Tables</a>
                    <a class="cw-btn" style="background:#059669;margin-left:8px;" href="viewpuplic.php" target="_blank"><i class="fas fa-external-link-alt"></i> View Public Site</a>
                </div>
            </div>
        </div>
    </div>
</div>
