<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ob_start();
session_start();
require_once 'db.php';
require_once 'core/Auth.php';

// Prevent caching of login page
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');

$auth = new Auth($conn);
$login_types = UserTable::getLoginTypes();

// Check if already logged in
if (Auth::isLoggedIn()) {
    $user_type = Auth::getUserType();
    $config = UserTable::get($user_type);
    if ($config) {
        header("Location: " . $config['redirect']);
        exit();
    }
}

$error = '';
$success = '';
$selected_type = 'auto';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $is_login_submit = isset($_POST['login']) || isset($_POST['unified_login']) ||
        (!empty($_POST['identifier']) && !empty($_POST['password']));
    if ($is_login_submit) {
        $identifier = trim(isset($_POST['identifier']) ? $_POST['identifier'] : '');
        $password   = isset($_POST['password']) ? $_POST['password'] : '';
        $selected_type = isset($_POST['user_type']) ? trim($_POST['user_type']) : 'auto';
        $remember = isset($_POST['remember']);

        // Honeypot anti-spam check
        $honeypot = isset($_POST['website']) ? trim($_POST['website']) : '';
        if (!empty($honeypot)) {
            $error = 'Invalid login attempt. Please try again.';
        } elseif (empty($identifier) || empty($password)) {
            $error = 'Please enter your username/ID and password.';
        } else {
            if ($selected_type === '' || $selected_type === 'auto') {
                $result = $auth->loginUnified($identifier, $password, null, $remember);
                $attempt_type = 'unified';
            } else {
                $result = $auth->login($identifier, $password, $selected_type, null, $remember);
                $attempt_type = $selected_type;
            }

            if ($result['success']) {
                $days = 30 * 24 * 3600;
                $actual_user_type = Auth::getUserType() ?: $selected_type;
                if ($remember) {
                    setcookie('elms_remember_username', $identifier, time() + $days, '/');
                    setcookie('elms_remember_user_type', $actual_user_type, time() + $days, '/');
                } else {
                    setcookie('elms_remember_username', '', time() - 3600, '/');
                    setcookie('elms_remember_user_type', '', time() - 3600, '/');
                }
                
                // Security: prevent session fixation - regenerate session ID on login
                session_regenerate_id(true);
                
                // Ensure no output leaks before redirect
                while (ob_get_level() > 0) {
                    ob_end_clean();
                }
                ob_start();
                
                elms_log_activity('User logged in', 'logged_in', 'Login via ' . ($attempt_type ?: $selected_type), 'User login', 'auth');
                
                $redirectUrl = $result['redirect'];
                $redirectVal = ($redirectUrl !== null) ? $redirectUrl : 'NONE';
                $logMsg = "LOGIN_DEBUG: success=true redirect=" . $redirectVal . " headers_sent=" . (headers_sent() ? 'true' : 'false') . "\n";
                file_put_contents(sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'elms_login_debug.txt', $logMsg, FILE_APPEND);
                
                if (!headers_sent()) {
                    header("Location: " . $redirectUrl);
                } else {
                    $logMsg = "LOGIN_DEBUG: HEADERS_ALREADY_SENT, cannot redirect to " . $redirectUrl . "\n";
                    file_put_contents(sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'elms_login_debug.txt', $logMsg, FILE_APPEND);
                    echo "<script>window.location.href='" . addslashes($redirectUrl) . "';</script>";
                }
                exit();
            } else {
                $error = $result['message'];
                // Debug: log error case
                $codeVal = ($result['code'] !== null) ? $result['code'] : 'NONE';
                $msgVal = ($result['message'] !== null) ? $result['message'] : 'NONE';
                $logMsg = "LOGIN_DEBUG: success=false code=" . $codeVal . " message=" . $msgVal . " identifier=" . $identifier . "\n";
                file_put_contents(sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'elms_login_debug.txt', $logMsg, FILE_APPEND);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In - Hawwi Academy SMS</title>
    <link rel="icon" type="image/png" href="Logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
   <style>
    /* ============================================
       DESIGN TOKENS
    ============================================ */
    :root {
        --primary: #1e3a8a;
        --primary-dark: #1e40af;
        --primary-light: #e0e7ff;
        --primary-glow: rgba(30, 58, 138, 0.25);
        --accent: #f59e0b;
        --accent-light: #fbbf24;
        --bg-body: #f8fafc;
        --bg-blue: #0b1e4d;              /* NEW: blue body background */
        --bg-blue-soft: #1e3a8a;
        --card: #ffffff;
        --text: #0f172a;
        --text-muted: #64748b;
        --border: #cbd5e1;
        --radius: 14px;                   /* slightly rounder = modern */
        --radius-lg: 20px;
        --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        --shadow-sm: 0 2px 8px rgba(15, 23, 42, 0.06);
        --shadow-md: 0 8px 24px rgba(15, 23, 42, 0.1);
        --shadow-lg: 0 20px 48px rgba(15, 23, 42, 0.18);
        --shadow-glow: 0 0 0 4px var(--primary-glow);
    }

    * { margin: 0; padding: 0; box-sizing: border-box; }
    html { scroll-behavior: smooth; }

    /* ============================================
       BODY — modern blue gradient + ambient glow
    ============================================ */
    body {
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        background: radial-gradient(circle at 20% 10%, #1e3a8a 0%, #0b1e4d 45%, #05122e 100%);
        background-attachment: fixed;
        color: var(--text);
        line-height: 1.6;
        min-height: 100vh;
        overflow-x: hidden;
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
        text-rendering: optimizeLegibility;
        letter-spacing: -0.011em;
    }

    body::selection,
    body ::selection {
        background: rgba(245, 158, 11, 0.35);
        color: #fff;
    }

    /* Custom minimal scrollbar */
    ::-webkit-scrollbar { width: 10px; }
    ::-webkit-scrollbar-track { background: transparent; }
    ::-webkit-scrollbar-thumb {
        background: rgba(255, 255, 255, 0.2);
        border-radius: 10px;
        border: 2px solid transparent;
        background-clip: padding-box;
    }
    ::-webkit-scrollbar-thumb:hover { background: rgba(255, 255, 255, 0.35); background-clip: padding-box; }

    a { color: var(--primary); text-decoration: none; transition: var(--transition); }
    a:hover { color: var(--primary-dark); }

    /* ============================================
       AUTH WRAPPER — school image background layer
    ============================================ */
    .auth-wrapper {
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 40px 20px;
        position: relative;
        overflow: hidden;
        isolation: isolate;
    }

    /* School image layer (add your own image path) */
    .auth-wrapper::before {
        content: '';
        position: absolute;
        inset: 0;
        background-image:
            linear-gradient(rgba(11, 30, 77, 0.75), rgba(5, 18, 46, 0.9)),
            url('https://images.unsplash.com/photo-1562774053-701939374585?auto=format&fit=crop&w=1920&q=80');
        background-size: cover;
        background-position: center;
        background-repeat: no-repeat;
        z-index: -2;
        transform: scale(1.08);
        animation: slowZoom 25s ease-in-out infinite alternate;
    }

    /* Ambient light blobs */
    .auth-wrapper::after {
        content: '';
        position: absolute;
        inset: 0;
        background:
            radial-gradient(circle at 15% 20%, rgba(245, 158, 11, 0.18) 0%, transparent 45%),
            radial-gradient(circle at 85% 80%, rgba(96, 165, 250, 0.22) 0%, transparent 45%);
        z-index: -1;
        animation: pulseGlow 8s ease-in-out infinite alternate;
    }

    @keyframes slowZoom {
        0%   { transform: scale(1.08) translate(0, 0); }
        100% { transform: scale(1.15) translate(-2%, -1%); }
    }
    @keyframes pulseGlow {
        0%   { opacity: 0.7; }
        100% { opacity: 1; }
    }

    /* ============================================
       LOGIN CARD
    ============================================ */
    .login-card {
        background: rgba(255, 255, 255, 0.97);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        border-radius: var(--radius-lg);
        padding: 44px 38px;
        max-width: 600px;
        width: 100%;
        box-shadow: var(--shadow-lg);
        border: 1px solid rgba(255, 255, 255, 0.6);
        position: relative;
        overflow: hidden;
        animation: cardRise 0.7s cubic-bezier(0.22, 1, 0.36, 1) both;
        transition: var(--transition);
    }

    @keyframes cardRise {
        from { opacity: 0; transform: translateY(40px) scale(0.96); }
        to   { opacity: 1; transform: translateY(0) scale(1); }
    }

    .login-card:hover {
        box-shadow: 0 25px 60px rgba(15, 23, 42, 0.25);
        transform: translateY(-2px);
    }

    /* Animated gradient top bar */
    .login-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, var(--primary), var(--accent), var(--primary));
        background-size: 200% 100%;
        animation: gradientSlide 4s linear infinite;
    }

    @keyframes gradientSlide {
        0%   { background-position: 0% 0; }
        100% { background-position: 200% 0; }
    }

    /* ============================================
       HEADER & LOGO
    ============================================ */
    .login-header {
        text-align: center;
        margin-bottom: 32px;
        animation: fadeUp 0.6s 0.15s both;
    }

    .login-brand {
        display: flex;
        align-items: center;
        gap: 14px;
        justify-content: center;
        margin-bottom: 16px;
    }

    .login-logo-wrap {
        position: relative;
        width: 64px;
        height: 64px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    /* Pulsing ring around logo */
    .login-logo-wrap::before {
        content: '';
        position: absolute;
        inset: -6px;
        border-radius: 20px;
        background: conic-gradient(from 0deg, var(--primary), var(--accent), var(--primary));
        animation: spinRing 4s linear infinite;
        opacity: 0.55;
        filter: blur(6px);
    }

    @keyframes spinRing { to { transform: rotate(360deg); } }

    .login-logo {
        position: relative;
        width: 64px;
        height: 64px;
        border-radius: 16px;
        object-fit: cover;
        border: 3px solid #fff;
        box-shadow: 0 8px 24px rgba(30, 58, 138, 0.35);
        background: var(--primary);
        padding: 3px;
        z-index: 1;
    }

    .logo-fallback {
        position: relative;
        width: 100%;
        height: 100%;
        border-radius: 16px;
        background: linear-gradient(135deg, var(--primary), var(--primary-dark));
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
        font-weight: 800;
        border: 3px solid #fff;
        box-shadow: 0 8px 24px rgba(30, 58, 138, 0.35);
        letter-spacing: -1px;
        z-index: 1;
    }

    .login-brand-text { text-align: left; }

    .login-brand h1 {
        font-size: 22px;
        font-weight: 800;
        color: var(--text);
        letter-spacing: -0.5px;
        line-height: 1.2;
    }

    .login-brand span {
        display: block;
        font-size: 10px;
        color: var(--text-muted);
        text-transform: uppercase;
        letter-spacing: 1.5px;
        margin-top: 3px;
        font-weight: 700;
    }

    .login-title {
        font-size: 24px;
        font-weight: 800;
        color: var(--text);
        margin-bottom: 6px;
        letter-spacing: -0.6px;
        background: linear-gradient(135deg, var(--primary), var(--accent));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    .login-subtitle {
        font-size: 13.5px;
        color: var(--text-muted);
        margin-bottom: 26px;
        font-weight: 500;
    }

    @keyframes fadeUp {
        from { opacity: 0; transform: translateY(14px); }
        to   { opacity: 1; transform: translateY(0); }
    }

    /* ============================================
       FORM
    ============================================ */
    .form-group {
        margin-bottom: 20px;
        position: relative;
        animation: fadeUp 0.5s both;
    }
    .form-group:nth-of-type(1) { animation-delay: 0.25s; }
    .form-group:nth-of-type(2) { animation-delay: 0.32s; }

    .form-group label {
        display: block;
        font-size: 11.5px;
        font-weight: 800;
        color: var(--primary);
        margin-bottom: 8px;
        letter-spacing: 0.8px;
        text-transform: uppercase;
        padding-left: 2px;
    }

    .form-input {
        width: 100%;
        padding: 13px 16px;
        border: 1.5px solid var(--border);
        border-radius: 12px;
        font-size: 14.5px;
        color: var(--text);
        background: #f8fafc;
        outline: none;
        transition: var(--transition);
        font-family: inherit;
        font-weight: 500;
    }

    .form-input::placeholder {
        color: #94a3b8;
        font-weight: 500;
    }

    .form-input:hover {
        border-color: #94a3b8;
        background: #fff;
    }

    .form-input:focus {
        border-color: var(--primary);
        background: #fff;
        box-shadow: var(--shadow-glow);
        transform: translateY(-1px);
    }

    .form-select {
        width: 100%;
        padding: 12px 38px 12px 16px;
        border: 1.5px solid var(--border);
        border-radius: 12px;
        font-size: 14.5px;
        color: var(--text);
        background: #f8fafc;
        outline: none;
        transition: var(--transition);
        font-family: inherit;
        font-weight: 500;
        cursor: pointer;
        appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' fill='%2364748b' viewBox='0 0 16 16'%3E%3Cpath d='M8 11l-3-3 3-3'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 14px center;
    }
    .form-select:focus {
        border-color: var(--primary);
        background-color: #fff;
        box-shadow: var(--shadow-glow);
    }

    .input-with-icon { position: relative; }

    .input-icon {
        position: absolute;
        left: 14px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--text-muted);
        font-size: 15px;
        transition: var(--transition);
        pointer-events: none;
    }

    .input-with-icon .form-input { padding-left: 42px; }

    .input-with-icon:focus-within .input-icon {
        color: var(--primary);
        transform: translateY(-50%) scale(1.1);
    }

    .password-toggle {
        position: absolute;
        right: 14px;
        top: 50%;
        transform: translateY(-50%);
        color: var(--text-muted);
        cursor: pointer;
        font-size: 15px;
        transition: var(--transition);
        padding: 4px;
        border-radius: 6px;
    }
    .password-toggle:hover {
        color: var(--primary);
        background: var(--primary-light);
    }

    /* ============================================
       OPTIONS ROW
    ============================================ */
    .form-options {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 24px;
        font-size: 13px;
        animation: fadeUp 0.5s 0.4s both;
    }

    .remember-me {
        display: flex;
        align-items: center;
        gap: 8px;
        cursor: pointer;
        color: var(--text-muted);
    }

    .remember-me input {
        width: 17px;
        height: 17px;
        accent-color: var(--primary);
        cursor: pointer;
        transition: var(--transition);
    }
    .remember-me input:hover { transform: scale(1.1); }

    .remember-me span {
        font-size: 13px;
        color: var(--text);
        cursor: pointer;
        font-weight: 500;
    }

    .forgot-link {
        font-size: 13px;
        color: var(--primary);
        font-weight: 700;
        text-decoration: none;
        transition: var(--transition);
        position: relative;
    }
    .forgot-link::after {
        content: '';
        position: absolute;
        left: 0;
        bottom: -2px;
        width: 0;
        height: 2px;
        background: var(--accent);
        transition: width 0.3s ease;
    }
    .forgot-link:hover::after { width: 100%; }

    /* ============================================
       LOGIN BUTTON — shine + ripple feel
    ============================================ */
    .login-btn {
        width: 100%;
        padding: 14px;
        background: linear-gradient(135deg, var(--primary), var(--primary-dark));
        color: #fff;
        border: none;
        border-radius: 12px;
        font-size: 15.5px;
        font-weight: 700;
        cursor: pointer;
        transition: var(--transition);
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        letter-spacing: 0.3px;
        position: relative;
        overflow: hidden;
        box-shadow: 0 6px 18px rgba(30, 58, 138, 0.3);
        animation: fadeUp 0.5s 0.45s both;
    }

    /* Shine sweep on hover */
    .login-btn::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255,255,255,0.25), transparent);
        transition: left 0.6s ease;
    }
    .login-btn:hover::before { left: 100%; }

    .login-btn:hover:not(:disabled):not(.btn-submitting) {
        background: linear-gradient(135deg, var(--primary-dark), #1e3a5c);
        transform: translateY(-2px);
        box-shadow: 0 12px 28px rgba(30, 58, 138, 0.45);
    }

    .login-btn:active:not(:disabled):not(.btn-submitting) {
        transform: translateY(0) scale(0.99);
        box-shadow: 0 4px 12px rgba(30, 58, 138, 0.3);
    }

    .login-btn.btn-submitting,
    .login-btn:disabled {
        cursor: not-allowed;
        box-shadow: none;
        transform: none;
        pointer-events: none;
    }

    .login-btn.btn-submitting {
        opacity: 1;
        color: #fff;
        background: linear-gradient(135deg, var(--primary-dark), #1e3a5c);
    }
    .login-btn.btn-submitting i { animation: btnSpin 1s linear infinite; }
    @keyframes btnSpin { to { transform: rotate(360deg); } }

    .login-btn:disabled:not(.btn-submitting) { opacity: 0.6; }

    /* ============================================
       SIGNUP ROW
    ============================================ */
    .signup-row {
        text-align: center;
        margin-top: 26px;
        font-size: 13.5px;
        color: var(--text-muted);
        animation: fadeUp 0.5s 0.5s both;
    }
    .signup-row i {
        color: var(--accent);
        font-size: 11px;
        animation: twinkle 2s ease-in-out infinite;
    }
    @keyframes twinkle {
        0%, 100% { opacity: 0.6; transform: scale(1); }
        50%      { opacity: 1;   transform: scale(1.2); }
    }
    .signup-row a {
        color: var(--primary);
        font-weight: 800;
        text-decoration: none;
    }
    .signup-row a:hover { text-decoration: underline; }

    /* ============================================
       ALERTS
    ============================================ */
    .alert {
        padding: 12px 16px;
        border-radius: 12px;
        margin-bottom: 20px;
        font-size: 13px;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 10px;
        border: 1px solid;
        animation: alertIn 0.4s cubic-bezier(0.22, 1, 0.36, 1) both;
    }
    @keyframes alertIn {
        from { opacity: 0; transform: translateY(-8px); }
        to   { opacity: 1; transform: translateY(0); }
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
    .alert i { font-size: 16px; }

    /* ============================================
       RESPONSIVE
    ============================================ */
    @media (max-width: 480px) {
        .auth-wrapper { padding: 20px 16px; }
        .login-card { padding: 32px 22px; border-radius: var(--radius); }
        .login-title { font-size: 20px; }
        .login-brand h1 { font-size: 18px; }
        .login-logo-wrap, .login-logo { width: 54px; height: 54px; }
    }

    /* ============================================
       ACCESSIBILITY
    ============================================ */
    @media (prefers-reduced-motion: reduce) {
        *, *::before, *::after {
            animation-duration: 0.01ms !important;
            animation-iteration-count: 1 !important;
            transition-duration: 0.01ms !important;
        }
    }
</style>
</head>
<body>
    <div class="auth-wrapper">
        <div class="login-card">
            <div class="login-header">
                <div class="login-brand">
                    <div class="login-logo-wrap">
                        <img class="login-logo" src="Logo.png" alt="Hawwi Academy logo" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                        <span class="logo-fallback" style="display:none;">HA</span>
                    </div>
                    <div>
                        <h1>Hawwi Academy</h1>
                        <span>Education Management System</span>
                    </div>
                </div>
                <h2 class="login-title">Welcome back!</h2>
                <p class="login-subtitle">Sign in with your username or ID to continue.</p>
            </div>

            <?php if ($error): ?>
            <div class="alert alert-error"><i class="fas fa-times-circle"></i> <?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <form method="POST" action="login.php" id="loginForm" autocomplete="on">
                <div class="form-group">
                    <label for="user_type">Login As</label>
                    <select name="user_type" id="user_type" class="form-select" required>
                        <?php foreach ($login_types as $key => $label): ?>
                            <option value="<?php echo htmlspecialchars($key); ?>" <?php echo ($selected_type === $key || ($selected_type === 'auto' && $key === 'admin')) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($label); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group input-with-icon">
                    <label for="username">Username</label>
                    <input type="text" name="identifier" id="username" class="form-input input-with-icon" placeholder="Username cannot be blank." required autocomplete="username" autofocus
                           value="<?php echo htmlspecialchars(isset($_POST['identifier']) ? $_POST['identifier'] : ''); ?>">
                    <span class="input-icon"><i class="fas fa-user"></i></span>
                </div>
                <div class="form-group input-with-icon">
                    <label for="loginPassword">Password</label>
                    <input type="password" name="password" id="loginPassword" class="form-input input-with-icon" placeholder="Password cannot be blank." required autocomplete="current-password">
                    <span class="input-icon toggle-password" id="togglePassword" role="button" title="Show / hide password"><i class="fas fa-eye-slash"></i></span>
                    </div>

                <div class="form-options">
                    <label class="remember-me">
                        <input type="checkbox" name="remember" id="rememberMe" <?php echo isset($_POST['remember']) ? 'checked' : ''; ?>>
                        <span><i class="far fa-square-check"></i> Remember me</span>
                    </label>
                    <a href="forgot_password.php" class="forgot-link"><i class="fas fa-key"></i> I forgot my password ?</a>
                </div>

                <button type="submit" name="login" id="loginBtn" class="login-btn">
                    <i class="fas fa-sign-in-alt"></i> <span>Login</span>
                </button>
            </form>

            <div class="signup-row">
                <i class="fas fa-user-plus"></i> Don't have an account?
                <a href="register/index.php?action=register">Sign up for an account</a>
            </div>
        </div>
    </div>

<script>
    (function() {
        // Reset button state on page load (in case of failed login redirect)
        var btn = document.getElementById('loginBtn');
        if (btn) {
            btn.classList.remove('btn-submitting');
            btn.disabled = false;
            btn.removeAttribute('aria-busy');
            btn.innerHTML = '<i class="fas fa-sign-in-alt"></i> <span>Login</span>';
        }

        var pw = document.getElementById('togglePassword');
        if (pw) {
            var flip = function() {
                var inp = document.getElementById('loginPassword');
                var icon = pw.querySelector('i');
                if (!inp || !icon) return;
                if (inp.type === 'password') { inp.type = 'text'; icon.classList.remove('fa-eye-slash'); icon.classList.add('fa-eye'); }
                else { inp.type = 'password'; icon.classList.remove('fa-eye'); icon.classList.add('fa-eye-slash'); }
            };
            pw.addEventListener('click', flip);
            pw.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' || e.key === ' ' || e.key === 'Spacebar') { e.preventDefault(); flip(); }
            });
        }

        var form = document.getElementById('loginForm');
        var btn = document.getElementById('loginBtn');
        if (form && btn) {
            // Re-enable button if page reloaded with an error
            if (btn.classList.contains('btn-submitting')) {
                btn.classList.remove('btn-submitting');
                btn.disabled = false;
                btn.removeAttribute('aria-busy');
                btn.innerHTML = '<i class="fas fa-sign-in-alt"></i> <span>Login</span>';
            }
            form.addEventListener('submit', function () {
                if (btn.classList.contains('btn-submitting')) return;
                btn.classList.add('btn-submitting');
                btn.disabled = true;
                btn.setAttribute('aria-busy', 'true');
                btn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> <span>Please wait...</span>';
            });
        }
    })();
</script>
</body>
</html>