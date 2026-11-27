<?php
session_start();
require_once 'db.php';
require_once 'core/Auth.php';
require_once 'core/PasswordReset.php';

$pr = new PasswordReset($conn);
$step = isset($_GET['step']) ? (int)$_GET['step'] : 1;
$token = isset($_GET['token']) ? $_GET['token'] : null;
$message = '';
$error = '';

// If token is provided in URL, validate it and show reset form
if ($token) {
    $tokenData = $pr->validateToken($token);
    if ($tokenData['valid']) {
        $step = 3;
        $_SESSION['reset_token'] = $token;
        $_SESSION['reset_user_type'] = $tokenData['user_type'];
        $_SESSION['reset_user_id'] = $tokenData['user_id'];
    } else {
        $error = "Invalid or expired reset link. Please request a new one.";
        $step = 1;
    }
}

// Step 1: Find account by email
if ($step == 1 && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['find_account'])) {
    $email = trim(isset($_POST['email']) ? $_POST['email'] : '');

    if (empty($email)) {
        $error = "Please enter your email address.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        $user = $pr->findUserByEmail($email);

        if ($user) {
            $tokenValue = $pr->createToken($user['user_type'], $user['user_id'], $user['email']);
            $sent = $pr->sendResetEmail($user['email'], $tokenValue, $user['full_name']);

            $_SESSION['reset_email_masked'] = substr($email, 0, 3) . '***' . substr($email, -4);
            if ($sent) {
                $message = "A password reset link has been sent to your email. Check your inbox.";
            } else {
                $message = "Your reset link is ready. Use the secure link below to set a new password.";
            }
            $step = 2;
        } else {
            $error = "No account found with that email address.";
        }
    }
}

// Step 3: Reset password
if ($step == 3 && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    $new_password = isset($_POST['new_password']) ? $_POST['new_password'] : '';
    $confirm = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
    $reset_token = isset($_SESSION['reset_token']) ? $_SESSION['reset_token'] : $token;

    if (empty($new_password)) {
        $error = "Password cannot be blank.";
    } elseif (strlen($new_password) < 6) {
        $error = "Password must be at least 6 characters.";
    } elseif ($new_password !== $confirm) {
        $error = "Passwords do not match.";
    } else {
        $user_type = $_SESSION['reset_user_type'];
        $user_id = $_SESSION['reset_user_id'];

        $reset_ok = $pr->resetPassword($user_type, $user_id, $new_password);

        if ($reset_ok) {
            $pr->useToken($reset_token);
            unset($_SESSION['reset_token'], $_SESSION['reset_user_type'], $_SESSION['reset_user_id']);
            $message = "Password reset successful! You can now login with your new password.";
            $step = 4;
        } else {
            $error = "We could not reset your password. Please request a new reset link.";
            $step = 3;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Hawwi Academy SMS</title>
    <link rel="icon" type="image/png" href="Logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root {
            --primary: #1e3a8a;
            --primary-dark: #1e40af;
            --primary-light: #e0e7ff;
            --accent: #f59e0b;
            --bg: #f8fafc;
            --card: #ffffff;
            --text: #0f172a;
            --text-muted: #64748b;
            --border: #cbd5e1;
            --radius: 8px;
            --shadow: 0 8px 32px rgba(0, 0, 0, 0.06);
            --transition: all 0.3s ease;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.6;
            min-height: 100vh;
            overflow-x: hidden;
            padding-bottom: auto;
        }
        a { color: var(--primary); text-decoration: none; transition: var(--transition); }
        a:hover { color: var(--primary-dark); }
        .auth-wrapper {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
            position: relative;
        }
        .auth-wrapper::before {
            content: '';
            position: absolute;
            top: -10%;
            left: -10%;
            width: 700px;
            height: 700px;
            background: radial-gradient(circle, rgba(30, 58, 138, 0.06) 0%, transparent 60%);
            z-index: -1;
            border-radius: 50%;
        }
        .auth-wrapper::after {
            content: '';
            position: absolute;
            bottom: -10%;
            right: -10%;
            width: 600px;
            height: 600px;
            background: radial-gradient(circle, rgba(245, 158, 11, 0.05) 0%, transparent 60%);
            z-index: -1;
            border-radius: 50%;
        }
        .login-card {
            background: var(--card);
            border-radius: var(--radius);
            padding: 40px 32px;
            max-width: 400px;
            width: 100%;
            box-shadow: var(--shadow);
            border: 1px solid var(--border);
            position: relative;
            overflow: hidden;
        }
        .login-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--primary), var(--accent));
        }
        .login-header {
            text-align: center;
            margin-bottom: 32px;
        }
        .login-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            justify-content: center;
            margin-bottom: 14px;
        }
        .login-logo {
            width: 56px;
            height: 56px;
            border-radius: 12px;
            object-fit: cover;
            border: 2px solid var(--primary-light);
            box-shadow: 0 6px 16px rgba(30, 58, 138, 0.2);
            background: var(--primary);
            padding: 3px;
        }
        .login-brand h1 {
            font-size: 20px;
            font-weight: 800;
            color: var(--text);
            letter-spacing: -0.3px;
            line-height: 1.2;
        }
        .login-brand span {
            display: block;
            font-size: 10px;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-top: 2px;
            font-weight: 600;
        }
        .login-title {
            font-size: 20px;
            font-weight: 700;
            color: var(--text);
            margin-bottom: 6px;
            letter-spacing: -0.3px;
        }
        .login-subtitle {
            font-size: 13px;
            color: var(--text-muted);
            margin-bottom: 26px;
        }
        .form-group {
            margin-bottom: 20px;
            position: relative;
        }
        .form-group label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: var(--text-muted);
            margin-bottom: 6px;
            letter-spacing: 0.2px;
        }
        .form-input {
            width: 100%;
            padding: 11px 14px;
            border: 1.5px solid var(--border);
            border-radius: 8px;
            font-size: 14px;
            color: var(--text);
            background: #fafbfc;
            outline: none;
            transition: var(--transition);
            font-family: inherit;
        }
        .form-input::placeholder {
            color: #94a3b8;
        }
        .form-input:focus {
            border-color: var(--primary);
            background: #fff;
            box-shadow: 0 0 0 3px rgba(30, 58, 138, 0.08);
        }
        .form-input.error {
            border-color: #ef4444;
        }
        .input-with-icon {
            position: relative;
        }
        .input-icon {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: 15px;
        }
        .form-input:focus ~ .input-icon {
            color: var(--primary);
        }
        .form-options {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            font-size: 13px;
        }
        .remember-me {
            display: flex;
            align-items: center;
            gap: 7px;
            cursor: pointer;
            color: var(--text-muted);
        }
        .remember-me input {
            width: 17px;
            height: 17px;
            accent-color: var(--primary);
            cursor: pointer;
        }
        .remember-me span {
            font-size: 13px;
            color: var(--text);
            cursor: pointer;
        }
        .forgot-link {
            font-size: 13px;
            color: var(--primary);
            font-weight: 600;
            text-decoration: none;
        }
        .forgot-link:hover { text-decoration: underline; }
        .login-btn {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            letter-spacing: 0.2px;
        }
        .login-btn:hover {
            background: linear-gradient(135deg, var(--primary-dark), #1e3a5c);
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgba(30, 58, 138, 0.3);
        }
        .login-btn:active {
            transform: translateY(0);
        }
        .login-btn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }
        .signup-row {
            text-align: center;
            margin-top: 26px;
            font-size: 13px;
            color: var(--text-muted);
        }
        .signup-row i { color: var(--accent); font-size: 11px; }
        .signup-row a {
            color: var(--primary);
            font-weight: 700;
            text-decoration: none;
        }
        .signup-row a:hover { text-decoration: underline; }
        .alert {
            padding: 11px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 13px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 9px;
            border: 1px solid;
        }
        .alert-error {
            background: #fef2f2;
            color: #b91c1c;
            border-color: #fecaca;
        }
        .alert-success {
            background: #f0fdf4;
            color: #166534;
            border-color: #bbf7d0;
        }
        .alert i { font-size: 15px; }
        .success-box {
            text-align: center;
        }
        .success-icon {
            width: 56px;
            height: 56px;
            background: #f0fdf4;
            color: #166534;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 16px;
            font-size: 24px;
        }
        .success-box h2 {
            font-size: 20px;
            font-weight: 700;
            color: var(--text);
            margin-bottom: 8px;
        }
        .success-box p {
            color: var(--text-muted);
            font-size: 13px;
            margin-bottom: 20px;
        }
        @media (max-width: 480px) {
            .auth-wrapper { padding: 20px 16px; }
            .login-card { padding: 32px 24px; }
            .login-title { font-size: 18px; }
        }
    </style>
</head>
<body>
    <div class="auth-wrapper">
        <div class="login-card">
            <div class="login-header">
                <div class="login-brand">
                    <img class="login-logo" src="Logo.png" alt="Hawwi Academy logo" onerror="this.style.display='none';">
                    <div>
                        <h1>Hawwi Academy</h1>
                        <span>Education Management System</span>
                    </div>
                </div>
                <h2 class="login-title">Forgot Password?</h2>
                <p class="login-subtitle">Enter your email and we will send you a secure reset link.</p>
            </div>

            <?php if ($error): ?>
            <div class="alert alert-error"><i class="fas fa-times-circle"></i> <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <?php if ($message): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <?php if ($step === 1): ?>
            <form method="POST" action="" id="resetForm" autocomplete="off">
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" name="email" id="email" class="form-input" placeholder="Enter your registered email" required autofocus
                           value="<?php echo htmlspecialchars(isset($_POST['email']) ? $_POST['email'] : ''); ?>">
                </div>
                <button type="submit" name="find_account" id="resetBtn" class="login-btn">
                    <i class="fas fa-paper-plane"></i> <span>Send Reset Link</span>
                </button>
            </form>

            <?php elseif ($step === 2): ?>
            <div class="success-box">
                <div class="success-icon"><i class="fas fa-envelope-open-text"></i></div>
                <h2>Check Your Email</h2>
                <p>We've sent a password reset link to your email. Click the link in the email to reset your password.</p>
                <p style="margin-top:10px;color:#94a3b8;">The link expires in 1 hour.</p>
                <?php if (!empty($_SESSION['reset_link_fallback'])): ?>
                <div style="margin-top:16px;text-align:left;">
                    <strong>Local test link</strong><br>
                    Email delivery is not configured on this server, so use this link:
                    <div style="margin-top:8px;word-break:break-all;">
                        <a href="<?php echo htmlspecialchars($_SESSION['reset_link_fallback']); ?>" class="forgot-link">Reset my password</a>
                    </div>
                </div>
                <?php unset($_SESSION['reset_link_fallback']); endif; ?>
            </div>

            <?php elseif ($step === 3): ?>
            <form method="POST" action="" id="resetPasswordForm" autocomplete="off">
                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <input type="password" name="new_password" id="new_password" class="form-input" placeholder="Password cannot be blank." required minlength="6">
                </div>
                <div class="form-group">
                    <label for="confirm_password">Confirm Password</label>
                    <input type="password" name="confirm_password" id="confirm_password" class="form-input" placeholder="Password cannot be blank." required minlength="6">
                </div>
                <button type="submit" name="reset_password" id="resetBtn" class="login-btn">
                    <i class="fas fa-check-circle"></i> <span>Reset Password</span>
                </button>
            </form>

            <?php elseif ($step === 4): ?>
            <div class="success-box">
                <div class="success-icon"><i class="fas fa-check-circle"></i></div>
                <h2>Password Reset!</h2>
                <p>Your password has been successfully reset. You can now login with your new password.</p>
                <a href="login.php" class="login-btn" style="display:inline-block;width:auto;padding:12px 30px;margin-top:15px;text-decoration:none;">
                    <i class="fas fa-sign-in-alt"></i> <span>Go to Login</span>
                </a>
            </div>
            <?php endif; ?>

            <div class="signup-row" style="margin-top:26px;text-align:center;">
                <a href="login.php" class="forgot-link"><i class="fas fa-arrow-left"></i> Back to Login</a>
            </div>
        </div>
    </div>

<script>
    (function() {
        var form = document.getElementById('resetForm') || document.getElementById('resetPasswordForm');
        var btn = document.getElementById('resetBtn');
        if (form && btn) {
            form.addEventListener('submit', function () {
                if (btn.classList.contains('btn-submitting')) return;
                btn.classList.add('btn-submitting');
                btn.disabled = true;
                btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> <span>Please wait...</span>';
            });
        }
    })();
</script>
</body>
</html>