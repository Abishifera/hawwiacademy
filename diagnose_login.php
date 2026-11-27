<?php
/**
 * ELMS Login Diagnostic Script
 * Run this to find out why login is not working.
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);
echo "<h2>ELMS Login Diagnostic</h2>";

// 1. Check MySQL
echo "<h3>1. MySQL Connection</h3>";
$conn_test = @new mysqli('localhost', 'root', '');
if ($conn_test->connect_error) {
    echo "<span style='color:red;'>FAIL: MySQL is not running or connection failed.</span><br>";
    echo "Error: " . $conn_test->connect_error . "<br>";
    echo "<b>Fix:</b> Start MySQL from XAMPP Control Panel.<br>";
} else {
    echo "<span style='color:green;'>OK: MySQL is running.</span><br>";
    $conn_test->close();
}

// 2. Check database exists
echo "<h3>2. Database 'elms'</h3>";
$conn_db = @new mysqli('localhost', 'root', '', 'elms');
if ($conn_db->connect_error) {
    echo "<span style='color:red;'>FAIL: Database 'elms' does not exist.</span><br>";
    echo "Error: " . $conn_db->connect_error . "<br>";
    echo "<b>Fix:</b> Visit http://localhost/ELMS/setup.php and click 'Create Database & Import Schema'<br>";
} else {
    echo "<span style='color:green;'>OK: Database 'elms' exists.</span><br>";

    // 3. Check core tables
    echo "<h3>3. Core Tables</h3>";
    $tables = ['admins', 'teachers', 'students', 'parents', 'account_lockouts', 'login_attempts'];
    foreach ($tables as $table) {
        $res = $conn_db->query("SELECT COUNT(*) FROM $table");
        if ($res) {
            $row = $res->fetch_row();
            echo " - $table: <span style='color:green;'>OK (" . $row[0] . " rows)</span><br>";
        } else {
            echo " - $table: <span style='color:red;'>MISSING</span><br>";
        }
    }

    // 4. Check admin user
    echo "<h3>4. Default Admin Account</h3>";
    $res = $conn_db->query("SELECT id, username, status FROM admins WHERE username = 'admin' LIMIT 1");
    if ($res && $res->num_rows > 0) {
        $row = $res->fetch_assoc();
        echo " - Admin user 'admin': <span style='color:green;'>FOUND (status: {$row['status']})</span><br>";
        echo " - Password: /ELMS/<br>";
    } else {
        echo " - Admin user 'admin': <span style='color:red;'>NOT FOUND</span><br>";
        echo "<b>Fix:</b> Visit http://localhost/ELMS/setup_credentials.php to create accounts.<br>";
    }

    $conn_db->close();
}

echo "<h3>5. Quick Test</h3>";
echo "After fixing the above, go to: <a href='login.php'>http://localhost/ELMS/login.php</a><br>";
echo "Username: admin<br>";
echo "Password: /ELMS/<br>";
echo "<br><b>Security:</b> Delete this file (diagnose_login.php) after use.";