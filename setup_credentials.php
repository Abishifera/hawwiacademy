<?php
/**
 * ELMS - Assign Default Credentials for ALL User Roles
 * Password for all users: /ELMS/
 *
 * Run this file ONCE in browser or CLI, then delete it for security.
 */

session_start();
require_once __DIR__ . '/db.php';

$password = '/ELMS/';
$hashed = password_hash($password, PASSWORD_DEFAULT);

$results = array();
$ok = 0;
$fail = 0;

// login_field = the column you type at login AND the column we set/where-by.
// id_field    = primary key column.
// table       = DB table name.
$roles = array(
    'admin'             => array('table' => 'admins',                'login_field' => 'username', 'login_value' => 'admin',                  'id_field' => 'id'),
    'owner'             => array('table' => 'owners',                'login_field' => 'username', 'login_value' => 'owner',                  'id_field' => 'id'),
    'director'          => array('table' => 'directors',             'login_field' => 'username', 'login_value' => 'director',             'id_field' => 'id'),
    'vdirector'         => array('table' => 'vdirectors',            'login_field' => 'username', 'login_value' => 'vdirector',            'id_field' => 'id'),
    'accountant'        => array('table' => 'accountants',           'login_field' => 'username', 'login_value' => 'accountant',           'id_field' => 'id'),
    'librarian'         => array('table' => 'librarians',            'login_field' => 'username', 'login_value' => 'librarian',            'id_field' => 'id'),
    'cashier'           => array('table' => 'cashiers',              'login_field' => 'cashier_id', 'login_value' => 'cashier',          'id_field' => 'id'),
    'hrm'               => array('table' => 'hrm_users',             'login_field' => 'username', 'login_value' => 'hrm',                  'id_field' => 'id'),
    'staff'             => array('table' => 'staff_members',         'login_field' => 'username', 'login_value' => 'staff',                'id_field' => 'id'),
    'registrar'         => array('table' => 'registrars',            'login_field' => 'username', 'login_value' => 'registrar',            'id_field' => 'id'),
    'academic_coordinator'=> array('table' => 'academic_coordinators','login_field' => 'username', 'login_value' => 'academic_coordinator', 'id_field' => 'id'),
    'exam_officer'      => array('table' => 'examination_officers',  'login_field' => 'username', 'login_value' => 'exam_officer',         'id_field' => 'id'),
    'storekeeper'       => array('table' => 'storekeepers',          'login_field' => 'username', 'login_value' => 'storekeeper',          'id_field' => 'id'),
    'transport_coordinator'=>array('table' => 'transport_managers',   'login_field' => 'username', 'login_value' => 'transport_coordinator',  'id_field' => 'id'),
    'teacher'           => array('table' => 'teachers',              'login_field' => 'teacher_id', 'login_value' => 'T1',                 'id_field' => 'id'),
    'student'           => array('table' => 'students',              'login_field' => 'student_id', 'login_value' => 'HA1',                'id_field' => 'id'),
    'parent'            => array('table' => 'parents',               'login_field' => 'parent_id',  'login_value' => 'P1',                 'id_field' => 'id'),
);

// Optional columns we set ONLY if they exist in the table.
$optional_cols = array(
    'full_name'   => "'Demo User'",
    'first_name'  => "'Demo'",
    'last_name'   => "'User'",
    'email'       => "'demo@hawwi.com'",
    'phone'       => "'+251 900 000 000'",
    'role_id'     => '1',
    'status'      => "'active'",
    'gender'      => "'Male'",
    'grade'       => "'9'",
);

function table_exists($conn, $table) {
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    if ($table === '') return false;
    $safe = $conn->real_escape_string($table);
    $res = $conn->query("SHOW TABLES LIKE '" . $safe . "'");
    return ($res && $res->num_rows > 0);
}

function get_columns($conn, $table) {
    $cols = array();
    $res = $conn->query("SHOW COLUMNS FROM `$table`");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $cols[] = $row['Field'];
        }
    }
    return $cols;
}

foreach ($roles as $type => $cfg) {
    $table       = $cfg['table'];
    $login_field = $cfg['login_field'];
    $login_value = $cfg['login_value'];
    $id_field    = $cfg['id_field'];

    if (!table_exists($conn, $table)) {
        $results[] = "<strong>$type</strong> — table <em>$table</em> not found, skipped.";
        $fail++;
        continue;
    }

    $cols = get_columns($conn, $table);

    // Required columns must exist.
    foreach (array($login_field, 'password', $id_field) as $need) {
        if (!in_array($need, $cols)) {
            $results[] = "<strong>$type</strong> — required column <em>$need</em> not found in $table, skipped.";
            $fail++;
            continue 2;
        }
    }

    // Build column => value_sql pairs (all values hardcoded, safely escaped).
    $pairs = array();
    $pairs[$login_field] = "'" . $conn->real_escape_string($login_value) . "'";
    $pairs['password'] = "'" . $conn->real_escape_string($hashed) . "'";
    foreach ($optional_cols as $col => $default_sql) {
        if ($col === $login_field || $col === 'password' || $col === $id_field) continue;
        if (!in_array($col, $cols)) continue;
        if (preg_match("/^'(.*)'$/", $default_sql, $m)) {
            $pairs[$col] = "'" . $conn->real_escape_string($m[1]) . "'";
        } else {
            $pairs[$col] = $default_sql;
        }
    }

    // Does a row with this login value already exist?
    $chk_sql = "SELECT $id_field FROM $table WHERE $login_field = '" . $conn->real_escape_string($login_value) . "' LIMIT 1";
    $chk_res = $conn->query($chk_sql);
    $exists = ($chk_res && $chk_res->num_rows > 0);

    if ($exists) {
        $set_sql = array();
        foreach ($pairs as $col => $val) { $set_sql[] = "`$col` = $val"; }
        $sql = "UPDATE $table SET " . implode(', ', $set_sql) . " WHERE $login_field = '" . $conn->real_escape_string($login_value) . "'";
        if (!$conn->query($sql)) {
            $results[] = "<strong>$type</strong> — UPDATE failed: " . htmlspecialchars($conn->error);
            $fail++;
            continue;
        }
        $results[] = "<strong>$type</strong> — updated: <em>$login_value</em> / /ELMS/";
        $ok++;
    } else {
        $cols_sql = array();
        $vals_sql = array();
        foreach ($pairs as $col => $val) { $cols_sql[] = "`$col`"; $vals_sql[] = $val; }
        $sql = "INSERT INTO $table (" . implode(', ', $cols_sql) . ") VALUES (" . implode(', ', $vals_sql) . ")";
        if (!$conn->query($sql)) {
            $results[] = "<strong>$type</strong> — INSERT failed: " . htmlspecialchars($conn->error);
            $fail++;
            continue;
        }
        $results[] = "<strong>$type</strong> — created: <em>$login_value</em> / /ELMS/";
        $ok++;
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ELMS - Assign Credentials for All Users</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background:#f8fafc; padding: 40px 20px; color:#0f172a; }
        .container { max-width: 900px; margin: 0 auto; }
        h1 { text-align: center; color: #1e3a8a; margin-bottom: 8px; font-size: 26px; }
        .subtitle { text-align: center; color: #64748b; margin-bottom: 30px; font-size: 14px; }
        .card { background:#ffffff; border-radius: 12px; padding: 24px; box-shadow: 0 2px 12px rgba(0,0,0,0.06); margin-bottom: 20px; border:1px solid #e2e8f0; }
        .card h2 { font-size: 16px; color: #1e293b; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 2px solid #f1f5f9; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th { text-align: left; padding: 10px 12px; background: #f1f5f9; color: #64748b; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 2px solid #cbd5e1; }
        td { padding: 10px 12px; border-bottom: 1px solid #f1f5f9; }
        td:first-child { font-weight: 600; color: #1e3a8a; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; }
        .badge-ok { background: #d1fae5; color: #065f46; }
        .badge-skip { background: #f1f5f9; color: #475569; }
        .login-box { background: linear-gradient(135deg, #1e3a8a, #1e40af); color: white; padding: 20px; border-radius: 12px; margin-bottom: 20px; text-align: center; }
        .login-box h3 { font-size: 18px; margin-bottom: 4px; }
        .login-box p { opacity: 0.9; font-size: 13px; margin-bottom: 14px; }
        .login-links { display: grid; grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); gap: 10px; }
        .login-links a { display: block; padding: 12px; background: rgba(255,255,255,0.12); border-radius: 8px; color: white; text-decoration: none; font-size: 12px; font-weight: 500; transition: all 0.2s; border:1px solid rgba(255,255,255,0.2); }
        .login-links a:hover { background: rgba(255,255,255,0.25); }
        .login-links a i { margin-right: 8px; font-size: 12px; }
        .summary { display:flex; gap:16px; margin-bottom:16px; flex-wrap:wrap; }
        .summary .stat { flex:1; min-width:120px; background:#fff; padding:14px 16px; border-radius:10px; border:1px solid #e2e8f0; box-shadow:0 1px 3px rgba(0,0,0,0.04); }
        .summary .stat .num { font-size:24px; font-weight:800; color:#1e3a8a; display:block; }
        .summary .stat .lbl { font-size:11px; text-transform:uppercase; letter-spacing:0.5px; color:#64748b; margin-top:4px; }
        .summary .stat.ok .num { color:#059669; }
        .summary .stat.fail .num { color:#dc2626; }
        .note { background: #fef3c7; border-left: 4px solid #f59e0b; padding: 12px 16px; border-radius: 0 8px 8px 0; font-size: 12px; color: #92400e; margin-top: 16px; }
        .log-item { padding:6px 0;border-bottom:1px solid #f1f5f9;font-size:13px; color:#1e293b; }
        .log-item:before { content:"\2713"; color:#059669; font-weight:bold; margin-right:8px; }
        .log-skip:before { content:"\25a1"; color:#94a3b8; font-weight:bold; margin-right:8px; }
        .log-item.log-skip { color:#64748b; }
    </style>
</head>
<body>
    <div class="container">
        <h1>ELMS - Assign Credentials for All Users</h1>
        <p class="subtitle">Universal password for every account: <strong>/ELMS/</strong></p>

        <div class="summary">
            <div class="stat ok"><span class="num"><?php echo $ok; ?></span><span class="lbl">Configured</span></div>
            <div class="stat <?php echo $fail ? 'fail' : 'ok'; ?>"><span class="num"><?php echo $fail; ?></span><span class="lbl">Skipped / Missing Tables</span></div>
        </div>

        <div class="login-box">
            <h3><i class="fas fa-sign-in-alt"></i> Universal Password: /ELMS/</h3>
            <p>All accounts below use the same password.</p>
            <div class="login-links">
                <a href="admin/login.php"><i class="fas fa-shield-alt"></i> Admin</a>
                <a href="owner/login.php"><i class="fas fa-crown"></i> Owner</a>
                <a href="director/login.php"><i class="fas fa-user-tie"></i> Director</a>
                <a href="vdirector/login.php"><i class="fas fa-user-tie"></i> V. Director</a>
                <a href="accountant/login.php"><i class="fas fa-calculator"></i> Accountant</a>
                <a href="librarian/login.php"><i class="fas fa-book-open"></i> Librarian</a>
                <a href="cashier/login.php"><i class="fas fa-money-bill-wave"></i> Cashier</a>
                <a href="hrm/login.php"><i class="fas fa-users-gear"></i> HRM</a>
                <a href="staff/login.php"><i class="fas fa-screwdriver-wrench"></i> Staff</a>
                <a href="registrar/login.php"><i class="fas fa-clipboard-list"></i> Registrar</a>
                <a href="teacher/login.php"><i class="fas fa-chalkboard-teacher"></i> Teacher</a>
                <a href="student/login.php"><i class="fas fa-user-graduate"></i> Student</a>
                <a href="parent/login.php"><i class="fas fa-users"></i> Parent</a>
            </div>
        </div>

        <div class="card">
            <h2><i class="fas fa-user-tag"></i> Credentials Summary</h2>
            <table>
                <thead>
                    <tr><th>Role</th><th>Login With (Username/ID)</th><th>Password</th><th>Portal</th></tr>
                </thead>
                <tbody>
                    <tr><td>Admin</td><td>admin</td><td>/ELMS/</td><td><span class="badge badge-ok">admin/login.php</span></td></tr>
                    <tr><td>Owner</td><td>owner</td><td>/ELMS/</td><td><span class="badge badge-ok">owner/login.php</span></td></tr>
                    <tr><td>Director</td><td>director</td><td>/ELMS/</td><td><span class="badge badge-ok">director/login.php</span></td></tr>
                    <tr><td>Vice Director</td><td>vdirector</td><td>/ELMS/</td><td><span class="badge badge-ok">vdirector/login.php</span></td></tr>
                    <tr><td>Accountant</td><td>accountant</td><td>/ELMS/</td><td><span class="badge badge-ok">accountant/login.php</span></td></tr>
                    <tr><td>Librarian</td><td>librarian</td><td>/ELMS/</td><td><span class="badge badge-ok">librarian/login.php</span></td></tr>
                    <tr><td>Cashier</td><td>cashier</td><td>/ELMS/</td><td><span class="badge badge-ok">cashier/login.php</span></td></tr>
                    <tr><td>HRM</td><td>hrm</td><td>/ELMS/</td><td><span class="badge badge-ok">hrm/login.php</span></td></tr>
                    <tr><td>Staff</td><td>staff</td><td>/ELMS/</td><td><span class="badge badge-ok">staff/login.php</span></td></tr>
                    <tr><td>Registrar</td><td>registrar</td><td>/ELMS/</td><td><span class="badge badge-ok">registrar/login.php</span></td></tr>
                    <tr><td>Teacher</td><td>T1</td><td>/ELMS/</td><td><span class="badge badge-ok">teacher/login.php</span></td></tr>
                    <tr><td>Student</td><td>HA1</td><td>/ELMS/</td><td><span class="badge badge-ok">student/login.php</span></td></tr>
                    <tr><td>Parent</td><td>P1</td><td>/ELMS/</td><td><span class="badge badge-ok">parent/login.php</span></td></tr>
                </tbody>
            </table>
        </div>

        <div class="card">
            <h2><i class="fas fa-clipboard-list"></i> Setup Log</h2>
            <?php foreach ($results as $r): $skip = strpos($r, 'skipped') !== false || strpos($r, 'not found') !== false; ?>
                <p class="log-item <?php echo $skip ? 'log-skip' : ''; ?>"><?php echo $r; ?></p>
            <?php endforeach; ?>
            <?php if (empty($results)): ?>
                <p class="log-item log-skip">No user tables found in database.</p>
            <?php endif; ?>
        </div>

        <div class="note">
            <strong>Security Note:</strong> Delete this file (setup_credentials.php) after use. All passwords are hashed with bcrypt (PHP <code>password_hash</code>).
        </div>
    </div>
</body>
</html>
