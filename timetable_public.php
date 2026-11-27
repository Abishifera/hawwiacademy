<?php
require_once __DIR__ . '/db.php';

$classes = $conn->query("SELECT DISTINCT sc.* FROM school_classes sc INNER JOIN timetable t ON t.class_id = sc.id ORDER BY sc.class_name");
$class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;

$days = array('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday');
$periods = array();
$pq = $conn->query("SELECT * FROM timetable_periods ORDER BY period_order");
if ($pq) while ($p = $pq->fetch_assoc()) $periods[] = $p;

$slots = array();
$class_name = '';
if ($class_id > 0) {
    $cn = $conn->query("SELECT class_name FROM school_classes WHERE id=$class_id");
    if ($cn && $cn->num_rows) $class_name = $cn->fetch_assoc()['class_name'];
    $q = $conn->query("SELECT t.*, s.subject_name, te.full_name as teacher_name
        FROM timetable t
        LEFT JOIN subjects s ON t.subject_id=s.id
        LEFT JOIN teachers te ON t.teacher_id=te.id
        WHERE t.class_id=$class_id
        ORDER BY t.start_time");
    if ($q) while ($r = $q->fetch_assoc()) $slots[$r['weekday']][$r['start_time']] = $r;
}

$school = 'Hawwi Academy';
$ss = $conn->query("SELECT setting_value FROM school_settings WHERE setting_key='school_name'");
if ($ss && $ss->num_rows) $school = $ss->fetch_assoc()['setting_value'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Class Timetable - <?php echo htmlspecialchars($school); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root { --primary:#293894; --primary-light:#3b82f6; --accent:#F99134; --success:#00b894; }
        * { margin:0; padding:0; box-sizing:border-box; font-family:'Segoe UI',system-ui,-apple-system,sans-serif; }
        body { background:#f1f5f9; min-height:100vh; }
        .tt-header { background:linear-gradient(135deg,#35df1d 0%,#36a0cd 100%); color:#fff; padding:18px 24px; display:flex; align-items:center; gap:14px; box-shadow:0 4px 18px rgba(53,223,29,.25); }
        .tt-header .tt-logo { width:46px; height:46px; border-radius:12px; display:flex; align-items:center; justify-content:center; background:rgba(255,255,255,.2); font-size:20px; }
        .tt-header h1 { font-size:18px; } .tt-header small { opacity:.9; font-size:11px; }
        .tt-container { max-width:1080px; margin:20px auto; padding:0 16px; }
        .tt-card { background:#fff; border-radius:14px; box-shadow:0 2px 12px rgba(0,0,0,.08); padding:20px 22px; margin-bottom:18px; }
        .tt-card h2 { font-size:15px; color:#1e3a5f; margin-bottom:14px; }
        .tt-select { padding:10px 14px; border:2px solid #e2e8f0; border-radius:10px; font-size:14px; min-width:240px; }
        .tt-grid { display:grid; grid-template-columns:110px repeat(7,1fr); gap:4px; overflow-x:auto; min-width:900px; }
        .tt-head { background:var(--primary); color:#fff; text-align:center; padding:8px; font-size:11px; font-weight:700; border-radius:6px 6px 0 0; }
        .tt-period { background:#e8eaf6; text-align:center; padding:8px 4px; font-size:11px; font-weight:700; color:var(--primary); display:flex; flex-direction:column; justify-content:center; }
        .tt-period small { font-size:9px; color:#000; font-weight:400; }
        .tt-cell { border:1px solid #eee; min-height:62px; border-radius:4px; padding:4px; }
        .tt-slot { background:rgba(26,35,126,.06); border-left:3px solid var(--primary); border-radius:6px; padding:4px 6px; font-size:10px; line-height:1.3; }
        .tt-slot strong { color:#000; font-size:11px; } .tt-slot small { color:#000; display:block; }
        .tt-actions { display:flex; gap:8px; margin-top:12px; flex-wrap:wrap; }
        .tt-btn { padding:9px 16px; border:none; border-radius:9px; background:var(--primary); color:#fff; font-size:12px; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; gap:6px; }
        .tt-btn:hover { opacity:.9; }
        .tt-btn-ghost { background:#e2e8f0; color:#1e3a5f; }
        .tt-empty { text-align:center; padding:40px; color:#64748b; } .tt-empty i { font-size:34px; opacity:.25; display:block; margin-bottom:10px; }
        .tt-footer { text-align:center; color:#94a3b8; font-size:11px; padding:16px; }
        @media print {
            body { background:#fff; }
            .no-print { display:none !important; }
            .tt-card { box-shadow:none; padding:10px; }
            .tt-header, .tt-head, .tt-period { -webkit-print-color-adjust:exact; print-color-adjust:exact; }
        }
    </style>
</head>
<body>
<div class="tt-header">
    <div class="tt-logo"><i class="fas fa-graduation-cap"></i></div>
    <div>
        <h1><?php echo htmlspecialchars($school); ?></h1>
        <small><i class="fas fa-calendar-alt"></i> Class Timetable &mdash; <?php echo $class_name ? '' . htmlspecialchars($class_name) : 'Select your class'; ?></small>
    </div>
</div>
<div class="tt-container">
    <div class="tt-card no-print">
        <h2><i class="fas fa-filter"></i> Choose Class</h2>
        <form method="get" action="">
            <select name="class_id" class="tt-select" onchange="this.form.submit()">
                <option value="">-- Select Class --</option>
                <?php if ($classes) while ($c = $classes->fetch_assoc()): ?>
                <option value="<?php echo $c['id']; ?>" <?php echo $class_id == $c['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($c['class_name']); ?></option>
                <?php endwhile; ?>
            </select>
        </form>
    </div>

    <?php if ($class_id > 0): ?>
    <div class="tt-card">
        <h2><i class="fas fa-calendar-week"></i> <?php echo htmlspecialchars($class_name); ?> &mdash; Weekly Timetable</h2>
        <div class="tt-grid">
            <div class="tt-head">Period</div>
            <?php foreach ($days as $d): ?><div class="tt-head"><?php echo substr($d, 0, 3); ?></div><?php endforeach; ?>
            <?php if (count($periods) > 0):
                foreach ($periods as $p): ?>
                <div class="tt-period"><?php echo htmlspecialchars($p['period_name']); ?><small><?php echo date('h:i A', strtotime($p['start_time'])); ?>-<?php echo date('h:i A', strtotime($p['end_time'])); ?></small></div>
                <?php foreach ($days as $d):
                    $slot = isset($slots[$d][$p['start_time']]) ? $slots[$d][$p['start_time']] : null; ?>
                    <div class="tt-cell">
                        <?php if ($slot): ?>
                        <div class="tt-slot">
                            <strong><?php echo htmlspecialchars($slot['subject_name']); ?></strong>
                            <small><i class="fas fa-chalkboard-teacher"></i> <?php echo htmlspecialchars($slot['teacher_name']); ?></small>
                            <small><i class="fas fa-door-open"></i> <?php echo htmlspecialchars($slot['room']); ?></small>
                        </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
                <?php endforeach;
            else: ?>
            <div class="tt-empty" style="grid-column:1/-1;"><i class="fas fa-clock"></i>No periods are defined yet. Please check back later.</div>
            <?php endif; ?>
        </div>
        <div class="tt-actions">
            <button type="button" class="tt-btn" onclick="window.print()"><i class="fas fa-print"></i> Print</button>
            <button type="button" class="tt-btn tt-btn-ghost" onclick="history.back()"><i class="fas fa-arrow-left"></i> Back</button>
        </div>
    </div>
    <?php else: ?>
    <div class="tt-card">
        <div class="tt-empty"><i class="fas fa-calendar-alt"></i>Select a class above to view its weekly timetable.</div>
    </div>
    <?php endif; ?>
</div>
<div class="tt-footer">&copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($school); ?> &bull; Powered by Hawwi Academy</div>
</body>
</html>
