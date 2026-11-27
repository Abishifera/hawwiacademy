<?php
// Database Connection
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

require_once __DIR__ . '/includes/elms_db_bootstrap.php';

$connect_error = null;
$conn = elms_connect_database($db_host, $db_user, $db_pass, $db_name, $connect_error);

if (!$conn) {
    die("Connection failed: " . $connect_error);
}

$conn->set_charset("utf8");
?>

<?php
// Common Header
function getHeader($title = "Hawwi Academy") {
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $title; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <?php include 'styles.php'; ?>
    <style>
        /* Additional page-specific styles can go here */
    </style>
</head>
<body>
<?php
}

// Common Sidebar - Admin Panel
function getAdminSidebar($current_page = '') {
?>
<div class="sidebar">
    <div style="text-align:center;padding:10px 25px 15px;border-bottom:1px solid rgba(26,35,126,0.1);margin-bottom:10px;">
        <img src="../Logo.png" alt="Logo" style="height:50px;width:auto;border-radius:8px;">
    </div>
    <h3><i class="fas fa-graduation-cap"></i> Hawwi Academy</h3>
    <a href="dashboard.php" class="<?php echo $current_page == 'dashboard' ? 'active' : ''; ?>">
        <i class="fas fa-home"></i> Dashboard
    </a>
    <a href="students.php" class="<?php echo $current_page == 'students' ? 'active' : ''; ?>">
        <i class="fas fa-user-graduate"></i> Students
    </a>
    <a href="teachers.php" class="<?php echo $current_page == 'teachers' ? 'active' : ''; ?>">
        <i class="fas fa-chalkboard-teacher"></i> Teachers
    </a>
    <a href="parents.php" class="<?php echo $current_page == 'parents' ? 'active' : ''; ?>">
        <i class="fas fa-user-friends"></i> Parents
    </a>
    <a href="users.php" class="<?php echo $current_page == 'users' ? 'active' : ''; ?>">
        <i class="fas fa-users"></i> Manage Users
    </a>
    <a href="hrm.php" class="<?php echo $current_page == 'hrm' ? 'active' : ''; ?>">
        <i class="fas fa-users-cog"></i> HRM Management
    </a>
    
    <h3><i class="fas fa-book"></i> Academic</h3>
    <a href="subjects.php" class="<?php echo $current_page == 'subjects' ? 'active' : ''; ?>">
        <i class="fas fa-book-open"></i> Subjects
    </a>
    <a href="courses.php" class="<?php echo $current_page == 'courses' ? 'active' : ''; ?>">
        <i class="fas fa-book"></i> Courses
    </a>
    <a href="exams.php" class="<?php echo $current_page == 'exams' ? 'active' : ''; ?>">
        <i class="fas fa-file-alt"></i> Exams
    </a>
    <a href="questions.php" class="<?php echo $current_page == 'questions' ? 'active' : ''; ?>">
        <i class="fas fa-question-circle"></i> Questions
    </a>
    
    <h3><i class="fas fa-chart-bar"></i> Results</h3>
    <a href="results.php" class="<?php echo $current_page == 'results' ? 'active' : ''; ?>">
        <i class="fas fa-list"></i> Results
    </a>
    <a href="generate_result.php" class="<?php echo $current_page == 'generate_result' ? 'active' : ''; ?>">
        <i class="fas fa-calculator"></i> Generate Result
    </a>
    <a href="analysis.php" class="<?php echo $current_page == 'analysis' ? 'active' : ''; ?>">
        <i class="fas fa-chart-pie"></i> Analysis
    </a>
    
    <h3><i class="fas fa-money-check-alt"></i> Finance</h3>
    <a href="payment.php" class="<?php echo $current_page == 'payment' ? 'active' : ''; ?>">
        <i class="fas fa-money-check-alt"></i> Payments
    </a>
    <a href="library.php" class="<?php echo $current_page == 'library' ? 'active' : ''; ?>">
        <i class="fas fa-book"></i> Library
    </a>
    
    <h3><i class="fas fa-cog"></i> System</h3>
    <a href="announce.php" class="<?php echo $current_page == 'announce' ? 'active' : ''; ?>">
        <i class="fas fa-bullhorn"></i> Announcements
    </a>
    <a href="generate_id_card.php" class="<?php echo $current_page == 'generate_id_card' ? 'active' : ''; ?>">
        <i class="fas fa-id-card"></i> ID Cards
    </a>
    <a href="school-terms.php" class="<?php echo $current_page == 'school_terms' ? 'active' : ''; ?>">
        <i class="fas fa-calendar-alt"></i> School Semesters
    </a>
    <a href="school_classes.php" class="<?php echo $current_page == 'school_classes' ? 'active' : ''; ?>">
        <i class="fas fa-door-open"></i> Classes
    </a>
    <a href="school_planner.php" class="<?php echo $current_page == 'school_planner' ? 'active' : ''; ?>">
        <i class="fas fa-calendar-check"></i> Planner
    </a>
    <a href="roles.php" class="<?php echo $current_page == 'roles' ? 'active' : ''; ?>">
        <i class="fas fa-shield-alt"></i> Roles
    </a>
    <a href="about_school.php" class="<?php echo $current_page == 'about_school' ? 'active' : ''; ?>">
        <i class="fas fa-school"></i> About School
    </a>
    <a href="elearning.php" class="<?php echo $current_page == 'elearning' ? 'active' : ''; ?>">
        <i class="fas fa-laptop"></i> E-Learning
    </a>
    <a href="Messege/Messages.php" class="<?php echo $current_page == 'messages' ? 'active' : ''; ?>">
        <i class="fas fa-envelope"></i> Messages
    </a>
    <a href="addtime.php" class="<?php echo $current_page == 'addtime' ? 'active' : ''; ?>">
        <i class="fas fa-clock"></i> Exam Time
    </a>
</div>
<?php
}

// Admin Header
function getAdminHeader($page_title = "Dashboard") {
    global $conn;
    
    $admin_name = isset($_SESSION['admin_name']) ? $_SESSION['admin_name'] : 'Admin';
?>
<div class="header">
    <h1><img src="../Logo.png" alt="Logo" style="height:35px;width:auto;border-radius:6px;margin-right:8px;"> <i class="fas fa-graduation-cap"></i> Hawwi Academy - <?php echo $page_title; ?></h1>
    <div class="header-right">
        <span>Welcome, <?php echo $admin_name; ?></span>
        <div class="dropdown">
            <button class="btn btn-sm" style="background: rgba(255,255,255,0.2);">
                <i class="fas fa-user-circle"></i> Account <i class="fas fa-chevron-down"></i>
            </button>
            <div class="dropdown-content">
                <a href="profile.php"><i class="fas fa-user"></i> Edit Profile</a>
                <a href="change_password.php"><i class="fas fa-key"></i> Change Password</a>
                <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </div>
        </div>
    </div>
</div>
<?php
}

// Common Footer
function getFooter() {
?>
</body>
</html>
<?php
}

// Stats Box
function statsBox($icon, $title, $number, $color = '') {
    $color_class = $color ? 'success' : '';
    echo '<div class="stat-box">
        <i class="' . $icon . '"></i>
        <h3>' . $title . '</h3>
        <div class="number ' . $color_class . '">' . $number . '</div>
    </div>';
}

// Alert Message
function showAlert($message, $type = 'success') {
    $class = 'alert-' . $type;
    $icon = '';
    switch($type) {
        case 'success': $icon = 'fas fa-check-circle'; break;
        case 'danger': $icon = 'fas fa-times-circle'; break;
        case 'warning': $icon = 'fas fa-exclamation-triangle'; break;
        case 'info': $icon = 'fas fa-info-circle'; break;
    }
    echo '<div class="alert ' . $class . '">
        <i class="' . $icon . '"></i>
        ' . $message . '
    </div>';
}
?>