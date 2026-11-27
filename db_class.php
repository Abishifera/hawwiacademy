<?php
/**
 * Hawwi Academy - Database Connection Class
 * Object-Oriented Database Management
 */
class Database {
    private static $instance = null;
    private $conn;
    
    private function __construct() {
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
        $this->conn = elms_connect_database($db_host, $db_user, $db_pass, $db_name, $connect_error);

        if (!$this->conn) {
            die($this->connectionError($connect_error));
        }
        
        $this->conn->set_charset("utf8");
        $this->initializeTables();
    }
    
    public static function getInstance() {
        if (self::$instance == null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->conn;
    }
    
    private function connectionError($error = '') {
        if ($error === '' && $this->conn) {
            $error = $this->conn->connect_error;
        }
        return "<div style='padding:20px;background:#ffebee;color:#c62828;text-align:center;'>
            <h2>Database Connection Error</h2>
            <p>Please run the database setup first: <a href='setup.php' style='color:#000000;'>Click Here</a></p>
            <p>Error: " . $error . "</p>
        </div>";
    }
    
    private function initializeTables() {
        // Create e_signatures table if not exists
        $this->conn->query("CREATE TABLE IF NOT EXISTS e_signatures (
            id INT AUTO_INCREMENT PRIMARY KEY,
            full_name VARCHAR(100) NOT NULL,
            phone VARCHAR(20),
            email VARCHAR(100),
            gender VARCHAR(10),
            signature_image VARCHAR(255),
            status VARCHAR(20) DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        
        // Create income table if not exists
        $this->conn->query("CREATE TABLE IF NOT EXISTS income (
            id INT AUTO_INCREMENT PRIMARY KEY,
            income_date DATE NOT NULL,
            category VARCHAR(100) NOT NULL,
            amount DECIMAL(15,2) NOT NULL,
            description TEXT,
            reference_no VARCHAR(100),
            received_from VARCHAR(255),
            payment_method VARCHAR(50),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            status VARCHAR(20) DEFAULT 'active'
        )");
        
        // Create expense_categories table if not exists
        $this->conn->query("CREATE TABLE IF NOT EXISTS expense_categories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            category_name VARCHAR(100) NOT NULL UNIQUE,
            description TEXT,
            status VARCHAR(20) DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        
        // Insert default expense categories if empty
        $check = $this->conn->query("SELECT COUNT(*) as cnt FROM expense_categories");
        if ($check && $check->fetch_assoc()['cnt'] == 0) {
            $cats = ['Salaries & Wages', 'Utilities', 'Supplies', 'Maintenance', 
                     'Transportation', 'Food & Catering', 'Marketing', 'Software & IT', 
                     'Professional Services', 'Other'];
            foreach ($cats as $cat) {
                $cat_escaped = $this->conn->real_escape_string($cat);
                $this->conn->query("INSERT INTO expense_categories (category_name) VALUES ('$cat_escaped')");
            }
        }
        
        // Create marks table if not exists - CORRECTED VERSION
        $this->conn->query("CREATE TABLE IF NOT EXISTS marks (
            id INT AUTO_INCREMENT PRIMARY KEY,
            exam_id INT NOT NULL,
            class_id INT NOT NULL,
            subject_id INT NOT NULL,
            student_id INT NOT NULL,
            teacher_id INT DEFAULT NULL,
            class_score1 DECIMAL(5,2) DEFAULT 0,
            class_score2 DECIMAL(5,2) DEFAULT 0,
            class_score3 DECIMAL(5,2) DEFAULT 0,
            exam_score DECIMAL(5,2) DEFAULT 0,
            comment TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_student (student_id),
            INDEX idx_exam (exam_id),
            INDEX idx_subject (subject_id),
            UNIQUE KEY unique_mark (student_id, exam_id, subject_id),
            FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE SET NULL
        )");
        
        // Create assignments table if not exists - CORRECTED VERSION
        $this->conn->query("CREATE TABLE IF NOT EXISTS assignments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            assignment_type ENUM('Quiz','Homework','Classwork') DEFAULT 'Homework',
            subject_id INT DEFAULT NULL,
            class_id INT DEFAULT NULL,
            teacher_id INT DEFAULT NULL,
            description TEXT,
            total_marks INT DEFAULT 100,
            due_date DATE,
            due_time TIME,
            status ENUM('pending','approved','rejected') DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            assignment_file VARCHAR(500),
            instructions TEXT,
            assigned_students TEXT,
            created_by_student INT DEFAULT 0,
            INDEX idx_class (class_id),
            INDEX idx_subject (subject_id),
            INDEX idx_created_by (created_by_student),
            FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE SET NULL
        )");
        
        // Create assignment_submissions table
        $this->conn->query("CREATE TABLE IF NOT EXISTS assignment_submissions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            assignment_id INT NOT NULL,
            student_id INT NOT NULL,
            submission_text TEXT,
            submission_file VARCHAR(500),
            submission_link VARCHAR(500),
            status VARCHAR(20) DEFAULT 'submitted',
            submitted_marks INT DEFAULT 0,
            feedback TEXT,
            submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_assignment (assignment_id),
            INDEX idx_student (student_id)
        )");
        
        // Create seating_arrangement table
        $this->conn->query("CREATE TABLE IF NOT EXISTS seating_arrangement (
            id INT AUTO_INCREMENT PRIMARY KEY,
            class_id INT NOT NULL,
            student_id INT NOT NULL,
            seat_row INT NOT NULL,
            seat_column INT NOT NULL,
            seat_label VARCHAR(10),
            status VARCHAR(20) DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_seat (class_id, seat_row, seat_column),
            KEY idx_class (class_id)
        )");
        
        // Create report_cards table
        $this->conn->query("CREATE TABLE IF NOT EXISTS report_cards (
            id INT AUTO_INCREMENT PRIMARY KEY,
            student_id INT NOT NULL,
            semester ENUM('1st_semester', '2nd_semester') NOT NULL,
            academic_year VARCHAR(20) DEFAULT '2025-2026',
            subject_id INT NOT NULL,
            class_score1 DECIMAL(5,2) DEFAULT 0,
            class_score2 DECIMAL(5,2) DEFAULT 0,
            class_score3 DECIMAL(5,2) DEFAULT 0,
            exam_score DECIMAL(5,2) DEFAULT 0,
            total_score DECIMAL(5,2) DEFAULT 0,
            grade VARCHAR(5),
            teacher_comment TEXT,
            status VARCHAR(20) DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            KEY idx_student (student_id),
            KEY idx_semester (semester)
        )");
    }
    
    public function query($sql) {
        return $this->conn->query($sql);
    }
    
    public function escape($string) {
        return $this->conn->real_escape_string($string);
    }
    
    public function lastInsertId() {
        return $this->conn->insert_id;
    }
    
    public function close() {
        if ($this->conn) {
            $this->conn->close();
            self::$instance = null;
        }
    }
}

// Helper function to get DB instance
if (!function_exists('getDB')) {
    function getDB() {
        return Database::getInstance()->getConnection();
    }
}