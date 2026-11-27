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
    <title>Privacy Policy - <?php echo htmlspecialchars($school_name); ?></title>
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
                <h1>Privacy Policy</h1>
                <div class="updated">Last updated: August 2026</div>
                <p>Your privacy is important to us. This Privacy Policy explains how <?php echo htmlspecialchars($school_name); ?> collects, uses, and protects the personal information of students, parents, teachers, and staff when they use the Education Management System.</p>

                <h2>1. Information We Collect</h2>
                <ul>
                    <li>Personal identification data (names, parent/student IDs, email addresses, phone numbers).</li>
                    <li>Academic records, attendance, results, and fee payment history.</li>
                    <li>Login credentials and security information (passwords are stored securely, never in plain text).</li>
                </ul>

                <h2>2. How We Use Your Information</h2>
                <ul>
                    <li>To operate and improve the school management portals (student, teacher, parent, staff, finance).</li>
                    <li>To manage academic records, examinations, and communication.</li>
                    <li>To process payments and generate receipts.</li>
                    <li>To comply with legal and regulatory obligations.</li>
                </ul>

                <h2>3. Data Security</h2>
                <p>We implement appropriate technical and organisational measures to protect your personal information against unauthorised access, alteration, disclosure, or destruction. Passwords are hashed, sessions are protected, and login attempts are rate-limited.</p>

                <h2>4. Sharing of Information</h2>
                <p>We do not sell your personal information. Information is shared only with authorised school personnel and, where required, with regulatory authorities or third-party payment processors to complete a transaction.</p>

                <h2>5. Your Rights</h2>
                <p>You may request access to, correction of, or deletion of your personal information. Please contact the school administration to exercise these rights.</p>

                <h2>6. Contact Us</h2>
                <p>If you have any questions about this Privacy Policy, contact us at <strong><?php echo htmlspecialchars($school_email); ?></strong> or <strong><?php echo htmlspecialchars($school_phone); ?></strong>.</p>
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
