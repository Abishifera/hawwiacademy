<?php
/**
 * Hawwi Academy - Database Connection
 * Online Management System
 */

// School operates in Ethiopia (Addis Ababa time); matches school_settings.timezone
if (!defined('ELMS_TIMEZONE_SET')) {
    date_default_timezone_set('Africa/Addis_Ababa');
    define('ELMS_TIMEZONE_SET', true);
}

// Read-only mode for report cards / marks: no add, edit, import or delete.
// Defaults to read-only; set ELMS_REPORTS_READONLY=0 in the environment to enable editing.
if (!defined('ELMS_REPORTS_READONLY')) {
    $elms_readonly_env = getenv('ELMS_REPORTS_READONLY');
    define('ELMS_REPORTS_READONLY', ($elms_readonly_env === false || $elms_readonly_env === '')
        ? true
        : filter_var($elms_readonly_env, FILTER_VALIDATE_BOOLEAN));
}

// Language handling
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['lang'])) {
    $_SESSION['lang'] = 'english';
}

// Load language file (re-runnable so it can be re-synced after the
// session-language logic below may change $_SESSION['lang']).
// Guarded because several pages require db.php more than once, which
// would otherwise fatal with "Cannot redeclare elms_load_lang()".
if (!function_exists('elms_load_lang')) {
    function elms_load_lang() {
        global $lang;
        $lang = array();
        $lang_file = __DIR__ . '/language/' . $_SESSION['lang'] . '.php';
        if (file_exists($lang_file)) {
            require $lang_file;
        }
    }
}
elms_load_lang();

// Language phrase function
if (!function_exists('get_phrase')) {
    function get_phrase($phrase) {
        global $lang;
        return isset($lang[$phrase]) ? $lang[$phrase] : $phrase;
    }
}
// Short alias
if (!function_exists('t')) {
    function t($phrase) {
        return get_phrase($phrase);
    }
}

// First include the database class
require_once 'db_class.php';

$db = Database::getInstance();
$conn = $db->getConnection();

if ($conn->connect_error) {
    die("<div style='padding:20px;background:#ffebee;color:#c62828;text-align:center;'>
        <h2>Database Connection Error</h2>
        <p>Please run the database setup first: <a href='setup.php' style='color:#000000;'>Click Here</a></p>
        <p>Error: " . $conn->connect_error . "</p>
        </div>");
}

$conn->set_charset("utf8");

// ============================================================
// Multilingual support (English / Afan Oromo / Amharic)
// ============================================================

// Identify the currently logged-in user across all portals.
// Returns array('type' => ..., 'id' => ...) or null.
if (!function_exists('elms_current_user')) {
    function elms_current_user() {
        $keys = array('admin_id', 'teacher_id', 'student_id', 'parent_id', 'owner_id', 'director_id',
                      'vdirector_id', 'accountant_id', 'librarian_id', 'hrm_user_id', 'registrar_id',
                      'staff_id', 'cashier_id', 'hrm_id', 'academic_coordinator_id', 'exam_officer_id',
                      'storekeeper_id', 'transport_manager_id');
        foreach ($keys as $k) {
            if (isset($_SESSION[$k]) && $_SESSION[$k]) {
                return array('type' => str_replace('_id', '', $k), 'id' => intval($_SESSION[$k]));
            }
        }
        return null;
    }
}

// Ensure preference tables exist
if (!function_exists('elms_ensure_pref_tables')) {
    function elms_ensure_pref_tables() {
        global $conn;
        $conn->query("CREATE TABLE IF NOT EXISTS user_preferences (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_type VARCHAR(40) NOT NULL,
            user_id INT NOT NULL,
            pref_key VARCHAR(60) NOT NULL,
            pref_value TEXT,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_user_pref (user_type, user_id, pref_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $conn->query("CREATE TABLE IF NOT EXISTS user_notes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_type VARCHAR(40) NOT NULL,
            user_id INT NOT NULL,
            title VARCHAR(255) DEFAULT '',
            body TEXT,
            is_pinned TINYINT(1) DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY idx_notes_user (user_type, user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
}

// Get a stored preference value for the current user
if (!function_exists('get_user_preference')) {
    function get_user_preference($key, $default = '') {
        global $conn;
        $u = elms_current_user();
        if (!$u) return $default;
        $stmt = $conn->prepare("SELECT pref_value FROM user_preferences WHERE user_type=? AND user_id=? AND pref_key=? LIMIT 1");
        if (!$stmt) return $default;
        $stmt->bind_param('sis', $u['type'], $u['id'], $key);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res && $row = $res->fetch_assoc()) {
            $stmt->close();
            return $row['pref_value'];
        }
        $stmt->close();
        return $default;
    }
}

// Save a preference value for the current user
if (!function_exists('save_user_preference')) {
    function save_user_preference($key, $value) {
        global $conn;
        $u = elms_current_user();
        if (!$u) return false;
        $stmt = $conn->prepare("INSERT INTO user_preferences (user_type, user_id, pref_key, pref_value)
                                VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE pref_value=VALUES(pref_value)");
        if (!$stmt) return false;
        $stmt->bind_param('siss', $u['type'], $u['id'], $key, $value);
        $ok = $stmt->execute();
        $stmt->close();
        return $ok;
    }
}

// Allowed languages
$allowed_langs = array('english', 'afan_oromo', 'afan_amhara');
if (!defined('ELMS_LANGS')) define('ELMS_LANGS', serialize($allowed_langs));

// Ensure the core/portal tables exist (idempotent, self-heals missing migrations)
require_once __DIR__ . '/includes/elms_ensure_tables.php';
elms_ensure_core_tables();

// Centralized activity logging helper (used by every login portal)
require_once __DIR__ . '/core/ActivityLog.php';

if (!function_exists('elms_log_activity')) {
    function elms_log_activity($action, $activity_type = '', $details = '', $description = '', $module = '') {
        global $conn;
        if (!$conn) return false;
        $u = elms_current_user();
        $data = array(
            'user_id'      => $u ? $u['id'] : 0,
            'user_type'    => $u ? $u['type'] : 'system',
            'user_name'    => '',
            'action'       => $action,
            'activity_type'=> $activity_type ?: $action,
            'details'      => $details,
            'description'  => $description ?: $details,
            'ip_address'   => ActivityLog::clientIp(),
        );
        // Try to resolve a display name
        if ($u && $u['id'] > 0) {
            $table = $u['type'] . 's';
            $name_col = ($u['type'] === 'teacher') ? 'full_name' : (($u['type'] === 'student') ? 'full_name' : (($u['type'] === 'admin') ? 'full_name' : 'username'));
            $id_col  = ($u['type'] === 'teacher') ? 'id' : 'id';
            // fall back gracefully if table/column don't exist
            if ($u['type'] === 'teacher') {
                $r = $conn->query("SELECT full_name FROM teachers WHERE id = " . intval($u['id']) . " LIMIT 1");
            } elseif ($u['type'] === 'student') {
                $r = $conn->query("SELECT full_name FROM students WHERE id = " . intval($u['id']) . " LIMIT 1");
            } elseif ($u['type'] === 'admin') {
                $r = $conn->query("SELECT full_name FROM admins WHERE id = " . intval($u['id']) . " LIMIT 1");
            } else {
                $r = null;
            }
            if ($r && ($row = $r->fetch_assoc())) {
                $data['user_name'] = $row['full_name'];
            }
        }
        return ActivityLog::add($conn, $data);
    }
}

// Restore a persistent "Remember Me" session when the PHP session has expired.
if (!function_exists('elms_restore_remembered_login')) {
    function elms_restore_remembered_login($conn) {
        if (empty($_COOKIE['elms_remember'])) return false;
        if (elms_current_user()) return false;
        require_once __DIR__ . '/core/RememberMe.php';
        $remember = new RememberMe($conn);
        return $remember->restoreSession();
    }
}
elms_restore_remembered_login($conn);

// Restore a logged-in user's saved language on a fresh session
elms_ensure_pref_tables();
if (!isset($_GET['lang'])) {
    $cur_u = elms_current_user();
    if ($cur_u) {
        $saved_lang = get_user_preference('language', '');
        if ($saved_lang && in_array($saved_lang, $allowed_langs) && $saved_lang !== $_SESSION['lang']) {
            $_SESSION['lang'] = $saved_lang;
        }
    }
}

// Handle language switch (runs after helpers + DB connection are available)
if (isset($_GET['lang']) && in_array($_GET['lang'], $allowed_langs)) {
    $_SESSION['lang'] = $_GET['lang'];
    $cur_u = elms_current_user();
    if ($cur_u) {
        save_user_preference('language', $_GET['lang']);
    }
    // Redirect to same page without lang parameter
    $redirect_url = strtok($_SERVER['REQUEST_URI'], '?');
    $query_params = $_GET;
    unset($query_params['lang']);
    if (!empty($query_params)) {
        $redirect_url .= '?' . http_build_query($query_params);
    }
    header("Location: " . $redirect_url);
    exit();
}

// Re-sync the language array with the (possibly changed) session language so
// get_phrase() always reflects the language actually selected.
elms_load_lang();

// Get active signature function
if (!function_exists('get_active_signature')) {
    function get_active_signature() {
        global $conn;
        $result = $conn->query("SELECT * FROM e_signatures WHERE status = 'active' ORDER BY created_at DESC LIMIT 1");
        return $result ? $result->fetch_assoc() : null;
    }
}

// PHP 5.6-safe mysqli bind_param for dynamic queries.
// mysqli_stmt::bind_param() requires references, so passing values through
// call_user_func_array() fails on PHP 5.x - this builds the reference array.
if (!function_exists('elms_stmt_bind_param')) {
    function elms_stmt_bind_param($stmt, $types, $params) {
        $bind = array_merge(array($types), array_values($params));
        $refs = array();
        foreach ($bind as $k => $v) {
            $refs[$k] = &$bind[$k];
        }
        return call_user_func_array(array($stmt, 'bind_param'), $refs);
    }
}

// ============================================================
// Auto-inject the global widgets (language switcher + My Notes)
// into any page that renders full HTML, with zero per-page edits.
// Non-HTML output (JSON / redirects) is left untouched.
// Auth pages (login / forgot / register) stay clean.
// ============================================================
if (!defined('ELMS_SKIP_WIDGETS') && isset($_SERVER['SCRIPT_NAME'])) {
    $ems_auth_base = basename($_SERVER['SCRIPT_NAME']);
    $ems_auth_dir  = basename(dirname($_SERVER['SCRIPT_NAME']));
    if (in_array($ems_auth_base, array('login.php', 'forgot_password.php', 'register.php'), true)
        || ($ems_auth_dir === 'register' && $ems_auth_base === 'index.php')) {
        define('ELMS_SKIP_WIDGETS', true);
    }
}
if (defined('ELMS_SKIP_WIDGETS') && ELMS_SKIP_WIDGETS) {
    // Opt out (used by API endpoints / CLI)
} elseif (!defined('ELMS_WIDGETS_READY')) {
    define('ELMS_WIDGETS_READY', 1);
    if (!isset($GLOBALS['elms_widgets_injected'])) {
        $GLOBALS['elms_widgets_injected'] = false;
    }
    ob_start();
    register_shutdown_function(function () {
        $html = ob_get_clean();
        if ($html === false || $html === '') return;
        if (strpos($html, '</body>') === false) {
            echo $html;
            return;
        }
        if (!empty($GLOBALS['elms_widgets_injected'])) {
            echo $html;
            return;
        }
        $widget_file = __DIR__ . '/includes/global_widgets.php';
        $widget_html = '';
        if (file_exists($widget_file)) {
            $widget_html = include $widget_file;
            if ($widget_html === 1) $widget_html = '';
        }
        if ($widget_html) {
            $pos = strrpos($html, '</body>');
            if ($pos !== false) {
                $html = substr_replace($html, $widget_html . "\n</body>", $pos, strlen('</body>'));
            }
        }
        echo $html;
    });
}
?>