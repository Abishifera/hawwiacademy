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

$online_classes = array();
$cr = $conn->query("SELECT oc.*, t.full_name as teacher_name, s.subject_name, sc.class_name as grade_name FROM online_class oc LEFT JOIN teachers t ON oc.teacher_id=t.id LEFT JOIN subjects s ON oc.subject_id=s.id LEFT JOIN school_classes sc ON oc.class_id=sc.id WHERE oc.status='active' ORDER BY oc.created_at DESC");
if ($cr) { while ($row = $cr->fetch_assoc()) $online_classes[] = $row; }

$materials = array();
$mr = $conn->query("SELECT lm.*, t.full_name as teacher_name, s.subject_name FROM learning_materials lm LEFT JOIN teachers t ON lm.teacher_id=t.id LEFT JOIN subjects s ON lm.subject_id=s.id WHERE lm.is_published='published' ORDER BY lm.created_at DESC");
if ($mr) { while ($row = $mr->fetch_assoc()) $materials[] = $row; }

$quiz_count = 0;
$qr = $conn->query("SELECT COUNT(*) as c FROM online_quiz WHERE status='published'");
if ($qr && $row = $qr->fetch_assoc()) $quiz_count = intval($row['c']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Online Learning - <?php echo $school_name; ?></title>
    <link rel="icon" href="<?php echo $school_logo; ?>" type="image/png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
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

        #header { background:rgba(255,255,255,0.95); position:sticky; top:0; z-index:1000; backdrop-filter:blur(12px); border-bottom:1px solid rgba(0,0,0,0.06); }
        .header-inner { max-width:1200px; margin:0 auto; padding:0 20px; display:flex; align-items:center; justify-content:space-between; height:70px; }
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
        @media(max-width:820px) {
            .mobile-toggle { display:block; }
            .nav-menu { display:none; position:absolute; top:70px; left:0; right:0; background:#fff; flex-direction:column; padding:14px 20px; box-shadow:var(--shadow); }
            .nav-menu.show { display:flex; }
            .nav-phone { display:none; }
        }

        .page-hero { background:linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 60%, var(--primary-light) 100%); color:#fff; padding:80px 20px 60px; text-align:center; }
        .page-hero h1 { font-size:36px; font-weight:800; margin-bottom:14px; }
        .page-hero p { font-size:17px; color:rgba(255,255,255,0.85); max-width:720px; margin:0 auto; line-height:1.7; }
        .page-hero .breadcrumb { margin-top:16px; font-size:14px; color:rgba(255,255,255,0.6); }
        .page-hero .breadcrumb a { color:var(--accent); text-decoration:none; }

        .stats-bar { background:rgba(191,219,254,0.4); border-bottom:1px solid rgba(0,0,0,0.04); padding:30px 20px; }
        .stats-bar-inner { max-width:1200px; margin:0 auto; display:grid; grid-template-columns:repeat(4,1fr); gap:20px; }
        .stat-item { text-align:center; padding:16px 10px; background:var(--bg-light); border-radius:10px; border:1px solid var(--border); transition:all 0.3s; }
        .stat-item:hover { border-color:var(--primary); box-shadow:var(--shadow); transform:translateY(-2px); }
        .stat-item i { font-size:22px; color:var(--primary-light); margin-bottom:8px; display:block; }
        .stat-item .stat-val { font-size:22px; font-weight:800; color:#000000; }
        .stat-item .stat-lbl { font-size:12px; color:#000000; margin-top:4px; }
        @media(max-width:768px){ .stats-bar-inner { grid-template-columns:repeat(2,1fr); } }

        .content-section { padding:60px 20px; }
        .content-inner { max-width:1200px; margin:0 auto; }
        .sec-title { display:flex; align-items:center; gap:12px; font-size:26px; font-weight:800; color:#000000; margin-bottom:8px; }
        .sec-title i { color:var(--accent); }
        .sec-sub { color:var(--text-light); font-size:15px; margin-bottom:28px; }

        .cards-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(320px,1fr)); gap:20px; }
        .ol-card { background:#ffffff; border-radius:14px; border:1px solid var(--border); box-shadow:var(--shadow); padding:22px; border-left:4px solid var(--primary); transition:all 0.3s; display:flex; flex-direction:column; }
        .ol-card:hover { transform:translateY(-4px); box-shadow:var(--shadow-hover); border-color:var(--primary-light); }
        .ol-card .oc-badge { align-self:flex-start; padding:4px 12px; border-radius:20px; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.5px; margin-bottom:12px; }
        .oc-badge.live { background:#dcfce7; color:#15803d; }
        .oc-badge.material { background:#eff6ff; color:#1d4ed8; }
        .ol-card h3 { font-size:16px; font-weight:700; color:#000000; margin-bottom:4px; }
        .ol-card .oc-subj { font-size:11px; color:var(--primary); font-weight:600; text-transform:uppercase; letter-spacing:.5px; margin-bottom:10px; }
        .ol-card .oc-desc { font-size:13px; color:var(--text-light); line-height:1.6; margin-bottom:12px; }
        .ol-card .oc-meta { font-size:12px; color:#000000; margin-top:auto; padding-top:12px; border-top:1px solid #f1f5f9; display:flex; flex-direction:column; gap:4px; }
        .ol-card .oc-meta i { width:18px; color:var(--primary-light); }
        .ol-card .oc-actions { margin-top:14px; display:flex; gap:8px; flex-wrap:wrap; }
        .oc-btn { display:inline-flex; align-items:center; gap:6px; padding:9px 16px; border-radius:8px; font-size:13px; font-weight:600; text-decoration:none; transition:all 0.2s; }
        .oc-btn.join { background:var(--primary); color:#fff; }
        .oc-btn.join:hover { background:var(--primary-dark); }
        .oc-btn.dl { background:#f0f9ff; color:#0369a1; border:1px solid #bae6fd; }
        .oc-btn.dl:hover { background:#e0f2fe; }
        .oc-btn.video { background:#fff7ed; color:#c2410c; border:1px solid #fed7aa; }
        .oc-btn.video:hover { background:#ffedd5; }

        .cta-banner { max-width:1200px; margin:0 auto; background:linear-gradient(135deg, var(--primary-dark), var(--primary)); border-radius:16px; padding:40px; color:#fff; display:flex; align-items:center; justify-content:space-between; gap:20px; flex-wrap:wrap; }
        .cta-banner h2 { font-size:24px; font-weight:800; margin-bottom:6px; }
        .cta-banner p { font-size:14px; color:rgba(255,255,255,0.85); }
        .cta-btns { display:flex; gap:12px; flex-wrap:wrap; }
        .cta-btn { padding:12px 24px; border-radius:10px; font-size:14px; font-weight:700; text-decoration:none; }
        .cta-btn.white { background:#fff; color:var(--primary); }
        .cta-btn.ghost { background:rgba(255,255,255,0.15); color:#fff; border:1px solid rgba(255,255,255,0.35); }
        .cta-btn:hover { transform:translateY(-2px); }

        #footer { background:var(--footer-bg); color:#fff; font-size:14px; margin-top:60px; }
        .footer-top { max-width:1200px; margin:0 auto; padding:60px 20px; display:grid; grid-template-columns:1.4fr 1fr 1fr 1.2fr; gap:40px; }
        .footer-brand img { width:50px; height:50px; border-radius:10px; margin-bottom:14px; }
        .footer-brand h3 { font-size:20px; font-weight:700; margin-bottom:10px; }
        .footer-brand p { font-size:14px; color:rgba(255,255,255,0.7); line-height:1.7; }
        .footer-col h4 { font-size:16px; margin-bottom:18px; position:relative; padding-bottom:10px; }
        .footer-col h4::after { content:''; position:absolute; bottom:0; left:0; width:30px; height:3px; background:var(--primary-light); }
        .footer-col a { display:block; color:rgba(255,255,255,0.65); text-decoration:none; margin-bottom:10px; transition:all 0.2s; }
        .footer-col a:hover { color:#fff; }
        .footer-col a i { color:var(--primary-light); font-size:12px; width:16px; }
        .footer-bottom { border-top:1px solid rgba(255,255,255,0.08); padding:20px; text-align:center; }
        .footer-bottom p { font-size:13px; color:rgba(255,255,255,0.5); margin:0; }
        @media(max-width:768px){ .footer-top { grid-template-columns:1fr 1fr; } }
        @media(max-width:520px){ .footer-top { grid-template-columns:1fr; } }
    </style>
</head>
<body>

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
                <li><a href="features.php">Features</a></li>
                <li><a href="online_learning.php" class="active">Online Learning</a></li>
                <li><a href="index.php#portals">Portals</a></li>
                <li><a href="admin/login.php" class="nav-cta"><i class="fas fa-sign-in-alt"></i> Login</a></li>
            </ul>
        </nav>
        <a href="tel:<?php echo $school_phone; ?>" class="nav-phone"><i class="fas fa-phone"></i> <?php echo $school_phone; ?></a>
        <button class="mobile-toggle" onclick="document.querySelector('.nav-menu').classList.toggle('show')">
            <i class="fas fa-bars"></i>
        </button>
    </div>
</header>

<section class="page-hero">
    <h1><i class="fas fa-laptop-house"></i> Online Learning</h1>
    <p>Learn anytime, anywhere. Browse live virtual classes, download learning materials, and take online quizzes — open to our students, parents, and anyone who wants to learn.</p>
    <div class="breadcrumb"><a href="index.php">Home</a> / Online Learning</div>
</section>

<div class="stats-bar">
    <div class="stats-bar-inner">
        <div class="stat-item"><i class="fas fa-laptop"></i><div class="stat-val"><?php echo count($online_classes); ?></div><div class="stat-lbl">Active Classes</div></div>
        <div class="stat-item"><i class="fas fa-file-alt"></i><div class="stat-val"><?php echo count($materials); ?></div><div class="stat-lbl">Materials</div></div>
        <div class="stat-item"><i class="fas fa-clipboard-list"></i><div class="stat-val"><?php echo $quiz_count; ?></div><div class="stat-lbl">Quizzes</div></div>
        <div class="stat-item"><i class="fas fa-user-graduate"></i><div class="stat-val">24/7</div><div class="stat-lbl">Access</div></div>
    </div>
</div>

<section class="content-section">
    <div class="content-inner">
        <h2 class="sec-title"><i class="fas fa-laptop"></i> Virtual Classes</h2>
        <p class="sec-sub">Join live sessions with our teachers. Meeting links open in Zoom, Google Meet or Microsoft Teams.</p>

        <?php if (count($online_classes) > 0): ?>
        <div class="cards-grid">
            <?php foreach ($online_classes as $oc): ?>
            <div class="ol-card">
                <span class="oc-badge live"><i class="fas fa-circle"></i> Live Class</span>
                <h3><?php echo htmlspecialchars($oc['class_name']); ?></h3>
                <div class="oc-subj"><?php echo htmlspecialchars(isset($oc['subject_name']) ? $oc['subject_name'] : 'General'); ?></div>
                <?php if (!empty($oc['description'])): ?><div class="oc-desc"><?php echo htmlspecialchars(substr($oc['description'], 0, 140)); ?></div><?php endif; ?>
                <div class="oc-meta">
                    <span><i class="fas fa-user"></i> <?php echo htmlspecialchars(isset($oc['teacher_name']) && $oc['teacher_name'] ? $oc['teacher_name'] : 'School Staff'); ?></span>
                    <?php if (!empty($oc['grade_name'])): ?><span><i class="fas fa-graduation-cap"></i> <?php echo htmlspecialchars($oc['grade_name']); ?></span><?php endif; ?>
                    <?php if (!empty($oc['schedule_day'])): ?><span><i class="fas fa-calendar"></i> <?php echo $oc['schedule_day']; ?><?php echo !empty($oc['schedule_time']) ? ' @ ' . date('h:i A', strtotime($oc['schedule_time'])) : ''; ?></span><?php endif; ?>
                    <span><i class="fas fa-globe"></i> <?php echo ucfirst(str_replace('_', ' ', isset($oc['meeting_platform']) ? $oc['meeting_platform'] : 'zoom')); ?></span>
                </div>
                <div class="oc-actions">
                    <?php if (!empty($oc['meeting_link'])): ?><a class="oc-btn join" href="<?php echo htmlspecialchars($oc['meeting_link']); ?>" target="_blank"><i class="fas fa-video"></i> Join Class</a><?php endif; ?>
                    <?php if (!empty($oc['recording_link'])): ?><a class="oc-btn video" href="<?php echo htmlspecialchars($oc['recording_link']); ?>" target="_blank"><i class="fas fa-play"></i> Recording</a><?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div style="text-align:center;padding:40px;color:var(--text-light);background:#fff;border-radius:12px;">
            <i class="fas fa-laptop" style="font-size:40px;opacity:.3;display:block;margin-bottom:10px;"></i>
            No active online classes right now. Check back soon!
        </div>
        <?php endif; ?>
    </div>
</section>

<section class="content-section" style="padding-top:0;">
    <div class="content-inner">
        <h2 class="sec-title"><i class="fas fa-file-alt"></i> Learning Materials</h2>
        <p class="sec-sub">Free study resources — notes, presentations, videos and practice assignments — available to everyone.</p>

        <?php if (count($materials) > 0): ?>
        <div class="cards-grid">
            <?php
            $type_icon = array('pdf'=>'fa-file-pdf','video'=>'fa-file-video','slides'=>'fa-file-powerpoint','document'=>'fa-file-word','link'=>'fa-link','assignment'=>'fa-tasks','quiz'=>'fa-clipboard-question','other'=>'fa-file');
            foreach ($materials as $m):
                $type = isset($m['material_type']) ? $m['material_type'] : 'other';
                $icon = isset($type_icon[$type]) ? $type_icon[$type] : 'fa-file';
            ?>
            <div class="ol-card" style="border-left-color:#0ea5e9;">
                <span class="oc-badge material"><i class="fas <?php echo $icon; ?>"></i> <?php echo $type; ?></span>
                <h3><?php echo htmlspecialchars($m['title']); ?></h3>
                <div class="oc-subj"><?php echo htmlspecialchars(isset($m['subject_name']) ? $m['subject_name'] : 'General'); ?></div>
                <?php if (!empty($m['description'])): ?><div class="oc-desc"><?php echo htmlspecialchars(substr($m['description'], 0, 120)); ?></div><?php endif; ?>
                <div class="oc-meta">
                    <span><i class="fas fa-user"></i> <?php echo htmlspecialchars(isset($m['teacher_name']) && $m['teacher_name'] ? $m['teacher_name'] : 'School'); ?></span>
                    <span><i class="fas fa-download"></i> <?php echo intval(isset($m['download_count']) ? $m['download_count'] : 0); ?> downloads</span>
                </div>
                <div class="oc-actions">
                    <?php if (!empty($m['file_path'])): ?><a class="oc-btn dl" href="<?php echo htmlspecialchars($m['file_path']); ?>" target="_blank"><i class="fas fa-download"></i> Download</a><?php endif; ?>
                    <?php if (!empty($m['external_link'])): ?><a class="oc-btn dl" href="<?php echo htmlspecialchars($m['external_link']); ?>" target="_blank"><i class="fas fa-external-link-alt"></i> Open</a><?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div style="text-align:center;padding:40px;color:var(--text-light);background:#fff;border-radius:12px;">
            <i class="fas fa-file-alt" style="font-size:40px;opacity:.3;display:block;margin-bottom:10px;"></i>
            No learning materials published yet.
        </div>
        <?php endif; ?>
    </div>
</section>

<section class="content-section" style="padding-top:0;">
    <div class="content-inner">
        <div class="cta-banner">
            <div>
                <h2>Ready to start learning?</h2>
                <p>Students and parents can enroll in classes, submit quizzes and track progress from their portal.</p>
            </div>
            <div class="cta-btns">
                <a href="student/login.php" class="cta-btn white"><i class="fas fa-user-graduate"></i> Student Login</a>
                <a href="parent/login.php" class="cta-btn ghost"><i class="fas fa-users"></i> Parent Login</a>
            </div>
        </div>
    </div>
</section>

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
            <a href="online_learning.php"><i class="fas fa-chevron-right"></i> Online Learning</a>
            <a href="index.php#portals"><i class="fas fa-chevron-right"></i> Portals</a>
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
    </div>
</footer>

</body>
</html>
