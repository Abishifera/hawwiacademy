<?php
/**
 * ELMS Public View Page
 * Displays learning materials and resources to public users
 */

// Include database configuration (handles session start internally)
require_once 'db.php';

// Initialize variables
$page_title = "Learning Resources";
$error_message = '';
$success_message = '';
$resources = array();
$categories = array();
$total_resources = 0;
$total_pages = 1;

function sanitizeInput($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

function getCategoryIcon($name) {
    $n = strtolower($name);
    if (strpos($n, 'math') !== false) return 'fa-calculator';
    if (strpos($n, 'science') !== false || strpos($n, 'physics') !== false || strpos($n, 'chemistry') !== false) return 'fa-flask';
    if (strpos($n, 'english') !== false || strpos($n, 'language') !== false) return 'fa-language';
    if (strpos($n, 'history') !== false || strpos($n, 'civics') !== false) return 'fa-landmark';
    if (strpos($n, 'art') !== false) return 'fa-palette';
    if (strpos($n, 'sport') !== false || strpos($n, 'pe') !== false) return 'fa-running';
    if (strpos($n, 'tech') !== false || strpos($n, 'ict') !== false || strpos($n, 'computer') !== false) return 'fa-laptop-code';
    if (strpos($n, 'music') !== false) return 'fa-music';
    if (strpos($n, 'book') !== false || strpos($n, 'library') !== false) return 'fa-book-reader';
    return 'fa-folder-open';
}

// Handle search and filter parameters
$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';
$category_id = isset($_GET['category']) ? intval($_GET['category']) : 0;
$sort_by = isset($_GET['sort']) ? sanitizeInput($_GET['sort']) : 'newest';
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = 12;
$offset = ($page - 1) * $per_page;

// Check if learning_materials table exists
$tbl_check = $conn->query("SHOW TABLES LIKE 'learning_materials'");
$has_lm_table = ($tbl_check && $tbl_check->num_rows > 0);

if ($has_lm_table) {
    // Build base WHERE clause
    $where = "WHERE lm.is_published = 'published'";
    $params = array();
    $types = '';

    if ($search !== '') {
        $where .= " AND (lm.title LIKE ? OR lm.description LIKE ?)";
        $params[] = '%' . $search . '%';
        $params[] = '%' . $search . '%';
        $types .= 'ss';
    }
    if ($category_id > 0) {
        $where .= " AND lm.subject_id = ?";
        $params[] = $category_id;
        $types .= 'i';
    }

    // Sort
    $order = 'ORDER BY lm.created_at DESC';
    if ($sort_by === 'popular') $order = 'ORDER BY lm.id DESC';
    elseif ($sort_by === 'title') $order = 'ORDER BY lm.title ASC';
    elseif ($sort_by === 'rating') $order = 'ORDER BY lm.id DESC';

    // Fetch categories from subjects
    $cat_q = $conn->query("SELECT s.id, s.subject_name AS name, COUNT(lm.id) AS count
        FROM learning_materials lm
        JOIN subjects s ON lm.subject_id = s.id
        WHERE lm.is_published = 'published'
        GROUP BY s.id, s.subject_name ORDER BY s.subject_name ASC");
    if ($cat_q) { while ($c = $cat_q->fetch_assoc()) { $categories[] = $c; } }

    // Count total
    $count_sql = "SELECT COUNT(*) AS c FROM learning_materials lm $where";
    if ($types !== '') {
        $stmt = $conn->prepare($count_sql);
        elms_stmt_bind_param($stmt, $types, $params);
        $stmt->execute();
        $cr = $stmt->get_result();
        $stmt->close();
    } else {
        $cr = $conn->query($count_sql);
    }
    if ($cr && $cr->num_rows > 0) { $total_resources = intval($cr->fetch_assoc()['c']); }
    $total_pages = max(1, ceil($total_resources / $per_page));

    // Fetch resources
    $res_sql = "SELECT lm.*, s.subject_name AS category_name
        FROM learning_materials lm
        LEFT JOIN subjects s ON lm.subject_id = s.id
        $where $order LIMIT $per_page OFFSET $offset";
    if ($types !== '') {
        $stmt2 = $conn->prepare($res_sql);
        elms_stmt_bind_param($stmt2, $types, $params);
        $stmt2->execute();
        $res_q = $stmt2->get_result();
        $stmt2->close();
    } else {
        $res_q = $conn->query($res_sql);
    }
    if ($res_q) { while ($r = $res_q->fetch_assoc()) { $resources[] = $r; } }
} else {
    $error_message = "Learning materials are not available yet.";
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title); ?> - ELMS</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        *{margin:0;padding:0;box-sizing:border-box}
        body{font-family:'Segoe UI',system-ui,sans-serif;color:#333;background:#f8fafc}
        .container{max-width:1100px;margin:0 auto;padding:0 20px}
        .navbar{background:#082d45;padding:0;position:sticky;top:0;z-index:100;box-shadow:0 2px 8px rgba(0,0,0,.2)}
        .navbar .container{display:flex;align-items:center;justify-content:space-between;height:56px}
        .navbar-brand a{color:#fff;text-decoration:none;font-size:20px;font-weight:700;display:flex;align-items:center;gap:8px}
        .navbar-brand a i{color:#1ABB9C}
        .navbar-menu{display:flex;align-items:center;gap:6px}
        .navbar-menu ul{list-style:none;display:flex;gap:4px;margin:0;padding:0}
        .navbar-menu ul li a{color:rgba(255,255,255,.8);text-decoration:none;padding:8px 14px;border-radius:4px;font-size:13px;transition:.2s}
        .navbar-menu ul li a:hover,.navbar-menu ul li a.active{background:rgba(255,255,255,.12);color:#fff}
        .navbar-right{display:flex;gap:8px}
        .btn{padding:8px 18px;border-radius:4px;font-size:13px;text-decoration:none;font-weight:600;cursor:pointer;border:none;transition:.2s;display:inline-flex;align-items:center;gap:6px}
        .btn-outline{border:1px solid rgba(255,255,255,.4);color:#fff;background:transparent}
        .btn-outline:hover{background:rgba(255,255,255,.12)}
        .btn-primary{background:#2563eb;color:#fff}
        .btn-primary:hover{background:#1d4ed8}
        .btn-sm{padding:5px 12px;font-size:11px}
        .navbar-toggle{display:none;background:none;border:none;color:#fff;font-size:20px;cursor:pointer}
        .hero{background:linear-gradient(135deg,#1e40af,#2563eb,#3b82f6);padding:60px 0;text-align:center;color:#fff}
        .hero h1{font-size:32px;margin-bottom:10px}
        .hero p{font-size:16px;opacity:.85;margin-bottom:24px}
        .hero-search{max-width:600px;margin:0 auto}
        .hero-search .search-form{display:flex;gap:0;border-radius:6px;overflow:hidden;box-shadow:0 4px 16px rgba(0,0,0,.2)}
        .hero-search input{flex:1;padding:14px 18px;border:none;font-size:15px;outline:none}
        .hero-search button{padding:14px 24px;background:#f97316;color:#fff;border:none;font-size:14px;font-weight:600;cursor:pointer;display:flex;align-items:center;gap:6px}
        .main-content{padding:30px 0}
        .alert{padding:12px 16px;border-radius:6px;margin-bottom:16px;font-size:13px;display:flex;align-items:center;gap:8px}
        .alert-danger{background:#fee2e2;color:#991b1b}
        .alert-success{background:#dcfce7;color:#166534}
        .filters-section{margin-bottom:20px}
        .filter-form{display:flex;gap:12px;align-items:end;flex-wrap:wrap}
        .filter-item label{display:block;font-size:11px;font-weight:600;color:#64748b;margin-bottom:4px}
        .filter-item select{padding:8px 12px;border:1px solid #e2e8f0;border-radius:4px;font-size:13px;background:#fff}
        .results-count{font-size:12px;color:#64748b;padding-top:22px;display:block}
        .resources-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:20px}
        .resource-card{background:#fff;border-radius:8px;box-shadow:0 1px 4px rgba(0,0,0,.08);overflow:hidden;transition:.2s;cursor:pointer}
        .resource-card:hover{box-shadow:0 4px 16px rgba(0,0,0,.12);transform:translateY(-2px)}
        .resource-thumbnail{height:140px;background:#e2e8f0;display:flex;align-items:center;justify-content:center;position:relative;overflow:hidden}
        .resource-thumbnail img{width:100%;height:100%;object-fit:cover}
        .thumbnail-placeholder{font-size:36px;color:#94a3b8}
        .resource-type{position:absolute;top:8px;right:8px;background:#2563eb;color:#fff;padding:2px 8px;border-radius:3px;font-size:10px;font-weight:700}
        .resource-content{padding:14px}
        .resource-content h3{font-size:15px;margin-bottom:6px}
        .resource-content h3 a{color:#0f172a;text-decoration:none}
        .resource-content h3 a:hover{color:#2563eb}
        .resource-description{font-size:12px;color:#64748b;line-height:1.5;margin-bottom:8px}
        .resource-meta{display:flex;gap:12px;font-size:11px;color:#94a3b8;margin-bottom:10px;flex-wrap:wrap}
        .resource-meta span{display:flex;align-items:center;gap:3px}
        .resource-footer{display:flex;align-items:center;justify-content:space-between;font-size:11px;color:#94a3b8;border-top:1px solid #f1f5f9;padding-top:10px}
        .resource-footer .author,.resource-footer .date{display:flex;align-items:center;gap:4px}
        .pagination{display:flex;justify-content:center;gap:6px;margin-top:24px}
        .page-link{padding:8px 12px;border:1px solid #e2e8f0;border-radius:4px;text-decoration:none;color:#475569;font-size:13px}
        .page-link:hover,.page-link.active{background:#2563eb;color:#fff;border-color:#2563eb}
        .page-dots{padding:8px 6px;color:#94a3b8}
        .no-results{text-align:center;padding:60px 0;color:#94a3b8}
        .no-results i{margin-bottom:16px;display:block}
        .no-results h3{color:#475569;margin-bottom:8px}
        .categories-section{padding:40px 0;background:#fff;border-top:1px solid #e2e8f0}
        .categories-section h2{text-align:center;margin-bottom:24px;color:#0f172a}
        .categories-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:14px}
        .category-card{background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:20px;text-align:center;text-decoration:none;color:#475569;transition:.2s}
        .category-card:hover{border-color:#2563eb;color:#2563eb;transform:translateY(-2px);box-shadow:0 4px 12px rgba(0,0,0,.08)}
        .category-icon{font-size:28px;color:#2563eb;margin-bottom:8px}
        .category-card h4{font-size:13px;margin-bottom:4px}
        .category-count{font-size:11px;color:#94a3b8}
        .footer{background:#0f172a;color:rgba(255,255,255,.7);padding:40px 0 20px}
        .footer-grid{display:grid;grid-template-columns:2fr 1fr 1fr;gap:30px;margin-bottom:20px}
        .footer-col h4{color:#fff;margin-bottom:12px;font-size:15px}
        .footer-col p{font-size:13px;line-height:1.6}
        .footer-col ul{list-style:none;padding:0}
        .footer-col ul li{margin-bottom:6px}
        .footer-col ul li a{color:rgba(255,255,255,.6);text-decoration:none;font-size:13px}
        .footer-col ul li a:hover{color:#fff}
        .social-links{display:flex;gap:10px}
        .social-links a{width:36px;height:36px;border-radius:50%;background:rgba(255,255,255,.1);display:flex;align-items:center;justify-content:center;color:rgba(255,255,255,.7);text-decoration:none}
        .social-links a:hover{background:#2563eb;color:#fff}
        .footer-bottom{text-align:center;border-top:1px solid rgba(255,255,255,.1);padding-top:16px;font-size:12px;color:rgba(255,255,255,.4)}
        @media(max-width:768px){
            .navbar-menu{display:none;position:absolute;top:56px;left:0;right:0;background:#082d45;flex-direction:column;padding:10px;box-shadow:0 4px 12px rgba(0,0,0,.3)}
            .navbar-menu.active{display:flex}
            .navbar-menu ul{flex-direction:column;width:100%}
            .navbar-toggle{display:block}
            .hero h1{font-size:24px}
            .resources-grid{grid-template-columns:1fr}
            .footer-grid{grid-template-columns:1fr}
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="container">
            <div class="navbar-brand">
                <a href="index.php">
                    <i class="fas fa-graduation-cap"></i>
                    <span>ELMS</span>
                </a>
            </div>
            <div class="navbar-menu">
                <ul>
                    <li><a href="index.php" class="active">Home</a></li>
                    <li><a href="#resources">Resources</a></li>
                    <li><a href="#categories">Categories</a></li>
                    <li><a href="about.php">About</a></li>
                    <li><a href="contact.php">Contact</a></li>
                </ul>
                <div class="navbar-right">
                    <a href="login.php" class="btn btn-outline">Login</a>
                    <a href="register.php" class="btn btn-primary">Register</a>
                </div>
            </div>
            <!-- Mobile menu toggle -->
            <button class="navbar-toggle" aria-label="Toggle navigation">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <div class="hero-content">
                <h1>Welcome to ELMS</h1>
                <p>Discover a world of learning resources available to everyone</p>
                <div class="hero-search">
                    <form action="viewpublic.php" method="GET" class="search-form">
                        <input type="text" name="search" placeholder="Search for courses, tutorials, and more..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                        <button type="submit"><i class="fas fa-search"></i> Search</button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- Main Content -->
    <section class="main-content" id="resources">
        <div class="container">
            <!-- Display messages -->
            <?php if ($error_message): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <?php if ($success_message): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>

            <!-- Filters Section -->
            <div class="filters-section">
                <div class="filter-group">
                    <form action="viewpublic.php" method="GET" class="filter-form">
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                        
                        <div class="filter-item">
                            <label for="category">Category</label>
                            <select name="category" id="category" onchange="this.form.submit()">
                                <option value="0">All Categories</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo $category['id']; ?>" 
                                        <?php echo ($category_id == $category['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($category['name']); ?>
                                        (<?php echo $category['count']; ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="filter-item">
                            <label for="sort">Sort By</label>
                            <select name="sort" id="sort" onchange="this.form.submit()">
                                <option value="newest" <?php echo ($sort_by == 'newest') ? 'selected' : ''; ?>>Newest First</option>
                                <option value="popular" <?php echo ($sort_by == 'popular') ? 'selected' : ''; ?>>Most Popular</option>
                                <option value="title" <?php echo ($sort_by == 'title') ? 'selected' : ''; ?>>Title (A-Z)</option>
                                <option value="rating" <?php echo ($sort_by == 'rating') ? 'selected' : ''; ?>>Highest Rated</option>
                            </select>
                        </div>

                        <div class="filter-item">
                            <label>&nbsp;</label>
                            <span class="results-count">
                                <?php echo number_format($total_resources); ?> resources found
                            </span>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Resources Grid -->
            <?php if (!empty($resources)): ?>
                <div class="resources-grid">
                    <?php foreach ($resources as $resource): ?>
                        <div class="resource-card" data-id="<?php echo $resource['id']; ?>">
                            <div class="resource-thumbnail">
                                <?php if (!empty($resource['thumbnail'])): ?>
                                    <img src="<?php echo htmlspecialchars($resource['thumbnail']); ?>" 
                                         alt="<?php echo htmlspecialchars($resource['title']); ?>">
                                <?php else: ?>
                                    <div class="thumbnail-placeholder">
                                        <i class="fas fa-file-alt"></i>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($resource['type'])): ?>
                                    <span class="resource-type <?php echo strtolower($resource['type']); ?>">
                                        <?php echo strtoupper($resource['type']); ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="resource-content">
                                <h3>
                                    <a href="resource.php?id=<?php echo $resource['id']; ?>">
                                        <?php echo htmlspecialchars($resource['title']); ?>
                                    </a>
                                </h3>
                                
                                <?php if (!empty($resource['description'])): ?>
                                    <p class="resource-description">
                                        <?php echo htmlspecialchars(substr($resource['description'], 0, 150)); ?>
                                        <?php if (strlen($resource['description']) > 150): ?>...<?php endif; ?>
                                    </p>
                                <?php endif; ?>

                                <div class="resource-meta">
                                    <span class="category">
                                        <i class="fas fa-tag"></i>
                                        <?php echo htmlspecialchars(isset($resource['category_name']) ? $resource['category_name'] : 'Uncategorized'); ?>
                                    </span>
                                    <span class="rating">
                                        <i class="fas fa-star"></i>
                                        <?php echo number_format(isset($resource['rating']) ? $resource['rating'] : 0, 1); ?>
                                        (<?php echo number_format(isset($resource['rating_count']) ? $resource['rating_count'] : 0); ?>)
                                    </span>
                                    <span class="views">
                                        <i class="fas fa-eye"></i>
                                        <?php echo number_format(isset($resource['views']) ? $resource['views'] : 0); ?>
                                    </span>
                                </div>

                                <div class="resource-footer">
                                    <div class="author">
                                        <?php if (!empty($resource['author_name'])): ?>
                                            <i class="fas fa-user"></i>
                                            <?php echo htmlspecialchars($resource['author_name']); ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="date">
                                        <i class="far fa-calendar-alt"></i>
                                        <?php echo date('M d, Y', strtotime($resource['created_at'])); ?>
                                    </div>
                                    <a href="resource.php?id=<?php echo $resource['id']; ?>" 
                                       class="btn btn-sm btn-primary">
                                        View Details
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?page=1&search=<?php echo urlencode($search); ?>&category=<?php echo $category_id; ?>&sort=<?php echo urlencode($sort_by); ?>" 
                               class="page-link">
                                <i class="fas fa-chevron-left"></i><i class="fas fa-chevron-left"></i>
                            </a>
                            <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_id; ?>&sort=<?php echo urlencode($sort_by); ?>" 
                               class="page-link">
                                <i class="fas fa-chevron-left"></i>
                            </a>
                        <?php endif; ?>

                        <?php 
                        $start_page = max(1, $page - 2);
                        $end_page = min($total_pages, $page + 2);
                        
                        if ($start_page > 1): ?>
                            <span class="page-dots">...</span>
                        <?php endif; ?>

                        <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                            <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_id; ?>&sort=<?php echo urlencode($sort_by); ?>" 
                               class="page-link <?php echo ($page == $i) ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>

                        <?php if ($end_page < $total_pages): ?>
                            <span class="page-dots">...</span>
                        <?php endif; ?>

                        <?php if ($page < $total_pages): ?>
                            <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_id; ?>&sort=<?php echo urlencode($sort_by); ?>" 
                               class="page-link">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                            <a href="?page=<?php echo $total_pages; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo $category_id; ?>&sort=<?php echo urlencode($sort_by); ?>" 
                               class="page-link">
                                <i class="fas fa-chevron-right"></i><i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <div class="no-results">
                    <i class="fas fa-search fa-3x"></i>
                    <h3>No resources found</h3>
                    <p>We couldn't find any resources matching your criteria.</p>
                    <a href="viewpublic.php" class="btn btn-primary">Clear Filters</a>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Categories Section (for quick browsing) -->
    <section class="categories-section" id="categories">
        <div class="container">
            <h2>Browse by Category</h2>
            <div class="categories-grid">
                <?php foreach ($categories as $category): ?>
                    <a href="viewpublic.php?category=<?php echo $category['id']; ?>" 
                       class="category-card">
                        <div class="category-icon">
                            <i class="fas <?php echo getCategoryIcon($category['name']); ?>"></i>
                        </div>
                        <h4><?php echo htmlspecialchars($category['name']); ?></h4>
                        <span class="category-count"><?php echo $category['count']; ?> resources</span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-col">
                    <h4>ELMS</h4>
                    <p>Enterprise Learning Management System - Empowering education for everyone.</p>
                </div>
                <div class="footer-col">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="viewpublic.php">Resources</a></li>
                        <li><a href="about.php">About Us</a></li>
                        <li><a href="contact.php">Contact</a></li>
                        <li><a href="privacy.php">Privacy Policy</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>Follow Us</h4>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-linkedin"></i></a>
                        <a href="#"><i class="fab fa-youtube"></i></a>
                    </div>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> ELMS. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script>
        // Mobile menu toggle
        document.querySelector('.navbar-toggle').addEventListener('click', function() {
            document.querySelector('.navbar-menu').classList.toggle('active');
        });

        // Resource card click (optional)
        document.querySelectorAll('.resource-card').forEach(card => {
            card.addEventListener('click', function(e) {
                // Don't navigate if clicking on a link or button inside
                if (e.target.closest('a') || e.target.closest('button')) {
                    return;
                }
                const link = this.querySelector('h3 a');
                if (link) {
                    window.location.href = link.href;
                }
            });
        });

        // Smooth scroll for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                const href = this.getAttribute('href');
                if (href !== "#") {
                    e.preventDefault();
                    document.querySelector(href).scrollIntoView({
                        behavior: 'smooth'
                    });
                }
            });
        });
    </script>
</body>
</html>