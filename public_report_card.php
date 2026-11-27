<?php
/* Public report card viewer — access via unique token, no login required. */
session_start();
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
require_once __DIR__ . '/db.php';

$token = isset($_GET['t']) ? trim($_GET['t']) : '';
if (!preg_match('/^[a-f0-9]{32}$/i', $token)) $token = '';

$pub = null;
if ($token !== '') {
    $pr = $conn->query("SELECT * FROM rc_publications WHERE token = '" . addslashes($token) . "' LIMIT 1");
    if ($pr && $pr->num_rows > 0) {
        $pub = $pr->fetch_assoc();
        @$conn->query("UPDATE rc_publications SET views = views + 1, last_viewed_at = NOW() WHERE id = " . intval($pub['id']));
    }
}

if (!function_exists('rc_is_semester1')) {
function rc_is_semester1($semester_str, $exam_title = '') {
    $s = strtolower(trim($semester_str)); $t = strtolower(trim($exam_title));
    if ($s === '1' || $s === 'semester 1' || $s === 'semester i' || $s === '1st semester') return true;
    if (stripos($s, 'semester 1') !== false || stripos($s, 'semester i') !== false) return true;
    if ($s === 'first semester' || $s === 'fall' || $s === 'term 1') return true;
    if ($s !== '' && preg_match('/\b1\b/', $s) && stripos($s, '2') === false) return true;
    if ($t !== '' && (stripos($t, 'mid') !== false || stripos($t, '1st') !== false || stripos($t, 'first') !== false)) return true;
    if ($s === '') {
        if ($t !== '' && stripos($t, '2') !== false && stripos($t, 'final') === false) return false;
        return true;
    }
    return false;
}
}

if (!function_exists('rc_marks_for_student')) {
function rc_marks_for_student($conn, $sid, $class_id, $year_safe) {
    $sem1 = array(); $sem2 = array(); $has = false;
    $gb = $conn->query("SELECT subject_id, total_score, test_score, mid_score, final_score, semester
        FROM gradebook WHERE student_id = $sid AND class_id = $class_id");
    if ($gb && $gb->num_rows > 0) {
        $has = true;
        while ($g = $gb->fetch_assoc()) {
            $sc = $g['total_score'] ? floatval($g['total_score']) : (floatval($g['test_score']) + floatval($g['mid_score']) + floatval($g['final_score']));
            if (rc_is_semester1($g['semester'])) $sem1[$g['subject_id']] = $sc; else $sem2[$g['subject_id']] = $sc;
        }
    }
    if (!$has || (empty($sem1) && empty($sem2))) {
        $mk = $conn->query("SELECT m.subject_id, (m.class_score1 + m.class_score2 + m.class_score3 + m.exam_score) as total_score,
            e.title as exam_title, st.term_name
            FROM marks m LEFT JOIN exams e ON m.exam_id = e.id LEFT JOIN school_terms st ON e.semester_id = st.id
            WHERE m.student_id = $sid AND m.class_id = $class_id");
        if ($mk && $mk->num_rows > 0) {
            $has = true;
            while ($m = $mk->fetch_assoc()) {
                if (rc_is_semester1($m['term_name'] ?: '', $m['exam_title'] ?: '')) $sem1[$m['subject_id']] = floatval($m['total_score']);
                else $sem2[$m['subject_id']] = floatval($m['total_score']);
            }
        }
    }
    if ((!$has || (empty($sem1) && empty($sem2)))) {
        $sg = $conn->query("SELECT subject_id, semester, mark FROM student_marks_grid
            WHERE student_id = $sid AND class_id = $class_id AND academic_year = '{$year_safe}'");
        if ($sg && $sg->num_rows > 0) {
            while ($srow = $sg->fetch_assoc()) {
                if ($srow['semester'] == '1') $sem1[$srow['subject_id']] = floatval($srow['mark']);
                else $sem2[$srow['subject_id']] = floatval($srow['mark']);
            }
        }
    }
    return array($sem1, $sem2);
}
}

$invalid = $pub === null;
$stu = null; $subjects = array(); $sem1 = array(); $sem2 = array();
$rank = '-'; $total_students = 0; $conduct = ''; $comment = ''; $absent_days = 0;

if (!$invalid) {
    $sid = intval($pub['student_id']);
    $class_id = intval($pub['class_id']);
    $year_safe = addslashes($pub['academic_year']);

    $sr = $conn->query("SELECT s.*, TIMESTAMPDIFF(YEAR, s.dob, CURDATE()) as age, sc.class_name
        FROM students s LEFT JOIN school_classes sc ON sc.id = $class_id WHERE s.id = $sid");
    if ($sr && $sr->num_rows > 0) $stu = $sr->fetch_assoc(); else $invalid = true;

    list($sem1, $sem2) = rc_marks_for_student($conn, $sid, $class_id, $year_safe);

    /* subjects present in any source */
    $sub_ids = array_unique(array_merge(array_keys($sem1), array_keys($sem2)));
    if (count($sub_ids)) {
        $in = implode(',', array_map('intval', $sub_ids));
        $qr = $conn->query("SELECT id, subject_name FROM subjects WHERE id IN ($in)");
        if ($qr) { while ($srow = $qr->fetch_assoc()) $subjects[$srow['id']] = $srow['subject_name']; }
    }

    /* conduct from latest gradebook row */
    $cr = $conn->query("SELECT conduct FROM gradebook WHERE student_id = $sid AND class_id = $class_id AND conduct IS NOT NULL AND conduct != '' ORDER BY updated_at DESC LIMIT 1");
    if ($cr && $cr->num_rows > 0) $conduct = $cr->fetch_assoc()['conduct'];

    /* comment from latest marks.comment */
    $cm = $conn->query("SELECT comment FROM marks WHERE student_id = $sid AND class_id = $class_id AND comment IS NOT NULL AND comment != '' ORDER BY updated_at DESC LIMIT 1");
    if ($cm && $cm->num_rows > 0) $comment = $cm->fetch_assoc()['comment'];

    /* absence count */
    $ar = $conn->query("SELECT COUNT(*) c FROM attendance WHERE student_id = $sid AND status = 0");
    if ($ar) $absent_days = intval($ar->fetch_assoc()['c']);

    /* rank across class for the published scope */
    $rl = $conn->query("SELECT s.id FROM students s JOIN class_students cs ON s.id = cs.student_id
        WHERE cs.class_id = $class_id AND s.status = 'active'");
    if ($rl) {
        $avgs = array(); $mine = null;
        while ($r0 = $rl->fetch_assoc()) {
            $rid = intval($r0['id']);
            list($a1, $a2) = rc_marks_for_student($conn, $rid, $class_id, $year_safe);
            $vals = array_merge(array_values($a1), array_values($a2));
            if (!count($vals)) continue;
            $avg = array_sum($vals) / count($vals);
            $avgs[$rid] = $avg;
            if ($rid === $sid) $mine = $avg;
        }
        $total_students = count($avgs);
        if ($mine !== null) {
            $rank = 1;
            foreach ($avgs as $oid => $oavg) { if ($oavg > $mine) $rank++; }
        }
    }
}

/* grade helpers */
$grade_scale_from_db = array();
$gs_res = $conn->query("SELECT grade_letter, min_percent, max_percent, remark FROM grade_scale WHERE (education_level IS NULL OR education_level = '') AND status = 'active' ORDER BY sort_order ASC");
if ($gs_res && $gs_res->num_rows > 0) { while ($g = $gs_res->fetch_assoc()) $grade_scale_from_db[] = $g; }
if (empty($grade_scale_from_db)) {
    $grade_scale_from_db = array(
        array('grade_letter'=>'A+','min_percent'=>90,'max_percent'=>100,'remark'=>'Excellent'),
        array('grade_letter'=>'A','min_percent'=>80,'max_percent'=>89.99,'remark'=>'Very Good'),
        array('grade_letter'=>'B+','min_percent'=>70,'max_percent'=>79.99,'remark'=>'Good'),
        array('grade_letter'=>'B','min_percent'=>60,'max_percent'=>69.99,'remark'=>'Satisfactory'),
        array('grade_letter'=>'C+','min_percent'=>50,'max_percent'=>59.99,'remark'=>'Fair'),
        array('grade_letter'=>'C','min_percent'=>40,'max_percent'=>49.99,'remark'=>'Pass'),
        array('grade_letter'=>'D','min_percent'=>35,'max_percent'=>39.99,'remark'=>'Weak'),
        array('grade_letter'=>'F','min_percent'=>0,'max_percent'=>34.99,'remark'=>'Fail'),
    );
}
if (!function_exists('rc_gc')) {
function rc_gc($score, $scale) {
    foreach ($scale as $g) { if ($score >= floatval($g['min_percent']) && $score <= floatval($g['max_percent'])) return $g['grade_letter']; }
    return '-';
}
}

$school = array();
$si = $conn->query("SELECT * FROM school_info LIMIT 1");
if ($si && $si->num_rows > 0) $school = $si->fetch_assoc();

$sem_label = $pub ? ($pub['semester'] === 'PI' ? 'Semester I' : ($pub['semester'] === 'PII' ? 'Semester II' : 'Yearly Average')) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo $invalid ? 'Report Card' : 'Report Card — ' . htmlspecialchars(trim((isset($stu) ? $stu['first_name'] : '') . ' ' . (isset($stu) ? $stu['last_name'] : ''))); ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
    :root { --primary:#2563eb; --accent:#f59e0b; --text:#0f172a; --muted:#64748b; --line:#eef2f7; --gradient-1:linear-gradient(135deg,#10b981,#2563eb); }
    * { margin:0; padding:0; box-sizing:border-box; }
    body { background:#eef2f7; font-family:'Inter',sans-serif; color:var(--text); padding:26px 14px; min-height:100vh; }
    .sheet { max-width:820px; margin:0 auto; background:#fff; border-radius:16px; box-shadow:0 18px 50px -18px rgba(15,23,42,.28); overflow:hidden; animation:fadeUp .45s ease-out; }
    @keyframes fadeUp { from{opacity:0; transform:translateY(16px);} to{opacity:1; transform:none;} }

    .rc-top { background:linear-gradient(130deg,#1d4ed8,#2563eb,#3b82f6); background-size:220% 220%; animation:gshift 12s ease infinite; color:#fff; padding:22px 28px; display:flex; align-items:center; gap:18px; }
    @keyframes gshift { 0%{background-position:0% 50%;} 50%{background-position:100% 50%;} 100%{background-position:0% 50%;} }
    .rc-logo { width:64px; height:64px; border-radius:14px; background:#fff; display:flex; align-items:center; justify-content:center; overflow:hidden; flex-shrink:0; box-shadow:0 6px 18px rgba(0,0,0,.22); }
    .rc-logo img { max-width:52px; max-height:52px; object-fit:contain; }
    .rc-top h1 { font-size:20px; font-weight:800; letter-spacing:-.3px; }
    .rc-top .sub { font-size:11.5px; opacity:.85; margin-top:2px; }
    .rc-badge { margin-left:auto; text-align:right; }
    .rc-badge span { display:inline-flex; align-items:center; gap:7px; background:rgba(255,255,255,.16); backdrop-filter:blur(4px); border:1px solid rgba(255,255,255,.3); padding:7px 14px; border-radius:20px; font-size:11px; font-weight:700; }
    .rc-badge i { color:#86efac; }

    .rc-body { padding:24px 28px 28px; }
    .info-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(170px,1fr)); gap:10px; margin-bottom:18px; }
    .info-box { background:#f8fafc; border:1px solid var(--line); border-radius:11px; padding:10px 13px; }
    .info-box small { display:block; font-size:9.5px; font-weight:700; color:var(--muted); text-transform:uppercase; letter-spacing:.5px; margin-bottom:3px; }
    .info-box strong { font-size:13px; }

    table.marks { width:100%; border-collapse:collapse; border:1px solid var(--line); border-radius:12px; overflow:hidden; }
    table.marks th { background:#f1f5f9; padding:11px 13px; font-size:10.5px; font-weight:800; text-transform:uppercase; letter-spacing:.5px; color:var(--muted); text-align:left; border-bottom:2px solid #e2e8f0; }
    table.marks th.num, table.marks td.num { text-align:center; }
    table.marks td { padding:10px 13px; font-size:13px; border-bottom:1px solid var(--line); }
    table.marks tr:last-child td { border-bottom:none; }
    table.marks tbody tr:hover td { background:#f8faff; }
    .score-pill { display:inline-block; min-width:44px; text-align:center; font-weight:800; font-size:12.5px; padding:3px 9px; border-radius:8px; background:#f1f5f9; }
    .score-good { background:#e8faf0; color:#047857; } .score-mid { background:#fff9e8; color:#b45309; } .score-bad { background:#feefef; color:#dc2626; }
    tfoot td { background:#f8fafc !important; font-weight:800; }

    .summary-row { display:grid; grid-template-columns:repeat(auto-fit,minmax(140px,1fr)); gap:10px; margin:16px 0 4px; }
    .sum-box { border:1px solid var(--line); border-radius:12px; padding:12px 14px; text-align:center; transition:transform .2s; }
    .sum-box:hover { transform:translateY(-2px); }
    .sum-box .v { font-size:19px; font-weight:800; }
    .sum-box .l { font-size:9.5px; font-weight:700; color:var(--muted); text-transform:uppercase; letter-spacing:.5px; margin-top:2px; }

    .comment-block { border:1px solid var(--line); border-left:4px solid var(--primary); border-radius:11px; padding:13px 16px; margin-top:14px; font-size:13px; line-height:1.65; background:#fbfdff; }
    .comment-block small { display:block; font-size:9.5px; font-weight:800; color:var(--muted); text-transform:uppercase; letter-spacing:.5px; margin-bottom:5px; }

    .sig-row { display:flex; gap:26px; margin-top:30px; }
    .sig { flex:1; text-align:center; }
    .sig .line { border-top:2px dotted #94a3b8; margin-bottom:6px; padding-top:26px; }
    .sig small { font-size:10.5px; color:var(--muted); font-weight:600; }

    .verify-strip { background:#f8fafc; border-top:1px solid var(--line); padding:13px 28px; display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; }
    .verify-strip .tok { font-family:monospace; font-size:11px; color:var(--muted); }
    .verified { display:inline-flex; align-items:center; gap:7px; font-size:11px; font-weight:800; color:#047857; }
    .verified::before { content:''; width:8px; height:8px; border-radius:50%; background:#10b981; animation:pulseDot 2s infinite; }
    @keyframes pulseDot { 0%,100%{opacity:1;} 50%{opacity:.35;} }

    .toolbar { max-width:820px; margin:16px auto 0; display:flex; justify-content:center; gap:10px; }
    .btn { display:inline-flex; align-items:center; gap:8px; padding:11px 22px; border-radius:11px; border:none; font-family:inherit; font-size:13px; font-weight:700; cursor:pointer; text-decoration:none; transition:all .25s cubic-bezier(.34,1.3,.64,1); }
    .btn-print { background:linear-gradient(135deg,#2563eb,#3b82f6); color:#fff; box-shadow:0 4px 14px -4px rgba(37,99,235,.55); }
    .btn-print:hover { transform:translateY(-2px); box-shadow:0 8px 20px -6px rgba(37,99,235,.6); }

    .error-wrap { max-width:480px; margin:60px auto; background:#fff; border-radius:16px; box-shadow:0 18px 50px -18px rgba(15,23,42,.28); padding:46px 34px; text-align:center; }
    .error-wrap i { font-size:52px; color:#fca5a5; margin-bottom:18px; display:block; }
    .error-wrap h1 { font-size:19px; margin-bottom:9px; }
    .error-wrap p { font-size:13px; color:var(--muted); line-height:1.7; }

    @media print {
        body { background:#fff; padding:0; }
        .toolbar, .no-print { display:none !important; }
        .sheet { box-shadow:none; border-radius:0; max-width:none; }
        .rc-top { -webkit-print-color-adjust:exact; print-color-adjust:exact; }
    }
</style>
</head>
<body>
<?php if ($invalid): ?>
<div class="error-wrap">
    <i class="fas fa-link-slash"></i>
    <h1>Report Card Not Available</h1>
    <p>This report card link is invalid or has been un-published by the school.<br>Please contact the school office to receive a valid link.</p>
</div>
<?php else:
    $name = trim($stu['first_name'] . ' ' . ($stu['middle_name'] ? $stu['middle_name'] . ' ' : '') . $stu['last_name']);
    $initials = strtoupper(substr(trim($stu['first_name']),0,1) . substr(trim($stu['last_name']),0,1));

    $rows_html = '';
    $tot_s1 = 0; $n_s1 = 0; $tot_s2 = 0; $n_s2 = 0;
    ksort($subjects);
    foreach ($subjects as $subj_id => $subj_name):
        $v1 = isset($sem1[$subj_id]) ? $sem1[$subj_id] : null;
        $v2 = isset($sem2[$subj_id]) ? $sem2[$subj_id] : null;
        $both = array();
        if ($v1 !== null) { $both[] = $v1; $tot_s1 += $v1; $n_s1++; }
        if ($v2 !== null) { $both[] = $v2; $tot_s2 += $v2; $n_s2++; }
        $yavg = count($both) ? array_sum($both) / count($both) : null;
        $pill = function($v) { if ($v === null) return '<span style="color:#cbd5e1">—</span>'; $c = $v >= 50 ? ' score-good' : ($v >= 40 ? ' score-mid' : ' score-bad'); return '<span class="score-pill' . $c . '">' . number_format($v, 1) . '</span>'; };
        $rows_html .= '<tr><td>' . htmlspecialchars($subj_name) . '</td>'
            . '<td class="num">' . $pill($v1) . '</td>'
            . '<td class="num">' . $pill($v2) . '</td>'
            . '<td class="num">' . $pill($yavg) . '</td></tr>';
    endforeach;
    $grand_avg = (($tot_s1 + $tot_s2) / max(1, ($n_s1 + $n_s2)));
?>
<div class="sheet" id="cardSheet">
    <div class="rc-top">
        <div class="rc-logo"><img src="Logo.png" alt="" onerror="this.parentNode.innerHTML='<i class=\'fas fa-graduation-cap\' style=\'font-size:26px;color:#2563eb\'></i>';"></div>
        <div>
            <h1><?php echo htmlspecialchars(isset($school['school_name']) && $school['school_name'] ? $school['school_name'] : 'Hawwi Academy'); ?></h1>
            <div class="sub">Official Student Report Card · <?php echo htmlspecialchars($sem_label); ?> · <?php echo htmlspecialchars($pub['academic_year']); ?></div>
        </div>
        <div class="rc-badge"><span><i class="fas fa-circle-check"></i> Verified Publication</span></div>
    </div>
    <div class="rc-body">
        <div class="info-grid">
            <div class="info-box"><small>Student Name</small><strong><?php echo htmlspecialchars($name); ?></strong></div>
            <div class="info-box"><small>Student ID</small><strong><?php echo htmlspecialchars($stu['student_id']); ?></strong></div>
            <div class="info-box"><small>Class</small><strong><?php echo htmlspecialchars($stu['class_name']); ?></strong></div>
            <div class="info-box"><small>Sex / Age</small><strong><?php echo htmlspecialchars($stu['gender'] ?: '—'); ?> · <?php echo intval($stu['age']); ?> yrs</strong></div>
        </div>
        <?php if (count($subjects)): ?>
        <table class="marks">
            <thead>
                <tr>
                    <th style="width:42%">Subject</th>
                    <th class="num">Semester I</th>
                    <th class="num">Semester II</th>
                    <th class="num">Yearly Avg</th>
                </tr>
            </thead>
            <tbody><?php echo $rows_html; ?></tbody>
            <tfoot>
                <tr>
                    <td>Overall Average</td>
                    <td class="num"><?php echo $n_s1 ? number_format($tot_s1 / $n_s1, 1) . '%' : '—'; ?></td>
                    <td class="num"><?php echo $n_s2 ? number_format($tot_s2 / $n_s2, 1) . '%' : '—'; ?></td>
                    <td class="num"><?php echo number_format($grand_avg, 1) . '%'; ?></td>
                </tr>
            </tfoot>
        </table>
        <?php endif; ?>
        <div class="summary-row">
            <div class="sum-box"><div class="v"><?php echo $grand_avg >= 0.01 || $n_s1 + $n_s2 > 0 ? number_format($grand_avg,1) : '—'; ?></div><div class="l">Average %</div></div>
            <div class="sum-box"><div class="v"><?php echo $rank; ?><span style="font-size:11px;color:var(--muted)"> / <?php echo $total_students ?: '—'; ?></span></div><div class="l">Class Rank</div></div>
            <div class="sum-box"><div class="v" style="color:var(--primary)"><?php echo rc_gc($grand_avg, $grade_scale_from_db); ?></div><div class="l">Grade</div></div>
            <div class="sum-box"><div class="v"><?php echo $absent_days; ?></div><div class="l">Days Absent</div></div>
        </div>
        <div class="comment-block">
            <small>Home Room Teacher's Comment</small>
            <?php echo $comment !== '' ? nl2br(htmlspecialchars($comment)) : '<em style="color:#94a3b8">No comment recorded.</em>'; ?>
        </div>
        <div class="sig-row">
            <div class="sig"><div class="line"></div><small>Class Teacher</small></div>
            <div class="sig"><div class="line"></div><small>School Director</small></div>
            <div class="sig"><div class="line"></div><small>Parent / Guardian</small></div>
        </div>
    </div>
    <div class="verify-strip">
        <span class="verified">Officially published by the school on <?php echo date('M j, Y', strtotime($pub['published_at'])); ?></span>
        <span class="tok">Verification code: <?php echo substr($pub['token'], 0, 8); ?>···</span>
    </div>
</div>
<div class="toolbar no-print">
    <button type="button" class="btn btn-print" onclick="window.print()"><i class="fas fa-print"></i> Print / Save as PDF</button>
</div>
<?php endif; ?>
</body>
</html>