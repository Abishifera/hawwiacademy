<?php
// OTP Configuration
define('OTP_LENGTH', 6);
define('OTP_EXPIRE_MINUTES', 10);

if (file_exists(__DIR__ . '/includes/sms_gateway.php')) {
    require_once __DIR__ . '/includes/sms_gateway.php';
}

function generateOTP() {
    return str_pad(rand(0, 999999), OTP_LENGTH, '0', STR_PAD_LEFT);
}

function saveOTP($conn, $user_type, $user_id, $email, $phone = null) {
    $otp = generateOTP();
    $expires = date('Y-m-d H:i:s', strtotime('+' . OTP_EXPIRE_MINUTES . ' minutes'));
    
    // Delete old OTPs for this user
    $conn->query("DELETE FROM otp_codes WHERE user_type = '$user_type' AND user_id = '$user_id' AND used = 0");
    
    // Insert new OTP
    $stmt = $conn->prepare("INSERT INTO otp_codes (user_type, user_id, email, phone, otp_code, expires_at) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssss", $user_type, $user_id, $email, $phone, $otp, $expires);
    $stmt->execute();
    
    return $otp;
}

function verifyOTP($conn, $user_type, $user_id, $otp) {
    $stmt = $conn->prepare("SELECT * FROM otp_codes WHERE user_type = ? AND user_id = ? AND otp_code = ? AND used = 0 AND expires_at > NOW()");
    $stmt->bind_param("sss", $user_type, $user_id, $otp);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        // Mark OTP as used
        $conn->query("UPDATE otp_codes SET used = 1 WHERE user_type = '$user_type' AND user_id = '$user_id'");
        return true;
    }
    return false;
}

function sendOTPEmail($to, $subject, $message) {
    global $conn;
    $from_email = 'no-reply@hawwiacademy.edu';
    $from_name = 'Hawwi Academy';
    if (isset($conn) && $conn) {
        $r = $conn->query("SELECT setting_key, setting_value FROM school_settings WHERE setting_key IN ('sms_from_email', 'school_email', 'school_name')");
        if ($r) {
            while ($row = $r->fetch_assoc()) {
                if ($row['setting_key'] === 'sms_from_email' && $row['setting_value'] !== '') $from_email = $row['setting_value'];
                elseif ($row['setting_key'] === 'school_email' && $row['setting_value'] !== '') $from_email = $row['setting_value'];
                elseif ($row['setting_key'] === 'school_name' && $row['setting_value'] !== '') $from_name = $row['setting_value'];
            }
        }
    }
    $headers = "From: " . $from_name . " <" . $from_email . ">\r\nReply-To: " . $from_email . "\r\nContent-Type: text/plain; charset=UTF-8\r\n";
    return @mail($to, $subject, $message, $headers);
}

function sendOTPSMS($phone, $message) {
    global $conn;
    if (function_exists('send_sms')) {
        $res = send_sms($conn, $phone, $message);
        return isset($res['success']) && $res['success'];
    }
    return true;
}

function sendTelegram($chat_id, $message) {
    // Telegram Bot API integration is not configured; stays simulated.
    return true;
}
?>