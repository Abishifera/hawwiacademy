<?php
require_once 'db.php';
$school = null;
$r = $conn->query("SELECT * FROM school_info LIMIT 1");
if ($r && $r->num_rows > 0) $school = $r->fetch_assoc();

$school_name = $school ? $school['school_name'] : 'Hawwi Academy';
$school_logo = $school && !empty($school['logo']) ? 'uploads/' . $school['logo'] : 'Logo.png';
$school_phone = $school ? $school['phone'] : '+251910236798';
$school_email = $school ? $school['email'] : 'info@hawwiacademy.com';
$school_address = $school ? $school['address'] : 'Aadama';

//   Live Stats  
$library_books = 0;
$r = $conn->query("SELECT COUNT(*) as c FROM library_books");
if ($r && $row = $r->fetch_assoc()) $library_books = intval($row['c']);

$library_issues = 0;
$r = $conn->query("SELECT COUNT(*) as c FROM library_issues WHERE status='issued'");
if ($r && $row = $r->fetch_assoc()) $library_issues = intval($row['c']);

$online_classes = 0;
$r = $conn->query("SELECT COUNT(*) as c FROM online_class WHERE status='active'");
if ($r && $row = $r->fetch_assoc()) $online_classes = intval($row['c']);

$quizzes = 0;
$r = $conn->query("SELECT COUNT(*) as c FROM online_quiz");
if ($r && $row = $r->fetch_assoc()) $quizzes = intval($row['c']);

$quiz_submissions = 0;
$r = $conn->query("SELECT COUNT(*) as c FROM online_quiz_submissions");
if ($r && $row = $r->fetch_assoc()) $quiz_submissions = intval($row['c']);

$exams = 0;
$r = $conn->query("SELECT COUNT(*) as c FROM exams");
if ($r && $row = $r->fetch_assoc()) $exams = intval($row['c']);

$exam_results = 0;
$r = $conn->query("SELECT COUNT(*) as c FROM results");
if ($r && $row = $r->fetch_assoc()) $exam_results = intval($row['c']);

$gradebook_entries = 0;
$r = $conn->query("SELECT COUNT(*) as c FROM gradebook");
if ($r && $row = $r->fetch_assoc()) $gradebook_entries = intval($row['c']);

$admission_apps = 0;
$r = $conn->query("SELECT COUNT(*) as c FROM admission_applications");
if ($r && $row = $r->fetch_assoc()) $admission_apps = intval($row['c']);

$admission_pending = 0;
$r = $conn->query("SELECT COUNT(*) as c FROM admission_applications WHERE status='pending'");
if ($r && $row = $r->fetch_assoc()) $admission_pending = intval($row['c']);

$fee_structures = 0;
$r = $conn->query("SELECT COUNT(*) as c FROM fee_structure");
if ($r && $row = $r->fetch_assoc()) $fee_structures = intval($row['c']);

$total_payments = 0;
$r = $conn->query("SELECT COUNT(*) as c FROM payments");
if ($r && $row = $r->fetch_assoc()) $total_payments = intval($row['c']);

$total_revenue = 0;
$r = $conn->query("SELECT COALESCE(SUM(amount),0) as t FROM payments WHERE status='approved'");
if ($r && $row = $r->fetch_assoc()) $total_revenue = floatval($row['t']);

$online_payments = 0;
$r = $conn->query("SELECT COUNT(*) as c FROM online_payments");
if ($r && $row = $r->fetch_assoc()) $online_payments = intval($row['c']);

$virtual_meetings = 0;
$r = $conn->query("SELECT COUNT(*) as c FROM virtual_meetings");
if ($r && $row = $r->fetch_assoc()) $virtual_meetings = intval($row['c']);

$meeting_participants = 0;
$r = $conn->query("SELECT COUNT(*) as c FROM meeting_participants");
if ($r && $row = $r->fetch_assoc()) $meeting_participants = intval($row['c']);

$students = 0;
$r = $conn->query("SELECT COUNT(*) as c FROM students WHERE status='active'");
if ($r && $row = $r->fetch_assoc()) $students = intval($row['c']);

$teachers = 0;
$r = $conn->query("SELECT COUNT(*) as c FROM teachers WHERE status='active'");
if ($r && $row = $r->fetch_assoc()) $teachers = intval($row['c']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Features   <?php echo $school_name; ?></title>
    <link rel="icon" href="<?php echo $school_logo; ?>" type="image/png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/icofont/1.0.0/css/icofont.min.css">
    <style>
        :root {
            --primary: #2563eb;
            --primary-light: #3b82f6;
            --primary-dark: #1d4ed8;
            --accent: #f97316;
            --accent-light: #fb923c;
            --footer-bg: #1e293b;
            --text: #000000;
            --text-light: #475569;
            --bg: #dbeafe;
            --bg-light: rgba(219,234,254,0.5);
            --border: rgba(0,0,0,0.06);
            --shadow: 0 4px 20px rgba(0,0,0,0.06);
            --shadow-hover: 0 8px 30px rgba(0,0,0,0.1);
        }
        * { margin:0; padding:0; box-sizing:border-box; }
        html { scroll-behavior:smooth; }
        body { font-family:'Inter',sans-serif; color:#000000; background:#dbeafe; overflow-x:hidden; }
        body::before { content:''; position:fixed; inset:0; background:radial-gradient(ellipse 80% 60% at 20% 10%,rgba(37,99,235,0.05),transparent),radial-gradient(ellipse 60% 50% at 80% 90%,rgba(249,115,22,0.03),transparent); pointer-events:none; z-index:0; }
        body > * { position:relative; z-index:1; }

        /*   Header   */
        #header {
            background:rgba(255,255,255,0.95); position:sticky; top:0; z-index:1000;
            backdrop-filter:blur(12px);
            border-bottom:1px solid rgba(0,0,0,0.06);
        }
        .header-inner {
            max-width:1200px; margin:0 auto; padding:0 20px;
            display:flex; align-items:center; justify-content:space-between; height:70px;
        }
        .nav-brand { display:flex; align-items:center; gap:10px; text-decoration:none; color:#000000; }
        .nav-brand img { width:40px; height:40px; border-radius:8px; }
        .nav-brand span { font-size:18px; font-weight:700; color:var(--primary); }
        .nav-menu { display:flex; list-style:none; gap:8px; align-items:center; }
        .nav-menu a { padding:8px 18px; border-radius:6px; font-size:14px; font-weight:500; text-decoration:none; color:#1e293b; transition:all 0.3s; }
        .nav-menu a:hover, .nav-menu a.active { background:var(--primary); color:#fff; }
        .nav-cta { background:var(--accent) !important; color:#fff !important; font-weight:600 !important; }
        .nav-cta:hover { background:#ea580c !important; }
        .nav-phone { display:flex; align-items:center; gap:6px; color:var(--primary); font-weight:600; font-size:14px; text-decoration:none; }
        .mobile-toggle { display:none; background:none; border:none; font-size:22px; color:#1e293b; cursor:pointer; }

        /*   Page Hero   */
        .page-hero {
            background:linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 60%, var(--primary-light) 100%);
            color:#fff; padding:80px 20px 60px; text-align:center;
        }
        .page-hero h1 { font-size:36px; font-weight:800; margin-bottom:14px; }
        .page-hero p { font-size:17px; color:rgba(255,255,255,0.8); max-width:700px; margin:0 auto; line-height:1.7; }
        .page-hero .breadcrumb { margin-top:16px; font-size:14px; color:rgba(255,255,255,0.6); }
        .page-hero .breadcrumb a { color:var(--accent); text-decoration:none; }

        /*   Stats Bar   */
        .stats-bar {
            background:rgba(191,219,254,0.4); border-bottom:1px solid rgba(0,0,0,0.04);
            padding:30px 20px;
        }
        .stats-bar-inner {
            max-width:1200px; margin:0 auto;
            display:grid; grid-template-columns:repeat(6,1fr); gap:20px;
        }
        .stat-item {
            text-align:center; padding:16px 10px;
            background:var(--bg-light); border-radius:10px; border:1px solid var(--border);
            transition:all 0.3s;
        }
        .stat-item:hover { border-color:var(--primary); box-shadow:var(--shadow); transform:translateY(-2px); }
        .stat-item i { font-size:22px; color:var(--primary-light); margin-bottom:8px; display:block; }
        .stat-item .stat-val { font-size:22px; font-weight:800; color:#000000; }
        .stat-item .stat-lbl { font-size:12px; color:#000000; margin-top:4px; }

        /*   Feature Sections   */
        .feature-section { padding:60px 20px; }
        .feature-section:nth-child(even) { background:var(--bg-light); }
        .feature-inner {
            max-width:1200px; margin:0 auto;
            display:grid; grid-template-columns:1fr 1fr; gap:50px; align-items:center;
        }
        .feature-section:nth-child(even) .feature-inner { direction:rtl; }
        .feature-section:nth-child(even) .feature-inner > * { direction:ltr; }

        .feature-content h2 {
            font-size:28px; font-weight:700; color:#000000; margin-bottom:8px;
        }
        .feature-content h2 i { color:var(--primary-light); margin-right:10px; }
        .feature-content .subtitle { font-size:15px; color:var(--accent); font-weight:600; margin-bottom:16px; }
        .feature-content p { font-size:15px; color:#000000; line-height:1.8; margin-bottom:20px; }

        .feature-stats { display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:24px; }
        .fs-item {
            display:flex; align-items:center; gap:10px; padding:12px 16px;
            background:#ffffff; border-radius:8px; border:1px solid rgba(0,0,0,0.06);
        }
        .fs-item i { color:var(--accent); font-size:16px; width:20px; text-align:center; }
        .fs-item .fs-val { font-size:18px; font-weight:700; color:#1e293b; }
        .fs-item .fs-lbl { font-size:12px; color:#475569; }

        .feature-links { display:flex; flex-wrap:wrap; gap:8px; }
        .flink {
            display:inline-flex; align-items:center; gap:6px; padding:8px 16px;
            border-radius:6px; font-size:13px; font-weight:600; text-decoration:none;
            transition:all 0.3s; border:1px solid rgba(0,0,0,0.08); color:#1e293b; background:rgba(0,0,0,0.03);
        }
        .flink:hover { background:var(--primary); color:#fff; border-color:var(--primary); transform:translateY(-2px); }
        .flink.primary { background:var(--primary); color:#fff; border-color:var(--primary); }
        .flink.primary:hover { background:var(--primary-dark); }

        .feature-visual {
            background:linear-gradient(135deg, var(--primary), var(--primary-light));
            border-radius:16px; padding:40px; display:flex; flex-direction:column;
            align-items:center; justify-content:center; text-align:center; color:#fff;
            min-height:300px; position:relative; overflow:hidden;
        }
        .feature-visual::before {
            content:''; position:absolute; top:-50px; right:-50px;
            width:200px; height:200px; border-radius:50%;
            background:rgba(255,255,255,0.08);
        }
        .feature-visual::after {
            content:''; position:absolute; bottom:-30px; left:-30px;
            width:150px; height:150px; border-radius:50%;
            background:rgba(255,255,255,0.05);
        }
        .feature-visual i { font-size:64px; margin-bottom:20px; opacity:0.9; }
        .feature-visual h3 { font-size:22px; font-weight:700; margin-bottom:10px; }
        .feature-visual p { font-size:14px; color:rgba(255,255,255,0.8); line-height:1.6; }

        /*   Roles Grid   */
        .roles-section { padding:60px 20px; background:var(--bg-light); }
        .section-title {
            text-align:center; margin-bottom:40px;
        }
        .section-title h2 {
            font-size:28px; font-weight:700; color:#000000; margin-bottom:10px;
            position:relative; display:inline-block;
        }
        .section-title h2::after {
            content:''; position:absolute; bottom:-8px; left:50%; transform:translateX(-50%);
            width:50px; height:3px; background:var(--accent); border-radius:2px;
        }
        .section-title p { font-size:15px; color:#000000; margin-top:14px; }

        .roles-grid {
            max-width:1200px; margin:0 auto;
            display:grid; grid-template-columns:repeat(auto-fill, minmax(160px,1fr)); gap:16px;
        }
        .role-card {
            background:#ffffff; border:1px solid rgba(0,0,0,0.06); border-radius:10px;
            padding:24px 14px; text-align:center; text-decoration:none; color:inherit;
            transition:all 0.3s; backdrop-filter:blur(12px);
        }
        .role-card:hover { transform:translateY(-4px); box-shadow:var(--shadow-hover); border-color:rgba(37,99,235,0.2); }
        .role-card .role-icon {
            width:50px; height:50px; border-radius:12px; display:flex;
            align-items:center; justify-content:center; margin:0 auto 12px;
            font-size:1.2rem; color:#fff;
        }
        .role-card h4 { font-size:14px; font-weight:600; margin-bottom:6px; color:#1e293b; }
        .role-card p { font-size:12px; color:#475569; line-height:1.5; }

        /*   CTA   */
        .cta-section {
            background:linear-gradient(135deg, var(--accent), #e87e20);
            padding:60px 20px; text-align:center; color:#fff;
        }
        .cta-section h2 { font-size:30px; font-weight:700; margin-bottom:14px; }
        .cta-section p { font-size:16px; color:rgba(255,255,255,0.9); margin-bottom:28px; }
        .cta-buttons { display:flex; justify-content:center; gap:16px; flex-wrap:wrap; }
        .cta-btn {
            padding:14px 32px; border-radius:8px; font-size:15px; font-weight:600;
            text-decoration:none; transition:all 0.3s; display:inline-flex; align-items:center; gap:8px;
        }
        .cta-btn-white { background:#ffffff; color:var(--primary); }
        .cta-btn-white:hover { background:var(--bg-light); transform:translateY(-2px); }
        .cta-btn-outline { background:transparent; color:#fff; border:2px solid rgba(255,255,255,0.5); }
        .cta-btn-outline:hover { background:rgba(255,255,255,0.15); border-color:#fff; }

        /*   Footer   */
        #footer { background:var(--footer-bg); color:#fff; font-size:14px; }
        .footer-top {
            max-width:1200px; margin:0 auto; padding:50px 20px 30px;
            display:grid; grid-template-columns:2fr 1fr 1fr 1.5fr; gap:40px;
        }
        .footer-brand img { width:50px; height:50px; border-radius:10px; margin-bottom:14px; }
        .footer-brand h3 { font-size:20px; font-weight:700; margin-bottom:10px; }
        .footer-brand p { font-size:14px; color:rgba(255,255,255,0.7); line-height:1.7; }
        .footer-col h4 {
            font-size:16px; font-weight:600; margin-bottom:16px; color:#fff;
            position:relative; padding-bottom:12px;
        }
        .footer-col h4::after {
            content:''; position:absolute; bottom:0; left:0;
            width:30px; height:2px; background:var(--accent);
        }
        .footer-col a {
            display:flex; align-items:center; gap:8px;
            color:rgba(255,255,255,0.7); font-size:14px; padding:6px 0;
            text-decoration:none; transition:color 0.3s;
        }
        .footer-col a:hover { color:#fff; }
        .footer-col a i { color:var(--primary-light); font-size:12px; width:16px; }
        .footer-bottom {
            max-width:1200px; margin:0 auto; padding:16px 20px;
            border-top:1px solid rgba(255,255,255,0.1);
            display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;
        }
        .footer-bottom p { font-size:13px; color:rgba(255,255,255,0.5); margin:0; }

        /*   Responsive   */
        @media(max-width:992px) {
            .feature-inner { grid-template-columns:1fr; }
            .feature-section:nth-child(even) .feature-inner { direction:ltr; }
            .stats-bar-inner { grid-template-columns:repeat(3,1fr); }
            .footer-top { grid-template-columns:1fr 1fr; }
        }
        @media(max-width:768px) {
            .nav-menu { display:none; }
            .mobile-toggle { display:block; }
            .page-hero h1 { font-size:26px; }
            .stats-bar-inner { grid-template-columns:1fr 1fr; }
            .feature-visual { min-height:200px; padding:30px; }
            .feature-visual i { font-size:48px; }
            .roles-grid { grid-template-columns:repeat(2,1fr); }
            .footer-top { grid-template-columns:1fr; }
        }
        @media(max-width:480px) {
            .stats-bar-inner { grid-template-columns:1fr 1fr; }
            .roles-grid { grid-template-columns:1fr 1fr; }
            .cta-buttons { flex-direction:column; align-items:center; }
        }
    </style>
</head>
<body>

<!-- Header -->
<header id="header">
    <div class="header-inner">
        <a href="index.php" class="nav-brand">
            <img src="<?php echo $school_logo; ?>" alt="Logo">
            <span><?php echo $school_name; ?></span>
        </a>
        <nav>
            <ul class="nav-menu">
                <li><a href="index.php">Home</a></li>
                <li><a href="index.php#features">About</a></li>
                <li><a href="features.php" class="active">Features</a></li>
                <li><a href="index.php#portals">Portals</a></li>
                <li><a href="index.php#contact">Contact</a></li>
                <li><a href="admin/login.php" class="nav-cta"><i class="fas fa-sign-in-alt"></i> Login</a></li>
            </ul>
        </nav>
        <a href="tel:<?php echo $school_phone; ?>" class="nav-phone"><i class="fas fa-phone"></i> <?php echo $school_phone; ?></a>
        <button class="mobile-toggle" onclick="document.querySelector('.nav-menu').classList.toggle('show')">
            <i class="fas fa-bars"></i>
        </button>
    </div>
</header>

<!-- Page Hero -->
<section class="page-hero">
    <h1>System Features</h1>
    <p>A comprehensive suite of tools designed to streamline every aspect of school management   from library and academics to admissions, fees, and virtual classrooms.</p>
    <div class="breadcrumb"><a href="index.php">Home</a> / Features</div>
</section>

<!-- Stats Bar -->
<section class="stats-bar">
    <div class="stats-bar-inner">
        <div class="stat-item">
            <i class="fas fa-book"></i>
            <div class="stat-val"><?php echo number_format($library_books); ?></div>
            <div class="stat-lbl">Library Books</div>
        </div>
        <div class="stat-item">
            <i class="fas fa-laptop"></i>
            <div class="stat-val"><?php echo number_format($online_classes); ?></div>
            <div class="stat-lbl">Online Classes</div>
        </div>
        <div class="stat-item">
            <i class="fas fa-file-alt"></i>
            <div class="stat-val"><?php echo number_format($exams); ?></div>
            <div class="stat-lbl">Exams Created</div>
        </div>
        <div class="stat-item">
            <i class="fas fa-user-plus"></i>
            <div class="stat-val"><?php echo number_format($admission_apps); ?></div>
            <div class="stat-lbl">Applications</div>
        </div>
        <div class="stat-item">
            <i class="fas fa-money-bill-wave"></i>
            <div class="stat-val"><?php echo $total_revenue > 1000 ? number_format($total_revenue/1000,1).'K' : number_format($total_revenue); ?></div>
            <div class="stat-lbl">Revenue (ETB)</div>
        </div>
        <div class="stat-item">
            <i class="fas fa-video"></i>
            <div class="stat-val"><?php echo number_format($virtual_meetings); ?></div>
            <div class="stat-lbl">Meetings Held</div>
        </div>
    </div>
</section>

<!-- Feature 1: E-Library Management -->
<section class="feature-section" id="elibrary">
    <div class="feature-inner">
        <div class="feature-content">
            <h2><i class="icofont-computer"></i> E-Library Management</h2>
            <div class="subtitle">Digital Library System</div>
            <p>Easily manage library items and track borrowing of both teachers and students. Our digital library system keeps a complete catalog of books, monitors availability, and handles the full issue-return cycle with automatic fine calculation.</p>
            <div class="feature-stats">
                <div class="fs-item">
                    <i class="fas fa-book"></i>
                    <div>
                        <div class="fs-val"><?php echo number_format($library_books); ?></div>
                        <div class="fs-lbl">Books in Catalog</div>
                    </div>
                </div>
                <div class="fs-item">
                    <i class="fas fa-book-reader"></i>
                    <div>
                        <div class="fs-val"><?php echo number_format($library_issues); ?></div>
                        <div class="fs-lbl">Currently Issued</div>
                    </div>
                </div>
                <div class="fs-item">
                    <i class="fas fa-users"></i>
                    <div>
                        <div class="fs-val"><?php echo number_format($students + $teachers); ?></div>
                        <div class="fs-lbl">Active Borrowers</div>
                    </div>
                </div>
                <div class="fs-item">
                    <i class="fas fa-exclamation-triangle"></i>
                    <div>
                        <div class="fs-val">Auto</div>
                        <div class="fs-lbl">Fine Calculation</div>
                    </div>
                </div>
            </div>
            <div class="feature-links">
                <a href="admin/library_management.php" class="flink primary"><i class="fas fa-book"></i> Library (Admin)</a>
                <a href="admin/digital_library.php" class="flink"><i class="fas fa-tablet-alt"></i> Digital Library</a>
                <a href="teacher/library_books.php" class="flink"><i class="fas fa-chalkboard-teacher"></i> Teacher View</a>
                <a href="owner/library.php" class="flink"><i class="fas fa-crown"></i> Owner View</a>
            </div>
        </div>
        <div class="feature-visual">
            <i class="fas fa-book-open"></i>
            <h3>Smart Library</h3>
            <p>Full catalog management, issue/return tracking, fine calculation, and digital book access for students and teachers.</p>
        </div>
    </div>
</section>

<!-- Feature 2: Real-Time Reports -->
<section class="feature-section" id="reports">
    <div class="feature-inner">
        <div class="feature-content">
            <h2><i class="icofont-chart-bar-graph"></i> Real-Time Reports</h2>
            <div class="subtitle">Analytics & Insights</div>
            <p>View all necessary reports concerning fees, academics, attendance and more with just a click. From student performance to financial summaries, generate comprehensive reports with CSV export and print-ready layouts.</p>
            <div class="feature-stats">
                <div class="fs-item">
                    <i class="fas fa-graduation-cap"></i>
                    <div>
                        <div class="fs-val"><?php echo number_format($exam_results); ?></div>
                        <div class="fs-lbl">Exam Results</div>
                    </div>
                </div>
                <div class="fs-item">
                    <i class="fas fa-clipboard-list"></i>
                    <div>
                        <div class="fs-val"><?php echo number_format($gradebook_entries); ?></div>
                        <div class="fs-lbl">Gradebook Entries</div>
                    </div>
                </div>
                <div class="fs-item">
                    <i class="fas fa-chart-line"></i>
                    <div>
                        <div class="fs-val"><?php echo number_format($total_payments); ?></div>
                        <div class="fs-lbl">Payment Records</div>
                    </div>
                </div>
                <div class="fs-item">
                    <i class="fas fa-file-csv"></i>
                    <div>
                        <div class="fs-val">CSV</div>
                        <div class="fs-lbl">Export Available</div>
                    </div>
                </div>
            </div>
            <div class="feature-links">
                <a href="admin/report.php" class="flink primary"><i class="fas fa-file-alt"></i> Academic Reports</a>
                <a href="admin/report_card.php" class="flink"><i class="fas fa-id-card"></i> Report Cards</a>
                <a href="admin/hrm_reports.php" class="flink"><i class="fas fa-users"></i> HRM Reports</a>
                <a href="owner/report.php" class="flink"><i class="fas fa-crown"></i> Owner Analytics</a>
                <a href="accountant/reports.php" class="flink"><i class="fas fa-calculator"></i> Financial Reports</a>
                <a href="teacher/attendance_report.php" class="flink"><i class="fas fa-check-square"></i> Attendance</a>
            </div>
        </div>
        <div class="feature-visual" style="background:linear-gradient(135deg, #00b894, #55efc4);">
            <i class="fas fa-chart-pie"></i>
            <h3>Live Analytics</h3>
            <p>Academic performance, financial summaries, attendance tracking, and staff reports   all in real-time with export options.</p>
        </div>
    </div>
</section>

<!-- Feature 3: E-Learning and Grading -->
<section class="feature-section" id="elearning">
    <div class="feature-inner">
        <div class="feature-content">
            <h2><i class="icofont-image"></i> E-Learning and Grading</h2>
            <div class="subtitle">Online Exams & Gradebook</div>
            <p>Conduct online examinations, enter marks, generate customized report cards instantly. Teachers create classes, upload materials, assign quizzes with auto-grading, and track student progress through a comprehensive gradebook system.</p>
            <div class="feature-stats">
                <div class="fs-item">
                    <i class="fas fa-laptop-house"></i>
                    <div>
                        <div class="fs-val"><?php echo number_format($online_classes); ?></div>
                        <div class="fs-lbl">Active Classes</div>
                    </div>
                </div>
                <div class="fs-item">
                    <i class="fas fa-question-circle"></i>
                    <div>
                        <div class="fs-val"><?php echo number_format($quizzes); ?></div>
                        <div class="fs-lbl">Quizzes</div>
                    </div>
                </div>
                <div class="fs-item">
                    <i class="fas fa-file-signature"></i>
                    <div>
                        <div class="fs-val"><?php echo number_format($quiz_submissions); ?></div>
                        <div class="fs-lbl">Submissions</div>
                    </div>
                </div>
                <div class="fs-item">
                    <i class="fas fa-star"></i>
                    <div>
                        <div class="fs-val"><?php echo number_format($gradebook_entries); ?></div>
                        <div class="fs-lbl">Grades Entered</div>
                    </div>
                </div>
            </div>
            <div class="feature-links">
                <a href="admin/online_learning.php" class="flink primary"><i class="fas fa-laptop"></i> Online Learning</a>
                <a href="admin/gradebook.php" class="flink"><i class="fas fa-book"></i> Gradebook</a>
                <a href="admin/exams.php" class="flink"><i class="fas fa-file-alt"></i> Exams</a>
                <a href="admin/examination.php" class="flink"><i class="fas fa-chart-bar"></i> Exam Dashboard</a>
                <a href="teacher/online_learning.php" class="flink"><i class="fas fa-chalkboard-teacher"></i> Teacher Panel</a>
                <a href="student/take_exam.php" class="flink"><i class="fas fa-user-graduate"></i> Take Exam</a>
            </div>
        </div>
        <div class="feature-visual" style="background:linear-gradient(135deg, #06b6d4, #67e8f9);">
            <i class="fas fa-graduation-cap"></i>
            <h3>Smart Learning</h3>
            <p>Online classes, quiz creation with auto-grading, comprehensive exams, and instant report card generation.</p>
        </div>
    </div>
</section>

<!-- Feature 4: Paperless Admission -->
<section class="feature-section" id="admission">
    <div class="feature-inner">
        <div class="feature-content">
            <h2><i class="icofont-settings"></i> Paperless Admission</h2>
            <div class="subtitle">Digital Admissions System</div>
            <p>Verify documents digitally, collect admission fees, auto-allot batches and subjects. Our paperless admission system handles the entire enrollment workflow from application to acceptance with configurable settings and status tracking.</p>
            <div class="feature-stats">
                <div class="fs-item">
                    <i class="fas fa-file-application"></i>
                    <div>
                        <div class="fs-val"><?php echo number_format($admission_apps); ?></div>
                        <div class="fs-lbl">Total Applications</div>
                    </div>
                </div>
                <div class="fs-item">
                    <i class="fas fa-clock"></i>
                    <div>
                        <div class="fs-val"><?php echo number_format($admission_pending); ?></div>
                        <div class="fs-lbl">Pending Review</div>
                    </div>
                </div>
                <div class="fs-item">
                    <i class="fas fa-user-check"></i>
                    <div>
                        <div class="fs-val"><?php echo number_format($students); ?></div>
                        <div class="fs-lbl">Active Students</div>
                    </div>
                </div>
                <div class="fs-item">
                    <i class="fas fa-cogs"></i>
                    <div>
                        <div class="fs-val">Full</div>
                        <div class="fs-lbl">Workflow Automation</div>
                    </div>
                </div>
            </div>
            <div class="feature-links">
                <a href="admin/online_admission.php" class="flink primary"><i class="fas fa-user-plus"></i> Online Admission</a>
                <a href="admin/admissions.php" class="flink"><i class="fas fa-clipboard-check"></i> Manage Applications</a>
            </div>
        </div>
        <div class="feature-visual" style="background:linear-gradient(135deg, #e17055, #fab1a0);">
            <i class="fas fa-file-upload"></i>
            <h3>Digital Enrollment</h3>
            <p>Online applications, document verification, fee collection, and automatic batch/subject allotment   all paperless.</p>
        </div>
    </div>
</section>

<!-- Feature 5: Fees Management -->
<section class="feature-section" id="fees">
    <div class="feature-inner">
        <div class="feature-content">
            <h2><i class="icofont-earth"></i> Fees Management</h2>
            <div class="subtitle">Complete Financial System</div>
            <p>Automatic fee collection, tax calculation, late fees, discounts, and defaulter monitoring. Integrated with Ethiopian payment gateways including Telebirr, CBE Birr, M-Pesa, Amole, and more for seamless online payments.</p>
            <div class="feature-stats">
                <div class="fs-item">
                    <i class="fas fa-layer-group"></i>
                    <div>
                        <div class="fs-val"><?php echo number_format($fee_structures); ?></div>
                        <div class="fs-lbl">Fee Structures</div>
                    </div>
                </div>
                <div class="fs-item">
                    <i class="fas fa-money-check"></i>
                    <div>
                        <div class="fs-val"><?php echo number_format($total_payments); ?></div>
                        <div class="fs-lbl">Total Payments</div>
                    </div>
                </div>
                <div class="fs-item">
                    <i class="fas fa-coins"></i>
                    <div>
                        <div class="fs-val"><?php echo number_format($total_revenue); ?></div>
                        <div class="fs-lbl">Revenue (ETB)</div>
                    </div>
                </div>
                <div class="fs-item">
                    <i class="fas fa-mobile-alt"></i>
                    <div>
                        <div class="fs-val"><?php echo number_format($online_payments); ?></div>
                        <div class="fs-lbl">Online Payments</div>
                    </div>
                </div>
            </div>
            <div class="feature-links">
                <a href="admin/fee_management.php" class="flink primary"><i class="fas fa-wallet"></i> Fee Management</a>
                <a href="admin/payment.php" class="flink"><i class="fas fa-money-bill"></i> Payments</a>
                <a href="admin/payment_channels.php" class="flink"><i class="fas fa-credit-card"></i> Payment Channels</a>
                <a href="admin/payment_gateway.php" class="flink"><i class="fas fa-cog"></i> Gateway Config</a>
                <a href="admin/fee_installments.php" class="flink"><i class="fas fa-calendar-alt"></i> Installments</a>
                <a href="parent/online_payment.php" class="flink"><i class="fas fa-mobile-alt"></i> Parent Payment</a>
            </div>
        </div>
        <div class="feature-visual" style="background:linear-gradient(135deg, #00b894, #00cec9);">
            <i class="fas fa-money-bill-wave"></i>
            <h3>Smart Payments</h3>
            <p>Fee structures, installment plans, scholarships, and 14+ Ethiopian payment channels   Telebirr, CBE, M-Pesa, Amole, and more.</p>
        </div>
    </div>
</section>

<!-- Feature 6: Online Classroom -->
<section class="feature-section" id="classroom">
    <div class="feature-inner">
        <div class="feature-content">
            <h2><i class="icofont-tasks-alt"></i> Online Classroom</h2>
            <div class="subtitle">Virtual Meetings & Collaboration</div>
            <p>Enable teachers, students, and parents to interact from anywhere at any time. Schedule virtual meetings, share meeting links, manage participants, and keep everyone connected through our integrated classroom platform.</p>
            <div class="feature-stats">
                <div class="fs-item">
                    <i class="fas fa-video"></i>
                    <div>
                        <div class="fs-val"><?php echo number_format($virtual_meetings); ?></div>
                        <div class="fs-lbl">Meetings Scheduled</div>
                    </div>
                </div>
                <div class="fs-item">
                    <i class="fas fa-user-friends"></i>
                    <div>
                        <div class="fs-val"><?php echo number_format($meeting_participants); ?></div>
                        <div class="fs-lbl">Participants Joined</div>
                    </div>
                </div>
                <div class="fs-item">
                    <i class="fas fa-chalkboard"></i>
                    <div>
                        <div class="fs-val"><?php echo number_format($online_classes); ?></div>
                        <div class="fs-lbl">Active Classes</div>
                    </div>
                </div>
                <div class="fs-item">
                    <i class="fas fa-comments"></i>
                    <div>
                        <div class="fs-val">Live</div>
                        <div class="fs-lbl">Discussion Forum</div>
                    </div>
                </div>
            </div>
            <div class="feature-links">
                <a href="admin/virtual_meetings.php" class="flink primary"><i class="fas fa-video"></i> Manage Meetings</a>
                <a href="teacher/virtual_meetings.php" class="flink"><i class="fas fa-chalkboard-teacher"></i> Teacher View</a>
                <a href="student/virtual_meetings.php" class="flink"><i class="fas fa-user-graduate"></i> Student View</a>
                <a href="admin/online_learning.php" class="flink"><i class="fas fa-laptop"></i> Online Classes</a>
            </div>
        </div>
        <div class="feature-visual" style="background:linear-gradient(135deg, #fd79a8, #e84393);">
            <i class="fas fa-chalkboard-teacher"></i>
            <h3>Virtual Classroom</h3>
            <p>Schedule meetings, manage participants, share resources, and facilitate real-time collaboration between teachers, students, and parents.</p>
        </div>
    </div>
</section>

<!-- Portal Roles -->
<section class="roles-section">
    <div class="section-title">
        <h2>Access by Role</h2>
        <p>Each portal provides role-specific access to these features</p>
    </div>
    <div class="roles-grid">
        <a href="admin/login.php" class="role-card">
            <div class="role-icon" style="background:linear-gradient(135deg,#06b6d4,#67e8f9);"><i class="fas fa-user-shield"></i></div>
            <h4>Admin</h4>
            <p>Full access to all features</p>
        </a>
        <a href="owner/login.php" class="role-card">
            <div class="role-icon" style="background:linear-gradient(135deg,#f59e0b,#fbbf24);"><i class="fas fa-crown"></i></div>
            <h4>Owner</h4>
            <p>View & manage all modules</p>
        </a>
        <a href="director/login.php" class="role-card">
            <div class="role-icon" style="background:linear-gradient(135deg,#e17055,#fab1a0);"><i class="fas fa-briefcase"></i></div>
            <h4>Director</h4>
            <p>Oversight & reports</p>
        </a>
        <a href="vdirector/login.php" class="role-card">
            <div class="role-icon" style="background:linear-gradient(135deg,#00cec9,#81ecec);"><i class="fas fa-user-tie"></i></div>
            <h4>Vice Director</h4>
            <p>Academic coordination</p>
        </a>
        <a href="hrm/login.php" class="role-card">
            <div class="role-icon" style="background:linear-gradient(135deg,#fd79a8,#e84393);"><i class="fas fa-users-cog"></i></div>
            <h4>HR Manager</h4>
            <p>Staff & HR reports</p>
        </a>
        <a href="accountant/login.php" class="role-card">
            <div class="role-icon" style="background:linear-gradient(135deg,#00b894,#55efc4);"><i class="fas fa-calculator"></i></div>
            <h4>Accountant</h4>
            <p>Fees & financial reports</p>
        </a>
        <a href="teacher/login.php" class="role-card">
            <div class="role-icon" style="background:linear-gradient(135deg,#0984e3,#74b9ff);"><i class="fas fa-chalkboard-teacher"></i></div>
            <h4>Teacher</h4>
            <p>Classes, grades, resources</p>
        </a>
        <a href="student/login.php" class="role-card">
            <div class="role-icon" style="background:linear-gradient(135deg,#06b6d4,#67e8f9);"><i class="fas fa-user-graduate"></i></div>
            <h4>Student</h4>
            <p>Exams, materials, grades</p>
        </a>
        <a href="parent/login.php" class="role-card">
            <div class="role-icon" style="background:linear-gradient(135deg,#0891b2,#67e8f9);"><i class="fas fa-users"></i></div>
            <h4>Parent</h4>
            <p>Monitor & pay fees</p>
        </a>
        <a href="cbe_pay/dashboard.php" class="role-card">
            <div class="role-icon" style="background:linear-gradient(135deg,#78716c,#a8a29e);"><i class="fas fa-cash-register"></i></div>
            <h4>Cashier</h4>
            <p>Payment processing</p>
        </a>
    </div>
</section>

<!-- CTA -->
<section class="cta-section">
    <h2>Ready to Get Started?</h2>
    <p>Access the system through your designated portal and explore all features.</p>
    <div class="cta-buttons">
        <a href="index.php#portals" class="cta-btn cta-btn-white"><i class="fas fa-door-open"></i> Choose Portal</a>
        <a href="index.php#contact" class="cta-btn cta-btn-outline"><i class="fas fa-envelope"></i> Contact Us</a>
    </div>
</section>

<!-- Footer -->
<footer id="footer">
    <div class="footer-top">
        <div class="footer-brand">
            <img src="<?php echo $school_logo; ?>" alt="Logo">
            <h3><?php echo $school_name; ?></h3>
            <p>Empowering minds and shaping futures through quality education and modern technology.</p>
        </div>
        <div class="footer-col">
            <h4>Quick Links</h4>
            <a href="index.php"><i class="fas fa-chevron-right"></i> Home</a>
            <a href="features.php"><i class="fas fa-chevron-right"></i> Features</a>
            <a href="index.php#portals"><i class="fas fa-chevron-right"></i> Portals</a>
            <a href="index.php#contact"><i class="fas fa-chevron-right"></i> Contact</a>
        </div>
        <div class="footer-col">
            <h4>Portals</h4>
            <a href="admin/login.php"><i class="fas fa-chevron-right"></i> Admin</a>
            <a href="teacher/login.php"><i class="fas fa-chevron-right"></i> Teacher</a>
            <a href="student/login.php"><i class="fas fa-chevron-right"></i> Student</a>
            <a href="parent/login.php"><i class="fas fa-chevron-right"></i> Parent</a>
        </div>
        <div class="footer-col">
            <h4>Contact</h4>
            <a href="#"><i class="fas fa-phone"></i> <?php echo $school_phone; ?></a>
            <a href="#"><i class="fas fa-envelope"></i> <?php echo $school_email; ?></a>
            <a href="#"><i class="fas fa-map-marker-alt"></i> <?php echo $school_address; ?></a>
        </div>
    </div>
    <div class="footer-bottom">
        <p>&copy; <?php echo date('Y'); ?> <?php echo $school_name; ?>. All rights reserved.</p>
        <div>
            <a href="#">Privacy Policy</a>
            <a href="#">Terms of Service</a>
        </div>
    </div>
</footer>

<script>
document.querySelectorAll('a[href^="#"]').forEach(function(a){
    a.addEventListener('click', function(e){
        var href = this.getAttribute('href');
        if(href === '#') return;
        e.preventDefault();
        var target = document.querySelector(href);
        if(target) target.scrollIntoView({ behavior:'smooth', block:'start' });
    });
});
</script>
</body>
</html>
