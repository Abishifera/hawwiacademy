<?php
session_start();

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "elms";

$deploy_cfg = __DIR__ . '/db_config.php';
if (file_exists($deploy_cfg)) {
    $cfg = include $deploy_cfg;
    if (is_array($cfg)) {
        if (!empty($cfg['host'])) $servername = $cfg['host'];
        if (!empty($cfg['user'])) $username = $cfg['user'];
        if (array_key_exists('pass', $cfg)) $password = $cfg['pass'];
        if (!empty($cfg['name'])) $dbname = $cfg['name'];
    }
}

require_once __DIR__ . '/includes/elms_db_bootstrap.php';

$connect_error = null;
$conn = elms_connect_database($servername, $username, $password, $dbname, $connect_error);

if (!$conn) {
    die("Connection failed: " . $connect_error);
}

// Include the new Auth system
require_once __DIR__ . '/core/Auth.php';

// Role definitions
define('ROLE_SUPER_ADMIN', 1);
define('ROLE_TEACHER', 2);
define('ROLE_STUDENT', 3);
define('ROLE_PARENT', 4);

// Function to check if user has permission
function hasPermission($permission_key) {
    global $conn;
    
    if (!isset($_SESSION['user_role_id'])) {
        return false;
    }
    
    $role_id = $_SESSION['user_role_id'];
    
    $stmt = $conn->prepare("
        SELECT COUNT(*) FROM role_permissions rp 
        JOIN permissions p ON rp.permission_id = p.id 
        WHERE rp.role_id = ? AND p.permission_key = ?
    ");
    $stmt->bind_param("is", $role_id, $permission_key);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    return $result['COUNT(*)'] > 0;
}

// Function to get user role name
function getRoleName($role_id) {
    global $conn;
    
    $stmt = $conn->prepare("SELECT role_name FROM roles WHERE id = ?");
    $stmt->bind_param("i", $role_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    return $result ? $result['role_name'] : 'Unknown';
}

// Function to check login and set session (legacy - kept for backward compatibility)
function loginUser($table, $id_field, $identifier, $password, $role_id, $redirect_success, $redirect_failure) {
    global $conn;
    
    $stmt = $conn->prepare("SELECT * FROM $table WHERE $id_field = ?");
    $stmt->bind_param("s", $identifier);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        if ($user['status'] == 'inactive') {
            $_SESSION['login_error'] = "Your account is inactive. Please contact administrator.";
            header("Location: $redirect_failure");
            exit();
        }
        
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_role_id'] = $role_id;
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['logged_in'] = true;
            
            // Set panel-specific session
            if ($table == 'admins') {
                $_SESSION['admin_id'] = $user['id'];
                $_SESSION['admin_name'] = $user['full_name'];
            } elseif ($table == 'teachers') {
                $_SESSION['teacher_id'] = $user['id'];
                $_SESSION['teacher_name'] = $user['full_name'];
                $_SESSION['teacher_no'] = $user['teacher_id'];
            } elseif ($table == 'students') {
                $_SESSION['student_id'] = $user['id'];
                $_SESSION['student_name'] = $user['full_name'];
                $_SESSION['student_no'] = $user['student_id'];
            } elseif ($table == 'parents') {
                $_SESSION['parent_id'] = $user['id'];
                $_SESSION['parent_name'] = $user['full_name'];
                $_SESSION['parent_no'] = $user['parent_id'];
                $_SESSION['linked_student_id'] = $user['student_id'];
            }
            
            header("Location: $redirect_success");
            exit();
        } else {
            $_SESSION['login_error'] = "Invalid password";
        }
    } else {
        $_SESSION['login_error'] = "Invalid " . str_replace('_', ' ', $id_field);
    }
    
    header("Location: $redirect_failure");
    exit();
}

// Function to check if user is logged in (enhanced with new Auth class)
function requireLogin() {
    if (!Auth::isLoggedIn()) {
        $depth = substr_count(trim(isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '', '/'), '/');
        $login_url = ($depth <= 1) ? 'login.php' : '../login.php';
        header("Location: $login_url");
        exit();
    }
}

// Function to check specific role (enhanced)
function requireRole($allowed_roles) {
    requireLogin();
    
    $user_type = isset($_SESSION['user_type']) ? $_SESSION['user_type'] : null;
    $role_id = isset($_SESSION['user_role_id']) ? $_SESSION['user_role_id'] : 0;
    
    if ($user_type && in_array($user_type, (array)$allowed_roles)) {
        return; // User type matches
    }
    
    if ($role_id && in_array($role_id, (array)$allowed_roles)) {
        return; // Role ID matches
    }
    
    echo "<script>alert('Access Denied! You do not have permission to access this page.'); window.location='../index.php';</script>";
    exit();
}

// Logout function (enhanced)
function logout() {
    Auth::logout();
}
?>
