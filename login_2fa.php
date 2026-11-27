<?php
session_start();
require_once 'db.php';
require_once 'core/Auth.php';

$auth = new Auth($conn);
$error = '';
$success = '';

// Check if there's a pending 2FA login
if (empty($_SESSION['pending_2fa_user_type'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify_2fa'])) {
    $code = trim(isset($_POST['2fa_code']) ? $_POST['2fa_code'] : '');
    
    if (empty($code)) {
        $error = 'Please enter your 2FA code.';
    } else {
        $result = $auth->verify2FA($code);
        
        if ($result['success']) {
            header("Location: " . $result['redirect']);
            exit();
        } else {
            $error = $result['message'];
        }
    }
}

$user_type = isset($_SESSION['pending_2fa_user_type']) ? $_SESSION['pending_2fa_user_type'] : 'user';
$user_config = UserTable::get($user_type);
$label = $user_config ? $user_config['label'] : ucfirst($user_type);

// Auth layout configuration
$auth_base = '';
$auth_title = 'Two-Factor Authentication - Hawwi Academy';
$auth_brand = 'Hawwi Academy';
$auth_portal = 'Secure Login';
$auth_heading = 'Two-Factor Verification';
$auth_sub = 'Enter the 6-digit code from your authenticator app to finish signing in.';
$auth_brand_h2 = 'Extra protection<br><span>for your account.</span>';
$auth_features = array(
    array('fa-shield-alt', 'Two-factor authentication'),
    array('fa-mobile-alt', 'Time-based security codes'),
    array('fa-lock', 'Your account stays safe'),
    array('fa-check-circle', 'Quick and easy verification'),
);
include 'includes/auth_login_header.php';
?>
                <?php if ($error): ?>
                    <div class="login-alert login-alert-danger"><i class="fas fa-times-circle"></i> <?php echo $error; ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="login-alert login-alert-success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
                <?php endif; ?>

                <div class="step-indicator">
                    <div class="step-dot done"></div>
                    <div class="step-dot active"></div>
                </div>
                <form method="POST" action="">
                    <div class="form-group">
                        <label><i class="fas fa-key"></i> 6-Digit Code</label>
                        <input type="text" name="2fa_code" class="form-control two-fa-input" placeholder="000000"
                               maxlength="6" inputmode="numeric" pattern="[0-9]{6}" required autofocus
                               oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0,6);">
                    </div>
                    <button type="submit" name="verify_2fa" class="btn btn-login">
                        <i class="fas fa-check-circle"></i> Verify &amp; Login
                    </button>
                </form>

                <div class="help-text">
                    Open your authenticator app (Google Authenticator, Authy, etc.)<br>
                    and enter the 6-digit verification code.
                </div>

                <a href="login.php" class="forgot-link" style="margin-top:16px;justify-content:center;"><i class="fas fa-arrow-left"></i> Back to Login</a>

<?php include 'includes/auth_login_footer.php'; ?>
