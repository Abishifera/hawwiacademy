<?php
// Common CSS & JS for Hawwi Academy
// Loads master-style.css, Google Fonts, Font Awesome, Tailwind (CDN), Chart.js (CDN)
?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="master-style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<!-- Tailwind CSS (CDN) - utility layer for modern components, no build step -->
<script src="https://cdn.tailwindcss.com"></script>
<script>
    tailwind.config = {
        darkMode: 'class',
        theme: {
            extend: {
                fontFamily: { sans: ['Inter', 'sans-serif'] },
                colors: {
                    primary: { DEFAULT: '#4f46e5', dark: '#3730a3', light: '#6366f1' },
                    success: { DEFAULT: '#059669' },
                    danger: { DEFAULT: '#dc2626' },
                    warning: { DEFAULT: '#d97706' },
                    info: { DEFAULT: '#2563eb' },
                },
                sidebarWidth: { DEFAULT: '260px', collapsed: '72px' },
            },
        },
    }
</script>

<!-- Chart.js (CDN) - charts for dashboards & reports -->
<script defer src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>

<!-- Modern UI behaviours: dark mode, mobile drawer, toasts, global search -->
<script defer src="assets/js/modern-ui.js"></script>

<style>
/* ===== ELMS Modern Design System (additive, does not override legacy classes) ===== */
:root {
    --elms-sidebar-width: 260px;
    --elms-sidebar-collapsed: 72px;
    --elms-header-height: 64px;
    --elms-radius: 12px;
    --elms-radius-sm: 8px;
    --elms-shadow: 0 1px 3px 0 rgb(0 0 0 / 0.1), 0 1px 2px -1px rgb(0 0 0 / 0.1);
    --elms-shadow-lg: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
    --elms-transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
}

/* Dark theme overrides */
[data-theme="dark"] {
    --bg: #0f172a;
    --surface: #1e293b;
    --surface-hover: #334155;
    --text: #f1f5f9;
    --text-secondary: #cbd5e1;
    --text-muted: #94a3b8;
    --border: #334155;
    --border-light: #1e293b;
}

/* Modern app shell */
.elms-app {
    display: flex;
    min-height: 100vh;
    background: var(--bg);
    color: var(--text);
    transition: var(--elms-transition);
}

.elms-sidebar {
    position: fixed;
    top: 0;
    left: 0;
    height: 100vh;
    width: var(--elms-sidebar-width);
    z-index: 50;
    background: var(--surface);
    border-right: 1px solid var(--border);
    display: flex;
    flex-direction: column;
    transition: var(--elms-transition);
    overflow-y: auto;
}
.elms-sidebar.collapsed { width: var(--elms-sidebar-collapsed); }
.elms-sidebar.collapsed .elms-sidebar-label,
.elms-sidebar.collapsed .elms-sidebar-group-title,
.elms-sidebar.collapsed .elms-badge,
.elms-sidebar.collapsed .elms-sidebar-footer-text { display: none; }

.elms-sidebar-brand {
    height: var(--elms-header-height);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    padding: 0 16px;
    border-bottom: 1px solid var(--border);
    background: var(--surface);
}
.elms-sidebar-brand img { height: 32px; width: auto; border-radius: 8px; }
.elms-sidebar-brand .elms-brand-text { font-weight: 700; font-size: 1.15rem; letter-spacing: -0.5px; white-space: nowrap; }
.elms-sidebar.collapsed .elms-brand-text { display: none; }

.elms-sidebar-collapse-btn {
    position: absolute;
    top: 12px;
    right: 12px;
    width: 32px; height: 32px;
    border-radius: 8px;
    border: 1px solid var(--border);
    background: var(--surface-hover);
    color: var(--text-secondary);
    display: flex; align-items: center; justify-content: center;
    cursor: pointer;
    font-size: 1rem;
    transition: var(--elms-transition);
}
.elms-sidebar-collapse-btn:hover { color: var(--text); border-color: var(--primary-light); background: var(--primary-50); }

.elms-sidebar-scroll {
    flex: 1;
    overflow-y: auto;
    padding: 16px 8px;
}

.elms-nav-group {
    margin-bottom: 16px;
}
.elms-group-title {
    font-size: 0.68rem;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    font-weight: 700;
    color: var(--text-muted);
    padding: 8px 16px 4px;
    margin-bottom: 6px;
}

.elms-nav-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 8px 14px;
    border-radius: var(--elms-radius);
    color: var(--text-secondary);
    text-decoration: none;
    font-size: 0.88rem;
    font-weight: 500;
    margin: 0 4px;
    transition: var(--elms-transition);
    white-space: nowrap;
}
.elms-nav-item .elms-nav-icon {
    width: 28px; height: 28px;
    border-radius: 8px;
    display: grid; place-items: center;
    font-size: 1.05rem;
    flex-shrink: 0;
    background: var(--surface-hover);
    color: var(--text-muted);
    transition: var(--elms-transition);
}
.elms-nav-item:hover {
    background: var(--surface-hover);
    color: var(--text);
}
.elms-nav-item:hover .elms-nav-icon { background: var(--primary-50); color: var(--primary); }
.elms-nav-item.active {
    background: var(--primary-50);
    color: var(--primary);
    box-shadow: 0 0 0 1px rgba(79,70,229,0.15);
}
.elms-nav-item.active .elms-nav-icon { background: var(--primary); color: #fff; }

.elms-nav-item .elms-badge {
    margin-left: auto;
    font-size: 0.68rem;
    padding: 2px 8px;
    border-radius: 999px;
    background: var(--border);
    color: var(--text-muted);
    font-weight: 600;
    white-space: nowrap;
}
.elms-nav-item.active .elms-badge { background: var(--primary); color: #fff; }

.elms-mobile-overlay {
    position: fixed; inset: 0;
    background: rgb(0 0 0 / 0.45);
    z-index: 40;
    display: none;
    backdrop-filter: blur(2px);
}
.elms-mobile-overlay.open { display: block; }

/* Top bar */
.elms-header {
    position: fixed;
    top: 0; left: var(--elms-sidebar-width); right: 0;
    height: var(--elms-header-height);
    z-index: 60;
    background: var(--surface);
    border-bottom: 1px solid var(--border);
    display: flex; align-items: center; justify-content: space-between;
    padding: 0 16px;
    transition: var(--elms-transition);
}
.elms-sidebar.collapsed ~ .elms-header { left: var(--elms-sidebar-collapsed); }

.elms-menu-toggle {
    display: none;
    align-items: center; gap: 8px;
    width: 40px; height: 40px;
    border-radius: 10px;
    border: 1px solid var(--border);
    background: var(--surface-hover);
    color: var(--text);
    cursor: pointer;
    font-size: 1.15rem;
}
@media (max-width: 1024px) {
    .elms-menu-toggle { display: flex; }
    .elms-sidebar { left: calc(-1 * var(--elms-sidebar-width)); transition: var(--elms-transition); box-shadow: var(--elms-shadow-lg); }
    .elms-sidebar.open { left: 0; }
    .elms-sidebar.collapsed { left: calc(-1 * var(--elms-sidebar-width)); width: var(--elms-sidebar-width); }
    .elms-header { left: 0; }
    .elms-header .elms-search-wrap { display: none; }
}

.elms-header-left { display: flex; align-items: center; gap: 12px; }
.elms-search-wrap {
    position: relative;
    flex: 1;
    max-width: 420px;
    margin-left: 16px;
}
.elms-search-input {
    width: 100%;
    background: var(--surface-hover);
    border: 1px solid var(--border);
    color: var(--text);
    border-radius: 10px;
    padding: 8px 14px 8px 36px;
    font-size: 0.88rem;
    outline: none;
    transition: var(--elms-transition);
}
.elms-search-input::placeholder { color: var(--text-muted); }
.elms-search-input:focus { border-color: var(--primary-light); background: var(--surface); }
.elms-search-wrap .elms-search-icon {
    position: absolute; left: 12px; top: 50%; transform: translateY(-50%);
    color: var(--text-muted); font-size: 0.95rem;
}

.elms-header-right { display: flex; align-items: center; gap: 10px; }
.elms-avatar-btn {
    width: 36px; height: 36px;
    border-radius: 10px;
    border: 1px solid var(--border);
    background: var(--surface-hover);
    color: var(--text);
    display: grid; place-items: center;
    cursor: pointer;
    font-size: 1.1rem;
    transition: var(--elms-transition);
}
.elms-avatar-btn:hover { border-color: var(--primary-light); background: var(--surface); }
.elms-theme-toggle {
    width: 36px; height: 36px;
    border-radius: 10px;
    border: 1px solid var(--border);
    background: var(--surface-hover);
    color: var(--text-secondary);
    display: grid; place-items: center;
    cursor: pointer;
    font-size: 1.05rem;
    transition: var(--elms-transition);
}
.elms-theme-toggle:hover { color: var(--text); background: var(--surface); }
[data-theme="dark"] .elms-theme-toggle .elms-sun { display: none; }
[data-theme="dark"] .elms-theme-toggle .elms-moon { display: block; }
.elms-theme-toggle .elms-moon { display: none; }

/* User profile in header */
.elms-user-chip {
    display: flex; align-items: center; gap: 8px;
    padding: 6px 12px;
    border-radius: 10px;
    border: 1px solid var(--border);
    background: var(--surface-hover);
    color: var(--text);
    font-size: 0.88rem;
    font-weight: 500;
    cursor: pointer;
    transition: var(--elms-transition);
}
.elms-user-chip:hover { background: var(--surface); border-color: var(--primary-light); }
.elms-user-chip .elms-user-avatar {
    width: 30px; height: 30px;
    border-radius: 50%;
    background: var(--primary);
    color: #fff;
    display: grid; place-items: center;
    font-size: 0.8rem;
    font-weight: 700;
    flex-shrink: 0;
}

/* Breadcrumb */
.elms-breadcrumbs {
    padding: 16px 24px 8px;
    margin-left: var(--elms-sidebar-width);
    transition: var(--elms-transition);
}
.elms-sidebar.collapsed ~ .elms-breadcrumbs { margin-left: var(--elms-sidebar-collapsed); }
@media (max-width: 1024px) { .elms-breadcrumbs { margin-left: 0; padding-left: 16px; padding-right: 16px; } }

.elms-breadcrumb {
    display: flex; align-items: center; gap: 6px;
    font-size: 0.82rem;
    color: var(--text-muted);
    margin-bottom: 2px;
}
.elms-breadcrumb a { color: var(--primary-light); text-decoration: none; font-weight: 500; }
.elms-breadcrumb a:hover { text-decoration: underline; }
.elms-breadcrumb .elms-cr-sep { color: var(--text-muted); font-size: 0.65rem; }

/* Page header */
.elms-page-header {
    padding: 12px 24px 2px;
    margin-left: var(--elms-sidebar-width);
    transition: var(--elms-transition);
    display: flex; align-items: center; justify-content: space-between; gap: 16px;
    flex-wrap: wrap;
}
.elms-sidebar.collapsed ~ .elms-page-header { margin-left: var(--elms-sidebar-collapsed); }
@media (max-width: 1024px) { .elms-page-header { margin-left: 0; padding-left: 16px; padding-right: 16px; } }

.elms-page-title { font-size: 1.35rem; font-weight: 700; color: var(--text); margin: 0; letter-spacing: -0.2px; }
.elms-page-sub { font-size: 0.9rem; color: var(--text-secondary); margin: 2px 0 0; }

/* Main content */
.elms-main {
    flex: 1;
    margin-left: var(--elms-sidebar-width);
    padding: 24px;
    min-height: 100vh;
    transition: var(--elms-transition);
}
.elms-sidebar.collapsed ~ .elms-main { margin-left: var(--elms-sidebar-collapsed); }
@media (max-width: 1024px) { .elms-main { margin-left: 0; padding: 16px; } }

/* Stat cards */
.elms-stat-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 16px;
    margin-bottom: 24px;
}
.elms-stat-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--elms-radius);
    padding: 18px;
    display: flex; align-items: center; justify-content: space-between;
    box-shadow: var(--elms-shadow);
    transition: var(--elms-transition);
}
.elms-stat-card:hover { box-shadow: var(--elms-shadow-lg); transform: translateY(-2px); }
.elms-stat-info .elms-stat-label { font-size: 0.8rem; color: var(--text-muted); font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 4px; }
.elms-stat-info .elms-stat-value { font-size: 1.9rem; font-weight: 800; color: var(--text); line-height: 1.1; }
.elms-stat-info .elms-stat-delta { font-size: 0.78rem; font-weight: 600; margin-top: 4px; }
.elms-stat-delta.positive { color: var(--success); }
.elms-stat-delta.negative { color: var(--danger); }
.elms-stat-delta.neutral { color: var(--text-muted); }
.elms-stat-icon { width: 44px; height: 44px; border-radius: 14px; display: grid; place-items: center; font-size: 1.35rem; color: #fff; box-shadow: var(--elms-shadow); }

/* Section card */
.elms-card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--elms-radius);
    box-shadow: var(--elms-shadow);
    margin-bottom: 20px;
    overflow: hidden;
}
.elms-card-header {
    padding: 16px 20px;
    border-bottom: 1px solid var(--border);
    display: flex; align-items: center; justify-content: space-between;
    background: var(--surface-hover);
}
.elms-card-title { font-size: 1rem; font-weight: 700; color: var(--text); margin: 0; display: flex; align-items: center; gap: 8px; }
.elms-card-body { padding: 20px; }

/* Data table */
.elms-table-wrap { overflow-x: auto; border-radius: var(--elms-radius-sm); border: 1px solid var(--border); }
.elms-table { width: 100%; border-collapse: collapse; font-size: 0.85rem; }
.elms-table th {
    background: var(--surface-hover);
    color: var(--text-secondary);
    font-weight: 600;
    text-align: left;
    padding: 12px 16px;
    border-bottom: 1px solid var(--border);
    font-size: 0.78rem;
    text-transform: uppercase;
    letter-spacing: 0.04em;
}
.elms-table td {
    padding: 12px 16px;
    border-bottom: 1px solid var(--border);
    color: var(--text);
    vertical-align: middle;
}
.elms-table tr:last-child td { border-bottom: none; }
.elms-table tr:hover td { background: var(--surface-hover); }

/* Badges */
.elms-badge {
    display: inline-flex;
    align-items: center;
    font-size: 0.72rem;
    font-weight: 700;
    padding: 3px 10px;
    border-radius: 999px;
    white-space: nowrap;
}
.elms-badge.bg-primary { background: var(--primary-50); color: var(--primary); }
.elms-badge.bg-success { background: rgba(5,150,105,0.1); color: var(--success); }
.elms-badge.bg-danger { background: rgba(220,38,38,0.1); color: var(--danger); }
.elms-badge.bg-warning { background: rgba(217,119,6,0.1); color: var(--warning); }
.elms-badge.bg-info { background: rgba(37,99,235,0.1); color: var(--info); }
.elms-badge.bg-neutral { background: var(--border); color: var(--text-muted); }

/* Buttons (additive to legacy .btn) */
.elms-btn {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 8px 16px;
    border-radius: 10px;
    border: 1px solid transparent;
    font-size: 0.88rem;
    font-weight: 600;
    cursor: pointer;
    transition: var(--elms-transition);
    text-decoration: none;
    line-height: 1;
}
.elms-btn:focus-visible { outline: 3px solid rgba(79,70,229,0.4); outline-offset: 2px; }
.elms-btn-primary { background: var(--primary); color: #fff; }
.elms-btn-primary:hover { background: var(--primary-deep); }
.elms-btn-outline { background: transparent; color: var(--text); border-color: var(--border); }
.elms-btn-outline:hover { background: var(--surface-hover); border-color: var(--primary-light); }
.elms-btn-sm { padding: 6px 12px; font-size: 0.8rem; }
.elms-btn-danger { background: var(--danger); color: #fff; }
.elms-btn-danger:hover { background: #b91c1c; }
.elms-btn-success { background: var(--success); color: #fff; }
.elms-btn-success:hover { background: #047857; }

/* Form controls */
.elms-form-group { margin-bottom: 16px; }
.elms-form-label { display: block; font-size: 0.85rem; font-weight: 600; color: var(--text-secondary); margin-bottom: 6px; }
.elms-form-control {
    width: 100%;
    background: var(--surface-hover);
    border: 1px solid var(--border);
    color: var(--text);
    border-radius: 10px;
    padding: 10px 14px;
    font-size: 0.9rem;
    outline: none;
    transition: var(--elms-transition);
}
.elms-form-control:focus { border-color: var(--primary-light); background: var(--surface); box-shadow: 0 0 0 4px var(--primary-glow); }
.elms-form-control::placeholder { color: var(--text-muted); }

/* Alerts */
.elms-alert {
    padding: 12px 16px;
    border-radius: 10px;
    border: 1px solid transparent;
    font-size: 0.9rem;
    margin-bottom: 16px;
    display: flex; align-items: center; gap: 10px;
}
.elms-alert-success { background: rgba(5,150,105,0.1); color: var(--success); border-color: rgba(5,150,105,0.2); }
.elms-alert-danger { background: rgba(220,38,38,0.1); color: var(--danger); border-color: rgba(220,38,38,0.2); }
.elms-alert-warning { background: rgba(217,119,6,0.1); color: var(--warning); border-color: rgba(217,119,6,0.2); }
.elms-alert-info { background: rgba(37,99,235,0.1); color: var(--info); border-color: rgba(37,99,235,0.2); }
.elms-alert .elms-alert-icon { flex-shrink: 0; font-size: 1.1rem; }

/* Empty state */
.elms-empty {
    text-align: center;
    padding: 48px 24px;
    color: var(--text-muted);
}
.elms-empty .elms-empty-icon { font-size: 3rem; margin-bottom: 12px; opacity: 0.5; }
.elms-empty h3 { color: var(--text); margin: 0 0 8px; font-size: 1.1rem; }
.elms-empty p { margin: 0; font-size: 0.9rem; }

/* Toasts */
.elms-toasts {
    position: fixed;
    top: 20px; right: 20px;
    z-index: 100;
    display: flex; flex-direction: column; gap: 10px;
    pointer-events: none;
}
.elms-toast {
    background: var(--surface);
    border: 1px solid var(--border);
    border-left: 4px solid var(--primary);
    border-radius: 10px;
    box-shadow: var(--elms-shadow-lg);
    padding: 12px 16px;
    min-width: 300px;
    color: var(--text);
    font-size: 0.9rem;
    display: flex; align-items: center; gap: 10px;
    pointer-events: auto;
    animation: elmsToastIn 0.25s ease;
}
.elms-toast.border-danger { border-left-color: var(--danger); }
.elms-toast.border-success { border-left-color: var(--success); }
.elms-toast.border-warning { border-left-color: var(--warning); }
@keyframes elmsToastIn { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }

/* Mobile bottom nav */
.elms-bottom-nav {
    position: fixed; bottom: 0; left: 0; right: 0;
    height: 64px;
    background: var(--surface);
    border-top: 1px solid var(--border);
    display: flex; justify-content: space-around;
    align-items: center;
    z-index: 50;
    display: none;
}
@media (max-width: 640px) { .elms-bottom-nav { display: flex; } }
.elms-bottom-item {
    display: flex; flex-direction: column; align-items: center; gap: 4px;
    color: var(--text-muted);
    text-decoration: none;
    font-size: 0.65rem;
    font-weight: 600;
    padding: 6px;
    border-radius: 10px;
    transition: var(--elms-transition);
}
.elms-bottom-item.active { color: var(--primary); }
.elms-bottom-item .elms-bottom-icon { font-size: 1.35rem; }
.elms-bottom-item.active .elms-bottom-icon { filter: drop-shadow(0 0 6px rgba(79,70,229,0.45)); }

/* Profile dropdown */
.elms-dropdown {
    position: relative;
    display: inline-block;
}
.elms-dropdown-menu {
    position: absolute;
    right: 0; top: 110%;
    min-width: 200px;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 12px;
    box-shadow: var(--elms-shadow-lg);
    display: none;
    z-index: 60;
    padding: 8px 0;
}
.elms-dropdown.open .elms-dropdown-menu { display: block; animation: elmsFadeIn 0.2s ease; }
.elms-dropdown-item {
    display: flex; align-items: center; gap: 10px;
    padding: 10px 16px;
    color: var(--text-secondary);
    text-decoration: none;
    font-size: 0.88rem;
    transition: var(--elms-transition);
}
.elms-dropdown-item:hover { background: var(--surface-hover); color: var(--text); }
.elms-dropdown-item .elms-dropdown-icon { width: 20px; text-align: center; font-size: 0.95rem; }
.elms-dropdown-divider { height: 1px; background: var(--border); margin: 6px 0; }
@keyframes elmsFadeIn { from { opacity: 0; transform: translateY(-6px); } to { opacity: 1; transform: translateY(0); } }

/* Print friendly */
@media print {
    .elms-sidebar, .elms-header, .elms-bottom-nav, .elms-toasts, .elms-print-hide { display: none !important; }
    .elms-main, .elms-header { margin-left: 0 !important; left: 0 !important; width: 100% !important; }
    .elms-card { border: none; box-shadow: none; }
    body { background: #fff; color: #000; }
}
</style>

<script>
function confirmDelete(msg) {
    return confirm(msg || 'Are you sure you want to delete this item?');
}
function toggleMenu(menuId) {
    var menu = document.getElementById(menuId);
    if (menu) menu.classList.toggle('active');
}
document.addEventListener('DOMContentLoaded', function() {
    setTimeout(function() {
        var alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alert) {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(function() { alert.style.display = 'none'; }, 500);
        });
    }, 5000);
});
</script>
