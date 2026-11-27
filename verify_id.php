<?php
require_once 'db.php';

$school = null;
$r = $conn->query("SELECT * FROM school_info LIMIT 1");
if ($r && $r->num_rows > 0) $school = $r->fetch_assoc();
$school_name = $school ? $school['school_name'] : 'Hawwi Academy';
$school_logo = $school && !empty($school['logo']) ? 'uploads/' . $school['logo'] : 'Logo.png';
$school_address = $school && !empty($school['address']) ? $school['address'] : '';

$type = isset($_GET['type']) ? strtolower($_GET['type']) : '';
$id   = isset($_GET['id']) ? trim($_GET['id']) : '';

$result = null;
$verified = false;
$error = '';

if ($type !== '' && $id !== '') {
    $tables = array(
        'student'    => 'students',
        'teacher'    => 'teachers',
        'director'   => 'directors',
        'vdirector'  => 'vdirectors',
        'accountant' => 'accountants',
        'owner'      => 'owners',
        'cashier'    => 'cashiers'
    );
    if (isset($tables[$type])) {
        $table = $tables[$type];
        $id_col = $type . '_id';
        // Verify the id column exists (some tables use different naming)
        $cols = array();
        $cc = $conn->query("SHOW COLUMNS FROM $table");
        if ($cc) { while ($cv = $cc->fetch_assoc()) { $cols[] = $cv['Field']; } }
        if (!in_array($id_col, $cols)) $id_col = 'id_number';
        if (!in_array($id_col, $cols)) $id_col = 'username';

        $esc_id = $conn->real_escape_string($id);
        $q = $conn->query("SELECT * FROM $table WHERE $id_col = '$esc_id' LIMIT 1");
        if ($q && $q->num_rows > 0) {
            $result = $q->fetch_assoc();
            $verified = (isset($result['status']) && strtolower($result['status']) == 'active');
            $result['_id_col'] = $id_col;
        } else {
            $error = 'No record found for the supplied ID.';
        }
    } else {
        $error = 'Unsupported card type.';
    }
}

// Photo resolution (defensive across schemas)
$photo_src = '';
if ($result) {
    $cand = array();
    if (!empty($result['profile_image'])) $cand[] = $result['profile_image'];
    if (!empty($result['photo'])) $cand[] = $result['photo'];
    foreach ($cand as $c) {
        $path = $c;
        if (!preg_match('#^https?://#', $c)) {
            $path = ltrim($c, '/');
            if (strpos($path, 'uploads/') !== 0 && strpos($path, 'photo/') !== 0) {
                $path = 'uploads/' . $path;
            }
        }
        if (file_exists($path)) { $photo_src = $path; break; }
    }
}

function vi_name($row) {
    if (!empty($row['full_name'])) return $row['full_name'];
    return trim((isset($row['first_name']) ? $row['first_name'] : '') . ' ' . (isset($row['last_name']) ? $row['last_name'] : ''));
}
function vi_other($row) {
    $parts = array();
    if (!empty($row['gender'])) $parts[] = $row['gender'];
    if (!empty($row['dob'])) $parts[] = 'DOB: ' . $row['dob'];
    if (!empty($row['class_name'])) $parts[] = $row['class_name'];
    if (!empty($row['phone'])) $parts[] = 'Tel: ' . $row['phone'];
    if (!empty($row['guardian_phone'])) $parts[] = 'Guardian: ' . $row['guardian_phone'];
    return implode(' &nbsp;|&nbsp; ', $parts);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ID Card Verification - <?php echo htmlspecialchars($school_name); ?></title>
    <link rel="icon" href="<?php echo $school_logo; ?>" type="image/png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family:'Inter',sans-serif; background:linear-gradient(135deg,#0f172a,#1e293b); min-height:100vh; display:flex; flex-direction:column; align-items:center; justify-content:center; padding:30px 16px; }
        .verify-wrap { width:100%; max-width:520px; }
        .v-header { text-align:center; margin-bottom:26px; color:#fff; }
        .v-header img { width:56px; height:56px; border-radius:14px; margin-bottom:10px; object-fit:cover; }
        .v-header h1 { font-size:20px; font-weight:800; }
        .v-header p { font-size:12px; color:#94a3b8; margin-top:4px; }
        .v-card { background:#ffffff; border-radius:20px; padding:26px; box-shadow:0 25px 60px rgba(0,0,0,0.45); }
        .v-badge { display:flex; align-items:center; gap:12px; padding:14px 16px; border-radius:12px; margin-bottom:20px; font-weight:700; font-size:14px; }
        .v-badge.ok { background:#e6f9f0; color:#00b894; }
        .v-badge.no { background:#fce9e6; color:#e17055; }
        .v-badge i { font-size:20px; }
        .v-person { display:flex; gap:16px; align-items:center; margin-bottom:18px; }
        .v-photo { width:84px; height:84px; border-radius:50%; background:#f1f5f9; border:3px solid #e2e8f0; display:flex; align-items:center; justify-content:center; font-size:34px; color:#94a3b8; overflow:hidden; flex-shrink:0; }
        .v-photo img { width:100%; height:100%; object-fit:cover; }
        .v-name { font-size:18px; font-weight:800; color:#0f172a; }
        .v-id { font-size:12px; color:#64748b; margin-top:2px; font-family:monospace; }
        .v-meta { font-size:12px; color:#475569; margin-top:4px; line-height:1.6; }
        .v-role { display:inline-block; margin-top:6px; padding:3px 12px; border-radius:20px; font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:1px; color:#fff; background:linear-gradient(135deg,#06b6d4,#67e8f9); }
        .v-table { width:100%; border-collapse:collapse; font-size:12px; }
        .v-table td { padding:8px 4px; border-bottom:1px solid #f1f5f9; color:#475569; }
        .v-table td:first-child { width:45%; font-weight:600; color:#0f172a; }
        .v-table tr:last-child td { border-bottom:none; }
        .v-form { margin-top:20px; display:flex; gap:8px; }
        .v-form select, .v-form input { padding:10px 12px; border:2px solid #e2e8f0; border-radius:10px; font-size:13px; font-family:'Inter',sans-serif; outline:none; }
        .v-form select { width:130px; }
        .v-form input { flex:1; }
        .v-form button { padding:10px 18px; border:none; border-radius:10px; background:linear-gradient(135deg,#06b6d4,#67e8f9); color:#fff; font-weight:700; font-size:13px; cursor:pointer; font-family:'Inter',sans-serif; }
        .v-error { background:#fce9e6; color:#e17055; padding:12px 16px; border-radius:12px; font-size:13px; font-weight:600; display:flex; gap:8px; align-items:center; }
        .v-footer { text-align:center; color:#64748b; font-size:11px; margin-top:22px; line-height:1.7; }
        .v-footer a { color:#67e8f9; text-decoration:none; }
    </style>
</head>
<body>
    <div class="verify-wrap">
        <div class="v-header">
            <img src="<?php echo htmlspecialchars($school_logo); ?>" alt="Logo">
            <h1><?php echo htmlspecialchars($school_name); ?></h1>
            <p>Official ID Card Verification Portal</p>
        </div>

        <div class="v-card">
            <?php if ($type === '' && $id === ''): ?>
                <p style="font-size:13px;color:#475569;margin-bottom:14px;line-height:1.7;">Enter the card type and the ID number printed on the card (or scan the QR code on the card) to verify its authenticity.</p>
                <form class="v-form" method="GET" action="verify_id.php">
                    <select name="type" required>
                        <option value="student">Student</option>
                        <option value="teacher">Teacher</option>
                        <option value="director">Director</option>
                        <option value="vdirector">Vice Director</option>
                        <option value="accountant">Accountant</option>
                        <option value="owner">Owner</option>
                    </select>
                    <input type="text" name="id" placeholder="ID number e.g. ELMS-2026-0001" required>
                    <button type="submit"><i class="fas fa-shield-alt"></i> Verify</button>
                </form>
            <?php elseif ($result): ?>
                <div class="v-badge <?php echo $verified ? 'ok' : 'no'; ?>">
                    <i class="fas fa-<?php echo $verified ? 'check-circle' : 'exclamation-triangle'; ?>"></i>
                    <?php echo $verified ? 'VALID CARD &mdash; This card is currently active and authentic.' : 'INVALID / INACTIVE &mdash; This card is not currently valid.'; ?>
                </div>
                <div class="v-person">
                    <div class="v-photo">
                        <?php if ($photo_src): ?><img src="<?php echo htmlspecialchars($photo_src); ?>" alt="Photo"><?php else: ?><i class="fas fa-user"></i><?php endif; ?>
                    </div>
                    <div>
                        <div class="v-name"><?php echo htmlspecialchars(vi_name($result)); ?></div>
                        <div class="v-id"><?php echo htmlspecialchars($result['_id_col'] . ': ' . $id); ?></div>
                        <div class="v-meta"><?php echo vi_other($result); ?></div>
                        <span class="v-role"><?php echo ucfirst($type); ?></span>
                    </div>
                </div>
                <table class="v-table">
                    <tr><td>Card Type</td><td><?php echo ucfirst($type); ?></td></tr>
                    <tr><td>ID Number</td><td><?php echo htmlspecialchars($id); ?></td></tr>
                    <tr><td>Name</td><td><?php echo htmlspecialchars(vi_name($result)); ?></td></tr>
                    <tr><td>Status</td><td><?php echo $verified ? 'Active' : 'Inactive / Disabled'; ?></td></tr>
                    <tr><td>Institution</td><td><?php echo htmlspecialchars($school_name); ?></td></tr>
                    <tr><td>Verified On</td><td><?php echo date('M j, Y g:i A'); ?></td></tr>
                </table>
            <?php else: ?>
                <div class="v-error"><i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error ?: 'Unable to verify this card.'); ?></div>
            <?php endif; ?>
        </div>

        <div class="v-footer">
            Verification performed against the official <?php echo htmlspecialchars($school_name); ?> database.<br>
            <a href="index.php"><i class="fas fa-home"></i> Back to Home</a>
        </div>
    </div>
</body>
</html>
