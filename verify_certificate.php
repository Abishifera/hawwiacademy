<?php
require_once 'db.php';

$school = null;
$r = $conn->query("SELECT * FROM school_info LIMIT 1");
if ($r && $r->num_rows > 0) $school = $r->fetch_assoc();
$school_name = $school ? $school['school_name'] : 'Hawwi Academy';
$school_logo = $school && !empty($school['logo']) ? 'uploads/' . $school['logo'] : 'Logo.png';
$school_address = $school && !empty($school['address']) ? $school['address'] : '';

$cert_no = isset($_GET['cert_no']) ? trim($_GET['cert_no']) : '';
$result = null;
$error = '';

if ($cert_no !== '') {
    $esc = $conn->real_escape_string($cert_no);
    $q = $conn->query("SELECT c.*, CONCAT(s.first_name, ' ', s.last_name) AS student_name, s.student_id AS reg_no
        FROM certificates c JOIN students s ON c.student_id = s.id
        WHERE c.certificate_no = '$esc' LIMIT 1");
    if ($q && $q->num_rows > 0) {
        $result = $q->fetch_assoc();
        $conn->query("UPDATE certificates SET verification_count = verification_count + 1 WHERE id = " . intval($result['id']));
    } else {
        $error = 'No certificate found with this number. Please double-check the certificate number.';
    }
}

function vc_type_label($type) {
    $map = array('completion' => 'Certificate of Completion', 'transfer' => 'Transfer Certificate',
        'character' => 'Character Certificate', 'leaving' => 'Leaving Certificate', 'id_card' => 'ID Card');
    return isset($map[$type]) ? $map[$type] : ucfirst($type);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificate Verification - <?php echo htmlspecialchars($school_name); ?></title>
    <link rel="icon" href="<?php echo $school_logo; ?>" type="image/png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family:'Inter',sans-serif; background:linear-gradient(135deg,#0f172a,#1e293b); min-height:100vh; display:flex; flex-direction:column; align-items:center; justify-content:center; padding:30px 16px; }
        .verify-wrap { width:100%; max-width:560px; }
        .v-header { text-align:center; margin-bottom:26px; color:#fff; }
        .v-header img { width:56px; height:56px; border-radius:14px; margin-bottom:10px; object-fit:cover; }
        .v-header h1 { font-size:20px; font-weight:800; }
        .v-header p { font-size:12px; color:#94a3b8; margin-top:4px; }
        .v-card { background:#ffffff; border-radius:20px; padding:26px; box-shadow:0 25px 60px rgba(0,0,0,0.45); }
        .v-badge { display:flex; align-items:center; gap:12px; padding:14px 16px; border-radius:12px; margin-bottom:20px; font-weight:700; font-size:14px; }
        .v-badge.ok { background:#e6f9f0; color:#00b894; }
        .v-badge.no { background:#fce9e6; color:#e17055; }
        .v-badge.warn { background:#fff8e1; color:#f39c12; }
        .v-badge i { font-size:20px; }
        .v-title { text-align:center; margin-bottom:20px; }
        .v-title .t-label { display:inline-block; font-size:10px; font-weight:800; letter-spacing:2px; text-transform:uppercase; color:#67e8f9; background:rgba(6,182,212,0.08); padding:4px 14px; border-radius:20px; margin-bottom:8px; }
        .v-title h2 { font-size:20px; font-weight:800; color:#0f172a; }
        .v-name { font-size:26px; font-weight:800; color:#0f172a; text-align:center; margin:6px 0 4px; }
        .v-table { width:100%; border-collapse:collapse; font-size:13px; margin-top:18px; }
        .v-table td { padding:9px 4px; border-bottom:1px solid #f1f5f9; color:#475569; }
        .v-table td:first-child { width:42%; font-weight:600; color:#0f172a; }
        .v-table tr:last-child td { border-bottom:none; }
        .v-form { margin-top:20px; display:flex; gap:8px; }
        .v-form input { flex:1; padding:11px 14px; border:2px solid #e2e8f0; border-radius:10px; font-size:13px; font-family:'Inter',sans-serif; outline:none; }
        .v-form input:focus { border-color:#67e8f9; }
        .v-form button { padding:11px 20px; border:none; border-radius:10px; background:linear-gradient(135deg,#06b6d4,#67e8f9); color:#fff; font-weight:700; font-size:13px; cursor:pointer; font-family:'Inter',sans-serif; }
        .v-error { background:#fce9e6; color:#e17055; padding:12px 16px; border-radius:12px; font-size:13px; font-weight:600; display:flex; gap:8px; align-items:center; }
        .v-note { font-size:12px; color:#64748b; line-height:1.7; margin-top:16px; padding-top:16px; border-top:1px dashed #e2e8f0; }
        .v-footer { text-align:center; color:#64748b; font-size:11px; margin-top:22px; }
        .v-footer a { color:#67e8f9; text-decoration:none; }
    </style>
</head>
<body>
    <div class="verify-wrap">
        <div class="v-header">
            <img src="<?php echo htmlspecialchars($school_logo); ?>" alt="Logo">
            <h1><?php echo htmlspecialchars($school_name); ?></h1>
            <p>Official Certificate Verification Portal</p>
        </div>

        <div class="v-card">
            <?php if ($cert_no === ''): ?>
                <p style="font-size:13px;color:#475569;margin-bottom:14px;line-height:1.7;">Enter the certificate number printed on the document (e.g. <strong>COMP-2026-1234</strong>) to verify its authenticity.</p>
                <form class="v-form" method="GET" action="verify_certificate.php">
                    <input type="text" name="cert_no" placeholder="Certificate number e.g. COMP-2026-1234" required>
                    <button type="submit"><i class="fas fa-shield-alt"></i> Verify</button>
                </form>
            <?php elseif ($result): ?>
                <?php
                $is_valid = strtolower($result['status']) == 'active';
                ?>
                <div class="v-badge <?php echo $is_valid ? 'ok' : 'no'; ?>">
                    <i class="fas fa-<?php echo $is_valid ? 'check-circle' : 'exclamation-triangle'; ?>"></i>
                    <?php echo $is_valid ? 'AUTHENTIC &mdash; This certificate is valid and issued by ' . htmlspecialchars($school_name) . '.' : 'INVALID &mdash; This certificate has been revoked and is no longer valid.'; ?>
                </div>
                <div class="v-title">
                    <div class="t-label"><?php echo htmlspecialchars(vc_type_label($result['certificate_type'])); ?></div>
                    <h2><?php echo htmlspecialchars($result['certificate_no']); ?></h2>
                </div>
                <div class="v-name"><?php echo htmlspecialchars($result['student_name']); ?></div>
                <table class="v-table">
                    <tr><td>Student ID</td><td><?php echo htmlspecialchars($result['reg_no']); ?></td></tr>
                    <tr><td>Class</td><td><?php echo htmlspecialchars($result['class_name'] ?: '-'); ?></td></tr>
                    <?php if (!empty($result['semester'])): ?><tr><td>Semester</td><td><?php echo htmlspecialchars($result['semester']); ?></td></tr><?php endif; ?>
                    <?php if (!empty($result['academic_year'])): ?><tr><td>Academic Year</td><td><?php echo htmlspecialchars($result['academic_year']); ?></td></tr><?php endif; ?>
                    <tr><td>Issue Date</td><td><?php echo htmlspecialchars($result['issue_date']); ?></td></tr>
                    <tr><td>Issued By</td><td><?php echo htmlspecialchars($result['issued_by'] ?: 'Administration'); ?></td></tr>
                    <tr><td>Status</td><td><?php echo $is_valid ? 'Valid' : 'Revoked'; ?></td></tr>
                    <tr><td>Verified On</td><td><?php echo date('M j, Y g:i A'); ?></td></tr>
                </table>
                <div class="v-note">
                    <i class="fas fa-info-circle" style="color:#67e8f9;"></i> This verification result was generated live against the <?php echo htmlspecialchars($school_name); ?> records database. If you suspect fraud, please contact the school administration.
                </div>
            <?php else: ?>
                <div class="v-error"><i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?></div>
                <form class="v-form" method="GET" action="verify_certificate.php" style="margin-top:16px;">
                    <input type="text" name="cert_no" placeholder="Try another certificate number" required>
                    <button type="submit"><i class="fas fa-redo"></i> Verify</button>
                </form>
            <?php endif; ?>
        </div>

        <div class="v-footer">
            <a href="index.php"><i class="fas fa-home"></i> Back to Home</a> &nbsp;|&nbsp;
            <a href="verify_id.php"><i class="fas fa-id-card"></i> Verify ID Card</a>
        </div>
    </div>
</body>
</html>
