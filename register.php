<?php
session_start();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['register'])) {
    require_once 'db.php';
    
    $first_name = trim($_POST['first_name']);
    $middle_name = trim($_POST['middle_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $dob = $_POST['dob'];
    $gender = $_POST['gender'];
    
    // Validation
    if (empty($first_name) || empty($last_name) || empty($email) || empty($username) || empty($password)) {
        $error = '<div class="alert alert-danger"><i class="fas fa-times-circle"></i> All required fields must be filled!</div>';
    } elseif ($password !== $confirm_password) {
        $error = '<div class="alert alert-danger"><i class="fas fa-times-circle"></i> Passwords do not match!</div>';
    } elseif (strlen($password) < 6) {
        $error = '<div class="alert alert-danger"><i class="fas fa-times-circle"></i> Password must be at least 6 characters!</div>';
    } else {
        // Check if username or email already exists
        $check = $conn->prepare("SELECT id FROM students WHERE username = ? OR email = ?");
        $check->bind_param("ss", $username, $email);
        $check->execute();
        $check->store_result();
        
        if ($check->num_rows > 0) {
            $error = '<div class="alert alert-danger"><i class="fas fa-times-circle"></i> Username or email already exists!</div>';
        } else {
            // Generate student ID
            $year = date('Y');
            $rand = rand(1000, 9999);
            $student_id = 'STU' . $year . $rand;
            $registration_no = 'REG-' . $student_id;
            
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert new student
            $stmt = $conn->prepare("INSERT INTO students (student_id, registration_no, first_name, middle_name, last_name, full_name, email, student_phone, username, password, dob, gender, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')");
            $full_name = $first_name . ' ' . $middle_name . ' ' . $last_name;
            $stmt->bind_param("ssssssssssss", $student_id, $registration_no, $first_name, $middle_name, $last_name, $full_name, $email, $phone, $username, $hashed_password, $dob, $gender);
            
            if ($stmt->execute()) {
                $success = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Registration successful! Your Student ID is: <strong>' . $student_id . '</strong><br>Redirecting to login...</div>';
                header("refresh:3;url=student/login.php");
            } else {
                $error = '<div class="alert alert-danger"><i class="fas fa-times-circle"></i> Registration failed: ' . $conn->error . '</div>';
            }
            $stmt->close();
        }
        $check->close();
    }
}

// Auth layout configuration
$auth_base = '';
$auth_title = 'Student Registration - Hawwi Academy';
$auth_brand = 'Hawwi Academy';
$auth_portal = 'Student Registration';
$auth_heading = 'Create Your Account';
$auth_sub = 'Register as a student to access your academic portal.';
$auth_brand_h2 = 'Join your school<br><span>in minutes.</span>';
$auth_features = array(
    array('fa-user-graduate', 'Your student profile'),
    array('fa-calendar-alt', 'Timetables &amp; attendance'),
    array('fa-file-alt', 'Results &amp; report cards'),
    array('fa-comments', 'Messages &amp; notices'),
);
include 'includes/auth_login_header.php';
?>
                <?php if (!empty($error)) echo $error; ?>
                <?php if (!empty($success)) echo $success; ?>

                <form method="POST" action="">
                    <div class="form-row">
                        <div class="form-group">
                            <label>First Name *</label>
                            <input type="text" name="first_name" class="form-control" required placeholder="Enter first name">
                        </div>
                        <div class="form-group">
                            <label>Middle Name</label>
                            <input type="text" name="middle_name" class="form-control" placeholder="Enter middle name">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Last Name *</label>
                            <input type="text" name="last_name" class="form-control" required placeholder="Enter last name">
                        </div>
                        <div class="form-group">
                            <label>Date of Birth</label>
                            <input type="date" name="dob" class="form-control">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Email *</label>
                            <input type="email" name="email" class="form-control" required placeholder="Enter email">
                        </div>
                        <div class="form-group">
                            <label>Phone</label>
                            <input type="tel" name="phone" class="form-control" placeholder="Enter phone number">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Gender</label>
                            <select name="gender" class="form-control">
                                <option value="">Select Gender</option>
                                <option value="male">Male</option>
                                <option value="female">Female</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Username *</label>
                            <input type="text" name="username" class="form-control" required placeholder="Choose username">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Password *</label>
                            <input type="password" name="password" class="form-control" required placeholder="Min 6 characters" minlength="6">
                        </div>
                        <div class="form-group">
                            <label>Confirm Password *</label>
                            <input type="password" name="confirm_password" class="form-control" required placeholder="Re-enter password">
                        </div>
                    </div>

                    <button type="submit" name="register" class="btn btn-login"><i class="fas fa-user-plus"></i> Register Now</button>
                </form>

                <a href="student/login.php" class="forgot-link" style="margin-top:16px;justify-content:center;"><i class="fas fa-arrow-left"></i> Already have an account? Login here</a>

<?php include 'includes/auth_login_footer.php'; ?>
