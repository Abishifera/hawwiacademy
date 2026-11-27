<?php
$school_name = 'Hawwi Academy';
$school_email = 'info@hawwiacademy.com';
$school_phone = '+251910236798';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#35df1d">
    <title>Terms of Service - <?php echo htmlspecialchars($school_name); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/login.css">
    <link rel="stylesheet" href="assets/css/ems-login.css">
    <style>
        .policy-page{padding:30px 0 10px}
        .policy-card{background:#fff;border-radius:15px;box-shadow:0 10px 30px rgba(0,0,0,0.1);padding:44px;margin:20px auto 30px}
        .policy-card h1{color:#1d9c5b;font-size:26px;margin-bottom:6px}
        .policy-card .updated{color:#6c757d;font-size:0.85rem;margin-bottom:24px}
        .policy-card h2{color:#2b2d42;font-size:18px;margin:26px 0 10px}
        .policy-card p,.policy-card li{color:#3d4554;font-size:0.95rem;line-height:1.7}
        .policy-card ul{padding-left:22px;margin:8px 0}
        .back-home{display:inline-flex;align-items:center;gap:8px;color:#1d9c5b;text-decoration:none;font-weight:600;font-size:0.9rem;margin-bottom:6px}
        .back-home:hover{text-decoration:underline}
        @media(max-width:576px){.policy-card{padding:26px 20px}}
    </style>
</head>
<body class="ems-body">
    <div class="ems-top-placeholder"></div>
    <div class="ems-container">
        <div class="policy-page">
            <a href="index.php" class="back-home"><i class="fas fa-arrow-left"></i> Back to Home</a>
            <div class="policy-card">
                <h1>Terms of Service</h1>
                <div class="updated">Last updated: August 2026</div>
                <p>These Terms of Service govern your use of the <?php echo htmlspecialchars($school_name); ?> Education Management System. By logging in, you agree to be bound by these terms.</p>

                <h2>1. Account Responsibility</h2>
                <ul>
                    <li>Use only the username and password provided by your institution. Do not share your credentials with others.</li>
                    <li>You are responsible for all activity performed under your account.</li>
                    <li>Report any suspected unauthorised use of your account immediately.</li>
                </ul>

                <h2>2. Acceptable Use</h2>
                <ul>
                    <li>Use the system only for legitimate academic and administrative purposes.</li>
                    <li>Do not attempt to access data belonging to other users or unauthorised areas of the system.</li>
                    <li>Do not upload, store, or share content that is unlawful, harmful, or infringes the rights of others.</li>
                </ul>

                <h2>3. System Availability</h2>
                <p>While we strive to keep the system available at all times, we do not guarantee uninterrupted or error-free operation. Scheduled maintenance and unforeseen outages may occur.</p>

                <h2>4. Changes to These Terms</h2>
                <p>We may update these Terms of Service from time to time. Continued use of the system after changes are posted constitutes acceptance of the revised terms.</p>

                <h2>5. Termination</h2>
                <p>We may suspend or terminate access to the system for users who violate these terms or for any other reason consistent with school policy.</p>

                <h2>6. Contact Us</h2>
                <p>For questions regarding these Terms of Service, contact us at <strong><?php echo htmlspecialchars($school_email); ?></strong> or <strong><?php echo htmlspecialchars($school_phone); ?></strong>.</p>
            </div>
        </div>
    </div>

    <footer class="ems-footer">
        <div class="ems-footer-inner">
            <div class="ems-footer-links">
                <a href="index.php">Home</a>
                <a href="system_objective.php">System Objective</a>
                <a href="privacy_policy.php">Privacy Policy</a>
                <a href="terms_of_service.php">Terms of Service</a>
            </div>
            <p class="ems-copyright">&copy; <?php echo date('Y'); ?> Education Management System By ethio telecom</p>
        </div>
    </footer>
</body>
</html>
