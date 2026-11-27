<?php
/**
 * My Settings - available to every user of every portal.
 * Lets each user set their display language and theme; stored in the DB
 * (user_preferences) so it follows them across devices.
 */
require_once __DIR__ . '/db.php';

$user = elms_current_user();
if (!$user) {
    header('Location: login.php');
    exit();
}

// Human-readable role + name from session
$type_name_map = array(
    'admin' => 'Admin', 'teacher' => 'Teacher', 'student' => 'Student', 'parent' => 'Parent',
    'owner' => 'Owner', 'director' => 'Director', 'vdirector' => 'Vice Director',
    'accountant' => 'Accountant', 'librarian' => 'Librarian', 'hrm' => 'HR Manager',
    'registrar' => 'Registrar', 'staff' => 'Staff', 'cashier' => 'Cashier',
);
$role_label = isset($type_name_map[$user['type']]) ? $type_name_map[$user['type']] : ucfirst($user['type']);

$name_keys = array(
    'admin' => 'admin_name', 'teacher' => 'teacher_name', 'student' => 'student_name',
    'parent' => 'parent_name', 'owner' => 'owner_name', 'director' => 'director_name',
    'vdirector' => 'vdirector_name', 'accountant' => 'accountant_name',
    'librarian' => 'librarian_name', 'hrm' => 'hrm_user_name', 'registrar' => 'registrar_name',
    'staff' => 'staff_name', 'cashier' => 'cashier_name',
);
$user_name = 'User';
if (isset($name_keys[$user['type']]) && isset($_SESSION[$name_keys[$user['type']]])) {
    $user_name = $_SESSION[$name_keys[$user['type']]];
} elseif (isset($_SESSION['user_name'])) {
    $user_name = $_SESSION['user_name'];
}

// Handle language + theme save
$saved_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_prefs'])) {
    $new_lang = isset($_POST['language']) ? $_POST['language'] : $_SESSION['lang'];
    $new_theme = isset($_POST['theme']) ? $_POST['theme'] : 'light';
    if (in_array($new_lang, array('english', 'afan_oromo', 'afan_amhara'))) {
        $_SESSION['lang'] = $new_lang;
        save_user_preference('language', $new_lang);
    }
    if (in_array($new_theme, array('light', 'dark'))) {
        save_user_preference('theme', $new_theme);
    }
    $saved_msg = get_phrase('prefs_saved');
}

$saved_lang = get_user_preference('language', $_SESSION['lang']);
$saved_theme = get_user_preference('theme', 'light');

$page_title = get_phrase('my_settings') . ' - Hawwi Academy';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($page_title); ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'Inter',sans-serif;background:<?php echo $saved_theme==='dark' ? '#0f172a' : '#eef2f9'; ?>;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;transition:background .4s}
.settings-card{width:100%;max-width:520px;background:#fff;border-radius:20px;box-shadow:0 20px 60px rgba(2,6,23,0.18);overflow:hidden}
.settings-head{padding:30px 32px 22px;background:linear-gradient(135deg,#2563eb,#3b82f6);color:#fff;position:relative}
.settings-head h1{font-size:22px;font-weight:800;margin-bottom:4px}
.settings-head p{font-size:13px;opacity:.9}
.settings-body{padding:26px 32px 30px}
.avatar{width:64px;height:64px;border-radius:50%;background:rgba(255,255,255,.25);display:flex;align-items:center;justify-content:center;font-size:24px;font-weight:800;margin-bottom:14px;border:2px solid rgba(255,255,255,.4)}
.form-row{margin-bottom:20px}
.form-row label{display:block;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:#64748b;margin-bottom:8px}
.lang-grid{display:grid;grid-template-columns:1fr;gap:8px}
.lang-opt{display:flex;align-items:center;gap:12px;padding:13px 16px;border:2px solid #e2e8f0;border-radius:12px;cursor:pointer;transition:all .25s}
.lang-opt:hover{border-color:#93c5fd;background:#eff6ff}
.lang-opt.selected{border-color:#2563eb;background:#eff6ff;box-shadow:0 0 0 3px rgba(37,99,235,.12)}
.lang-opt input{display:none}
.lang-opt .lk{font-size:15px;font-weight:700;color:#1e293b}
.lang-opt .lv{font-size:12px;color:#64748b}
.rad-opt{display:flex;align-items:center;gap:10px;padding:12px 16px;border:2px solid #e2e8f0;border-radius:12px;cursor:pointer;transition:all .25s;margin-bottom:8px}
.rad-opt:hover{border-color:#93c5fd}
.rad-opt input{width:16px;height:16px;accent-color:#2563eb}
.rad-opt span{font-size:14px;font-weight:600;color:#1e293b}
.btn-save{width:100%;padding:13px;border:none;border-radius:12px;background:linear-gradient(135deg,#f97316,#ea580c);color:#fff;font-size:15px;font-weight:800;cursor:pointer;transition:transform .2s,box-shadow .2s;margin-top:6px}
.btn-save:hover{transform:translateY(-2px);box-shadow:0 10px 24px rgba(249,115,22,.4)}
.btn-back{display:inline-flex;align-items:center;gap:6px;margin-top:16px;font-size:13px;color:#64748b;text-decoration:none;font-weight:600}
.btn-back:hover{color:#2563eb}
.alert-saved{background:#ecfdf5;color:#065f46;border:1px solid #d1fae5;padding:11px 14px;border-radius:10px;font-size:13px;font-weight:600;margin-bottom:18px}
.meta{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:6px}
.chip{font-size:11px;font-weight:700;background:rgba(255,255,255,.2);padding:4px 10px;border-radius:50px}
</style>
</head>
<body>
<div class="settings-card">
    <div class="settings-head">
        <div class="avatar"><?php echo strtoupper(substr($user_name, 0, 1)); ?></div>
        <h1><?php echo get_phrase('my_settings'); ?></h1>
        <p><?php echo htmlspecialchars($user_name); ?> &middot; <?php echo $role_label; ?></p>
        <div class="meta"><span class="chip">ID: <?php echo $user['id']; ?></span></div>
    </div>
    <div class="settings-body">
        <?php if ($saved_msg): ?>
        <div class="alert-saved">&#10003; <?php echo htmlspecialchars($saved_msg); ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-row">
                <label><?php echo get_phrase('language'); ?></label>
                <div class="lang-grid">
                    <label class="lang-opt <?php echo $saved_lang==='english'?'selected':''; ?>">
                        <input type="radio" name="language" value="english" <?php echo $saved_lang==='english'?'checked':''; ?>>
                        <div><div class="lk">English</div><div class="lv">&#127468;&#127463; English</div></div>
                    </label>
                    <label class="lang-opt <?php echo $saved_lang==='afan_oromo'?'selected':''; ?>">
                        <input type="radio" name="language" value="afan_oromo" <?php echo $saved_lang==='afan_oromo'?'checked':''; ?>>
                        <div><div class="lk">Afaan Oromoo</div><div class="lv">&#127487;&#127466; Afaan Oromoo</div></div>
                    </label>
                    <label class="lang-opt <?php echo $saved_lang==='afan_amhara'?'selected':''; ?>">
                        <input type="radio" name="language" value="afan_amhara" <?php echo $saved_lang==='afan_amhara'?'checked':''; ?>>
                        <div><div class="lk">አማርኛ</div><div class="lv">&#127487;&#127466; አማርኛ</div></div>
                    </label>
                </div>
            </div>

            <div class="form-row">
                <label><?php echo get_phrase('theme'); ?></label>
                <label class="rad-opt">
                    <input type="radio" name="theme" value="light" <?php echo $saved_theme==='light'?'checked':''; ?>>
                    <span>&#9728; <?php echo get_phrase('theme_light'); ?></span>
                </label>
                <label class="rad-opt">
                    <input type="radio" name="theme" value="dark" <?php echo $saved_theme==='dark'?'checked':''; ?>>
                    <span>&#9790; <?php echo get_phrase('theme_dark'); ?></span>
                </label>
                <div class="theme-note" style="font-size:12px;color:#64748b;margin-top:2px;">Dark mode applies across the whole site now &mdash; every portal follows this choice.</div>
            </div>

            <button type="submit" name="save_prefs" class="btn-save"><?php echo get_phrase('save'); ?></button>
        </form>

        <a class="btn-back" href="index.php">&larr; <?php echo get_phrase('back_home'); ?></a>
    </div>
</div>
<script>
document.querySelectorAll('.lang-opt').forEach(function(opt){
    opt.addEventListener('click', function(){
        this.querySelectorAll('input')[0].checked = true;
        document.querySelectorAll('.lang-opt').forEach(function(o){ o.classList.remove('selected'); });
        this.classList.add('selected');
    });
});
</script>
</body>
</html>
