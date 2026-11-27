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

$student_count = 0; $teacher_count = 0; $class_count = 0;
$r1 = $conn->query("SELECT COUNT(*) as c FROM students WHERE status='active'");
if ($r1 && $row = $r1->fetch_assoc()) $student_count = intval($row['c']);
$r2 = $conn->query("SELECT COUNT(*) as c FROM teachers WHERE status='active'");
if ($r2 && $row = $r2->fetch_assoc()) $teacher_count = intval($row['c']);
$r3 = $conn->query("SELECT COUNT(*) as c FROM school_classes WHERE status='active'");
if ($r3 && $row = $r3->fetch_assoc()) $class_count = intval($row['c']);

$notice_list = array();
$r = $conn->query("SELECT * FROM notices WHERE status='active' ORDER BY created_at DESC LIMIT 5");
if ($r) {
    while ($row = $r->fetch_assoc()) $notice_list[] = $row;
}
if (empty($notice_list)) {
    $r = $conn->query("SELECT title, content, priority AS notice_type, publish_date AS created_at FROM announcements WHERE status='published' AND (expiry_date IS NULL OR expiry_date >= NOW()) ORDER BY is_pinned DESC, publish_date DESC LIMIT 5");
    if ($r) {
        while ($row = $r->fetch_assoc()) $notice_list[] = $row;
    }
}
if (empty($notice_list)) {
    $notice_list = array(
        array('title' => get_phrase('Welcome to') . ' ' . $school_name, 'content' => get_phrase('We are excited to welcome all students and parents to a new academic year filled with growth and achievement.'), 'notice_type' => 'general', 'created_at' => date('Y-m-d H:i:s')),
        array('title' => get_phrase('Mid-Term Examinations'), 'content' => get_phrase('Mid-term exams are scheduled for next month. Please check the exam timetable on your portals.'), 'notice_type' => 'exam', 'created_at' => date('Y-m-d H:i:s')),
        array('title' => get_phrase('Tuition Payment Reminder'), 'content' => get_phrase('All tuition fees are due by the end of the month. Payments can be made via Telebirr or at the cashier.'), 'notice_type' => 'finance', 'created_at' => date('Y-m-d H:i:s'))
    );
}

$event_list = array();
$r = $conn->query("SELECT * FROM school_events WHERE is_active = 1 AND (end_date IS NULL OR end_date >= CURDATE()) ORDER BY event_date ASC LIMIT 5");
if ($r) {
    while ($row = $r->fetch_assoc()) $event_list[] = $row;
}
if (empty($event_list)) {
    $event_list = array(
        array('title' => get_phrase('Annual Sports Day'), 'description' => get_phrase('Join us for a day of athletics, games and celebration at the school grounds.'), 'event_date' => date('Y-m-d', strtotime('+14 days')), 'event_time' => '09:00:00', 'location' => get_phrase('School Grounds'), 'color' => '#2563eb'),
        array('title' => get_phrase('Parent-Teacher Conference'), 'description' => get_phrase('Meet your child’s teachers to discuss academic progress and set goals for the term.'), 'event_date' => date('Y-m-d', strtotime('+21 days')), 'event_time' => '08:30:00', 'location' => get_phrase('Main Hall'), 'color' => '#7c3aed'),
        array('title' => get_phrase('Science & Innovation Fair'), 'description' => get_phrase('Students showcase their science projects and innovations to the school community.'), 'event_date' => date('Y-m-d', strtotime('+30 days')), 'event_time' => '10:00:00', 'location' => get_phrase('Science Block'), 'color' => '#059669')
    );
}

// --- Warka-style website features data ---
$conn->query("CREATE TABLE IF NOT EXISTS news_posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    slug VARCHAR(255) DEFAULT NULL,
    category VARCHAR(100) DEFAULT 'General',
    excerpt VARCHAR(500) DEFAULT NULL,
    content TEXT,
    image VARCHAR(500) DEFAULT NULL,
    author VARCHAR(150) DEFAULT 'School Administration',
    is_published TINYINT(1) DEFAULT 1,
    is_featured TINYINT(1) DEFAULT 0,
    views INT DEFAULT 0,
    published_at DATE DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_published (is_published),
    KEY idx_category (category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$conn->query("CREATE TABLE IF NOT EXISTS testimonials (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    role VARCHAR(150) DEFAULT NULL,
    message TEXT NOT NULL,
    avatar VARCHAR(255) DEFAULT NULL,
    rating TINYINT DEFAULT 5,
    is_published TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$latest_news = array();
$rn = $conn->query("SELECT * FROM news_posts WHERE is_published=1 ORDER BY published_at DESC, id DESC LIMIT 3");
if ($rn) { while ($row = $rn->fetch_assoc()) $latest_news[] = $row; }

$testimonial_list = array();
$rt = $conn->query("SELECT * FROM testimonials WHERE is_published=1 ORDER BY id DESC LIMIT 3");
if ($rt) { while ($row = $rt->fetch_assoc()) $testimonial_list[] = $row; }

// Sanitize text that may contain literal unicode escapes from stored data
if (!function_exists('hawwi_clean_text')) {
    function hawwi_clean_text($s) {
        return str_replace(
            array('\\u2019','\\u2018','\\u201C','\\u201D','\\u2013','\\u2014','u2019','u2018','u201C','u201D'),
            array('’','‘','“','”','–','—','’','‘','“','”'),
            (string)$s
        );
    }
}
foreach ($testimonial_list as $tk => $tv) {
    foreach (array('name','role','message') as $tf) {
        if (isset($tv[$tf])) $testimonial_list[$tk][$tf] = hawwi_clean_text($tv[$tf]);
    }
}
foreach ($notice_list as $nk => $nv) {
    foreach (array('title','content') as $nf) {
        if (isset($nv[$nf])) $notice_list[$nk][$nf] = hawwi_clean_text($nv[$nf]);
    }
}

// ---- Website Builder settings (with defaults) ----
$wbs_row = null;
$wbsr = $conn->query("SELECT * FROM website_builder WHERE id=1");
if ($wbsr && $wbsr->num_rows > 0) $wbs_row = $wbsr->fetch_assoc();
$wbs_defaults = array(
    'hero_badge' => 'Education Management System',
    'hero_title' => 'Welcome to',
    'hero_taglines' => "Education Management System\nE-Learning Platform\nSmart School Solution\nDigital Learning Hub",
    'hero_motto' => 'Empowering Minds, Shaping Futures',
    'about_overline' => 'About Us',
    'about_title' => 'Welcome to',
    'about_text1' => 'is a leading educational institution committed to providing world-class education. Our comprehensive management system ensures seamless coordination between students, parents, teachers, and administration.',
    'about_text2' => 'With modern facilities, dedicated staff, and innovative teaching methods, we prepare students for success in an ever-changing world. Our digital-first approach transforms traditional education into an engaging, efficient experience.',
    'about_features' => "Modern Curriculum\nExpert Teachers\nDigital Learning\nSafe Environment\nOnline Payments\nReal-time Reports",
    'theme_primary' => '#2563eb',
    'theme_accent' => '#f97316',
    'show_hero' => 1,
    'show_stats' => 1,
    'show_about' => 1,
    'custom_css' => '',
);
$wbs = array();
foreach ($wbs_defaults as $k => $v) {
    $wbs[$k] = ($wbs_row && array_key_exists($k, $wbs_row) && $wbs_row[$k] !== '' && $wbs_row[$k] !== null) ? $wbs_row[$k] : $v;
}
$wbs_about_features = array_values(array_filter(array_map('trim', explode("\n", str_replace("\r", "", $wbs['about_features'])))));
if (empty($wbs_about_features)) $wbs_about_features = explode("\n", $wbs_defaults['about_features']);
$wbs_taglines = array_values(array_filter(array_map('trim', explode("\n", str_replace("\r", "", $wbs['hero_taglines'])))));
if (empty($wbs_taglines)) $wbs_taglines = explode("\n", $wbs_defaults['hero_taglines']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script>
    /* If opened from disk (file://), jump to the live HTTP site so PHP/DB work */
    (function () {
        if (location.protocol === 'file:') {
            var p = location.pathname.replace(/^.*[\/\\]xampp[\/\\]htdocs[\/\\]/i, '');
            location.replace('http://localhost/' + p + location.hash);
        }
    })();
    </script>
    <title><?php echo $school_name; ?> — <?php echo get_phrase('Education Management System'); ?></title>
    <link rel="icon" href="<?php echo $school_logo; ?>" type="image/png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root {
            --primary: <?php echo htmlspecialchars($wbs['theme_primary']); ?>;
            --primary-light: <?php echo htmlspecialchars($wbs['theme_primary']); ?>b3;
            --primary-dark: <?php echo htmlspecialchars($wbs['theme_primary']); ?>cc;
            --accent: <?php echo htmlspecialchars($wbs['theme_accent']); ?>;
            --accent-light: <?php echo htmlspecialchars($wbs['theme_accent']); ?>b3;
            --accent-dark: <?php echo htmlspecialchars($wbs['theme_accent']); ?>cc;
            --footer-bg: #1e293b;
            --text: #4a5568;
            --text-light: #718096;
            --text-muted: #94a3b8;
            --bg: #dbeafe;
            --bg-light: rgba(219,234,254,0.5);
            --bg-section: #bfdbfe;
            --border: rgba(0,0,0,0.06);
            --shadow: 0 4px 20px rgba(0,0,0,0.06);
            --shadow-md: 0 4px 25px rgba(0,0,0,0.08);
            --shadow-lg: 0 8px 40px rgba(0,0,0,0.1);
            --radius: 12px;
            --radius-sm: 8px;
            --transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }
        <?php if (trim((string)$wbs['custom_css']) !== ''): ?>
        /* Website Builder Custom CSS */
        <?php echo $wbs['custom_css']; ?>
        <?php endif; ?>
        *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
        html { scroll-behavior:smooth; scroll-padding-top:80px; }
        body { font-family:'Inter',sans-serif; color:#4a5568; background:#f0f4ff; overflow-x:hidden; position:relative; }
        body::before { content:''; position:fixed; inset:0; background:radial-gradient(ellipse 80% 60% at 20% 10%,rgba(37,99,235,0.05),transparent),radial-gradient(ellipse 60% 50% at 80% 90%,rgba(249,115,22,0.03),transparent); pointer-events:none; z-index:0; }
        body > * { position:relative; z-index:1; }
        a { text-decoration:none; }

        /*   HEADER   */
        #header {
            position:fixed; top:0; left:0; right:0; z-index:999;
            background:rgba(255,255,255,0.95); backdrop-filter:blur(12px);
            -webkit-backdrop-filter:blur(12px);
            border-bottom:1px solid rgba(0,0,0,0.06);
            transition:var(--transition);
        }
        #header.scrolled {
            box-shadow:0 4px 30px rgba(0,0,0,0.06);
            background:rgba(255,255,255,0.98);
        }
        .header-inner {
            max-width:none; margin:0; padding:0 28px; height:70px;
            display:flex; align-items:center; justify-content:space-between; gap:16px;
        }
        .nav-brand { display:flex; align-items:center; gap:11px; text-decoration:none; min-width:0; }
        .nav-brand-badge {
            position:relative; width:46px; height:46px; flex-shrink:0; border-radius:13px;
            display:flex; align-items:center; justify-content:center;
            background:linear-gradient(135deg,#2563eb,#4f46e5);
            box-shadow:0 6px 18px rgba(37,99,235,0.25), inset 0 0 0 2px rgba(255,255,255,0.22);
            transition:var(--transition); overflow:visible;
        }
        .nav-brand-badge::before {
            content:''; position:absolute; inset:-3px; border-radius:16px; z-index:-1;
            background:conic-gradient(from 0deg, var(--primary), var(--accent), #ec4899, var(--primary));
            animation:ringSpin 9s linear infinite;
        }
        .nav-brand-badge img { height:38px; width:38px; border-radius:9px; object-fit:cover; position:relative; z-index:1; }
        .nav-brand:hover .nav-brand-badge { transform:rotate(-6deg) scale(1.06); }
        .nav-brand-text { display:flex; flex-direction:column; line-height:1.05; }
        .nav-brand-text .brand-name {
            font-size:1.28rem; font-weight:900; color:var(--primary); letter-spacing:0.2px; line-height:1.1;
        }
        .nav-brand-text .brand-tag {
            font-size:0.6rem; font-weight:700; text-transform:uppercase; letter-spacing:1.2px;
            color:var(--accent); margin-top:2px;
        }
        .nav-center { display:flex; align-items:center; gap:0; list-style:none; }
        .nav-center > li { position:relative; }
        .nav-center > li > a {
            display:flex; align-items:center; gap:4px;
            padding:7px 12px; color:#4a5568; font-size:14px;
            font-weight:500; border-radius:var(--radius-sm); transition:var(--transition);
        }
        .nav-center > li > a:hover { color:var(--primary); background:rgba(37,99,235,0.08); }

        /*   Portal Dropdown   */
        .portal-dropdown-wrap { position:relative; }
        .portal-dropdown {
            position:absolute; top:calc(100% + 8px); left:50%; transform:translateX(-50%);
            background:#ffffff; border-radius:var(--radius); padding:16px;
            box-shadow:0 12px 40px rgba(0,0,0,0.12); border:1px solid #e2e8f0;
            width:260px; opacity:0; visibility:hidden;
            transition:opacity 0.25s, transform 0.25s, visibility 0.25s;
            transform:translateX(-50%) translateY(8px); z-index:100;
        }
        .portal-dropdown-wrap:hover .portal-dropdown,
        .portal-dropdown-wrap.open .portal-dropdown {
            opacity:1; visibility:visible;
            transform:translateX(-50%) translateY(0);
        }
        .portal-dropdown::before {
            content:''; position:absolute; top:-8px; left:50%; transform:translateX(-50%) rotate(45deg);
            width:14px; height:14px; background:#ffffff; border:1px solid #e2e8f0;
            border-bottom:0; border-right:0;
        }
        .portal-dd-title {
            font-size:13px; font-weight:700; color:#4a5568;
            margin-bottom:10px; padding-bottom:8px; border-bottom:1px solid #e2e8f0;
            display:flex; align-items:center; gap:6px;
        }
        .portal-dd-title i { color:var(--primary); }
        .portal-dd-group { margin-bottom:8px; }
        .portal-dd-label {
            font-size:10px; font-weight:700; color:#64748b;
            text-transform:uppercase; letter-spacing:1.2px; padding:4px 0;
        }
        .portal-dd-item {
            display:flex; align-items:center; gap:10px; padding:8px 10px;
            border-radius:8px; font-size:13px; font-weight:500; color:#718096;
            text-decoration:none; transition:all 0.2s; cursor:pointer;
        }
        .portal-dd-item:hover {
            background:rgba(37,99,235,0.08); color:var(--primary); transform:translateX(3px);
        }
        .portal-dd-item i { width:18px; text-align:center; font-size:14px; }
        .nav-right { display:flex; align-items:center; gap:12px; }
        .nav-phone {
            display:flex; align-items:center; gap:7px; background:linear-gradient(135deg,var(--accent),var(--accent-dark));
            color:#fff; padding:9px 18px; border-radius:var(--radius-sm); font-weight:600;
            font-size:13px; transition:var(--transition); letter-spacing:0.3px;
        }
        .nav-phone:hover { transform:translateY(-1px); box-shadow:0 4px 15px rgba(249,145,52,0.4); color:#fff; }
        .btn-login {
            display:inline-flex; align-items:center; gap:8px; padding:11px 26px;
            background:linear-gradient(135deg,var(--primary),var(--primary-dark));
            color:#fff; border-radius:var(--radius-sm); font-weight:700; font-size:15px;
            transition:var(--transition); border:none; cursor:pointer;
            box-shadow:0 3px 12px rgba(40,56,149,0.25);
            letter-spacing:0.3px;
        }
        .btn-login:hover {
            transform:translateY(-2px); box-shadow:0 8px 25px rgba(40,56,149,0.4); color:#fff;
            background:linear-gradient(135deg,var(--primary-dark),#1e3a8a);
        }
        .btn-login i { font-size:14px; }
        .mobile-toggle {
            display:none; background:none; border:none; font-size:22px;
            color:#4a5568; cursor:pointer; padding:8px; border-radius:var(--radius-sm);
            transition:var(--transition);
        }
        .mobile-toggle:hover { background:rgba(37,99,235,0.08); }
        
        /*   HERO   */
        #hero {
            width:100%; height:auto; min-height:520px;
            background:linear-gradient(135deg, rgba(37,99,235,0.1) 0%, rgba(59,130,246,0.06) 40%, rgba(219,234,254,0.5) 100%),
                        url('1.jpg') center center / cover no-repeat fixed;
            position:relative; display:flex; align-items:center;
            padding:64px 0 36px; overflow:hidden;
        }
        .hero-particles {
            position:absolute; inset:0; z-index:1; overflow:hidden; pointer-events:none;
        }
        .particle {
            position:absolute; border-radius:50%; opacity:0.08;
            animation:floatParticle linear infinite;
        }
        .particle:nth-child(1) { width:80px; height:80px; background:rgba(59,130,246,0.12); top:10%; left:5%; animation-duration:18s; }
        .particle:nth-child(2) { width:40px; height:40px; background:var(--accent); top:60%; left:15%; animation-duration:22s; animation-delay:-4s; }
        .particle:nth-child(3) { width:120px; height:120px; background:rgba(59,130,246,0.12); top:20%; right:10%; animation-duration:25s; animation-delay:-8s; }
        .particle:nth-child(4) { width:60px; height:60px; background:var(--primary-light); top:70%; right:20%; animation-duration:20s; animation-delay:-3s; }
        .particle:nth-child(5) { width:30px; height:30px; background:rgba(59,130,246,0.12); top:40%; left:50%; animation-duration:16s; animation-delay:-6s; }
        .particle:nth-child(6) { width:50px; height:50px; background:var(--accent); top:80%; left:70%; animation-duration:24s; animation-delay:-10s; }
        .particle:nth-child(7) { width:90px; height:90px; background:rgba(59,130,246,0.12); top:5%; left:60%; animation-duration:19s; animation-delay:-2s; }
        .particle:nth-child(8) { width:35px; height:35px; background:var(--primary-light); top:50%; left:80%; animation-duration:21s; animation-delay:-7s; }
        @keyframes floatParticle {
            0% { transform:translateY(0) translateX(0) scale(1); }
            25% { transform:translateY(-30px) translateX(20px) scale(1.1); }
            50% { transform:translateY(-15px) translateX(-15px) scale(0.95); }
            75% { transform:translateY(-40px) translateX(10px) scale(1.05); }
            100% { transform:translateY(0) translateX(0) scale(1); }
        }
        .hero-container {
            max-width:1280px; margin:0 auto; padding:40px 24px; position:relative; z-index:2;
            display:flex; align-items:center; justify-content:space-between; gap:44px; width:100%;
        }
        .hero-content { flex:1 1 520px; max-width:600px; text-align:left; }
        .hero-badge {
            display:inline-flex; align-items:center; gap:8px; padding:7px 16px;
            background:rgba(37,99,235,0.08); backdrop-filter:blur(8px);
            border:1px solid rgba(37,99,235,0.15); border-radius:50px;
            color:var(--accent); font-size:12.5px; font-weight:500;
            margin-bottom:14px; letter-spacing:0.5px;
        }
        .hero-badge i { font-size:11px; }
        /*   HERO LOGO — decorative emblem   */
        .hero-logo {
            position:relative; width:96px; height:96px; margin-bottom:18px;
            display:flex; align-items:center; justify-content:center;
            animation:heroLogoFloat 5s ease-in-out infinite;
        }
        .hero-logo img {
            width:64px; height:64px; border-radius:20px; object-fit:cover; position:relative; z-index:3;
            box-shadow:0 12px 30px rgba(37,99,235,0.3);
            border:3px solid #ffffff;
        }
        .hero-logo-ring {
            position:absolute; inset:0; border-radius:50%; z-index:1;
            background:conic-gradient(from 0deg, var(--primary), var(--accent), #ec4899, #8b5cf6, var(--primary));
            animation:ringSpin 8s linear infinite;
            box-shadow:0 0 40px rgba(37,99,235,0.35);
        }
        .hero-logo-ring::after {
            content:''; position:absolute; inset:4px; border-radius:50%;
            background:#ffffff; z-index:1;
        }
        .hero-logo-orbit {
            position:absolute; border:1.5px dashed rgba(37,99,235,0.35); border-radius:50%; z-index:2;
        }
        .hero-logo-orbit.orbit-a { inset:10px; }
        .hero-logo-orbit.orbit-b { inset:-10px; animation:orbitSpin 14s linear infinite reverse; }
        .hero-logo-dot {
            position:absolute; width:10px; height:10px; border-radius:50%; z-index:4;
            background:linear-gradient(135deg, var(--accent), #ec4899);
            box-shadow:0 0 12px rgba(249,115,22,0.7);
        }
        .hero-logo-dot.dot-a { top:-4px; left:50%; transform:translateX(-50%); }
        .hero-logo-dot.dot-b { bottom:2px; left:-4px; background:linear-gradient(135deg, var(--primary), #8b5cf6); box-shadow:0 0 12px rgba(37,99,235,0.7); }
        .hero-logo-dot.dot-c { bottom:-2px; right:-2px; background:linear-gradient(135deg,#ec4899,var(--accent)); }
        @keyframes heroLogoFloat { 0%,100%{ transform:translateY(0); } 50%{ transform:translateY(-8px); } }
        @keyframes orbitSpin { to { transform:rotate(360deg); } }
        @keyframes heroLogoIn { from{ opacity:0; transform:scale(0.6) translateY(24px); } to{ opacity:1; transform:scale(1) translateY(0); } }
        .hero-content .hero-logo { animation:heroLogoIn 0.9s cubic-bezier(0.22,1,0.36,1) 0.2s both; }
        .hero-content .hero-logo img, .hero-content .hero-logo .hero-logo-ring,
        .hero-content .hero-logo .hero-logo-orbit { animation-play-state:running; }
        .hero-content h1 {
            font-size:50px; font-weight:900; color:#4a5568; line-height:1.08;
            margin-bottom:12px; letter-spacing:-0.5px;
        }
        .hero-content h1 .highlight {
            background:linear-gradient(135deg, var(--accent), var(--accent-light));
            -webkit-background-clip:text; -webkit-text-fill-color:transparent;
            background-clip:text;
        }
        .hero-content .tagline {
            font-size:20px; color:#718096; margin-bottom:8px;
            font-weight:400; letter-spacing:0.3px;
        }
        .hero-content .motto {
            font-size:16px; color:var(--accent); font-style:italic;
            margin-bottom:36px; font-weight:400;
        }
        .hero-actions { display:flex; gap:14px; flex-wrap:wrap; justify-content:flex-start; }

        /*   HERO VISUAL — animated 1.jpg showcase   */
        .hero-visual {
            flex:0 0 460px; position:relative; perspective:1000px;
            animation:heroIn 1.1s cubic-bezier(0.22,1,0.36,1) 0.45s both;
        }
        .hero-visual-frame {
            position:relative; border-radius:28px; overflow:hidden;
            transform-style:preserve-3d;
            transition:transform 0.25s ease-out, box-shadow 0.4s ease;
            box-shadow:0 30px 60px -18px rgba(15,23,42,0.35), 0 12px 28px rgba(37,99,235,0.18);
            animation:heroFloat 7s ease-in-out infinite;
        }
        .hero-visual-frame::before {
            content:''; position:absolute; inset:-3px; border-radius:31px; z-index:-1;
            background:conic-gradient(from 0deg, #2563eb, #f59e0b, #ec4899, #8b5cf6, #2563eb);
            animation:ringSpin 8s linear infinite;
        }
        .hero-visual-frame img {
            display:block; width:100%; height:520px; object-fit:cover; border-radius:28px;
            transition:transform 0.6s cubic-bezier(0.22,1,0.36,1);
        }
        .hero-visual-frame::after {
            content:''; position:absolute; inset:0; border-radius:28px;
            background:linear-gradient(200deg, rgba(37,99,235,0.16) 0%, rgba(15,23,42,0) 42%);
            pointer-events:none;
        }
        .hero-visual:hover .hero-visual-frame { animation-play-state:paused; }
        .hero-visual:hover .hero-visual-frame img { transform:scale(1.06); }
        .hero-visual-chip {
            position:absolute; z-index:3; display:inline-flex; align-items:center; gap:9px;
            padding:11px 17px; border-radius:16px; font-size:13px; font-weight:700; color:#0f172a;
            background:rgba(255,255,255,0.92); backdrop-filter:blur(10px);
            box-shadow:0 10px 26px rgba(15,23,42,0.16), inset 0 0 0 1px rgba(255,255,255,0.7);
            white-space:nowrap;
        }
        .hero-visual-chip i {
            width:32px; height:32px; border-radius:10px; display:inline-flex;
            align-items:center; justify-content:center; color:#fff; font-size:14px;
        }
        .hero-chip-students { top:22px; left:-34px; animation:chipFloatA 5s ease-in-out infinite; }
        .hero-chip-students i { background:linear-gradient(135deg,#2563eb,#3b82f6); }
        .hero-chip-teachers { bottom:64px; right:-38px; animation:chipFloatB 6s ease-in-out infinite 0.8s; }
        .hero-chip-teachers i { background:linear-gradient(135deg,#f59e0b,#f97316); }
        .hero-chip-quality { top:44%; left:-52px; animation:chipFloatB 5.6s ease-in-out infinite 1.6s; font-size:12.5px; }
        .hero-chip-quality i { background:linear-gradient(135deg,#059669,#10b981); width:28px; height:28px; font-size:12px; }
        .hero-visual-ring {
            position:absolute; z-index:2; border-radius:50%;
            border:2px dashed rgba(37,99,235,0.35);
            animation:ringPulse 4.5s ease-in-out infinite;
        }
        .hero-ring-a { width:120px; height:120px; top:-46px; right:34px; }
        .hero-ring-b { width:70px; height:70px; bottom:-24px; left:56px; animation-delay:1.2s; }
        @keyframes heroFloat {
            0%,100% { transform:translateY(0) rotate(0deg); }
            50% { transform:translateY(-14px) rotate(-0.6deg); }
        }
        @keyframes ringSpin {
            to { transform:rotate(360deg); }
        }
        @keyframes ringPulse {
            0%,100% { transform:scale(1); opacity:0.75; }
            50% { transform:scale(1.18); opacity:0.3; }
        }
        @keyframes chipFloatA {
            0%,100% { transform:translateY(0); }
            50% { transform:translateY(-10px); }
        }
        @keyframes chipFloatB {
            0%,100% { transform:translateY(0); }
            50% { transform:translateY(9px); }
        }
        .btn-hero {
            padding:14px 32px; border-radius:var(--radius-sm); font-size:14px; font-weight:600;
            display:inline-flex; align-items:center; gap:9px; cursor:pointer; border:none;
            transition:var(--transition); letter-spacing:0.5px; text-transform:uppercase;
        }
        .btn-hero-primary {
            background:linear-gradient(135deg,var(--accent),var(--accent-dark));
            color:#fff; box-shadow:0 4px 20px rgba(245,158,11,0.35);
        }
        .btn-hero-primary:hover { transform:translateY(-3px); box-shadow:0 8px 30px rgba(245,158,11,0.5); color:#fff; }
        .btn-hero-outline {
            background:transparent; color:#4a5568;
            border:2px solid rgba(0,0,0,0.2);
        }
        .btn-hero-outline:hover { border-color:var(--primary); background:rgba(37,99,235,0.08); transform:translateY(-3px); color:var(--primary); }

        /*   STATS   */
        .stats-section {
            background:#bfdbfe; backdrop-filter:blur(24px); padding:0; margin-top:-1px;
            box-shadow:0 4px 30px rgba(0,0,0,0.04);
            position:relative; z-index:3;
            border-top:1px solid rgba(0,0,0,0.04);
            border-bottom:1px solid rgba(0,0,0,0.04);
        }
        .stats-grid {
            max-width:1100px; margin:0 auto; padding:40px 24px;
            display:grid; grid-template-columns:repeat(3,1fr); gap:0;
        }
        .stat-box {
            text-align:center; padding:20px 20px; position:relative;
        }
        .stat-box:not(:last-child)::after {
            content:''; position:absolute; right:0; top:25%; height:50%;
            width:1px; background:rgba(0,0,0,0.08);
        }
        .stat-icon {
            width:64px; height:64px; border-radius:50%; display:inline-flex;
            align-items:center; justify-content:center; margin-bottom:14px;
            font-size:24px; color:#fff; transition:var(--transition);
        }
        .stat-icon.students { background:linear-gradient(135deg,var(--primary),var(--primary-light)); }
        .stat-icon.teachers { background:linear-gradient(135deg,var(--accent),var(--accent-light)); }
        .stat-icon.classes { background:linear-gradient(135deg,#10b981,#34d399); }
        .stat-box .stat-num {
            font-size:42px; font-weight:800; color:#4a5568;
            display:block; line-height:1.1; margin-bottom:4px;
        }
        .stat-box .stat-label {
            font-size:14px; color:#718096; font-weight:500;
            text-transform:uppercase; letter-spacing:1px;
        }

        /*   SECTION TITLES   */
        .section-header { text-align:center; padding-bottom:48px; }
        .section-header .overline {
            display:inline-block; font-size:13px; font-weight:600; color:var(--accent);
            text-transform:uppercase; letter-spacing:2px; margin-bottom:10px;
        }
        .section-header h2 {
            font-size:36px; font-weight:800; color:#4a5568; margin-bottom:14px;
            line-height:1.2;
        }
        .section-header h2 span { color:var(--primary); }
        .section-header p {
            font-size:16px; color:#718096; max-width:600px; margin:0 auto;
            line-height:1.7;
        }
        .section-divider {
            width:50px; height:4px; border-radius:2px;
            background:linear-gradient(135deg,var(--primary),var(--accent));
            margin:16px auto 0;
        }

        /*   FEATURES   */
        .features { padding:28px 0; background:var(--bg-light); }
        .features-grid {
            max-width:1200px; margin:0 auto; padding:0 24px;
            display:grid; grid-template-columns:1fr 1fr; gap:28px;
        }
        .feature-card {
            padding:32px; border-radius:var(--radius); background:#ffffff;
            backdrop-filter:blur(24px); border:1px solid rgba(0,0,0,0.06); transition:var(--transition);
            display:flex; gap:22px; align-items:flex-start; cursor:pointer;
            position:relative; overflow:hidden;
            transform:perspective(800px) rotateY(0) rotateX(0);
        }
        .feature-card::before {
            content:''; position:absolute; top:0; left:0; width:4px; height:0;
            background:linear-gradient(180deg,var(--primary),var(--accent));
            transition:height 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }
        .feature-card:hover::before { height:100%; }
        .feature-card:hover {
            transform:perspective(800px) rotateY(-2deg) rotateX(1deg) translateY(-4px);
            box-shadow:var(--shadow-md); border-color:rgba(37,99,235,0.2);
        }
        .feature-icon-wrap {
            flex-shrink:0; width:60px; height:60px; border-radius:var(--radius);
            display:flex; align-items:center; justify-content:center;
            background:linear-gradient(135deg, rgba(37,99,235,0.12), rgba(59,130,246,0.08));
            transition:var(--transition);
        }
        .feature-card:hover .feature-icon-wrap {
            background:linear-gradient(135deg,var(--primary),var(--primary-light));
        }
        .feature-icon-wrap i { font-size:24px; color:var(--primary-light); transition:var(--transition); }
        .feature-card:hover .feature-icon-wrap i { color:#fff; }
        .feature-card h4 { font-size:17px; font-weight:700; margin-bottom:8px; color:#4a5568; }
        .feature-card p { font-size:14px; color:#718096; line-height:1.7; margin:0; }

        /*   PAYMENT CHANNELS   */
        .payment-section {
            padding:50px 0; background:linear-gradient(135deg,#2563eb,#3b82f6,#60a5fa);
            color:#fff; position:relative; overflow:hidden;
        }
        .payment-section::before {
            content:''; position:absolute; inset:0;
            background:url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" width="60" height="60"><circle cx="30" cy="30" r="1.5" fill="rgba(255,255,255,0.08)"/></svg>');
        }
        .payment-section .section-header h2 { color:#fff; }
        .payment-section .section-header p { color:rgba(255,255,255,0.85); }
        .channels-grid {
            max-width:1200px; margin:0 auto; padding:0 24px;
            display:grid; grid-template-columns:repeat(4,1fr); gap:24px;
            position:relative; z-index:1;
        }
        .channel-card {
            text-align:center; padding:36px 24px; background:rgba(255,255,255,0.07);
            border-radius:var(--radius); border:1px solid rgba(255,255,255,0.1);
            transition:var(--transition); backdrop-filter:blur(4px);
        }
        .channel-card:hover {
            background:rgba(255,255,255,0.14); transform:translateY(-6px);
            box-shadow:0 12px 40px rgba(0,0,0,0.25);
        }
        .channel-icon {
            width:72px; height:72px; border-radius:50%; margin:0 auto 18px;
            background:rgba(255,255,255,0.1); display:flex; align-items:center;
            justify-content:center; font-size:28px; transition:var(--transition);
        }
        .channel-card:hover .channel-icon { background:var(--accent); transform:scale(1.1); }
        .channel-card h4 { font-size:17px; font-weight:700; margin-bottom:8px; }
        .channel-card p { font-size:13px; color:rgba(255,255,255,0.65); margin:0; line-height:1.6; }

        /*   ABOUT   */
        .about { padding:50px 0; }
        .about-inner {
            max-width:1200px; margin:0 auto; padding:0 24px;
            display:grid; grid-template-columns:1fr 1fr; gap:60px; align-items:center;
        }
        .about-text .overline {
            display:inline-block; font-size:13px; font-weight:600; color:var(--accent);
            text-transform:uppercase; letter-spacing:2px; margin-bottom:10px;
        }
        .about-text h2 {
            font-size:34px; font-weight:800; color:#4a5568; margin-bottom:20px; line-height:1.2;
        }
        .about-text h2 span { color:var(--primary-light); }
        .about-text p {
            font-size:15px; color:#718096; line-height:1.8; margin-bottom:16px;
        }
        .about-features { display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-top:28px; }
        .about-feat {
            display:flex; align-items:center; gap:11px; padding:13px 16px;
            background:rgba(255,255,255,0.5); border-radius:var(--radius-sm);
            border:1px solid rgba(0,0,0,0.06); transition:var(--transition);
        }
        .about-feat:hover { border-color:rgba(37,99,235,0.2); background:rgba(37,99,235,0.06); transform:translateX(4px); }
        .about-feat i { color:var(--primary); font-size:16px; flex-shrink:0; }
        .about-feat span { font-size:14px; font-weight:500; color:#4a5568; }
        .about-image {
            border-radius:var(--radius); overflow:hidden; box-shadow:var(--shadow-lg);
            position:relative;
        }
        .about-image::after {
            content:''; position:absolute; inset:0;
            border:2px solid rgba(37,99,235,0.15); border-radius:var(--radius);
        }
        .about-image img { width:100%; height:auto; display:block; transition:transform 0.6s; }
        .about-image:hover img { transform:scale(1.03); }

        /*   Gallery   */
        .gallery-section { padding:50px 0; background:var(--bg-light); }
        .gallery-grid {
            max-width:1200px; margin:0 auto; padding:0 20px;
            display:grid;
            grid-template-columns:repeat(4,1fr);
            grid-auto-rows:200px;
            gap:14px;
        }
        .gallery-item {
            position:relative; border-radius:14px; overflow:hidden;
            cursor:pointer;
            box-shadow:0 4px 20px rgba(0,0,0,0.08);
            transition:all 0.4s cubic-bezier(.25,.8,.25,1);
        }
        .gallery-item:hover { transform:translateY(-6px) scale(1.01); box-shadow:0 14px 40px rgba(0,0,0,0.12); }
        .gallery-item-wide { grid-column:span 2; }
        .gallery-item-tall { grid-row:span 2; }
        .gallery-item-featured { grid-column:span 2; grid-row:span 2; }
        .gallery-item img {
            width:100%; height:100%; object-fit:cover;
            transition:transform 0.6s cubic-bezier(.25,.8,.25,1);
        }
        .gallery-item:hover img { transform:scale(1.08); }
        .gallery-overlay {
            position:absolute; bottom:0; left:0; right:0;
            background:linear-gradient(transparent 0%, rgba(0,0,0,0.7) 100%);
            padding:50px 16px 16px; color:#fff;
            display:flex; align-items:center; gap:8px;
            opacity:0; transition:all 0.35s ease;
            transform:translateY(10px);
        }
        .gallery-item:hover .gallery-overlay { opacity:1; transform:translateY(0); }
        .gallery-overlay i { font-size:18px; color:var(--accent); }
        .gallery-overlay span { font-size:13px; font-weight:600; }

        /* Colored accent overlays for variety */
        .gallery-item-accent-1::after {
            content:''; position:absolute; inset:0;
            background:linear-gradient(135deg, rgba(40,56,149,0.35), transparent 60%);
            transition:opacity 0.3s; pointer-events:none; z-index:1;
        }
        .gallery-item-accent-1:hover::after { opacity:0; }
        .gallery-item-accent-2::after {
            content:''; position:absolute; inset:0;
            background:linear-gradient(135deg, rgba(249,145,52,0.3), transparent 60%);
            transition:opacity 0.3s; pointer-events:none; z-index:1;
        }
        .gallery-item-accent-2:hover::after { opacity:0; }
        .gallery-item-accent-3::after {
            content:''; position:absolute; inset:0;
            background:linear-gradient(135deg, rgba(16,185,129,0.3), transparent 60%);
            transition:opacity 0.3s; pointer-events:none; z-index:1;
        }
        .gallery-item-accent-3:hover::after { opacity:0; }
        .gallery-tag {
            position:absolute; top:12px; left:12px; z-index:2;
            background:rgba(15,32,53,0.85); color:var(--primary-light);
            padding:4px 12px; border-radius:50px; font-size:11px; font-weight:700;
            backdrop-filter:blur(4px); transition:var(--transition);
            border:1px solid rgba(255,255,255,0.08);
        }
        .gallery-item:hover .gallery-tag { background:var(--accent); color:#fff; }
        .gallery-count-badge {
            position:absolute; inset:0; z-index:2;
            background:linear-gradient(135deg, rgba(10,30,61,0.88), rgba(30,64,175,0.85));
            display:flex; flex-direction:column; align-items:center; justify-content:center;
            color:#fff; border-radius:14px; transition:var(--transition);
        }
        .gallery-count-badge .count-num { font-size:42px; font-weight:900; line-height:1; }
        .gallery-count-badge .count-label { font-size:13px; font-weight:500; opacity:0.8; margin-top:4px; }

        /*   PORTALS   */
        .portals { padding:50px 0; background:var(--bg-light); }
        .portals-grid-wrap {
            max-width:1100px; margin:0 auto; padding:0 24px;
        }
        .portals-grid {
            display:grid; grid-template-columns:repeat(4,1fr); gap:16px;
        }
        .portal-card {
            display:flex; flex-direction:column; align-items:center; text-align:center;
            padding:28px 16px 22px; background:#ffffff; border-radius:var(--radius);
            border:1px solid rgba(0,0,0,0.06); text-decoration:none;
            transition:all 0.35s cubic-bezier(.25,.8,.25,1);
            position:relative; overflow:hidden;
            backdrop-filter:blur(12px);
        }
        .portal-card::before {
            content:''; position:absolute; top:0; left:0; right:0; height:4px;
            background:var(--pc, var(--primary));
            transition:height 0.3s;
        }
        .portal-card:hover::before { height:6px; }
        .portal-card:hover {
            transform:translateY(-6px); box-shadow:0 12px 30px rgba(0,0,0,0.08);
            border-color:rgba(37,99,235,0.2);
        }
        .portal-card-icon {
            width:56px; height:56px; border-radius:50%;
            display:flex; align-items:center; justify-content:center;
            background:color-mix(in srgb, var(--pc) 10%, transparent);
            margin-bottom:14px; transition:all 0.3s;
        }
        .portal-card:hover .portal-card-icon {
            background:var(--pc); transform:scale(1.1);
        }
        .portal-card-icon i {
            font-size:22px; color:var(--pc); transition:color 0.3s;
        }
        .portal-card:hover .portal-card-icon i { color:#fff; }
        .portal-card h4 {
            font-size:15px; font-weight:700; color:#4a5568; margin-bottom:4px;
        }
        .portal-card p {
            font-size:12px; color:#718096; margin:0; line-height:1.4;
        }
        .portal-card-arrow {
            position:absolute; bottom:12px; right:12px;
            width:28px; height:28px; border-radius:50%;
            display:flex; align-items:center; justify-content:center;
            background:rgba(0,0,0,0.04); color:#94a3b8;
            font-size:11px; transition:all 0.3s;
        }
        .portal-card:hover .portal-card-arrow {
            background:var(--pc); color:#fff; transform:translateX(3px);
        }

        /*   NEW FEATURES   */
        .new-features {
            padding:50px 0;
            background:linear-gradient(180deg, #bfdbfe, rgba(191,219,254,0.5));
        }
        .new-features-grid {
            max-width:1100px; margin:0 auto; padding:0 24px;
            display:grid; grid-template-columns:repeat(4,1fr); gap:24px;
        }
        .nf-card {
            text-align:center; padding:36px 20px; background:#ffffff;
            border-radius:var(--radius); position:relative;
            transition:var(--transition); overflow:hidden;
            backdrop-filter:blur(12px); border:1px solid rgba(0,0,0,0.06);
        }
        .nf-card::before {
            content:''; position:absolute; inset:0; border-radius:var(--radius);
            padding:2px; background:linear-gradient(135deg,var(--primary),var(--accent),var(--primary-light));
            -webkit-mask:linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
            -webkit-mask-composite:xor; mask-composite:exclude;
            opacity:0; transition:opacity 0.4s;
        }
        .nf-card:hover::before { opacity:1; }
        .nf-card:hover { transform:translateY(-6px); box-shadow:var(--shadow-md); }
        .nf-icon {
            font-size:36px; margin-bottom:16px; display:block;
        }
        .nf-card h4 { font-size:16px; font-weight:700; color:#4a5568; margin-bottom:8px; }
        .nf-card p { font-size:13px; color:#718096; line-height:1.6; margin:0; }

        /*   CONTACT   */
        .contact { padding:50px 0; }
        .contact-grid {
            max-width:1100px; margin:0 auto; padding:0 24px;
            display:grid; grid-template-columns:repeat(3,1fr); gap:28px;
        }
        .contact-card {
            padding:36px 28px; background:#ffffff; border-radius:var(--radius);
            text-align:center; transition:var(--transition); border:1px solid rgba(0,0,0,0.06);
            backdrop-filter:blur(12px);
        }
        .contact-card:hover {
            box-shadow:var(--shadow-md); transform:translateY(-4px);
            border-color:rgba(37,99,235,0.2);
        }
        .contact-icon {
            width:60px; height:60px; border-radius:50%; display:inline-flex;
            align-items:center; justify-content:center; font-size:22px;
            color:var(--primary); background:rgba(37,99,235,0.08);
            margin-bottom:18px; transition:var(--transition);
        }
        .contact-card:hover .contact-icon { background:var(--primary); color:#fff; transform:scale(1.1); }
        .contact-card h4 { font-size:17px; font-weight:700; color:#4a5568; margin-bottom:8px; }
        .contact-card p { font-size:14px; color:#718096; margin:0; line-height:1.6; }
        .contact-card a {
            display:inline-flex; align-items:center; gap:6px; margin-top:10px;
            color:var(--primary); font-size:13px; font-weight:600; transition:var(--transition);
        }
        .contact-card a:hover { color:var(--accent); }

        /*   FOOTER   */
        #footer {
            background:#1e293b; color:#f1f5f9; font-size:14px;
            position:relative;
        }
        #footer::before {
            content:''; position:absolute; top:0; left:0; right:0; height:4px;
            background:linear-gradient(90deg,var(--accent),var(--primary-light),var(--accent));
        }
        .footer-top {
            max-width:1280px; margin:0 auto; padding:60px 24px 40px;
            display:grid; grid-template-columns:2fr 1fr 1fr 1.5fr; gap:40px;
        }
        .footer-brand-badge {
            position:relative; width:64px; height:64px; border-radius:18px; margin-bottom:16px;
            display:flex; align-items:center; justify-content:center;
            background:linear-gradient(135deg,#ffffff, #eef4ff);
            box-shadow:0 12px 30px rgba(0,0,0,0.35), inset 0 0 0 3px rgba(37,99,235,0.2);
            transition:var(--transition);
        }
        .footer-brand-badge::before {
            content:''; position:absolute; inset:-4px; border-radius:22px; z-index:-1;
            background:conic-gradient(from 0deg, var(--primary), var(--accent), #ec4899, var(--primary));
            animation:ringSpin 9s linear infinite;
        }
        .footer-brand-badge img { width:50px; height:50px; border-radius:13px; object-fit:cover; position:relative; z-index:1; }
        .footer-brand:hover .footer-brand-badge { transform:translateY(-4px) scale(1.06); }
        .footer-brand h3 { font-size:22px; font-weight:800; margin-bottom:12px; }
        .footer-brand p { font-size:14px; color:rgba(255,255,255,0.65); line-height:1.7; }
        .footer-social { display:flex; gap:8px; margin-top:20px; }
        .footer-social a {
            width:38px; height:38px; border-radius:50%; display:flex;
            align-items:center; justify-content:center;
            background:rgba(255,255,255,0.1); color:#fff; font-size:15px;
            transition:var(--transition);
        }
        .footer-social a:hover { background:var(--accent); transform:translateY(-3px); }
        .footer-col h4 {
            font-size:16px; font-weight:700; margin-bottom:20px; color:#fff;
            position:relative; padding-bottom:14px;
        }
        .footer-col h4::after {
            content:''; position:absolute; bottom:0; left:0;
            width:35px; height:3px; background:var(--accent); border-radius:2px;
        }
        .footer-col a {
            display:flex; align-items:center; gap:9px;
            color:rgba(255,255,255,0.6); font-size:14px; padding:7px 0;
            transition:var(--transition);
        }
        .footer-col a:hover { color:#fff; transform:translateX(4px); }
        .footer-col a i { color:var(--primary-light); font-size:11px; width:16px; flex-shrink:0; }
        .footer-bottom {
            max-width:1280px; margin:0 auto; padding:18px 24px;
            border-top:1px solid rgba(255,255,255,0.1);
            display:flex; justify-content:space-between; align-items:center;
            flex-wrap:wrap; gap:12px;
        }
        .footer-bottom p { font-size:13px; color:rgba(255,255,255,0.4); margin:0; }
        .footer-links { display:flex; gap:20px; }
        .footer-links a { color:rgba(255,255,255,0.4); font-size:13px; transition:var(--transition); }
        .footer-links a:hover { color:#fff; }

        /*   MARQUEE   */
        .marquee-bar {
            background:linear-gradient(90deg,var(--primary-dark),var(--primary),var(--primary-dark));
            padding:12px 0; overflow:hidden; position:relative; z-index:3;
        }
        .marquee-track {
            display:flex; width:max-content;
            animation:marqueeScroll 35s linear infinite;
        }
        .marquee-track:hover { animation-play-state:paused; }
        .marquee-item {
            display:inline-flex; align-items:center; gap:10px;
            padding:0 32px; white-space:nowrap; color:rgba(255,255,255,0.92);
            font-size:14px; font-weight:500;
        }
        .marquee-item i { color:var(--accent-light); font-size:16px; }
        .marquee-sep { color:rgba(255,255,255,0.25); padding:0 8px; font-size:10px; }
        @keyframes marqueeScroll {
            0% { transform:translateX(0); }
            100% { transform:translateX(-50%); }
        }

        /*   ADMISSION CTA   */
        .admission-cta {
            background:linear-gradient(135deg, #f97316 0%, #fb923c 55%, #fbbf24 100%);
            color:#fff; padding:0; position:relative; z-index:3; overflow:hidden;
        }
        .admission-cta::before {
            content:''; position:absolute; inset:0;
            background:url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" width="60" height="60"><circle cx="30" cy="30" r="1.5" fill="rgba(255,255,255,0.12)"/></svg>');
        }
        .admission-cta-inner {
            max-width:1200px; margin:0 auto; padding:38px 24px;
            display:flex; align-items:center; gap:26px; position:relative; z-index:1; flex-wrap:wrap;
        }
        .admission-cta-icon {
            width:74px; height:74px; border-radius:50%; flex-shrink:0;
            background:rgba(255,255,255,0.2); display:flex; align-items:center; justify-content:center;
            font-size:30px; box-shadow:0 4px 20px rgba(0,0,0,0.15);
        }
        .admission-cta-text { flex:1; min-width:240px; }
        .admission-cta-overline {
            display:inline-block; font-size:12px; font-weight:800; text-transform:uppercase;
            letter-spacing:2px; background:rgba(0,0,0,0.18); padding:5px 14px;
            border-radius:50px; margin-bottom:10px;
        }
        .admission-cta-text h3 { font-size:28px; font-weight:800; margin-bottom:6px; text-shadow:0 2px 8px rgba(0,0,0,0.12); }
        .admission-cta-text p { font-size:15px; color:rgba(255,255,255,0.92); line-height:1.6; }
        .admission-cta-actions { display:flex; gap:14px; flex-wrap:wrap; }
        .admission-cta .btn-hero-primary { background:#1e293b; box-shadow:0 4px 20px rgba(0,0,0,0.25); }
        .admission-cta .btn-hero-primary:hover { background:#0f172a; }
        .admission-cta .btn-hero-outline { border-color:rgba(255,255,255,0.6); color:#fff; }
        .admission-cta .btn-hero-outline:hover { background:rgba(255,255,255,0.12); color:#fff; border-color:#fff; }
        @media(max-width:768px) {
            .admission-cta-inner { justify-content:center; text-align:center; }
            .admission-cta-actions { justify-content:center; width:100%; }
            .admission-cta-text h3 { font-size:23px; }
        }

        /*   TYPEWRITER   */
        .typewriter {
            display:inline-block; overflow:hidden; white-space:nowrap;
            border-right:3px solid var(--accent);
            animation:typewriterBlink 0.8s step-end infinite;
        }
        @keyframes typewriterBlink {
            from, to { border-color:var(--accent); }
            50% { border-color:transparent; }
        }

        /*   ANIMATIONS   */
        .reveal {
            opacity:0; transform:translateY(35px);
            transition:opacity 0.7s cubic-bezier(0.25, 0.46, 0.45, 0.94),
                        transform 0.7s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }
        .reveal.visible { opacity:1; transform:translateY(0); }
        .reveal-left {
            opacity:0; transform:translateX(-50px);
            transition:opacity 0.8s cubic-bezier(0.25, 0.46, 0.45, 0.94),
                        transform 0.8s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }
        .reveal-left.visible { opacity:1; transform:translateX(0); }
        .reveal-right {
            opacity:0; transform:translateX(50px);
            transition:opacity 0.8s cubic-bezier(0.25, 0.46, 0.45, 0.94),
                        transform 0.8s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }
        .reveal-right.visible { opacity:1; transform:translateX(0); }
        .reveal-scale {
            opacity:0; transform:scale(0.85);
            transition:opacity 0.7s cubic-bezier(0.25, 0.46, 0.45, 0.94),
                        transform 0.7s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }
        .reveal-scale.visible { opacity:1; transform:scale(1); }
        .reveal-delay-1 { transition-delay:0.1s; }
        .reveal-delay-2 { transition-delay:0.2s; }
        .reveal-delay-3 { transition-delay:0.3s; }
        .reveal-delay-4 { transition-delay:0.4s; }
        .reveal-delay-5 { transition-delay:0.5s; }

        /*   Floating Shapes   */
        .floating-shape {
            position:absolute; border-radius:50%; opacity:0.06;
            pointer-events:none;
        }
        .shape-1 { width:300px; height:300px; background:var(--accent); top:-80px; right:-60px; animation:floatShape 8s ease-in-out infinite; }
        .shape-2 { width:200px; height:200px; background:var(--primary-light); bottom:-50px; left:-40px; animation:floatShape 10s ease-in-out infinite reverse; }
        .shape-3 { width:150px; height:150px; background:#ffffff; top:30%; left:60%; animation:floatShape 12s ease-in-out infinite 2s; }
        @keyframes floatShape {
            0%,100% { transform:translate(0,0) rotate(0deg); }
            33% { transform:translate(15px,-20px) rotate(5deg); }
            66% { transform:translate(-10px,15px) rotate(-3deg); }
        }

        /*   Tilt hover   */
        .tilt-card { transition:transform 0.3s ease, box-shadow 0.3s ease; }
        .tilt-card:hover { transform:perspective(800px) rotateY(-3deg) rotateX(2deg) translateY(-4px); box-shadow:var(--shadow-lg); }

        /*   RESPONSIVE   */
        @media(max-width:992px) {
            .hero-container { flex-direction:column; text-align:center; padding:36px 24px; gap:40px; }
            .hero-content { max-width:100%; text-align:center; }
            .hero-content h1 { font-size:38px; }
            .hero-actions { justify-content:center; }
            .hero-visual { flex:0 0 auto; width:min(460px, 92%); }
            .hero-visual-frame img { height:400px; }
            .hero-chip-students { left:-10px; }
            .hero-chip-teachers { right:-10px; }
            .hero-chip-quality { display:none; }
            .features-grid { grid-template-columns:1fr; }
            .channels-grid { grid-template-columns:repeat(2,1fr); }
            .about-inner { grid-template-columns:1fr; gap:40px; }
            .gallery-grid { grid-template-columns:repeat(2,1fr); grid-auto-rows:180px; }
            .gallery-item-featured { grid-column:span 2; grid-row:span 1; }
            .new-features-grid { grid-template-columns:repeat(2,1fr); }
            .portal-dropdown-wrap .portal-dropdown { display:none; }
            .portals-grid { grid-template-columns:repeat(3,1fr); }
            .footer-top { grid-template-columns:1fr 1fr; gap:30px; }
        }
        @media(max-width:768px) {
            .nav-center { display:none; }
            .nav-phone { display:none; }
            .mobile-toggle { display:block; }
            .header-inner { height:64px; }
            #hero { min-height:auto; padding:64px 0 40px; }
            .hero-content h1 { font-size:30px; }
            .hero-content .tagline { font-size:17px; }
            .stats-grid { grid-template-columns:1fr; }
            .stat-box:not(:last-child)::after { display:none; }
            .stat-box:not(:last-child) { border-bottom:1px solid var(--border); }
            .portals-grid { grid-template-columns:repeat(2,1fr); gap:12px; }
            .contact-grid { grid-template-columns:1fr; }
            .gallery-grid { grid-template-columns:1fr 1fr; grid-auto-rows:160px; }
            .gallery-item-wide { grid-column:span 1; }
            .gallery-item-tall { grid-row:span 1; }
            .footer-top { grid-template-columns:1fr; gap:28px; }
            .footer-bottom { flex-direction:column; text-align:center; }
            .section-header h2 { font-size:28px; }
            .about-text h2 { font-size:28px; }
            .hero-visual-frame img { height:320px; }
            .hero-visual-chip { padding:9px 13px; font-size:12px; }
        }
        @media(max-width:480px) {
            .hero-content h1 { font-size:26px; }
            .hero-actions { flex-direction:column; align-items:center; }
            .btn-hero { width:100%; justify-content:center; }
            .channels-grid { grid-template-columns:1fr; }
            .gallery-grid { grid-template-columns:1fr; grid-auto-rows:200px; }
            .portals-grid { grid-template-columns:1fr 1fr; gap:10px; }
            .about-features { grid-template-columns:1fr; }
            .new-features-grid { grid-template-columns:1fr; }
            .footer-links { flex-direction:column; gap:8px; }
        }
        @media print {
            #header, #footer, .hero-actions, .hero-particles { display:none !important; }
            #hero { min-height:auto; padding:40px 0; }
            .reveal { opacity:1; transform:none; }
        }

        /* --- Page Loader --- */
        .page-loader {
            position:fixed; inset:0; z-index:9999;
            background:var(--bg); display:flex; flex-direction:column;
            align-items:center; justify-content:center; gap:20px;
            transition:opacity 0.5s, visibility 0.5s;
        }
        .page-loader.hidden { opacity:0; visibility:hidden; pointer-events:none; }
        .loader-logo { width:70px; height:70px; border-radius:50%; border:3px solid rgba(37,99,235,0.2); border-top-color:var(--primary); animation:loaderSpin 0.8s linear infinite; display:flex; align-items:center; justify-content:center; }
        .loader-logo img { width:50px; height:50px; border-radius:50%; }
        @keyframes loaderSpin { to { transform:rotate(360deg); } }
        .loader-text { font-size:14px; color:#4a5568; font-weight:500; letter-spacing:1px; }

        /* --- Scroll Progress Bar --- */
        .scroll-progress {
            position:fixed; top:0; left:0; height:3px; z-index:1000;
            background:linear-gradient(90deg,var(--primary),var(--accent),var(--primary-light));
            width:0%; transition:width 0.1s linear;
            box-shadow:0 0 8px rgba(37,99,235,0.4);
        }

        /* --- Back to Top --- */
        .back-to-top {
            position:fixed; bottom:30px; right:30px; z-index:990;
            width:48px; height:48px; border-radius:50%;
            background:linear-gradient(135deg,var(--primary),var(--primary-dark));
            color:#fff; border:none; cursor:pointer;
            display:flex; align-items:center; justify-content:center;
            font-size:18px; box-shadow:0 4px 20px rgba(37,99,235,0.3);
            opacity:0; visibility:hidden; transform:translateY(20px);
            transition:all 0.35s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }
        .back-to-top.visible { opacity:1; visibility:visible; transform:translateY(0); }
        .back-to-top:hover { transform:translateY(-4px); box-shadow:0 8px 30px rgba(37,99,235,0.4); }

        /* --- Hero typewriter --- */
        .hero-typewriter {
            display:inline; font-size:20px; color:#718096;
            font-weight:400; letter-spacing:0.3px;
        }
        .hero-typewriter .tw-text { display:inline; }
        .hero-typewriter .tw-cursor {
            display:inline-block; width:2px; height:20px;
            background:var(--accent); margin-left:2px;
            animation:twBlink 0.8s step-end infinite; vertical-align:middle;
        }
        @keyframes twBlink { 0%,100%{opacity:1} 50%{opacity:0} }

        /* --- Magnetic button --- */
        .btn-magnetic { position:relative; transition:transform 0.3s cubic-bezier(0.25, 0.46, 0.45, 0.94); }

        /* --- Section gap tightening --- */
        #hero { min-height:auto; padding:60px 0 30px; }
        .hero-container { padding:32px 20px; }
        .features { padding:26px 0; }
        .features-grid { gap:16px; }
        .feature-card { padding:22px 24px; }
        .payment-section { padding:28px 0; }
        .channels-grid { gap:14px; }
        .channel-card { padding:24px 16px; }
        .channel-icon { width:56px; height:56px; margin:0 auto 12px; font-size:23px; }
        .about { padding:28px 0; }
        .about-inner { gap:34px; }
        .gallery-section { padding:28px 0; }
        .gallery-grid { grid-auto-rows:176px; gap:10px; }
        .portals { padding:28px 0; }
        .portals-grid { gap:12px; }
        .portal-card { padding:20px 14px 18px; }
        .portal-card-icon { width:46px; height:46px; margin-bottom:10px; }
        .new-features { padding:28px 0; }
        .new-features-grid { gap:14px; }
        .nf-card { padding:24px 16px; }
        .nf-icon { font-size:32px; margin-bottom:10px; }
        .contact { padding:28px 0; }
        .contact-grid { gap:16px; }
        .contact-card { padding:26px 20px; }
        .contact-icon { margin-bottom:12px; }
        .news-section { padding:28px 0; }
        .footer-top { padding:38px 24px 26px; gap:28px; }
        .marquee-bar { padding:9px 0; }
        .stats-grid { padding:22px 18px; }
        .stat-box { padding:14px 16px; }
        .stat-icon { width:54px; height:54px; margin-bottom:10px; font-size:21px; }
        .stat-box .stat-num { font-size:36px; }
        .section-header { padding-bottom:22px; }
        @media(min-width:993px) { .section-header h2 { font-size:32px; margin-bottom:8px; } }
        .section-divider { margin-top:12px; }

        /* --- Smooth hover glow on cards --- */
        .feature-card, .channel-card, .nf-card, .contact-card {
            transition:all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
        }

        /* ============================================================
           NEW DESIGN TRANSITIONS & ANIMATIONS
           ============================================================ */

        /* --- Shine sweep across cards on hover --- */
        .feature-card::after, .portal-card::after, .nf-card::after,
        .channel-card::after, .contact-card::after {
            content:''; position:absolute; top:0; left:-90%; width:55%; height:100%;
            background:linear-gradient(105deg,transparent,rgba(255,255,255,0.35),transparent);
            transform:skewX(-18deg); pointer-events:none;
            transition:left 0.7s cubic-bezier(.22,1,.36,1); z-index:2;
        }
        .channel-card::after { border-radius:var(--radius); }
        .channel-card { overflow:hidden; }
        .feature-card:hover::after, .portal-card:hover::after, .nf-card:hover::after,
        .channel-card:hover::after, .contact-card:hover::after {
            left:135%;
        }

        /* --- Gentle floating icons --- */
        @keyframes iconFloat {
            0%,100% { transform:translateY(0); }
            50% { transform:translateY(-7px); }
        }
        .channel-icon { animation:iconFloat 4.5s ease-in-out infinite; }
        .channel-card:nth-child(2) .channel-icon { animation-delay:.5s; }
        .channel-card:nth-child(3) .channel-icon { animation-delay:1s; }
        .channel-card:nth-child(4) .channel-icon { animation-delay:1.5s; }
        .channel-card:hover .channel-icon { animation:none; }
        .nf-icon { display:inline-block; animation:iconFloat 6s ease-in-out infinite; }

        /* --- Staggered section-header reveal + growing divider --- */
        .reveal .section-divider {
            width:0 !important; opacity:0;
            transition:width 0.8s cubic-bezier(.22,1,.36,1) 0.25s, opacity 0.5s ease 0.25s;
        }
        .reveal.visible .section-divider { width:50px !important; opacity:1; }
        .section-header.reveal .overline,
        .section-header.reveal h2,
        .section-header.reveal p {
            opacity:0; transform:translateY(14px);
            transition:opacity 0.6s ease, transform 0.6s cubic-bezier(.22,1,.36,1);
        }
        .section-header.reveal.visible .overline { opacity:1; transform:none; transition-delay:0.05s; }
        .section-header.reveal.visible h2 { opacity:1; transform:none; transition-delay:0.15s; }
        .section-header.reveal.visible p { opacity:1; transform:none; transition-delay:0.25s; }

        /* --- Marquee pauses when hovering anywhere on the bar --- */
        .marquee-bar:hover .marquee-track { animation-play-state:paused; }

        /* --- Portal card title adopts portal color on hover --- */
        .portal-card h4 { transition:color 0.3s; }
        .portal-card:hover h4 { color:var(--pc, var(--primary)); }

        /* --- Gallery tag slides in with overlay --- */
        .gallery-tag { transform:translateY(-26px); }
        .gallery-item:hover .gallery-tag { transform:translateY(0); }

        /* --- Smooth link/button micro-interactions --- */
        .footer-col a i, .footer-social a i, .btn-hero i, .btn-login i { transition:transform 0.3s cubic-bezier(.22,1,.36,1); }
        .footer-col a:hover i { transform:translateX(3px); }
        .footer-social a:hover i { transform:translateY(-2px) scale(1.15); }
        .btn-hero-primary:hover i { transform:translateX(3px); }

        /* --- Parallax subtle --- */
        .parallax-slow { will-change:transform; }

        @media(max-width:480px) {
            .back-to-top { bottom:20px; right:20px; width:42px; height:42px; }
        }

        /* --- News & Events --- */
        .news-section { padding:40px 0; }
        .news-events-grid { display:grid; grid-template-columns:1.4fr 1fr; gap:24px; align-items:start; }
        .news-panel, .events-panel { background:#fff; border:1px solid var(--border); border-radius:var(--radius); padding:22px; box-shadow:var(--shadow); }
        .news-panel-title { display:flex; align-items:center; gap:10px; font-size:15px; font-weight:800; color:#0f172a; margin-bottom:16px; padding-bottom:12px; border-bottom:2px solid #f1f5f9; }
        .news-panel-title i { color:var(--primary); }
        .announcement-item { display:flex; gap:14px; padding:13px 12px; border-left:3px solid #e2e8f0; border-radius:0 8px 8px 0; transition:all .25s; }
        .announcement-item:hover { background:#f8fafc; border-left-color:var(--primary); }
        .announcement-item + .announcement-item { border-top:1px dashed #eef2f7; margin-top:2px; }
        .announcement-title { font-size:13.5px; font-weight:700; color:#0f172a; }
        .announcement-content { font-size:12.5px; color:#718096; line-height:1.6; margin-top:3px; }
        .announcement-date { font-size:11px; color:var(--text-muted); margin-top:6px; }
        .announcement-date i { margin-right:4px; }
        .pri-badge { font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:.5px; padding:2px 8px; border-radius:20px; display:inline-block; margin-left:6px; vertical-align:middle; }
        .pri-general { background:#e0f2fe; color:#0369a1; }
        .pri-exam { background:#fef3c7; color:#b45309; }
        .pri-finance { background:#fce7f3; color:#be185d; }
        .pri-urgent, .pri-high { background:#fee2e2; color:#b91c1c; }
        .pri-medium, .pri-low { background:#f1f5f9; color:#718096; }
        .event-item { display:flex; gap:14px; padding:12px 0; }
        .event-item + .event-item { border-top:1px dashed #eef2f7; }
        .event-date-chip { width:54px; flex-shrink:0; text-align:center; border-radius:10px; padding:8px 4px; color:#fff; background:var(--primary); }
        .event-date-chip .ev-day { font-size:20px; font-weight:800; line-height:1; display:block; }
        .event-date-chip .ev-mon { font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:.5px; }
        .event-title { font-size:13.5px; font-weight:700; color:#0f172a; }
        .event-desc { font-size:12.5px; color:#718096; margin-top:4px; line-height:1.55; }
        .event-meta { font-size:11.5px; color:#64748b; margin-top:5px; }
        .event-meta i { margin-right:4px; color:var(--primary); }
        .panel-footer { margin-top:16px; text-align:right; }
        .panel-footer a { font-size:12.5px; font-weight:600; color:var(--primary); text-decoration:none; }
        .panel-footer a:hover { color:var(--primary-dark); }
        @media(max-width:900px) { .news-events-grid { grid-template-columns:1fr; } }

        /* ============================================================
           ENHANCED COLOR TRANSITIONS & ANIMATIONS
           ============================================================ */

        /* --- Animated color wash drifting over the hero --- */
        #hero::after {
            content:''; position:absolute; inset:0; z-index:0; pointer-events:none;
            background:linear-gradient(120deg, rgba(37,99,235,0.10), rgba(249,115,22,0.06), rgba(59,130,246,0.10), rgba(16,185,129,0.05), rgba(37,99,235,0.10));
            background-size:400% 400%;
            animation:gradientPan 16s ease-in-out infinite;
            mix-blend-mode:screen;
        }

        /* --- Shimmering animated gradient text --- */
        .hero-content h1 .highlight,
        .section-header h2 span,
        .about-text h2 span {
            background:linear-gradient(90deg, var(--accent) 0%, #f43f5e 25%, #a855f7 50%, var(--accent-dark) 75%, var(--accent) 100%);
            background-size:300% 100%;
            -webkit-background-clip:text; background-clip:text;
            -webkit-text-fill-color:transparent;
            animation:gradientShimmer 6s linear infinite;
        }

        /* --- Animated gradient on the admission banner --- */
        .admission-cta {
            background:linear-gradient(120deg, #f97316, #fb923c, #fbbf24, #f59e0b, #f97316);
            background-size:400% 400%;
            animation:gradientPan 10s ease-in-out infinite;
        }

        /* --- Animated marquee + footer + progress gradient ribbons --- */
        .marquee-bar {
            background:linear-gradient(90deg, var(--primary-dark), var(--primary), var(--accent), var(--accent-dark), var(--primary-dark));
            background-size:400% 100%;
            animation:gradientPanX 14s linear infinite;
        }
        #footer::before {
            background:linear-gradient(90deg, var(--accent), var(--primary-light), #a855f7, var(--accent));
            background-size:300% 100%;
            animation:gradientPanX 9s linear infinite;
        }
        .scroll-progress {
            background:linear-gradient(90deg, var(--primary), var(--accent), #a855f7, var(--primary));
            background-size:300% 100%;
            animation:gradientPanX 4s linear infinite;
        }

        /* --- Animated section divider ribbon --- */
        .section-divider {
            background:linear-gradient(90deg, var(--primary), var(--accent), var(--primary-light), var(--primary));
            background-size:300% 100%;
            animation:gradientPanX 5s linear infinite;
        }

        /* --- Stat numbers: solid primary color for readability --- */
        .stat-box .stat-num {
            color:var(--primary); background:none;
            -webkit-text-fill-color:unset; background-clip:unset;
            animation:none;
        }

        /* --- Shine sweep across buttons --- */
        .btn-hero, .btn-login, .nav-phone { position:relative; overflow:hidden; }
        .btn-hero::after, .btn-login::after, .nav-phone::after {
            content:''; position:absolute; top:0; left:-80%; width:50%; height:100%;
            background:linear-gradient(90deg, transparent, rgba(255,255,255,0.35), transparent);
            transform:skewX(-20deg);
            animation:shineSweep 3.6s ease-in-out infinite;
        }


        /* --- Pulsing hero badge glow --- */
        .hero-badge { animation:badgePulse 3s ease-in-out infinite; }
        @keyframes badgePulse {
            0%, 100% { box-shadow:0 0 0 0 rgba(37,99,235,0.18); }
            50% { box-shadow:0 0 0 7px rgba(37,99,235,0); }
        }

        /* --- Soft blur-to-focus on scroll reveal (premium feel) --- */
        .reveal, .reveal-left, .reveal-right, .reveal-scale { filter:blur(4px); }
        .reveal.visible, .reveal-left.visible, .reveal-right.visible, .reveal-scale.visible { filter:blur(0); }

        /* --- Mouse-follow spotlight glow on cards --- */
        .spotlight {
            background:
                radial-gradient(circle at var(--mx, 50%) var(--my, 50%), rgba(37,99,235,0.13), transparent 62%),
                #ffffff !important;
        }
        .spotlight.tint-accent {
            background:
                radial-gradient(circle at var(--mx, 50%) var(--my, 50%), rgba(249,115,22,0.12), transparent 62%),
                #ffffff !important;
        }

        /* --- Keyframes --- */
        @keyframes gradientPan {
            0% { background-position:0% 50%; }
            50% { background-position:100% 50%; }
            100% { background-position:0% 50%; }
        }
        @keyframes gradientPanX {
            0% { background-position:0% 0%; }
            100% { background-position:300% 0%; }
        }
        @keyframes gradientShimmer {
            0% { background-position:0% 50%; }
            100% { background-position:300% 50%; }
        }
        @keyframes shineSweep {
            0% { left:-80%; }
            55%, 100% { left:130%; }
        }

        /* --- Respect users who prefer less motion --- */
        @media (prefers-reduced-motion: reduce) {
            #hero::after, .admission-cta, .marquee-bar, #footer::before, .scroll-progress,
            .section-divider, .hero-content h1 .highlight, .section-header h2 span,
            .about-text h2 span, .stat-box .stat-num, .btn-hero::after, .btn-login::after,
            .nav-phone::after, .hero-badge {
                animation:none !important;
            }
            .reveal, .reveal-left, .reveal-right, .reveal-scale { filter:none; }
        }

        /* ============================================================
           PREMIUM MODERNIZATION — smart header, scrollspy, hero entrance,
           cursor, tilt, ripple, AI assistant
           ============================================================ */

        /* --- Smart header: hide on scroll down, reveal on scroll up --- */
        #header { transition:transform 0.45s cubic-bezier(0.22,1,0.36,1), box-shadow 0.35s, background 0.35s, border-color 0.35s; }
        body.header-hidden #header { transform:translateY(-100%); }
        body.header-scrolled #header { box-shadow:0 6px 30px rgba(0,0,0,0.08); background:rgba(255,255,255,0.92); }

        /* --- Nav underline + scrollspy active link --- */
        .nav-center > li > a { position:relative; }
        .nav-center > li > a::after {
            content:''; position:absolute; left:50%; bottom:4px; width:0; height:2px;
            background:linear-gradient(90deg,var(--primary),var(--accent)); border-radius:2px;
            transform:translateX(-50%); transition:width 0.3s cubic-bezier(0.22,1,0.36,1);
        }
        .nav-center > li > a:hover::after, .nav-center > li > a.active::after { width:60%; }
        .nav-center > li > a.active { color:var(--primary); font-weight:700; }

        /* --- Hero entrance (staggered, premium) --- */
        .hero-badge, .hero-content h1, .hero-content .tagline,
        .hero-content .motto, .hero-actions {
            opacity:0;
        }
        .hero-badge {
            animation:heroIn 0.8s cubic-bezier(0.22,1,0.36,1) 0.2s both,
                       badgePulse 3s ease-in-out 1s infinite;
        }
        .hero-content h1 { animation:heroIn 0.9s cubic-bezier(0.22,1,0.36,1) 0.35s both; }
        .hero-content .tagline { animation:heroIn 0.9s cubic-bezier(0.22,1,0.36,1) 0.5s both; }
        .hero-content .motto { animation:heroIn 0.9s cubic-bezier(0.22,1,0.36,1) 0.65s both; }
        .hero-actions { animation:heroIn 0.9s cubic-bezier(0.22,1,0.36,1) 0.8s both; }
        @keyframes heroIn {
            from { opacity:0; transform:translateY(28px); }
            to { opacity:1; transform:none; }
        }

        /* --- Custom cursor (fine pointers only) --- */
        @media (hover:hover) and (pointer:fine) {
            .cursor-dot, .cursor-ring {
                position:fixed; top:0; left:0; pointer-events:none; border-radius:50%;
                opacity:0; z-index:10000; will-change:left, top, transform;
            }
            .cursor-dot { width:8px; height:8px; background:var(--primary); transform:translate(-50%,-50%); }
            .cursor-ring {
                width:36px; height:36px; border:2px solid rgba(37,99,235,0.45);
                transition:transform 0.18s cubic-bezier(0.22,1,0.36,1), opacity 0.3s, background 0.25s, border-color 0.25s;
            }
            body.cursor-on .cursor-dot, body.cursor-on .cursor-ring { opacity:1; }
        }
        @media (hover:none), (pointer:coarse) { .cursor-dot, .cursor-ring { display:none; } }

        /* --- Ripple on buttons --- */
        .btn-hero-primary, .btn-hero-outline, .btn-login, .nav-phone, .ai-send {
            position:relative; overflow:hidden;
        }
        .ripple {
            position:absolute; border-radius:50%; background:rgba(255,255,255,0.4);
            transform:scale(0); animation:rippleAnim 0.6s ease-out forwards; pointer-events:none;
        }
        @keyframes rippleAnim { to { transform:scale(3.2); opacity:0; } }

        /* ============================================================
           HAWWI AI ASSISTANT
           ============================================================ */
        .ai-assistant { position:fixed; bottom:2rem; left:2rem; z-index:500; }
        .ai-launcher {
            position:relative; width:62px; height:62px; border-radius:50%;
            background:linear-gradient(135deg,var(--primary),var(--accent)); border:none;
            color:#fff; font-size:1.45rem; cursor:pointer; display:flex; align-items:center;
            justify-content:center; box-shadow:0 10px 30px rgba(37,99,235,0.4);
            transition:transform 0.3s cubic-bezier(0.22,1,0.36,1), box-shadow 0.3s;
        }
        .ai-launcher:hover { transform:translateY(-4px) scale(1.07); box-shadow:0 16px 45px rgba(37,99,235,0.5); }
        .ai-launcher .pulse-ring {
            position:absolute; inset:-3px; border-radius:50%;
            border:2px solid rgba(37,99,235,0.5);
            animation:pulseRing 2.2s ease-out infinite; pointer-events:none;
        }
        .ai-launcher .ai-badge {
            position:absolute; top:2px; right:2px; width:12px; height:12px; border-radius:50%;
            background:#22c55e; border:2px solid #fff;
        }
        .ai-launcher .icon-close { display:none; }
        .ai-widget {
            position:fixed; bottom:6.4rem; left:2rem; width:min(390px, calc(100vw - 2rem));
            z-index:501; display:none; flex-direction:column;
            background:rgba(255,255,255,0.96); backdrop-filter:blur(20px) saturate(150%);
            border:1px solid rgba(37,99,235,0.15); border-radius:24px;
            box-shadow:0 30px 80px rgba(15,23,42,0.25); overflow:hidden;
            transform-origin:bottom left; font-family:'Inter',sans-serif;
        }
        .ai-widget.open { display:flex; animation:widgetIn 0.45s cubic-bezier(0.22,1,0.36,1) both; }
        .ai-widget.open ~ .ai-launcher .icon-open { display:none; }
        .ai-widget.open ~ .ai-launcher .icon-close { display:block; }
        .ai-widget.open ~ .ai-launcher .pulse-ring,
        .ai-widget.open ~ .ai-launcher .ai-badge { display:none; }
        .ai-head {
            display:flex; align-items:center; gap:12px; padding:16px 18px;
            background:linear-gradient(135deg,var(--primary),var(--primary-dark)); color:#fff;
        }
        .ai-avatar {
            position:relative; width:40px; height:40px; border-radius:50%;
            background:rgba(255,255,255,0.18); display:flex; align-items:center;
            justify-content:center; font-size:1.1rem;
        }
        .ai-online {
            position:absolute; bottom:0; right:0; width:11px; height:11px; border-radius:50%;
            background:#22c55e; border:2px solid #fff; animation:onlineBlink 2s ease-in-out infinite;
        }
        .ai-title { flex:1; line-height:1.2; }
        .ai-title strong { display:block; font-size:0.95rem; }
        .ai-title span { font-size:0.72rem; opacity:0.9; }
        .ai-close {
            background:none; border:none; color:#fff; font-size:1rem; cursor:pointer;
            width:30px; height:30px; border-radius:50%; display:flex; align-items:center;
            justify-content:center; transition:background 0.2s;
        }
        .ai-close:hover { background:rgba(255,255,255,0.15); }
        .ai-body {
            display:flex; flex-direction:column; gap:10px; padding:16px 16px 10px;
            max-height:300px; overflow-y:auto; background:rgba(248,250,252,0.6);
        }
        .ai-msg {
            max-width:82%; padding:10px 14px; border-radius:16px;
            font-size:0.86rem; line-height:1.5;
            animation:msgPop 0.3s cubic-bezier(0.22,1,0.36,1) both;
        }
        .ai-bot { align-self:flex-start; background:#eef2ff; color:#4a5568; border-bottom-left-radius:4px; }
        .ai-user { align-self:flex-end; background:linear-gradient(135deg,var(--primary),var(--primary-dark)); color:#fff; border-bottom-right-radius:4px; }
        .ai-typing { display:inline-flex; gap:4px; padding:10px 14px; }
        .ai-typing span { width:7px; height:7px; border-radius:50%; background:var(--primary); opacity:.4; animation:typingBounce 1s ease-in-out infinite; }
        .ai-typing span:nth-child(2) { animation-delay:.15s; }
        .ai-typing span:nth-child(3) { animation-delay:.3s; }
        .ai-chips { display:flex; flex-wrap:wrap; gap:8px; padding:10px 16px 0; }
        .ai-chip {
            border:1px solid rgba(37,99,235,0.25); background:rgba(37,99,235,0.06);
            color:var(--primary); font-size:0.75rem; font-weight:600; padding:6px 12px;
            border-radius:50px; cursor:pointer; transition:all 0.2s; font-family:inherit;
        }
        .ai-chip:hover { background:var(--primary); color:#fff; transform:translateY(-1px); box-shadow:0 4px 12px rgba(37,99,235,0.3); }
        .ai-foot { display:flex; align-items:center; gap:10px; padding:12px 16px; border-top:1px solid rgba(0,0,0,0.06); }
        .ai-input {
            flex:1; border:1.5px solid #e2e8f0; background:#f8fafc; border-radius:50px;
            padding:9px 16px; font-size:0.85rem; font-family:inherit; color:#0f172a;
            outline:none; transition:border-color 0.2s;
        }
        .ai-input:focus { border-color:var(--primary); }
        .ai-send {
            width:38px; height:38px; border-radius:50%;
            background:linear-gradient(135deg,var(--primary),var(--primary-dark)); color:#fff;
            border:none; font-size:0.85rem; cursor:pointer; display:flex; align-items:center;
            justify-content:center; transition:transform 0.2s, box-shadow 0.2s;
        }
        .ai-send:hover { transform:translateY(-2px); box-shadow:0 6px 18px rgba(37,99,235,0.4); }
        .ai-link { color:var(--primary); font-weight:700; text-decoration:underline; }
        @keyframes widgetIn { from { opacity:0; transform:translateY(14px) scale(0.96); } to { opacity:1; transform:none; } }
        @keyframes msgPop { from { opacity:0; transform:translateY(8px); } to { opacity:1; transform:none; } }
        @keyframes typingBounce { 0%,60%,100% { transform:translateY(0); opacity:.4; } 30% { transform:translateY(-4px); opacity:1; } }
        @keyframes pulseRing { 0% { transform:scale(0.9); opacity:.7; } 70%,100% { transform:scale(1.6); opacity:0; } }
        @keyframes onlineBlink { 0%,100% { opacity:1; } 50% { opacity:.45; } }

        @media(max-width:780px) {
            .ai-assistant, .ai-launcher { bottom:1.4rem; left:1.4rem; }
            .ai-widget { bottom:5.8rem; left:1rem; width:calc(100vw - 2rem); }
        }
        @media(max-width:480px) {
            .ai-launcher { width:54px; height:54px; font-size:1.25rem; }
            .ai-widget { max-height:80vh; }
        }

        /* --- Reduced motion: disable new premium animations --- */
        @media (prefers-reduced-motion: reduce) {
            .hero-badge, .hero-content h1, .hero-content .tagline,
            .hero-content .motto, .hero-actions, .hero-visual,
            .hero-visual-frame, .hero-visual-chip, .hero-visual-ring {
                animation:none !important; opacity:1 !important; transform:none !important;
            }
            .hero-visual-frame::before { animation:none !important; }
            .ai-widget, .ai-msg, .ai-launcher .pulse-ring, .ripple,
            .nav-center > li > a::after { animation:none !important; transition:none !important; }
            .cursor-dot, .cursor-ring { display:none !important; }
            .feature-card::after, .portal-card::after, .nf-card::after,
            .channel-card::after, .contact-card::after,
            .channel-icon, .nf-icon { animation:none !important; transition:none !important; display:none; }
            .section-header.reveal .overline, .section-header.reveal h2,
            .section-header.reveal p, .reveal .section-divider {
                opacity:1 !important; transform:none !important; width:50px !important;
            }
        }
    </style>
</head>
<body>
<!-- Page Loader -->
<div class="page-loader" id="pageLoader">
    <div class="loader-logo"><img src="<?php echo $school_logo; ?>" alt="Loading..."></div>
    <div class="loader-text"><?php echo get_phrase('Loading Experience...'); ?></div>
</div>

<!-- Scroll Progress -->
<div class="scroll-progress" id="scrollProgress"></div>

<!-- Back to Top -->
<button class="back-to-top" id="backToTop" aria-label="Back to top"><i class="fas fa-arrow-up"></i></button>

<!--   HEADER   -->
<header id="header">
    <div class="header-inner">
        <a href="#hero" class="nav-brand">
            <span class="nav-brand-badge"><img src="<?php echo $school_logo; ?>" alt="Logo"></span>
            <span class="nav-brand-text">
                <span class="brand-name"><?php echo $school_name; ?></span>
                <span class="brand-tag"><?php echo get_phrase('Education Management System'); ?></span>
            </span>
        </a>
        <ul class="nav-center">
            <li><a href="#hero"><?php echo get_phrase('Home'); ?></a></li>
            <li><a href="#about"><?php echo get_phrase('About'); ?></a></li>
            <li><a href="public/admission.php"><?php echo get_phrase('Admission'); ?></a></li>
            <li><a href="#gallery"><?php echo get_phrase('Gallery'); ?></a></li>
            <li><a href="public/news.php"><?php echo get_phrase('News'); ?></a></li>
            <li><a href="public/teacher_performance.php"><?php echo get_phrase('Teachers'); ?></a></li>
            <li><a href="public/vacancies.php"><?php echo get_phrase('Vacancies'); ?></a></li>
            <li class="portal-dropdown-wrap">
                <a href="login.php"><i class="fas fa-th-grid" style="font-size:11px;"></i> <?php echo get_phrase('Portals'); ?> <i class="fas fa-chevron-down" style="font-size:9px;margin-left:2px;"></i></a>
                <div class="portal-dropdown">
                    <div class="portal-dd-title"><i class="fas fa-th-large"></i> <?php echo get_phrase('Select Your Portal'); ?></div>
                    <div class="portal-dd-group">
                        <div class="portal-dd-label"><?php echo get_phrase('Administration'); ?></div>
                        <a href="admin/login.php" class="portal-dd-item"><i class="fas fa-user-shield" style="color:#4f46e5;"></i> <?php echo get_phrase('Admin'); ?></a>
                        <a href="owner/login.php" class="portal-dd-item"><i class="fas fa-crown" style="color:#f97316;"></i> <?php echo get_phrase('Owner'); ?></a>
                        <a href="director/login.php" class="portal-dd-item"><i class="fas fa-briefcase" style="color:#2563eb;"></i> <?php echo get_phrase('Director'); ?></a>
                        <a href="vdirector/login.php" class="portal-dd-item"><i class="fas fa-user-tie" style="color:#718096;"></i> <?php echo get_phrase('Vice Director'); ?></a>
                    </div>
                    <div class="portal-dd-group">
                        <div class="portal-dd-label"><?php echo get_phrase('Staff'); ?></div>
                        <a href="hrm/login.php" class="portal-dd-item"><i class="fas fa-users-gear" style="color:#10b981;"></i> <?php echo get_phrase('HR Manager'); ?></a>
                        <a href="accountant/login.php" class="portal-dd-item"><i class="fas fa-calculator" style="color:#8b5cf6;"></i> <?php echo get_phrase('Accountant'); ?></a>
                        <a href="cashier/login.php" class="portal-dd-item"><i class="fas fa-cash-register" style="color:#f59e0b;"></i> <?php echo get_phrase('Cashier'); ?></a>
                        <a href="librarian/login.php" class="portal-dd-item"><i class="fas fa-book-open" style="color:#a855f7;"></i> <?php echo get_phrase('Librarian'); ?></a>
                        <a href="registrar/login.php" class="portal-dd-item"><i class="fas fa-clipboard-list" style="color:#64748b;"></i> <?php echo get_phrase('Registrar'); ?></a>
                        <a href="staff/login.php" class="portal-dd-item"><i class="fas fa-screwdriver-wrench" style="color:#64748b;"></i> <?php echo get_phrase('Staff'); ?></a>
                    </div>
                    <div class="portal-dd-group">
                        <div class="portal-dd-label"><?php echo get_phrase('Academic'); ?></div>
                        <a href="teacher/login.php" class="portal-dd-item"><i class="fas fa-chalkboard-teacher" style="color:#059669;"></i> <?php echo get_phrase('Teacher'); ?></a>
                        <a href="student/login.php" class="portal-dd-item"><i class="fas fa-user-graduate" style="color:#0891b2;"></i> <?php echo get_phrase('Student'); ?></a>
                        <a href="parent/login.php" class="portal-dd-item"><i class="fas fa-users" style="color:#7c3aed;"></i> <?php echo get_phrase('Parent'); ?></a>
                    </div>
                </div>
            </li>
            <li><a href="#contact"><?php echo get_phrase('Contact'); ?></a></li>
        </ul>
        <div class="nav-right">
            <a href="tel:<?php echo $school_phone; ?>" class="nav-phone">
                <i class="fas fa-phone"></i> <?php echo $school_phone; ?>
            </a>
            <a href="login.php" class="btn-login">
                <i class="fas fa-right-to-bracket"></i> <?php echo get_phrase('Login'); ?>
            </a>
            <button class="mobile-toggle" id="mobileToggle">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </div>
</header>

<!-- Mobile Nav Overlay -->
<div id="mobileNav" style="display:none;position:fixed;inset:0;z-index:998;background:rgba(0,0,0,0.6);backdrop-filter:blur(4px);opacity:0;transition:opacity 0.3s;">
    <div style="position:absolute;top:0;right:0;width:280px;height:100%;background:#0a1e3d;padding:80px 24px 24px;box-shadow:-4px 0 30px rgba(0,0,0,0.4);transform:translateX(100%);transition:transform 0.35s cubic-bezier(0.25, 0.46, 0.45, 0.94);border-left:1px solid rgba(255,255,255,0.06);">
        <button id="mobileClose" style="position:absolute;top:18px;right:18px;background:none;border:none;font-size:22px;cursor:pointer;color:#e2e8f0;padding:8px;">
            <i class="fas fa-times"></i>
        </button>
        <nav style="display:flex;flex-direction:column;gap:4px;">
            <a href="#hero" class="mobile-link" style="padding:14px 16px;border-radius:8px;font-size:15px;font-weight:500;color:#e2e8f0;transition:all 0.3s;">
                <i class="fas fa-home" style="width:20px;margin-right:8px;color:#67e8f9;"></i> <?php echo get_phrase('Home'); ?>
            </a>
            <a href="#about" class="mobile-link" style="padding:14px 16px;border-radius:8px;font-size:15px;font-weight:500;color:#e2e8f0;transition:all 0.3s;">
                <i class="fas fa-info-circle" style="width:20px;margin-right:8px;color:#67e8f9;"></i> <?php echo get_phrase('About'); ?>
            </a>
            <a href="public/admission.php" class="mobile-link" style="padding:14px 16px;border-radius:8px;font-size:15px;font-weight:500;color:#e2e8f0;transition:all 0.3s;">
                <i class="fas fa-file-circle-check" style="width:20px;margin-right:8px;color:#67e8f9;"></i> <?php echo get_phrase('Admission'); ?>
            </a>
            <a href="public/news.php" class="mobile-link" style="padding:14px 16px;border-radius:8px;font-size:15px;font-weight:500;color:#e2e8f0;transition:all 0.3s;">
                <i class="fas fa-newspaper" style="width:20px;margin-right:8px;color:#67e8f9;"></i> <?php echo get_phrase('News'); ?>
            </a>
            <a href="public/vacancies.php" class="mobile-link" style="padding:14px 16px;border-radius:8px;font-size:15px;font-weight:500;color:#e2e8f0;transition:all 0.3s;">
                <i class="fas fa-briefcase" style="width:20px;margin-right:8px;color:#67e8f9;"></i> <?php echo get_phrase('Vacancies'); ?>
            </a>
            <a href="public/teacher_performance.php" class="mobile-link" style="padding:14px 16px;border-radius:8px;font-size:15px;font-weight:500;color:#e2e8f0;transition:all 0.3s;">
                <i class="fas fa-chalkboard-teacher" style="width:20px;margin-right:8px;color:#67e8f9;"></i> <?php echo get_phrase('Teachers'); ?>
            </a>
            <a href="gallery.php" class="mobile-link" style="padding:14px 16px;border-radius:8px;font-size:15px;font-weight:500;color:#e2e8f0;transition:all 0.3s;">
                <i class="fas fa-images" style="width:20px;margin-right:8px;color:#67e8f9;"></i> <?php echo get_phrase('Gallery'); ?>
            </a>
            <a href="login.php" class="mobile-link" style="padding:14px 16px;border-radius:8px;font-size:15px;font-weight:500;color:#e2e8f0;transition:all 0.3s;">
                <i class="fas fa-th-large" style="width:20px;margin-right:8px;color:#67e8f9;"></i> <?php echo get_phrase('Portals'); ?>
            </a>
            <a href="#contact" class="mobile-link" style="padding:14px 16px;border-radius:8px;font-size:15px;font-weight:500;color:#e2e8f0;transition:all 0.3s;">
                <i class="fas fa-envelope" style="width:20px;margin-right:8px;color:#67e8f9;"></i> <?php echo get_phrase('Contact'); ?>
            </a>
            <div style="height:1px;background:rgba(255,255,255,0.08);margin:10px 0;"></div>
            <a href="tel:<?php echo $school_phone; ?>" style="padding:14px 16px;border-radius:8px;font-size:15px;font-weight:500;color:var(--accent);transition:all 0.3s;">
                <i class="fas fa-phone" style="width:20px;margin-right:8px;"></i> <?php echo $school_phone; ?>
            </a>
            <a href="login.php" style="padding:14px 16px;border-radius:8px;font-size:15px;font-weight:600;color:#fff;background:linear-gradient(135deg,var(--accent),var(--accent-dark));margin-top:10px;text-align:center;">
                <i class="fas fa-sign-in-alt" style="margin-right:6px;"></i> <?php echo get_phrase('Login'); ?>
            </a>
        </nav>
    </div>
</div>

<!--   HERO   -->
<?php if ($wbs['show_hero']): ?>
<section id="hero">
    <div class="floating-shape shape-1"></div>
    <div class="floating-shape shape-2"></div>
    <div class="floating-shape shape-3"></div>
    <div class="hero-particles">
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
        <div class="particle"></div>
    </div>
    <div class="hero-container">
        <div class="hero-content">
            <div class="hero-logo" aria-hidden="true">
                <span class="hero-logo-ring"></span>
                <span class="hero-logo-orbit orbit-a"></span>
                <span class="hero-logo-orbit orbit-b"></span>
                <span class="hero-logo-dot dot-a"></span>
                <span class="hero-logo-dot dot-b"></span>
                <span class="hero-logo-dot dot-c"></span>
                <img src="<?php echo $school_logo; ?>" alt="<?php echo htmlspecialchars($school_name); ?> logo">
            </div>
            <div class="hero-badge">
                <i class="fas fa-graduation-cap"></i> <?php echo htmlspecialchars($wbs['hero_badge']); ?>
            </div>
            <h1><?php echo htmlspecialchars($wbs['hero_title']); ?><br><span class="highlight"><?php echo $school_name; ?></span></h1>
            <p class="tagline"><span class="hero-typewriter"><span class="tw-text" id="heroTypewriter"></span><span class="tw-cursor"></span></span></p>
            <p class="motto">"<?php echo htmlspecialchars($wbs['hero_motto']); ?>"</p>
            <div class="hero-actions">
                <a href="login.php" class="btn-hero btn-hero-primary">
                    <i class="fas fa-rocket"></i> <?php echo get_phrase('Explore Portals'); ?>
                </a>
                <a href="#about" class="btn-hero btn-hero-outline">
                    <i class="fas fa-info-circle"></i> <?php echo get_phrase('Learn More'); ?>
                </a>
            </div>
        </div>
        <div class="hero-visual" id="heroVisual" aria-hidden="true">
            <div class="hero-visual-frame" id="heroFrame">
                <img src="1.jpg" alt="<?php echo htmlspecialchars($school_name); ?> campus life" loading="eager">
            </div>
            <span class="hero-visual-chip hero-chip-students"><i class="fas fa-user-graduate"></i> <?php echo $student_count; ?>+ <?php echo get_phrase('Students'); ?></span>
            <span class="hero-visual-chip hero-chip-teachers"><i class="fas fa-chalkboard-teacher"></i> <?php echo get_phrase('Expert Teachers'); ?></span>
            <span class="hero-visual-chip hero-chip-quality"><i class="fas fa-star"></i> <?php echo get_phrase('Quality Education'); ?></span>
            <span class="hero-visual-ring hero-ring-a"></span>
            <span class="hero-visual-ring hero-ring-b"></span>
        </div>
    </div>
</section>
<?php endif; ?>

<!--   STATS   -->
<?php if ($wbs['show_stats']): ?>
<section class="stats-section">
    <div class="stats-grid">
        <div class="stat-box reveal">
            <div class="stat-icon students"><i class="fas fa-user-graduate"></i></div>
            <span class="stat-num" data-target="<?php echo $student_count; ?>">0</span>
            <span class="stat-label"><?php echo get_phrase('Students'); ?></span>
        </div>
        <div class="stat-box reveal reveal-delay-1">
            <div class="stat-icon teachers"><i class="fas fa-chalkboard-teacher"></i></div>
            <span class="stat-num" data-target="<?php echo $teacher_count; ?>">0</span>
            <span class="stat-label"><?php echo get_phrase('Teachers'); ?></span>
        </div>
        <div class="stat-box reveal reveal-delay-2">
            <div class="stat-icon classes"><i class="fas fa-school"></i></div>
            <span class="stat-num" data-target="<?php echo $class_count; ?>">0</span>
            <span class="stat-label"><?php echo get_phrase('Classes'); ?></span>
        </div>
    </div>
</section>
<?php endif; ?>

<!--   MARQUEE   -->
<div class="marquee-bar">
    <div class="marquee-track">
        <span class="marquee-item"><i class="fas fa-graduation-cap"></i> <?php echo get_phrase('Welcome to Hawwi Academy'); ?></span>
        <span class="marquee-sep">&#9679;</span>
        <span class="marquee-item"><i class="fas fa-laptop-code"></i> <?php echo get_phrase('E-Learning Platform Now Available'); ?></span>
        <span class="marquee-sep">&#9679;</span>
        <span class="marquee-item"><i class="fas fa-wallet"></i> <?php echo get_phrase('Pay Fees via Telebirr & Mobile Money'); ?></span>
        <span class="marquee-sep">&#9679;</span>
        <span class="marquee-item"><i class="fas fa-chart-line"></i> <?php echo get_phrase('Real-Time Progress Tracking for Parents'); ?></span>
        <span class="marquee-sep">&#9679;</span>
        <span class="marquee-item"><i class="fas fa-bell"></i> <?php echo get_phrase('SMS Notifications for Attendance & Results'); ?></span>
        <span class="marquee-sep">&#9679;</span>
        <span class="marquee-item"><i class="fas fa-book-open"></i> <?php echo get_phrase('Digital Library with Thousands of Resources'); ?></span>
        <span class="marquee-sep">&#9679;</span>
        <span class="marquee-item"><i class="fas fa-shield-halved"></i> <?php echo get_phrase('Paperless Admission — Apply Online Today'); ?></span>
        <span class="marquee-sep">&#9679;</span>
        <span class="marquee-item"><i class="fas fa-chalkboard-teacher"></i> <?php echo get_phrase('Expert Teachers, Modern Curriculum'); ?></span>
        <span class="marquee-sep">&#9679;</span>
        <!-- Duplicate for seamless loop -->
        <span class="marquee-item"><i class="fas fa-graduation-cap"></i> <?php echo get_phrase('Welcome to Hawwi Academy'); ?></span>
        <span class="marquee-sep">&#9679;</span>
        <span class="marquee-item"><i class="fas fa-laptop-code"></i> <?php echo get_phrase('E-Learning Platform Now Available'); ?></span>
        <span class="marquee-sep">&#9679;</span>
        <span class="marquee-item"><i class="fas fa-wallet"></i> <?php echo get_phrase('Pay Fees via Telebirr & Mobile Money'); ?></span>
        <span class="marquee-sep">&#9679;</span>
        <span class="marquee-item"><i class="fas fa-chart-line"></i> <?php echo get_phrase('Real-Time Progress Tracking for Parents'); ?></span>
        <span class="marquee-sep">&#9679;</span>
        <span class="marquee-item"><i class="fas fa-bell"></i> <?php echo get_phrase('SMS Notifications for Attendance & Results'); ?></span>
        <span class="marquee-sep">&#9679;</span>
        <span class="marquee-item"><i class="fas fa-book-open"></i> <?php echo get_phrase('Digital Library with Thousands of Resources'); ?></span>
        <span class="marquee-sep">&#9679;</span>
        <span class="marquee-item"><i class="fas fa-shield-halved"></i> <?php echo get_phrase('Paperless Admission — Apply Online Today'); ?></span>
        <span class="marquee-sep">&#9679;</span>
        <span class="marquee-item"><i class="fas fa-chalkboard-teacher"></i> <?php echo get_phrase('Expert Teachers, Modern Curriculum'); ?></span>
        <span class="marquee-sep">&#9679;</span>
    </div>
</div>

<!-- ===================== ADMISSION CTA BANNER ===================== -->
<section class="admission-cta" id="admission-cta">
    <div class="admission-cta-inner">
        <div class="admission-cta-icon"><i class="fas fa-file-circle-check"></i></div>
        <div class="admission-cta-text">
            <span class="admission-cta-overline"><?php echo get_phrase('Admission is Open'); ?></span>
            <h3><?php echo get_phrase('Enroll Your Child Today'); ?></h3>
            <p><?php echo get_phrase('Admission is now open for the'); ?> <?php echo date('Y') . '/' . (date('Y') + 1); ?> <?php echo get_phrase('academic year. Apply online in just a few minutes.'); ?></p>
        </div>
        <div class="admission-cta-actions">
            <a href="public/admission.php" class="btn-hero btn-hero-primary"><i class="fas fa-paper-plane"></i> <?php echo get_phrase('Register Now'); ?></a>
            <a href="#about" class="btn-hero btn-hero-outline"><i class="fas fa-info-circle"></i> <?php echo get_phrase('Learn More'); ?></a>
        </div>
    </div>
</section>

<!--   FEATURES   -->
<section class="features" id="features">
    <div class="section-header reveal">
        <span class="overline"><?php echo get_phrase('What We Offer'); ?></span>
        <h2><?php echo get_phrase('Powerful'); ?> <span><?php echo get_phrase('Features'); ?></span></h2>
        <p><?php echo get_phrase('Comprehensive tools designed to streamline every aspect of school management'); ?></p>
        <div class="section-divider"></div>
    </div>
    <div class="features-grid">
        <a href="features.php#elibrary" class="feature-card reveal" style="text-decoration:none;color:inherit;">
            <div class="feature-icon-wrap"><i class="fas fa-book-open"></i></div>
            <div>
                <h4><?php echo get_phrase('E-Library Management'); ?></h4>
                <p><?php echo get_phrase('Easily manage library items and track borrowing of both teachers and students with digital cataloging and automated alerts.'); ?></p>
            </div>
        </a>
        <a href="features.php#reports" class="feature-card reveal reveal-delay-1" style="text-decoration:none;color:inherit;">
            <div class="feature-icon-wrap"><i class="fas fa-chart-line"></i></div>
            <div>
                <h4><?php echo get_phrase('Real-Time Reports'); ?></h4>
                <p><?php echo get_phrase('View all necessary reports concerning fees, academics, attendance and more with just a click and data-driven insights.'); ?></p>
            </div>
        </a>
        <a href="features.php#elearning" class="feature-card reveal reveal-delay-2" style="text-decoration:none;color:inherit;">
            <div class="feature-icon-wrap"><i class="fas fa-laptop-code"></i></div>
            <div>
                <h4><?php echo get_phrase('E-Learning and Grading'); ?></h4>
                <p><?php echo get_phrase('Conduct online examinations, enter marks, generate customized report cards instantly with automated grading.'); ?></p>
            </div>
        </a>
        <a href="features.php#admission" class="feature-card reveal reveal-delay-3" style="text-decoration:none;color:inherit;">
            <div class="feature-icon-wrap"><i class="fas fa-file-circle-check"></i></div>
            <div>
                <h4><?php echo get_phrase('Paperless Admission'); ?></h4>
                <p><?php echo get_phrase('Verify documents digitally, collect admission fees, auto-allot batches and subjects with seamless digital workflows.'); ?></p>
            </div>
        </a>
        <a href="features.php#fees" class="feature-card reveal reveal-delay-4" style="text-decoration:none;color:inherit;">
            <div class="feature-icon-wrap"><i class="fas fa-money-bill-wave"></i></div>
            <div>
                <h4><?php echo get_phrase('Fees Management'); ?></h4>
                <p><?php echo get_phrase('Automatic fee collection, tax calculation, late fees, discounts, and defaulter monitoring with integrated payment gateways.'); ?></p>
            </div>
        </a>
        <a href="features.php#classroom" class="feature-card reveal reveal-delay-5" style="text-decoration:none;color:inherit;">
            <div class="feature-icon-wrap"><i class="fas fa-video"></i></div>
            <div>
                <h4><?php echo get_phrase('Online Classroom'); ?></h4>
                <p><?php echo get_phrase('Enable teachers, students, and parents to interact from anywhere at any time with live sessions and recorded lessons.'); ?></p>
            </div>
        </a>
    </div>
</section>

<!--   PAYMENT CHANNELS   -->
<section class="payment-section" id="payment-channels">
    <div class="section-header reveal">
        <span class="overline" style="color:var(--accent-light);"><?php echo get_phrase('Pay With Ease'); ?></span>
        <h2 style="color:#fff;"><?php echo get_phrase('Payment Channels'); ?></h2>
        <p style="color:rgba(255,255,255,0.7);"><?php echo get_phrase('Multiple convenient ways to pay school fees'); ?></p>
        <div class="section-divider"></div>
    </div>
    <div class="channels-grid">
        <div class="channel-card reveal">
            <div class="channel-icon"><i class="fas fa-building-columns"></i></div>
            <h4><?php echo get_phrase('Branch'); ?></h4>
            <p><?php echo get_phrase('Pay in person at any bank branch with your student ID for quick processing'); ?></p>
        </div>
        <div class="channel-card reveal reveal-delay-1">
            <div class="channel-icon"><i class="fas fa-mobile-screen-button"></i></div>
            <h4><?php echo get_phrase('USSD'); ?></h4>
            <p><?php echo get_phrase('Pay via USSD short codes on any mobile phone without internet access'); ?></p>
        </div>
        <div class="channel-card reveal reveal-delay-2">
            <div class="channel-icon"><i class="fas fa-wallet"></i></div>
            <h4><?php echo get_phrase('Mobile Money'); ?></h4>
            <p><?php echo get_phrase('Telebirr, CBE Birr, M-Pesa, and other mobile wallets accepted'); ?></p>
        </div>
        <div class="channel-card reveal reveal-delay-3">
            <div class="channel-icon"><i class="fas fa-user-check"></i></div>
            <h4><?php echo get_phrase('Agent'); ?></h4>
            <p><?php echo get_phrase('Pay via authorized payment agents located conveniently near you'); ?></p>
        </div>
    </div>
</section>

<!--   ABOUT   -->
<?php if ($wbs['show_about']): ?>
<section class="about" id="about">
    <div class="about-inner">
        <div class="about-text reveal-left">
            <span class="overline"><?php echo htmlspecialchars($wbs['about_overline']); ?></span>
            <h2><?php echo htmlspecialchars($wbs['about_title']); ?> <span><?php echo $school_name; ?></span></h2>
            <p><?php echo $school_name; ?> <?php echo nl2br(htmlspecialchars($wbs['about_text1'])); ?></p>
            <p><?php echo nl2br(htmlspecialchars($wbs['about_text2'])); ?></p>
            <div class="about-features">
                <?php foreach ($wbs_about_features as $ft): ?>
                <div class="about-feat"><i class="fas fa-check-circle"></i><span><?php echo htmlspecialchars($ft); ?></span></div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="about-image reveal-right reveal-delay-2">
            <img src="bulid.jpg" alt="<?php echo $school_name; ?> Campus" onerror="this.src='<?php echo $school_logo; ?>'">
        </div>
    </div>
</section>
<?php endif; ?>

<!--   PHOTO GALLERY   -->
<section class="gallery-section" id="gallery">
    <div class="section-header reveal">
        <span class="overline"><?php echo get_phrase('Our Campus'); ?></span>
        <h2><?php echo get_phrase('School'); ?> <span><?php echo get_phrase('Gallery'); ?></span></h2>
        <p><?php echo get_phrase('A glimpse into life at Hawwi Academy'); ?></p>
        <div class="section-divider"></div>
    </div>
    <div class="gallery-grid">
        <!-- Featured: large campus shot -->
        <div class="gallery-item gallery-item-featured reveal">
            <img src="schol.jpg" alt="<?php echo $school_name; ?> Campus" onerror="this.src='<?php echo $school_logo; ?>'">
            <span class="gallery-tag"><i class="fas fa-star"></i> <?php echo get_phrase('Featured'); ?></span>
            <div class="gallery-overlay">
                <i class="fas fa-school"></i>
                <span><?php echo get_phrase('Hawwi Academy Campus'); ?></span>
            </div>
        </div>
        <!-- Building - tall -->
        <div class="gallery-item gallery-item-tall gallery-item-accent-1 reveal reveal-delay-1">
            <img src="bulid.jpg" alt="School Building" onerror="this.src='<?php echo $school_logo; ?>'">
            <span class="gallery-tag"><?php echo get_phrase('Infrastructure'); ?></span>
            <div class="gallery-overlay">
                <i class="fas fa-building"></i>
                <span><?php echo get_phrase('School Building'); ?></span>
            </div>
        </div>
        <!-- Classrooms -->
        <div class="gallery-item reveal reveal-delay-2">
            <img src="1.jpg" alt="Classroom" onerror="this.src='<?php echo $school_logo; ?>'">
            <span class="gallery-tag"><?php echo get_phrase('Academic'); ?></span>
            <div class="gallery-overlay">
                <i class="fas fa-chalkboard"></i>
                <span><?php echo get_phrase('Classrooms'); ?></span>
            </div>
        </div>
        <!-- Students -->
        <div class="gallery-item gallery-item-accent-2 reveal reveal-delay-1">
            <img src="2.jpg" alt="Students" onerror="this.src='<?php echo $school_logo; ?>'">
            <span class="gallery-tag"><?php echo get_phrase('Students'); ?></span>
            <div class="gallery-overlay">
                <i class="fas fa-user-graduate"></i>
                <span><?php echo get_phrase('Students'); ?></span>
            </div>
        </div>
        <!-- Activities -->
        <div class="gallery-item reveal reveal-delay-2">
            <img src="3.jpg" alt="Activities" onerror="this.src='<?php echo $school_logo; ?>'">
            <span class="gallery-tag"><?php echo get_phrase('Sports'); ?></span>
            <div class="gallery-overlay">
                <i class="fas fa-running"></i>
                <span><?php echo get_phrase('Activities'); ?></span>
            </div>
        </div>
        <!-- Events wide -->
        <div class="gallery-item gallery-item-wide gallery-item-accent-3 reveal reveal-delay-1">
            <img src="4.jpg" alt="Events" onerror="this.src='<?php echo $school_logo; ?>'">
            <span class="gallery-tag"><?php echo get_phrase('Events'); ?></span>
            <div class="gallery-overlay">
                <i class="fas fa-calendar-alt"></i>
                <span><?php echo get_phrase('School Events'); ?></span>
            </div>
        </div>
        <!-- Facilities tall -->
        <div class="gallery-item gallery-item-tall reveal reveal-delay-2">
            <img src="5.jpg" alt="Facilities" onerror="this.src='<?php echo $school_logo; ?>'">
            <span class="gallery-tag"><?php echo get_phrase('Facilities'); ?></span>
            <div class="gallery-overlay">
                <i class="fas fa-flask"></i>
                <span><?php echo get_phrase('Facilities'); ?></span>
            </div>
        </div>
        <!-- +More badge -->
        <div class="gallery-item reveal reveal-delay-3">
            <div class="gallery-count-badge">
                <span class="count-num">+</span>
                <span class="count-label"><?php echo get_phrase('More Photos'); ?></span>
            </div>
        </div>
    </div>
</section>

<!--   NEW FEATURES   -->
<section class="new-features" id="new-features">
    <div class="section-header reveal">
        <span class="overline"><?php echo get_phrase('What\'s New'); ?></span>
        <h2><?php echo get_phrase('Platform'); ?> <span><?php echo get_phrase('Highlights'); ?></span></h2>
        <p><?php echo get_phrase('Discover our latest features and integrations for enhanced school management'); ?></p>
        <div class="section-divider"></div>
    </div>
    <div class="new-features-grid">
        <div class="nf-card reveal">
            <span class="nf-icon">&#128241;</span>
            <h4><?php echo get_phrase('Telebirr Payment Integration'); ?></h4>
            <p><?php echo get_phrase('Pay school fees seamlessly through Telebirr mobile wallet with instant confirmation and receipt generation.'); ?></p>
        </div>
        <div class="nf-card reveal reveal-delay-1">
            <span class="nf-icon">&#128202;</span>
            <h4><?php echo get_phrase('Student Progress Tracking'); ?></h4>
            <p><?php echo get_phrase('Real-time academic performance tracking with detailed analytics, charts, and automated parent notifications.'); ?></p>
        </div>
        <div class="nf-card reveal reveal-delay-2">
            <span class="nf-icon">&#128221;</span>
            <h4><?php echo get_phrase('Electronic Attendance'); ?></h4>
            <p><?php echo get_phrase('Digital attendance system with biometric integration, QR codes, and automated absence alerts for parents.'); ?></p>
        </div>
        <div class="nf-card reveal reveal-delay-3">
            <span class="nf-icon">&#128172;</span>
            <h4><?php echo get_phrase('SMS Notifications'); ?></h4>
            <p><?php echo get_phrase('Instant SMS alerts for fee payments, attendance, exam results, school events, and emergency announcements.'); ?></p>
        </div>
        <div class="nf-card reveal">
            <span class="nf-icon">&#127891;</span>
            <h4><?php echo get_phrase('Report Card Generator'); ?></h4>
            <p><?php echo get_phrase('Generate customized, professional report cards with automated grading, comments, and PDF export for printing.'); ?></p>
        </div>
        <div class="nf-card reveal reveal-delay-1">
            <span class="nf-icon">&#128106;</span>
            <h4><?php echo get_phrase('Parent Portal'); ?></h4>
            <p><?php echo get_phrase('Parents can monitor attendance, view grades, pay fees online, and communicate directly with teachers in real-time.'); ?></p>
        </div>
        <div class="nf-card reveal reveal-delay-2">
            <span class="nf-icon">&#128203;</span>
            <h4><?php echo get_phrase('Digital Admissions'); ?></h4>
            <p><?php echo get_phrase('Paperless admission process with online applications, document verification, and automated class assignment.'); ?></p>
        </div>
        <div class="nf-card reveal reveal-delay-3">
            <span class="nf-icon">&#128752;</span>
            <h4><?php echo get_phrase('Class Analytics Dashboard'); ?></h4>
            <p><?php echo get_phrase('Comprehensive analytics for teachers with subject performance, student rankings, and attendance heatmaps.'); ?></p>
        </div>
        <div class="nf-card reveal">
            <span class="nf-icon">&#128652;</span>
            <h4><?php echo get_phrase('Transport & Vehicle Tracking'); ?></h4>
            <p><?php echo get_phrase('Real-time school bus location tracking, route management, vehicle maintenance monitoring, and student safety alerts with GPS integration.'); ?></p>
        </div>
        <div class="nf-card reveal reveal-delay-1">
            <span class="nf-icon">&#128176;</span>
            <h4><?php echo get_phrase('Payroll Management'); ?></h4>
            <p><?php echo get_phrase('Automated salary calculations, dynamic components, deductions, tax management, payroll reports, and PDF salary slip generation.'); ?></p>
        </div>
        <div class="nf-card reveal reveal-delay-2">
            <span class="nf-icon">&#128101;</span>
            <h4><?php echo get_phrase('HR & Staff Management'); ?></h4>
            <p><?php echo get_phrase('Complete employee lifecycle management including recruitment, attendance, leave tracking, performance appraisals, and document management.'); ?></p>
        </div>
        <div class="nf-card reveal reveal-delay-3">
            <span class="nf-icon">&#127968;</span>
            <h4><?php echo get_phrase('Hostel Management'); ?></h4>
            <p><?php echo get_phrase('Student accommodation tracking, room allocation, occupancy status, visitor logs, in/out time monitoring, and hostel fee collection.'); ?></p>
        </div>
        <div class="nf-card reveal">
            <span class="nf-icon">&#128197;</span>
            <h4><?php echo get_phrase('Time Table Management'); ?></h4>
            <p><?php echo get_phrase('Digital timetable scheduling with class-wise and teacher-wise views, period allocation, conflict prevention, and instant update notifications.'); ?></p>
        </div>
        <div class="nf-card reveal reveal-delay-1">
            <span class="nf-icon">&#128220;</span>
            <h4><?php echo get_phrase('Exam Dashboard'); ?></h4>
            <p><?php echo get_phrase('Comprehensive exam management with automated grading, student performance analytics, subject-wise reports, and visual result charts.'); ?></p>
        </div>
    </div>
</section>

<!--   CONTACT   -->
<!-- ===================== NEWS & EVENTS ===================== -->
<section class="news-section" id="news">
    <div class="section-header reveal">
        <span class="overline"><?php echo get_phrase('Stay Updated'); ?></span>
        <h2><?php echo get_phrase('News &'); ?> <span><?php echo get_phrase('Events'); ?></span></h2>
        <p><?php echo get_phrase('Latest school announcements and upcoming events at'); ?> <?php echo $school_name; ?></p>
        <div class="section-divider"></div>
    </div>
    <div class="news-events-grid">
        <div class="news-panel reveal">
            <div class="news-panel-title"><i class="fas fa-bullhorn"></i> <?php echo get_phrase('Latest Announcements'); ?></div>
            <?php if (empty($notice_list)): ?>
                <div style="text-align:center;padding:30px 10px;color:var(--text-muted);font-size:13px;"><i class="fas fa-inbox" style="font-size:28px;margin-bottom:8px;display:block;"></i><?php echo get_phrase('No announcements right now.'); ?></div>
            <?php else: ?>
                <?php foreach ($notice_list as $n):
                    $ptype = strtolower(trim(isset($n['notice_type']) ? $n['notice_type'] : 'general'));
                    $nt = strtotime(isset($n['created_at']) ? $n['created_at'] : '');
                ?>
                <div class="announcement-item">
                    <i class="fas fa-circle" style="font-size:8px;color:var(--primary);margin-top:7px;"></i>
                    <div style="flex:1;min-width:0;">
                        <div class="announcement-title"><?php echo htmlspecialchars($n['title']); ?><span class="pri-badge pri-<?php echo htmlspecialchars($ptype); ?>"><?php echo htmlspecialchars(ucfirst($ptype)); ?></span></div>
                        <div class="announcement-content"><?php echo htmlspecialchars(isset($n['content']) ? $n['content'] : ''); ?></div>
                        <div class="announcement-date"><i class="far fa-clock"></i><?php echo $nt ? date('M d, Y', $nt) : ''; ?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
            <div class="panel-footer"><a href="public/news.php"><i class="fas fa-arrow-right"></i> <?php echo get_phrase('View All News'); ?></a></div>
        </div>
        <div class="events-panel reveal reveal-delay-1">
            <div class="news-panel-title"><i class="fas fa-calendar-alt"></i> <?php echo get_phrase('Upcoming Events'); ?></div>
            <?php if (empty($event_list)): ?>
                <div style="text-align:center;padding:30px 10px;color:var(--text-muted);font-size:13px;"><i class="fas fa-calendar-xmark" style="font-size:28px;margin-bottom:8px;display:block;"></i><?php echo get_phrase('No upcoming events.'); ?></div>
            <?php else: ?>
                <?php foreach ($event_list as $e):
                    $ev_ts = strtotime($e['event_date']);
                    $ev_color = (isset($e['color']) && preg_match('/^#[0-9a-fA-F]{6}$/', $e['color'])) ? $e['color'] : 'var(--primary)';
                ?>
                <div class="event-item">
                    <div class="event-date-chip" style="background:<?php echo $ev_color; ?>;">
                        <span class="ev-day"><?php echo date('d', $ev_ts); ?></span>
                        <span class="ev-mon"><?php echo date('M', $ev_ts); ?></span>
                    </div>
                    <div style="flex:1;min-width:0;">
                        <div class="event-title"><?php echo htmlspecialchars($e['title']); ?></div>
                        <?php if (!empty($e['description'])): ?><div class="event-desc"><?php echo htmlspecialchars($e['description']); ?></div><?php endif; ?>
                        <div class="event-meta">
                            <?php if (!empty($e['event_time'])): ?><i class="fas fa-clock"></i><?php echo date('h:i A', strtotime($e['event_time'])); ?><?php endif; ?>
                            <?php if (!empty($e['location'])): ?><i class="fas fa-map-marker-alt"></i><?php echo htmlspecialchars($e['location']); ?><?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
            <div class="panel-footer"><a href="#contact"><i class="fas fa-arrow-right"></i> <?php echo get_phrase('Plan a visit'); ?></a></div>
        </div>
    </div>
</section>

<section class="contact" id="contact">
    <div class="section-header reveal">
        <span class="overline"><?php echo get_phrase('Get in Touch'); ?></span>
        <h2><?php echo get_phrase('Contact'); ?> <span><?php echo get_phrase('Us'); ?></span></h2>
        <p><?php echo get_phrase('We\'d love to hear from you. Reach out through any of the channels below'); ?></p>
        <div class="section-divider"></div>
    </div>
    <div class="contact-grid">
        <div class="contact-card reveal">
            <div class="contact-icon"><i class="fas fa-location-dot"></i></div>
            <h4><?php echo get_phrase('Location'); ?></h4>
            <p><?php echo $school_address; ?></p>
            <a href="https://www.google.com/maps/place/Hawwi+Academy/@8.5755703,39.2717967,17z" target="_blank">
                <i class="fas fa-map-marker-alt"></i> <?php echo get_phrase('View on Map'); ?>
            </a>
        </div>
        <div class="contact-card reveal reveal-delay-1">
            <div class="contact-icon"><i class="fas fa-envelope"></i></div>
            <h4><?php echo get_phrase('Email'); ?></h4>
            <p><?php echo $school_email; ?></p>
            <a href="mailto:<?php echo $school_email; ?>">
                <i class="fas fa-paper-plane"></i> <?php echo get_phrase('Send Email'); ?>
            </a>
        </div>
        <div class="contact-card reveal reveal-delay-2">
            <div class="contact-icon"><i class="fas fa-phone"></i></div>
            <h4><?php echo get_phrase('Call'); ?></h4>
            <p><?php echo $school_phone; ?></p>
            <a href="tel:<?php echo $school_phone; ?>">
                <i class="fas fa-headset"></i> <?php echo get_phrase('Call Now'); ?>
            </a>
        </div>
    </div>
</section>

<!--   FOOTER   -->
<footer id="footer">
    <div class="footer-top">
        <div class="footer-brand">
            <span class="footer-brand-badge"><img src="<?php echo $school_logo; ?>" alt="Logo"></span>
            <h3><?php echo $school_name; ?></h3>
            <p><?php echo get_phrase('Empowering minds and shaping futures through quality education and modern technology.'); ?> <?php echo get_phrase('Our digital platform transforms how schools operate.'); ?></p>
            <div class="footer-social">
                <a href="#" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                <a href="#" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                <a href="#" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                <a href="#" aria-label="Telegram"><i class="fab fa-telegram"></i></a>
                <a href="#" aria-label="YouTube"><i class="fab fa-youtube"></i></a>
            </div>
        </div>
        <div class="footer-col">
            <h4><?php echo get_phrase('Quick Links'); ?></h4>
            <a href="#about"><i class="fas fa-chevron-right"></i> <?php echo get_phrase('About Us'); ?></a>
            <a href="public/admission.php"><i class="fas fa-chevron-right"></i> <?php echo get_phrase('Admission'); ?></a>
            <a href="public/news.php"><i class="fas fa-chevron-right"></i> <?php echo get_phrase('News'); ?></a>
            <a href="public/teacher_performance.php"><i class="fas fa-chevron-right"></i> <?php echo get_phrase('Teachers'); ?></a>
            <a href="public/vacancies.php"><i class="fas fa-chevron-right"></i> <?php echo get_phrase('Vacancies'); ?></a>
            <a href="gallery.php"><i class="fas fa-chevron-right"></i> <?php echo get_phrase('Gallery'); ?></a>
            <a href="login.php"><i class="fas fa-chevron-right"></i> <?php echo get_phrase('Portals'); ?></a>
            <a href="#contact"><i class="fas fa-chevron-right"></i> <?php echo get_phrase('Contact'); ?></a>
        </div>
        <div class="footer-col">
            <h4><?php echo get_phrase('Contact Info'); ?></h4>
            <a href="tel:<?php echo $school_phone; ?>"><i class="fas fa-phone"></i> <?php echo $school_phone; ?></a>
            <a href="mailto:<?php echo $school_email; ?>"><i class="fas fa-envelope"></i> <?php echo $school_email; ?></a>
            <a href="#"><i class="fas fa-location-dot"></i> <?php echo $school_address; ?></a>
        </div>
    </div>
    <div class="footer-bottom">
        <p>&copy; <?php echo date('Y'); ?> <?php echo $school_name; ?>. <?php echo get_phrase('All rights reserved.'); ?></p>
        <div class="footer-links">
            <a href="system_objective.php"><?php echo get_phrase('System Objective'); ?></a>
            <a href="#"><?php echo get_phrase('Privacy Policy'); ?></a>
            <a href="#"><?php echo get_phrase('Terms of Service'); ?></a>
        </div>
    </div>
</footer>

<!-- Custom Cursor -->
<div class="cursor-dot" id="cursorDot"></div>
<div class="cursor-ring" id="cursorRing"></div>

<!-- Hawwi AI Assistant -->
<div class="ai-assistant" id="aiAssistant">
    <div class="ai-widget" id="aiWidget" aria-label="Hawwi AI Assistant">
        <div class="ai-head">
            <div class="ai-avatar"><i class="fas fa-robot"></i><span class="ai-online"></span></div>
            <div class="ai-title">
                <strong>Hawwi AI</strong>
                <span><?php echo get_phrase('Online — Ask me anything'); ?></span>
            </div>
            <button class="ai-close" id="aiClose" aria-label="<?php echo get_phrase('Close assistant'); ?>"><i class="fas fa-times"></i></button>
        </div>
        <div class="ai-body" id="aiBody">
            <div class="ai-msg ai-bot"><?php echo get_phrase('Hello! Welcome to Hawwi Academy. Ask me about fees, finding a student, portals and more.'); ?></div>
        </div>
        <div class="ai-chips">
            <button class="ai-chip" data-q="fees"><?php echo get_phrase('School Fees'); ?></button>
            <button class="ai-chip" data-q="find"><?php echo get_phrase('Find Student'); ?></button>
            <button class="ai-chip" data-q="cbe"><?php echo get_phrase('CBE Pay'); ?></button>
            <button class="ai-chip" data-q="portals"><?php echo get_phrase('Portals'); ?></button>
        </div>
        <div class="ai-foot">
            <input class="ai-input" id="aiInput" type="text" placeholder="<?php echo get_phrase('Type your question...'); ?>">
            <button class="ai-send" id="aiSend" aria-label="<?php echo get_phrase('Send'); ?>"><i class="fas fa-paper-plane"></i></button>
        </div>
    </div>
    <button class="ai-launcher" id="aiLauncher" aria-label="<?php echo get_phrase('Open AI assistant'); ?>">
        <span class="pulse-ring"></span>
        <span class="ai-badge"></span>
        <i class="fas fa-robot icon-open"></i>
        <i class="fas fa-times icon-close"></i>
    </button>
</div>

<script>
(function() {
    /*   Counter Animation   */
    var countersAnimated = false;
    function animateCounters() {
        if (countersAnimated) return;
        countersAnimated = true;
        var counters = document.querySelectorAll('.stat-num[data-target]');
        for (var i = 0; i < counters.length; i++) {
            (function(el) {
                var target = parseInt(el.getAttribute('data-target'), 10);
                if (target === 0) { el.textContent = '0+'; return; }
                var duration = 2200;
                var startTime = null;
                function step(ts) {
                    if (!startTime) startTime = ts;
                    var progress = Math.min((ts - startTime) / duration, 1);
                    var eased = 1 - Math.pow(1 - progress, 4);
                    el.textContent = Math.floor(eased * target) + '+';
                    if (progress < 1) requestAnimationFrame(step);
                }
                requestAnimationFrame(step);
            })(counters[i]);
        }
    }

    /*   Hero visual — mouse parallax tilt (fine pointers only)   */
    (function () {
        var wrap = document.getElementById('heroVisual');
        var frame = document.getElementById('heroFrame');
        if (!wrap || !frame || !window.matchMedia('(pointer:fine)').matches) return;
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        var raf = null, tx = 0, ty = 0;
        function apply() {
            frame.style.transform = 'rotateY(' + tx + 'deg) rotateX(' + ty + 'deg)';
            raf = null;
        }
        wrap.addEventListener('mousemove', function (e) {
            var r = wrap.getBoundingClientRect();
            var px = (e.clientX - r.left) / r.width - 0.5;
            var py = (e.clientY - r.top) / r.height - 0.5;
            tx = px * 10; ty = -py * 8;
            if (!raf) raf = requestAnimationFrame(apply);
        });
        wrap.addEventListener('mouseleave', function () {
            tx = 0; ty = 0;
            if (!raf) raf = requestAnimationFrame(apply);
        });
    })();

    /*   IntersectionObserver for Reveal & Counters   */
    var revealObserver = new IntersectionObserver(function(entries) {
        for (var i = 0; i < entries.length; i++) {
            if (entries[i].isIntersecting) {
                entries[i].target.classList.add('visible');
                if (entries[i].target.closest('.stats-section')) {
                    animateCounters();
                }
            }
        }
    }, { threshold: 0.12 });
    var reveals = document.querySelectorAll('.reveal, .reveal-left, .reveal-right, .reveal-scale');
    for (var j = 0; j < reveals.length; j++) {
        revealObserver.observe(reveals[j]);
    }

    /*   Smooth Scroll   */
    var anchors = document.querySelectorAll('a[href^="#"]');
    for (var k = 0; k < anchors.length; k++) {
        anchors[k].addEventListener('click', function(e) {
            var href = this.getAttribute('href');
            if (!href || href === '#') return;
            e.preventDefault();
            var target = document.querySelector(href);
            if (target) {
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                /* Close mobile menu if open */
                closeMobileNav();
            }
        });
    }

    /*   Header Scroll Shadow   */
    var header = document.getElementById('header');
    function onScroll() {
        if (window.scrollY > 60) {
            header.classList.add('scrolled');
        } else {
            header.classList.remove('scrolled');
        }
    }
    window.addEventListener('scroll', onScroll);
    onScroll();

    /*   Mobile Menu   */
    var mobileOverlay = document.getElementById('mobileNav');
    var mobileToggle = document.getElementById('mobileToggle');
    var mobileClose = document.getElementById('mobileClose');
    var mobileLinks = document.querySelectorAll('.mobile-link');

    function openMobileNav() {
        mobileOverlay.style.display = 'block';
        setTimeout(function() {
            mobileOverlay.style.opacity = '1';
            mobileOverlay.children[0].style.transform = 'translateX(0)';
        }, 20);
    }
    function closeMobileNav() {
        mobileOverlay.style.opacity = '0';
        mobileOverlay.children[0].style.transform = 'translateX(100%)';
        setTimeout(function() {
            mobileOverlay.style.display = 'none';
        }, 350);
    }
    if (mobileToggle) {
        mobileToggle.addEventListener('click', function() {
            if (mobileOverlay.style.display === 'block') {
                closeMobileNav();
            } else {
                openMobileNav();
            }
        });
    }
    if (mobileClose) {
        mobileClose.addEventListener('click', closeMobileNav);
    }
    if (mobileOverlay) {
        mobileOverlay.addEventListener('click', function(e) {
            if (e.target === mobileOverlay) closeMobileNav();
        });
    }
    for (var m = 0; m < mobileLinks.length; m++) {
        mobileLinks[m].addEventListener('click', closeMobileNav);
    }

    /*   Stagger Reveal for Grid Children   */
    var grids = document.querySelectorAll('.features-grid, .channels-grid, .new-features-grid, .contact-grid, .gallery-grid, .about-inner');
    var gridObserver = new IntersectionObserver(function(entries) {
        for (var i = 0; i < entries.length; i++) {
            if (entries[i].isIntersecting) {
                var children = entries[i].target.children;
                for (var c = 0; c < children.length; c++) {
                    (function(child, delay) {
                        child.style.transitionDelay = delay + 'ms';
                        child.classList.add('visible');
                    })(children[c], c * 100);
                }
                gridObserver.unobserve(entries[i].target);
            }
        }
    }, { threshold: 0.08 });
    for (var g = 0; g < grids.length; g++) {
        var kids = grids[g].children;
        for (var h = 0; h < kids.length; h++) {
            if (!kids[h].classList.contains('visible') && !kids[h].classList.contains('reveal') && !kids[h].classList.contains('reveal-left') && !kids[h].classList.contains('reveal-right') && !kids[h].classList.contains('reveal-scale')) {
                kids[h].classList.add('reveal');
            }
        }
        gridObserver.observe(grids[g]);
    }
})();
</script>
<script>
/*   Mobile portal dropdown toggle   */
(function(){
    var pw = document.querySelector('.portal-dropdown-wrap');
    if (pw && window.innerWidth <= 992) {
        pw.addEventListener('click', function(e) {
            e.preventDefault();
            this.classList.toggle('open');
        });
    }
    /* Close dropdown on outside click */
    document.addEventListener('click', function(e) {
        var pw2 = document.querySelector('.portal-dropdown-wrap');
        if (pw2 && !pw2.contains(e.target)) pw2.classList.remove('open');
    });
})();
</script>
<script>
/* --- Page Loader (session-based: shows once per session) --- */
(function(){
    var loader = document.getElementById('pageLoader');
    if (loader) {
        if (sessionStorage.getItem('elmsPageLoaderShown')) {
            loader.style.display = 'none';
        } else {
            sessionStorage.setItem('elmsPageLoaderShown', '1');
            window.addEventListener('load', function() {
                setTimeout(function() { loader.classList.add('hidden'); }, 400);
            });
            setTimeout(function() { loader.classList.add('hidden'); }, 3000);
        }
    }

    /* --- Scroll Position Memory --- */
    (function() {
        var key = 'elmsScroll_' + window.location.pathname;
        var saved = sessionStorage.getItem(key);
        if (saved) {
            window.scrollTo(0, parseInt(saved));
            sessionStorage.removeItem(key);
        }
        window.addEventListener('beforeunload', function() {
            sessionStorage.setItem(key, window.scrollY || document.documentElement.scrollTop);
        });
    })();

    /* --- Scroll Progress Bar --- */
    var progressBar = document.getElementById('scrollProgress');
    if (progressBar) {
        window.addEventListener('scroll', function() {
            var scrollTop = window.pageYOffset || document.documentElement.scrollTop;
            var docHeight = document.documentElement.scrollHeight - document.documentElement.clientHeight;
            var scrollPercent = docHeight > 0 ? (scrollTop / docHeight) * 100 : 0;
            progressBar.style.width = scrollPercent + '%';
        });
    }

    /* --- Back to Top --- */
    var backBtn = document.getElementById('backToTop');
    if (backBtn) {
        window.addEventListener('scroll', function() {
            if (window.pageYOffset > 400) {
                backBtn.classList.add('visible');
            } else {
                backBtn.classList.remove('visible');
            }
        });
        backBtn.addEventListener('click', function() {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    /* --- Typewriter Effect --- */
    var twElement = document.getElementById('heroTypewriter');
    if (twElement) {
        var phrases = <?php echo json_encode(array_values($wbs_taglines)); ?>;
        var phraseIdx = 0;
        var charIdx = 0;
        var isDeleting = false;
        var typeSpeed = 80;

        function typeLoop() {
            var current = phrases[phraseIdx];
            if (isDeleting) {
                charIdx--;
                typeSpeed = 40;
            } else {
                charIdx++;
                typeSpeed = 80;
            }

            twElement.textContent = current.substring(0, charIdx);

            if (!isDeleting && charIdx === current.length) {
                typeSpeed = 2000;
                isDeleting = true;
            } else if (isDeleting && charIdx === 0) {
                isDeleting = false;
                phraseIdx = (phraseIdx + 1) % phrases.length;
                typeSpeed = 500;
            }

            setTimeout(typeLoop, typeSpeed);
        }
        setTimeout(typeLoop, 1200);
    }

    /* --- Card spotlight: color glow that follows the mouse --- */
    var spotCards = document.querySelectorAll('.feature-card, .nf-card, .contact-card, .portal-card');
    function onCardMove(e) {
        var rect = this.getBoundingClientRect();
        var x = ((e.clientX - rect.left) / rect.width) * 100;
        var y = ((e.clientY - rect.top) / rect.height) * 100;
        this.style.setProperty('--mx', x + '%');
        this.style.setProperty('--my', y + '%');
        this.classList.add('spotlight');
    }
    function onCardLeave() {
        this.classList.remove('spotlight');
    }
    for (var sc = 0; sc < spotCards.length; sc++) {
        spotCards[sc].addEventListener('mousemove', onCardMove);
        spotCards[sc].addEventListener('mouseleave', onCardLeave);
    }

    /* --- Magnetic Button Effect --- */
    var magneticBtns = document.querySelectorAll('.btn-hero, .btn-login');
    for (var b = 0; b < magneticBtns.length; b++) {
        magneticBtns[b].addEventListener('mousemove', function(e) {
            var rect = this.getBoundingClientRect();
            var x = e.clientX - rect.left - rect.width / 2;
            var y = e.clientY - rect.top - rect.height / 2;
            this.style.transform = 'translate(' + (x * 0.15) + 'px, ' + (y * 0.15) + 'px)';
        });
        magneticBtns[b].addEventListener('mouseleave', function() {
            this.style.transform = '';
        });
    }
})();
</script>

<script>
/* ============================================================
   PREMIUM INTERACTIONS — cursor, smart header, scrollspy,
   tilt, ripple, AI assistant
   ============================================================ */
(function(){
    var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var finePointer = window.matchMedia && window.matchMedia('(hover:hover) and (pointer:fine)').matches;

    /* --- Custom cursor (trailing ring + dot) --- */
    var dot = document.getElementById('cursorDot');
    var ring = document.getElementById('cursorRing');
    if (dot && ring && finePointer && !reduced) {
        document.body.classList.add('cursor-on');
        var mouseX = -100, mouseY = -100, ringX = -100, ringY = -100, scale = 1, hovering = false;
        document.addEventListener('mousemove', function(e) {
            mouseX = e.clientX; mouseY = e.clientY;
            dot.style.left = mouseX + 'px';
            dot.style.top = mouseY + 'px';
        });
        (function rafRing() {
            ringX += (mouseX - ringX) * 0.16;
            ringY += (mouseY - ringY) * 0.16;
            ring.style.left = ringX + 'px';
            ring.style.top = ringY + 'px';
            ring.style.transform = 'translate(-50%,-50%) scale(' + scale + ')';
            requestAnimationFrame(rafRing);
        })();
        document.addEventListener('mouseover', function(e) {
            hovering = !!(e.target.closest && e.target.closest('a,button,input,.ai-chip,.portal-dd-item,.feature-card,.nf-card,.channel-card,.portal-card,.contact-card,.gallery-item'));
            scale = hovering ? 1.7 : 1;
            ring.style.background = hovering ? 'rgba(37,99,235,0.12)' : 'transparent';
        });
        document.addEventListener('mousedown', function() { scale = 0.8; });
        document.addEventListener('mouseup', function() { scale = hovering ? 1.7 : 1; });
        document.addEventListener('mouseleave', function() { document.body.classList.remove('cursor-on'); });
        document.addEventListener('mouseenter', function() { document.body.classList.add('cursor-on'); });
    }

    /* --- Smart header: hide on scroll down, reveal on scroll up --- */
    var lastY = window.pageYOffset, ticking = false;
    function onScrollHeader() {
        var y = window.pageYOffset;
        if (y > 140 && y > lastY) document.body.classList.add('header-hidden');
        else document.body.classList.remove('header-hidden');
        if (y > 20) document.body.classList.add('header-scrolled');
        else document.body.classList.remove('header-scrolled');
        lastY = y;
        ticking = false;
    }
    window.addEventListener('scroll', function() {
        if (!ticking) { requestAnimationFrame(onScrollHeader); ticking = true; }
    }, { passive: true });
    onScrollHeader();

    /* --- Scrollspy: highlight active nav link --- */
    var navLinks = document.querySelectorAll('.nav-center > li > a[href^="#"]');
    var spySections = [];
    for (var i = 0; i < navLinks.length; i++) {
        var sid = navLinks[i].getAttribute('href');
        if (sid && sid.length > 1 && document.querySelector(sid)) spySections.push(document.querySelector(sid));
    }
    function onScrollSpy() {
        var pos = window.pageYOffset + 130;
        var currentId = '';
        for (var j = 0; j < spySections.length; j++) {
            if (pos >= spySections[j].offsetTop) currentId = '#' + spySections[j].id;
        }
        for (var k = 0; k < navLinks.length; k++) {
            if (navLinks[k].getAttribute('href') === currentId) navLinks[k].classList.add('active');
            else navLinks[k].classList.remove('active');
        }
    }
    window.addEventListener('scroll', onScrollSpy, { passive: true });
    onScrollSpy();

    /* --- 3D tilt on cards --- */
    if (finePointer && !reduced) {
        var tiltCards = document.querySelectorAll('.feature-card, .nf-card, .channel-card, .portal-card, .contact-card, .gallery-item');
        for (var t = 0; t < tiltCards.length; t++) {
            (function(card) {
                card.style.transition = 'transform 0.25s cubic-bezier(0.22,1,0.36,1), box-shadow 0.25s';
                card.addEventListener('mousemove', function(e) {
                    var rect = card.getBoundingClientRect();
                    var px = (e.clientX - rect.left) / rect.width - 0.5;
                    var py = (e.clientY - rect.top) / rect.height - 0.5;
                    card.style.transform = 'perspective(900px) rotateY(' + (px * 6).toFixed(2) + 'deg) rotateX(' + (-py * 6).toFixed(2) + 'deg) translateY(-4px)';
                });
                card.addEventListener('mouseleave', function() {
                    card.style.transform = '';
                });
            })(tiltCards[t]);
        }
    }

    /* --- Ripple on buttons --- */
    function spawnRipple(e) {
        var btn = e.currentTarget;
        var rect = btn.getBoundingClientRect();
        var span = document.createElement('span');
        span.className = 'ripple';
        var size = Math.max(rect.width, rect.height) * 1.2;
        span.style.width = span.style.height = size + 'px';
        span.style.left = (e.clientX - rect.left - size / 2) + 'px';
        span.style.top = (e.clientY - rect.top - size / 2) + 'px';
        btn.appendChild(span);
        setTimeout(function() { span.remove(); }, 650);
    }
    var rippleTargets = document.querySelectorAll('.btn-hero-primary, .btn-hero-outline, .btn-login, .nav-phone, .ai-send');
    for (var r = 0; r < rippleTargets.length; r++) {
        rippleTargets[r].addEventListener('click', spawnRipple);
    }

    /* --- Hawwi AI Assistant --- */
    var widget = document.getElementById('aiWidget');
    var launcher = document.getElementById('aiLauncher');
    var closeBtn = document.getElementById('aiClose');
    var bodyEl = document.getElementById('aiBody');
    var input = document.getElementById('aiInput');
    var sendBtn = document.getElementById('aiSend');
    if (widget && launcher) {
        function say(text, isHtml, type) {
            var msg = document.createElement('div');
            msg.className = 'ai-msg ' + (type || 'ai-bot');
            if (isHtml) msg.innerHTML = text;
            else msg.textContent = text;
            bodyEl.appendChild(msg);
            bodyEl.scrollTop = bodyEl.scrollHeight;
        }
        function typing(show) {
            var t = document.getElementById('aiTyping');
            if (show && !t) {
                t = document.createElement('div');
                t.className = 'ai-msg ai-bot ai-typing';
                t.id = 'aiTyping';
                t.innerHTML = '<span></span><span></span><span></span>';
                bodyEl.appendChild(t);
                bodyEl.scrollTop = bodyEl.scrollHeight;
            } else if (!show && t) {
                t.remove();
            }
        }
        function respond(q) {
            q = (q || '').toLowerCase();
            var reply;
            if (/fee|payment|pay|tuition|birr|telebirr|cost|price/.test(q)) {
                reply = 'You can pay school fees via Telebirr or at the cashier office. Use the <a class="ai-link" href="cbe_pay/login.php">CBE Pay</a> or the student portal to pay online.';
            } else if (/student|find|search|look.?up|roster/.test(q)) {
                reply = 'Use the <a class="ai-link" href="find_student.php">Find Student</a> tool to look up a student\'s details and balance.';
            } else if (/cbe|commercial|bank/.test(q)) {
                reply = 'CBE Pay lets you pay fees directly with your Commercial Bank of Ethiopia account. <a class="ai-link" href="cbe_pay/login.php">Open CBE Pay</a>.';
            } else if (/portal|login|role|admin|teacher|student|parent|account|sign.?in/.test(q)) {
                reply = 'We have portals for Admin, Owner, Director, HR, Accountant, Teacher, Student and Parent. Visit the <a class="ai-link" href="login.php">Portals</a> page to get started.';
            } else if (/contact|phone|email|reach|call|address|location/.test(q)) {
                reply = 'Contact us at <a class="ai-link" href="tel:<?php echo $school_phone; ?>"><?php echo $school_phone; ?></a> or <a class="ai-link" href="mailto:<?php echo $school_email; ?>"><?php echo $school_email; ?></a>. You can also use the <a class="ai-link" href="#contact">Contact</a> section.';
            } else if (/admission|enroll|enrol|register|apply|join/.test(q)) {
                reply = 'Admissions are open! Visit the <a class="ai-link" href="public/admission.php">Admission</a> page to apply online.';
            } else if (/news|event|announce|notice|calendar/.test(q)) {
                reply = 'Check the latest <a class="ai-link" href="public/news.php">News</a> and events, or view the announcements on this page.';
            } else if (/teacher|vacanc|job|hiring/.test(q)) {
                reply = 'See open positions on the <a class="ai-link" href="public/vacancies.php">Vacancies</a> page.';
            } else if (/who|what|about|system|elms/.test(q)) {
                reply = 'Hawwi Academy Education Management System (ELMS) manages students, fees, attendance, results, payroll and more in one place.';
            } else if (/hi|hello|hey|salam|selam|help/.test(q)) {
                reply = 'Hello! I\'m the Hawwi AI assistant. Ask me about fees, finding a student, portals, admissions, news or contact info.';
            } else {
                reply = 'I can help with fees, finding students, portals, admissions, news and contact details. Could you rephrase your question?';
            }
            typing(false);
            say(reply, true);
        }
        function ask(q) {
            if (!q || !q.trim()) return;
            input.value = '';
            say(q, false, 'ai-user');
            setTimeout(function() { typing(true); }, 250);
            setTimeout(function() { respond(q); }, 900 + Math.random() * 400);
        }
        launcher.addEventListener('click', function() {
            widget.classList.toggle('open');
            if (widget.classList.contains('open')) input.focus();
        });
        if (closeBtn) closeBtn.addEventListener('click', function() { widget.classList.remove('open'); });
        if (sendBtn) sendBtn.addEventListener('click', function() { ask(input.value); });
        input.addEventListener('keydown', function(e) { if (e.key === 'Enter') ask(input.value); });
        var chips = document.querySelectorAll('.ai-chip');
        for (var c = 0; c < chips.length; c++) {
            chips[c].addEventListener('click', function() { ask(this.getAttribute('data-q')); });
        }
        document.addEventListener('click', function(e) {
            if (e.target.closest('#aiAssistant')) return;
            if (widget.classList.contains('open')) widget.classList.remove('open');
        });
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && widget.classList.contains('open')) widget.classList.remove('open');
        });
    }
})();
</script>

<script src="live-refresh.js?v=1"></script>
</body>
</html>
