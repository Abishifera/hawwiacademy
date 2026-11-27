<?php
// ELMS Database Setup Script
$step = isset($_GET['step']) ? $_GET['step'] : 'start';
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "elms";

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

// Test raw MySQL connection (no DB selected)
$raw_conn = @new mysqli($db_host, $db_user, $db_pass);
$mysql_ok = !$raw_conn->connect_error;

// Test connection with the actual DB
$db_conn = @new mysqli($db_host, $db_user, $db_pass, $db_name);
$db_exists = !$db_conn->connect_error;

$message = '';
$message_type = '';

if (isset($_GET['action']) && $_GET['action'] === 'setup') {
    if (!$mysql_ok) {
        $message = 'MySQL is not running. Please start MySQL from XAMPP Control Panel.';
        $message_type = 'error';
    } else {
        require_once __DIR__ . '/includes/elms_db_bootstrap.php';

        $setup_error = null;
        $setup_conn = elms_connect_database($db_host, $db_user, $db_pass, $db_name, $setup_error);

        if ($setup_conn) {
            $table_count = elms_db_table_count($setup_conn);
            $message = 'Database setup completed successfully! ' . $table_count . ' tables are ready in `' . $db_name . '`.';
            $message_type = 'success';
            $db_exists = true;
            $setup_conn->close();
        } else {
            $message = 'Database setup failed: ' . $setup_error;
            $message_type = 'error';
        }
    }
}

// Close connections
if ($raw_conn && !$raw_conn->connect_error) $raw_conn->close();
if ($db_conn && !$db_conn->connect_error) $db_conn->close();
?>
<!DOCTYPE html>
<html>
<head>
    <title>ELMS - Database Setup</title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, sans-serif; background: #f0f2f5; display: flex; justify-content: center; align-items: center; min-height: 100vh; padding: 20px; }
        .container { max-width: 600px; width: 100%; }
        .card { background: white; border-radius: 16px; padding: 40px; box-shadow: 0 4px 24px rgba(0,0,0,0.1); }
        h1 { font-size: 24px; color: #1a1a2e; margin-bottom: 8px; }
        .subtitle { color: #666; font-size: 14px; margin-bottom: 30px; }
        .status-box { padding: 16px 20px; border-radius: 10px; margin-bottom: 24px; font-size: 14px; }
        .status-ok { background: #d4edda; color: #155724; border-left: 4px solid #28a745; }
        .status-err { background: #f8d7da; color: #721c24; border-left: 4px solid #dc3545; }
        .status-warn { background: #fff3cd; color: #856404; border-left: 4px solid #ffc107; }
        .msg-success { background: #d4edda; color: #155724; border-left: 4px solid #28a745; padding: 16px 20px; border-radius: 10px; margin-bottom: 24px; }
        .msg-error { background: #f8d7da; color: #721c24; border-left: 4px solid #dc3545; padding: 16px 20px; border-radius: 10px; margin-bottom: 24px; }
        .msg-warning { background: #fff3cd; color: #856404; border-left: 4px solid #ffc107; padding: 16px 20px; border-radius: 10px; margin-bottom: 24px; }
        .info-row { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #eee; font-size: 13px; }
        .info-row:last-child { border-bottom: none; }
        .info-label { color: #666; }
        .info-value { font-weight: 600; color: #1a1a2e; }
        .info-value.ok { color: #28a745; }
        .info-value.err { color: #dc3545; }
        .btn { display: inline-block; padding: 12px 28px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 14px; transition: all 0.2s; }
        .btn-primary { background: #6c5ce7; color: white; }
        .btn-primary:hover { background: #5a4bd1; }
        .btn-secondary { background: #e9ecef; color: #333; }
        .btn-secondary:hover { background: #dde0e3; }
        .btn-success { background: #28a745; color: white; }
        .btn-success:hover { background: #218838; }
        .btn:disabled { opacity: 0.6; cursor: not-allowed; }
        .actions { margin-top: 24px; display: flex; gap: 12px; flex-wrap: wrap; }
        .footer-note { margin-top: 20px; padding: 12px 16px; background: #fff3cd; border-radius: 8px; font-size: 12px; color: #856404; }
        .loading { display: none; text-align: center; padding: 20px; }
        .loading.active { display: block; }
        .spinner { display: inline-block; width: 32px; height: 32px; border: 3px solid #e9ecef; border-top: 3px solid #6c5ce7; border-radius: 50%; animation: spin 0.8s linear infinite; }
        @keyframes spin { to { transform: rotate(360deg); } }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <h1>ELMS Database Setup</h1>
            <p class="subtitle">Hawwi Academy - Education Management System</p>

            <?php if ($message): ?>
                <div class="msg-<?php echo $message_type; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <div class="info-row">
                <span class="info-label">MySQL Status</span>
                <span class="info-value <?php echo $mysql_ok ? 'ok' : 'err'; ?>">
                    <?php echo $mysql_ok ? 'Running' : 'Not running'; ?>
                </span>
            </div>
            <div class="info-row">
                <span class="info-label">Database '<?php echo htmlspecialchars($db_name); ?>'</span>
                <span class="info-value <?php echo $db_exists ? 'ok' : 'err'; ?>">
                    <?php echo $db_exists ? 'Exists' : 'Not found'; ?>
                </span>
            </div>
            <div class="info-row">
                <span class="info-label">SQL Schema Files</span>
                <span class="info-value <?php echo file_exists(__DIR__ . '/database/elms.sql') ? 'ok' : 'err'; ?>">
                    <?php echo file_exists(__DIR__ . '/database/elms.sql') ? 'Found' : 'Missing'; ?>
                </span>
            </div>

            <div class="actions">
                <?php if (!$db_exists): ?>
                    <a href="?action=setup" class="btn btn-primary" id="setupBtn" <?php echo $mysql_ok ? '' : 'disabled'; ?>>
                        Create Database & Import Schema
                    </a>
                <?php else: ?>
                    <a href="?action=setup" class="btn btn-primary" id="setupBtn">
                        Re-run Setup
                    </a>
                <?php endif; ?>
                <a href="setup_credentials.php" class="btn btn-success">
                    Set Up User Credentials
                </a>
                <a href="index.php" class="btn btn-secondary">
                    Go to Home
                </a>
            </div>

            <?php if ($db_exists): ?>
                <div class="footer-note">
                    Database already exists. Click <strong>"Re-run Setup"</strong> only if you need to re-import the schema.
                </div>
            <?php endif; ?>

            <div class="footer-note">
                <strong>Security:</strong> Delete this file after setup is complete.
            </div>
        </div>
    </div>
</body>
</html>
