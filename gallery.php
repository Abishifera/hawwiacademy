<?php
session_start();
require_once 'db.php';

$school = null;
$r = $conn->query("SELECT * FROM school_info LIMIT 1");
if ($r && $r->num_rows > 0) $school = $r->fetch_assoc();

$school_name = $school ? $school['school_name'] : 'Hawwi Academy';
$school_logo = $school && !empty($school['logo']) ? 'uploads/' . $school['logo'] : 'Logo.png';
$school_phone = $school ? $school['phone'] : '+251910236798';
$school_email = $school ? $school['email'] : 'info@hawwiacademy.com';
$school_address = $school ? $school['address'] : 'Aadama';

$conn->query("CREATE TABLE IF NOT EXISTS gallery_albums (
    id INT AUTO_INCREMENT PRIMARY KEY,
    album_name VARCHAR(255) NOT NULL,
    description TEXT,
    cover_image VARCHAR(500),
    event_date DATE,
    album_type ENUM('event','campus','activity','achievement','other') DEFAULT 'event',
    is_public TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS gallery_media (
    id INT AUTO_INCREMENT PRIMARY KEY,
    album_id INT NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_type ENUM('image','video') DEFAULT 'image',
    caption VARCHAR(500),
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (album_id) REFERENCES gallery_albums(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$filter = isset($_GET['type']) ? $conn->real_escape_string($_GET['type']) : 'all';
$album_id = isset($_GET['album']) ? intval($_GET['album']) : 0;
$valid_types = ['all','event','campus','activity','achievement'];
if (!in_array($filter, $valid_types)) $filter = 'all';

$albums = [];
if ($filter === 'all') {
    $qr = $conn->query("SELECT a.*, (SELECT COUNT(*) FROM gallery_media WHERE album_id=a.id) as media_count FROM gallery_albums a WHERE a.is_public=1 ORDER BY a.event_date DESC");
} else {
    $qr = $conn->query("SELECT a.*, (SELECT COUNT(*) FROM gallery_media WHERE album_id=a.id) as media_count FROM gallery_albums a WHERE a.is_public=1 AND a.album_type='" . $filter . "' ORDER BY a.event_date DESC");
}
if ($qr) { while ($row = $qr->fetch_assoc()) $albums[] = $row; }

$current_album = null;
$album_media = [];
if ($album_id > 0) {
    $ar = $conn->query("SELECT * FROM gallery_albums WHERE id=$album_id AND is_public=1");
    if ($ar && $ar->num_rows > 0) $current_album = $ar->fetch_assoc();
    if ($current_album) {
        $mr = $conn->query("SELECT * FROM gallery_media WHERE album_id=$album_id ORDER BY sort_order ASC, id ASC");
        if ($mr) { while ($row = $mr->fetch_assoc()) $album_media[] = $row; }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $current_album ? htmlspecialchars($current_album['album_name']) . '   ' : ''; ?>Gallery   <?php echo $school_name; ?></title>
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
            --text-muted: #94a3b8;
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

        .page-hero {
            background:linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 60%, var(--primary-light) 100%);
            color:#fff; padding:80px 20px 60px; text-align:center;
        }
        .page-hero h1 { font-size:36px; font-weight:800; margin-bottom:14px; }
        .page-hero h1 i { margin-right:12px; color:var(--accent); }
        .page-hero p { font-size:17px; color:rgba(255,255,255,0.8); max-width:700px; margin:0 auto; line-height:1.7; }
        .page-hero .breadcrumb { margin-top:16px; font-size:14px; color:rgba(255,255,255,0.6); }
        .page-hero .breadcrumb a { color:var(--accent); text-decoration:none; }
        .page-hero .breadcrumb a:hover { text-decoration:underline; }

        .gallery-section { padding:40px 20px 60px; }
        .gallery-inner { max-width:1200px; margin:0 auto; }

        .filter-bar {
            display:flex; justify-content:center; gap:8px; margin-bottom:40px; flex-wrap:wrap;
        }
        .filter-btn {
            padding:10px 22px; border-radius:50px; border:2px solid rgba(0,0,0,0.08);
            background:#ffffff; color:#1e293b; font-size:14px; font-weight:500;
            cursor:pointer; transition:all 0.3s; font-family:inherit;
            display:inline-flex; align-items:center; gap:6px;
            backdrop-filter:blur(8px);
        }
        .filter-btn:hover { border-color:var(--primary); color:var(--primary); }
        .filter-btn.active {
            background:var(--primary); color:#fff; border-color:var(--primary);
        }
        .filter-btn i { font-size:13px; }

        .albums-grid {
            display:grid; grid-template-columns:repeat(auto-fill, minmax(300px, 1fr)); gap:28px;
        }
        .album-card {
            background:#ffffff; border:1px solid rgba(0,0,0,0.06); border-radius:12px;
            overflow:hidden; transition:all 0.3s; cursor:pointer; text-decoration:none; color:inherit;
            box-shadow:0 4px 20px rgba(0,0,0,0.06); backdrop-filter:blur(12px);
        }
        .album-card:hover {
            transform:translateY(-6px); box-shadow:var(--shadow-hover); border-color:var(--primary);
        }
        .album-cover {
            position:relative; width:100%; height:220px; overflow:hidden;
            background:linear-gradient(135deg, var(--primary), var(--primary-light));
        }
        .album-cover img {
            width:100%; height:100%; object-fit:cover; transition:transform 0.5s;
        }
        .album-card:hover .album-cover img { transform:scale(1.08); }
        .album-cover .placeholder-icon {
            position:absolute; top:50%; left:50%; transform:translate(-50%,-50%);
            font-size:52px; color:rgba(255,255,255,0.7);
        }
        .album-cover .media-badge {
            position:absolute; bottom:12px; right:12px;
            background:rgba(0,0,0,0.65); color:#fff; padding:6px 12px;
            border-radius:20px; font-size:12px; font-weight:600;
            display:flex; align-items:center; gap:5px; backdrop-filter:blur(4px);
        }
        .album-info { padding:20px; }
        .album-info .album-type-badge {
            display:inline-block; padding:4px 12px; border-radius:20px;
            font-size:11px; font-weight:700; text-transform:uppercase;
            letter-spacing:0.8px; margin-bottom:10px;
        }
        .badge-event { background:rgba(37,99,235,0.1); color:#1d4ed8; }
        .badge-campus { background:rgba(16,185,129,0.1); color:#059669; }
        .badge-activity { background:rgba(245,158,11,0.1); color:#d97706; }
        .badge-achievement { background:rgba(37,99,235,0.1); color:#1d4ed8; }
        .badge-other { background:rgba(0,0,0,0.04); color:#475569; }
        .album-info h3 {
            font-size:18px; font-weight:700; color:#1e293b; margin-bottom:8px;
            line-height:1.3;
        }
        .album-info .album-desc {
            font-size:14px; color:#475569; line-height:1.6;
            margin-bottom:12px;
            display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden;
        }
        .album-info .album-meta {
            display:flex; align-items:center; gap:16px; font-size:13px; color:#64748b;
        }
        .album-info .album-meta i { margin-right:4px; color:var(--primary); font-size:12px; }

        .back-link {
            display:inline-flex; align-items:center; gap:6px;
            padding:10px 20px; border-radius:6px; background:#ffffff;
            border:1px solid rgba(0,0,0,0.08); color:#1e293b; font-size:14px;
            font-weight:500; text-decoration:none; transition:all 0.3s; margin-bottom:24px;
        }
        .back-link:hover { background:var(--primary); color:#fff; border-color:var(--primary); }

        .album-header {
            display:flex; align-items:center; justify-content:space-between;
            margin-bottom:28px; flex-wrap:wrap; gap:16px;
        }
        .album-header h2 { font-size:26px; font-weight:700; color:#000000; }
        .album-header .album-date {
            font-size:14px; color:#000000; display:flex; align-items:center; gap:6px;
        }
        .album-desc-full {
            font-size:15px; color:#000000; line-height:1.8;
            margin-bottom:28px; max-width:800px;
        }

        .media-grid {
            display:grid; grid-template-columns:repeat(auto-fill, minmax(220px, 1fr)); gap:16px;
        }
        .media-item {
            position:relative; border-radius:10px; overflow:hidden;
            cursor:pointer; aspect-ratio:4/3; background:#e2e8f0;
            box-shadow:0 4px 20px rgba(0,0,0,0.06); transition:all 0.3s;
        }
        .media-item:hover {
            transform:translateY(-4px); box-shadow:var(--shadow-hover);
        }
        .media-item img {
            width:100%; height:100%; object-fit:cover; transition:transform 0.5s;
        }
        .media-item:hover img { transform:scale(1.06); }
        .media-item .video-overlay {
            position:absolute; inset:0;
            display:flex; align-items:center; justify-content:center;
            background:rgba(0,0,0,0.3); opacity:0; transition:opacity 0.3s;
        }
        .media-item:hover .video-overlay { opacity:1; }
        .media-item .play-btn {
            width:56px; height:56px; border-radius:50%;
            background:var(--accent); color:#fff;
            display:flex; align-items:center; justify-content:center;
            font-size:22px; box-shadow:0 4px 20px rgba(0,0,0,0.3);
        }
        .media-item .media-caption {
            position:absolute; bottom:0; left:0; right:0;
            padding:10px 14px; background:linear-gradient(transparent, rgba(0,0,0,0.7));
            color:#fff; font-size:12px; font-weight:500;
            opacity:0; transition:opacity 0.3s;
        }
        .media-item:hover .media-caption { opacity:1; }

        .empty-state {
            text-align:center; padding:80px 20px; color:#475569;
        }
        .empty-state i { font-size:60px; color:rgba(0,0,0,0.06); margin-bottom:20px; display:block; }
        .empty-state h3 { font-size:22px; font-weight:600; color:#1e293b; margin-bottom:10px; }
        .empty-state p { font-size:15px; max-width:400px; margin:0 auto; }

        .lightbox {
            display:none; position:fixed; inset:0; z-index:9999;
            background:rgba(0,0,0,0.92); backdrop-filter:blur(6px);
            align-items:center; justify-content:center;
        }
        .lightbox.active { display:flex; }
        .lightbox-close {
            position:absolute; top:20px; right:24px;
            width:44px; height:44px; border-radius:50%; border:none;
            background:rgba(255,255,255,0.15); color:#fff; font-size:22px;
            cursor:pointer; transition:all 0.3s; z-index:10;
            display:flex; align-items:center; justify-content:center;
        }
        .lightbox-close:hover { background:rgba(255,255,255,0.3); }
        .lightbox-nav {
            position:absolute; top:50%; transform:translateY(-50%);
            width:50px; height:50px; border-radius:50%; border:none;
            background:rgba(255,255,255,0.12); color:#fff; font-size:20px;
            cursor:pointer; transition:all 0.3s; z-index:10;
            display:flex; align-items:center; justify-content:center;
        }
        .lightbox-nav:hover { background:rgba(255,255,255,0.3); }
        .lightbox-prev { left:20px; }
        .lightbox-next { right:20px; }
        .lightbox-img {
            max-width:90vw; max-height:85vh; object-fit:contain;
            border-radius:6px; box-shadow:0 10px 40px rgba(0,0,0,0.5);
        }
        .lightbox-caption {
            position:absolute; bottom:24px; left:50%; transform:translateX(-50%);
            color:#fff; font-size:14px; font-weight:500; text-align:center;
            background:rgba(0,0,0,0.5); padding:8px 20px; border-radius:20px;
            max-width:600px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;
        }
        .lightbox-counter {
            position:absolute; top:24px; left:24px;
            color:rgba(255,255,255,0.7); font-size:14px; font-weight:500;
        }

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
            display:flex; justify-content:space-between; align-items:center;
            flex-wrap:wrap; gap:10px;
        }
        .footer-bottom p { font-size:13px; color:rgba(255,255,255,0.5); margin:0; }

        @media(max-width:992px) {
            .footer-top { grid-template-columns:1fr 1fr; }
        }
        @media(max-width:768px) {
            .nav-menu { display:none; }
            .mobile-toggle { display:block; }
            .page-hero h1 { font-size:26px; }
            .albums-grid { grid-template-columns:1fr 1fr; }
            .media-grid { grid-template-columns:repeat(auto-fill, minmax(160px, 1fr)); gap:10px; }
            .filter-bar { gap:6px; }
            .filter-btn { padding:8px 16px; font-size:13px; }
            .footer-top { grid-template-columns:1fr; }
            .lightbox-nav { width:40px; height:40px; font-size:16px; }
            .lightbox-prev { left:10px; }
            .lightbox-next { right:10px; }
        }
        @media(max-width:480px) {
            .albums-grid { grid-template-columns:1fr; }
            .media-grid { grid-template-columns:1fr 1fr; }
            .album-cover { height:180px; }
            .album-header { flex-direction:column; align-items:flex-start; }
        }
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
                <li><a href="index.php"><?php echo get_phrase('Home'); ?></a></li>
                <li><a href="public/admission.php"><?php echo get_phrase('Admission'); ?></a></li>
                <li><a href="public/news.php"><?php echo get_phrase('News'); ?></a></li>
                <li><a href="public/vacancies.php"><?php echo get_phrase('Vacancies'); ?></a></li>
                <li><a href="gallery.php" class="active"><?php echo get_phrase('Gallery'); ?></a></li>
                <li><a href="public/testimonials.php"><?php echo get_phrase('Testimonials'); ?></a></li>
                <li><a href="index.php#portals"><?php echo get_phrase('Portals'); ?></a></li>
                <li><a href="index.php#contact"><?php echo get_phrase('Contact'); ?></a></li>
                <li><a href="admin/login.php" class="nav-cta"><i class="fas fa-sign-in-alt"></i> <?php echo get_phrase('Login'); ?></a></li>
            </ul>
        </nav>
        <a href="tel:<?php echo $school_phone; ?>" class="nav-phone"><i class="fas fa-phone"></i> <?php echo $school_phone; ?></a>
        <button class="mobile-toggle" onclick="document.querySelector('.nav-menu').classList.toggle('show')">
            <i class="fas fa-bars"></i>
        </button>
    </div>
</header>

<section class="page-hero">
    <?php if ($current_album): ?>
        <h1><i class="fas fa-images"></i> <?php echo htmlspecialchars($current_album['album_name']); ?></h1>
        <p><?php echo $current_album['description'] ? htmlspecialchars($current_album['description']) : get_phrase('Browse media from this album'); ?></p>
        <div class="breadcrumb">
            <a href="index.php"><?php echo get_phrase('Home'); ?></a> / <a href="gallery.php"><?php echo get_phrase('Gallery'); ?></a> / <?php echo htmlspecialchars($current_album['album_name']); ?>
        </div>
    <?php else: ?>
        <h1><i class="fas fa-images"></i> <?php echo get_phrase('School Gallery'); ?></h1>
        <p><?php echo get_phrase('Browse through our collection of photos and videos from school events, campus life, activities, and achievements.'); ?></p>
        <div class="breadcrumb"><a href="index.php"><?php echo get_phrase('Home'); ?></a> / <?php echo get_phrase('Gallery'); ?></div>
    <?php endif; ?>
</section>

<section class="gallery-section">
    <div class="gallery-inner">

        <?php if ($current_album): ?>

            <a href="gallery.php<?php echo $filter !== 'all' ? '?type=' . $filter : ''; ?>" class="back-link">
                <i class="fas fa-arrow-left"></i> <?php echo get_phrase('Back to Albums'); ?>
            </a>

            <?php if ($current_album['description']): ?>
                <p class="album-desc-full"><?php echo htmlspecialchars($current_album['description']); ?></p>
            <?php endif; ?>

            <?php if (empty($album_media)): ?>
                <div class="empty-state">
                    <i class="fas fa-photo-video"></i>
                    <h3><?php echo get_phrase('No Media Yet'); ?></h3>
                    <p><?php echo get_phrase("This album doesn't have any photos or videos yet. Check back soon!"); ?></p>
                </div>
            <?php else: ?>
                <div class="media-grid" id="mediaGrid">
                    <?php foreach ($album_media as $idx => $media): ?>
                        <div class="media-item" data-index="<?php echo $idx; ?>"
                             <?php if ($media['file_type'] === 'image'): ?>
                                 onclick="openLightbox(<?php echo $idx; ?>)"
                             <?php endif; ?>
                        >
                            <?php if ($media['file_type'] === 'image'): ?>
                                <img src="<?php echo htmlspecialchars($media['file_path']); ?>"
                                     alt="<?php echo htmlspecialchars($media['caption'] ?: $current_album['album_name']); ?>"
                                     loading="lazy">
                            <?php else: ?>
                                <video preload="metadata" muted>
                                    <source src="<?php echo htmlspecialchars($media['file_path']); ?>" type="video/mp4">
                                </video>
                                <div class="video-overlay">
                                    <div class="play-btn"><i class="fas fa-play"></i></div>
                                </div>
                            <?php endif; ?>
                            <?php if ($media['caption']): ?>
                                <div class="media-caption"><?php echo htmlspecialchars($media['caption']); ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        <?php else: ?>

            <div class="filter-bar">
                <a href="gallery.php" class="filter-btn <?php echo $filter === 'all' ? 'active' : ''; ?>">
                    <i class="fas fa-th"></i> <?php echo get_phrase('All'); ?>
                </a>
                <a href="gallery.php?type=event" class="filter-btn <?php echo $filter === 'event' ? 'active' : ''; ?>">
                    <i class="fas fa-calendar-check"></i> <?php echo get_phrase('Events'); ?>
                </a>
                <a href="gallery.php?type=campus" class="filter-btn <?php echo $filter === 'campus' ? 'active' : ''; ?>">
                    <i class="fas fa-school"></i> <?php echo get_phrase('Campus'); ?>
                </a>
                <a href="gallery.php?type=activity" class="filter-btn <?php echo $filter === 'activity' ? 'active' : ''; ?>">
                    <i class="fas fa-running"></i> <?php echo get_phrase('Activities'); ?>
                </a>
                <a href="gallery.php?type=achievement" class="filter-btn <?php echo $filter === 'achievement' ? 'active' : ''; ?>">
                    <i class="fas fa-trophy"></i> <?php echo get_phrase('Achievements'); ?>
                </a>
            </div>

            <?php if (empty($albums)): ?>
                <div class="empty-state">
                    <i class="fas fa-images"></i>
                    <h3><?php echo get_phrase('No Albums Found'); ?></h3>
                    <p><?php echo $filter !== 'all' ? get_phrase('No public albums in this category yet.') : get_phrase('No public albums have been created yet. Check back soon!'); ?></p>
                </div>
            <?php else: ?>
                <div class="albums-grid">
                    <?php foreach ($albums as $album): ?>
                        <a href="gallery.php?album=<?php echo $album['id']; ?><?php echo $filter !== 'all' ? '&type=' . $filter : ''; ?>"
                           class="album-card">
                            <div class="album-cover">
                                <?php if (!empty($album['cover_image'])): ?>
                                    <img src="<?php echo htmlspecialchars($album['cover_image']); ?>"
                                         alt="<?php echo htmlspecialchars($album['album_name']); ?>"
                                         loading="lazy">
                                <?php else: ?>
                                    <i class="fas fa-images placeholder-icon"></i>
                                <?php endif; ?>
                                <div class="media-badge">
                                    <i class="fas fa-photo-video"></i>
                                    <?php echo intval($album['media_count']); ?> <?php echo intval($album['media_count']) === 1 ? get_phrase('item') : get_phrase('items'); ?>
                                </div>
                            </div>
                            <div class="album-info">
                                <span class="album-type-badge badge-<?php echo htmlspecialchars($album['album_type']); ?>">
                                    <?php echo htmlspecialchars(ucfirst($album['album_type'])); ?>
                                </span>
                                <h3><?php echo htmlspecialchars($album['album_name']); ?></h3>
                                <?php if ($album['description']): ?>
                                    <p class="album-desc"><?php echo htmlspecialchars($album['description']); ?></p>
                                <?php endif; ?>
                                <div class="album-meta">
                                    <?php if ($album['event_date']): ?>
                                        <span><i class="fas fa-calendar-alt"></i> <?php echo date('M d, Y', strtotime($album['event_date'])); ?></span>
                                    <?php endif; ?>
                                    <span><i class="fas fa-photo-video"></i> <?php echo intval($album['media_count']); ?> <?php echo get_phrase('media'); ?></span>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        <?php endif; ?>

    </div>
</section>

<?php if (!empty($album_media) && $current_album): ?>
<div class="lightbox" id="lightbox">
    <button class="lightbox-close" onclick="closeLightbox()"><i class="fas fa-times"></i></button>
    <button class="lightbox-nav lightbox-prev" onclick="navLightbox(-1)"><i class="fas fa-chevron-left"></i></button>
    <button class="lightbox-nav lightbox-next" onclick="navLightbox(1)"><i class="fas fa-chevron-right"></i></button>
    <span class="lightbox-counter" id="lightboxCounter"></span>
    <img class="lightbox-img" id="lightboxImg" src="" alt="">
    <div class="lightbox-caption" id="lightboxCaption"></div>
</div>
<?php endif; ?>

<footer id="footer">
    <div class="footer-top">
        <div class="footer-brand">
            <img src="<?php echo $school_logo; ?>" alt="Logo">
            <h3><?php echo $school_name; ?></h3>
            <p><?php echo get_phrase('Empowering minds and shaping futures through quality education and modern technology.'); ?></p>
        </div>
        <div class="footer-col">
            <h4><?php echo get_phrase('Quick Links'); ?></h4>
            <a href="index.php"><i class="fas fa-chevron-right"></i> <?php echo get_phrase('Home'); ?></a>
            <a href="public/admission.php"><i class="fas fa-chevron-right"></i> <?php echo get_phrase('Admission'); ?></a>
            <a href="public/news.php"><i class="fas fa-chevron-right"></i> <?php echo get_phrase('News'); ?></a>
            <a href="public/vacancies.php"><i class="fas fa-chevron-right"></i> <?php echo get_phrase('Vacancies'); ?></a>
            <a href="gallery.php"><i class="fas fa-chevron-right"></i> <?php echo get_phrase('Gallery'); ?></a>
            <a href="public/testimonials.php"><i class="fas fa-chevron-right"></i> <?php echo get_phrase('Testimonials'); ?></a>
            <a href="index.php#contact"><i class="fas fa-chevron-right"></i> <?php echo get_phrase('Contact'); ?></a>
        </div>
        <div class="footer-col">
            <h4><?php echo get_phrase('Portals'); ?></h4>
            <a href="admin/login.php"><i class="fas fa-chevron-right"></i> <?php echo get_phrase('Admin'); ?></a>
            <a href="teacher/login.php"><i class="fas fa-chevron-right"></i> <?php echo get_phrase('Teacher'); ?></a>
            <a href="student/login.php"><i class="fas fa-chevron-right"></i> <?php echo get_phrase('Student'); ?></a>
            <a href="parent/login.php"><i class="fas fa-chevron-right"></i> <?php echo get_phrase('Parent'); ?></a>
        </div>
        <div class="footer-col">
            <h4><?php echo get_phrase('Contact'); ?></h4>
            <a href="#"><i class="fas fa-phone"></i> <?php echo $school_phone; ?></a>
            <a href="#"><i class="fas fa-envelope"></i> <?php echo $school_email; ?></a>
            <a href="#"><i class="fas fa-map-marker-alt"></i> <?php echo $school_address; ?></a>
        </div>
    </div>
    <div class="footer-bottom">
        <p>&copy; <?php echo date('Y'); ?> <?php echo $school_name; ?>. <?php echo get_phrase('All rights reserved.'); ?></p>
        <div>
            <a href="#"><?php echo get_phrase('Privacy Policy'); ?></a>
            <a href="#"><?php echo get_phrase('Terms of Service'); ?></a>
        </div>
    </div>
</footer>

<script>
<?php if (!empty($album_media)): ?>
var mediaItems = <?php echo json_encode(array_map(function($m) {
    return ['file_path' => $m['file_path'], 'file_type' => $m['file_type'], 'caption' => isset($m['caption']) ? $m['caption'] : ''];
}, $album_media)); ?>;
var currentLightboxIndex = 0;
var imageIndices = [];

mediaItems.forEach(function(item, i) {
    if (item.file_type === 'image') imageIndices.push(i);
});

function openLightbox(idx) {
    var imgPos = imageIndices.indexOf(idx);
    if (imgPos === -1) return;
    currentLightboxIndex = imgPos;
    updateLightbox();
    document.getElementById('lightbox').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeLightbox() {
    document.getElementById('lightbox').classList.remove('active');
    document.body.style.overflow = '';
}

function navLightbox(dir) {
    currentLightboxIndex += dir;
    if (currentLightboxIndex < 0) currentLightboxIndex = imageIndices.length - 1;
    if (currentLightboxIndex >= imageIndices.length) currentLightboxIndex = 0;
    updateLightbox();
}

function updateLightbox() {
    var realIdx = imageIndices[currentLightboxIndex];
    var item = mediaItems[realIdx];
    document.getElementById('lightboxImg').src = item.file_path;
    document.getElementById('lightboxImg').alt = item.caption || '';
    document.getElementById('lightboxCaption').textContent = item.caption || '';
    document.getElementById('lightboxCounter').textContent = (currentLightboxIndex + 1) + ' / ' + imageIndices.length;
}

document.getElementById('lightbox').addEventListener('click', function(e) {
    if (e.target === this) closeLightbox();
});

document.addEventListener('keydown', function(e) {
    if (!document.getElementById('lightbox').classList.contains('active')) return;
    if (e.key === 'Escape') closeLightbox();
    if (e.key === 'ArrowLeft') navLightbox(-1);
    if (e.key === 'ArrowRight') navLightbox(1);
});
<?php endif; ?>

document.querySelectorAll('.nav-menu a:not(.nav-cta)').forEach(function(a) {
    if (a.getAttribute('href') === '#' || a.getAttribute('href') === '') return;
});
</script>

</body>
</html>
