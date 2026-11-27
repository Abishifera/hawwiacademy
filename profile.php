<?php
/**
 * My Profile - shared account page for every ELMS portal.
 * Lets any signed-in user view/update their contact details, change their
 * password, and manage Remember Me devices.
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/core/Auth.php';
require_once __DIR__ . '/core/UserTable.php';
require_once __DIR__ . '/core/RememberMe.php';

Auth::requireLogin();

$type = Auth::getUserType();
$config = UserTable::get($type);
if (!$config) {
    header('Location: settings.php');
    exit();
}

$role_labels = array(
    'admin' => 'Administrator', 'owner' => 'Owner', 'director' => 'Director',
    'vdirector' => 'Vice Director', 'accountant' => 'Accountant', 'librarian' => 'Librarian',
    'teacher' => 'Teacher', 'student' => 'Student', 'parent' => 'Parent', 'hrm' => 'HR Manager',
    'registrar' => 'Registrar', 'staff' => 'Staff', 'cashier' => 'Cashier',
    'academic_coordinator' => 'Academic Coordinator', 'exam_officer' => 'Examination Officer',
    'storekeeper' => 'Storekeeper', 'transport_coordinator' => 'Transport Manager',
);
$role_label = isset($role_labels[$type]) ? $role_labels[$type] : ucfirst(str_replace('_', ' ', $type));

$id = isset($_SESSION[$config['session_id_key']]) ? intval($_SESSION[$config['session_id_key']]) : 0;
if ($id <= 0) {
    header('Location: login.php');
    exit();
}

$safe_table = function ($table) {
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', (string)$table);
    return $table;
};
$table_exists = function ($table) use ($conn, $safe_table) {
    $table = $safe_table($table);
    if ($table === '') return false;
    $safe = $conn->real_escape_string($table);
    $res = $conn->query("SHOW TABLES LIKE '" . $safe . "'");
    return ($res && $res->num_rows > 0);
};
$table_columns = function ($table) use ($conn, $safe_table) {
    $cols = array();
    $table = $safe_table($table);
    if ($table === '') return $cols;
    $res = $conn->query("SHOW COLUMNS FROM `$table`");
    if ($res) {
        while ($row = $res->fetch_assoc()) $cols[] = $row['Field'];
    }
    return $cols;
};

$table_candidates = array();
if (!empty($_SESSION['user_table'])) $table_candidates[] = $safe_table($_SESSION['user_table']);
$table_candidates[] = $config['table'];
if ($type === 'registrar') {
    $table_candidates[] = 'registrars';
    $table_candidates[] = 'admins';
} elseif ($type === 'staff') {
    $table_candidates[] = 'staff_members';
    $table_candidates[] = 'hrm_users';
} elseif ($type === 'hrm') {
    $table_candidates[] = 'hrm_users';
}
$table_candidates = array_values(array_unique($table_candidates));

$row = null;
$table = '';
$id_field = isset($config['id_field']) ? $safe_table($config['id_field']) : 'id';
foreach ($table_candidates as $candidate) {
    if (!$table_exists($candidate)) continue;
    $stmt = $conn->prepare("SELECT * FROM `$candidate` WHERE `$id_field` = ? LIMIT 1");
    if (!$stmt) continue;
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $res = $stmt->get_result();
    $found = $res ? $res->fetch_assoc() : null;
    $stmt->close();
    if ($found) {
        $row = $found;
        $table = $candidate;
        break;
    }
}

if (!$row) {
    $fatal = 'We could not load your account record. Please contact the school administrator.';
}

$columns = $row ? $table_columns($table) : array();
$col = function ($name) use ($columns) { return in_array($name, $columns, true); };
$h = function ($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); };

$full_name = $row && !empty($row['full_name']) ? $row['full_name'] : (isset($_SESSION[$config['session_name_key']]) ? $_SESSION[$config['session_name_key']] : 'User');
$email_value = $row && isset($row['email']) ? $row['email'] : '';
$phone_value = $row && isset($row['phone']) ? $row['phone'] : '';
$account_id = $row && isset($row[$id_field]) ? $row[$id_field] : $id;

$remember = new RememberMe($conn);
$notice = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $row) {
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    if ($action === 'update_profile') {
        $new_email = trim(isset($_POST['email']) ? $_POST['email'] : '');
        $new_phone = trim(isset($_POST['phone']) ? $_POST['phone'] : '');
        $updates = array();
        $params = array();
        $types = '';

        if ($col('email')) {
            if ($new_email === '' || !filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Please enter a valid email address.';
            } else {
                $check = $conn->prepare("SELECT `$id_field` FROM `$table` WHERE LOWER(`email`) = LOWER(?) AND `$id_field` <> ? LIMIT 1");
                if ($check) {
                    $check->bind_param('si', $new_email, $id);
                    $check->execute();
                    $dup = $check->get_result();
                    $exists = $dup && $dup->num_rows > 0;
                    $check->close();
                    if ($exists) {
                        $error = 'That email address is already used by another account.';
                    }
                }
                if ($error === '') {
                    $updates[] = "`email` = ?";
                    $params[] = $new_email;
                    $types .= 's';
                }
            }
        }

        if ($error === '' && $col('phone')) {
            $updates[] = "`phone` = ?";
            $params[] = $new_phone;
            $types .= 's';
        }

        if ($error === '' && !empty($updates)) {
            $params[] = $id;
            $types .= 'i';
            $stmt = $conn->prepare("UPDATE `$table` SET " . implode(', ', $updates) . " WHERE `$id_field` = ?");
            if ($stmt) {
                elms_stmt_bind_param($stmt, $types, $params);
                if ($stmt->execute()) {
                    $notice = 'Your profile has been updated.';
                    if ($col('email')) $email_value = $new_email;
                    if ($col('phone')) $phone_value = $new_phone;
                } else {
                    $error = 'Could not update your profile. Please try again.';
                }
                $stmt->close();
            } else {
                $error = 'Could not update your profile. Please try again.';
            }
        } elseif ($error === '' && empty($updates)) {
            $error = 'This account does not have editable profile fields.';
        }
    }

    if ($action === 'change_password') {
        $current = isset($_POST['current_password']) ? $_POST['current_password'] : '';
        $new = isset($_POST['new_password']) ? $_POST['new_password'] : '';
        $confirm = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';

        if (!empty($row['password']) && !password_verify($current, $row['password'])) {
            $error = 'Your current password is incorrect.';
        } elseif ($new === '') {
            $error = 'Please enter a new password.';
        } elseif (strlen($new) < 6) {
            $error = 'The new password must be at least 6 characters.';
        } elseif ($new !== $confirm) {
            $error = 'The new passwords do not match.';
        } else {
            $hashed = password_hash($new, PASSWORD_DEFAULT);
            $set = array("`password` = ?");
            if ($col('force_password_change')) $set[] = "`force_password_change` = 0";
            if ($col('password_changed_at')) $set[] = "`password_changed_at` = NOW()";
            $stmt = $conn->prepare("UPDATE `$table` SET " . implode(', ', $set) . " WHERE `$id_field` = ?");
            if ($stmt) {
                $stmt->bind_param('si', $hashed, $id);
                if ($stmt->execute()) {
                    $remember->clearForUser($type, $id);
                    $remember->clearCurrent();
                    $notice = 'Password changed. Other devices have been signed out.';
                    $row['password'] = $hashed;
                } else {
                    $error = 'Could not change your password. Please try again.';
                }
                $stmt->close();
            } else {
                $error = 'Could not change your password. Please try again.';
            }
        }
    }

    if ($action === 'revoke_token') {
        $token_id = intval(isset($_POST['token_id']) ? $_POST['token_id'] : 0);
        if ($remember->revoke($token_id, $type, $id)) {
            $notice = 'That device has been signed out.';
        } else {
            $error = 'That device could not be found.';
        }
    }

    if ($action === 'revoke_others') {
        $remember->revokeOthers($type, $id);
        $notice = 'All other devices have been signed out.';
    }
}

$devices = $remember->listForUser($type, $id);
$back_url = isset($config['redirect']) ? $config['redirect'] : 'index.php';
$page_title = 'My Profile - Hawwi Academy';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo $h($page_title); ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'Inter',sans-serif;background:#eef2f9;min-height:100vh;padding:28px 16px;color:#0f172a}
.profile-wrap{max-width:860px;margin:0 auto}
.profile-card{background:#fff;border-radius:22px;box-shadow:0 20px 60px rgba(2,6,23,.16);overflow:hidden}
.profile-head{padding:30px 32px;background:linear-gradient(135deg,#4338ca,#7c3aed);color:#fff;display:flex;align-items:center;gap:18px;flex-wrap:wrap}
.avatar{width:70px;height:70px;border-radius:50%;background:rgba(255,255,255,.22);border:2px solid rgba(255,255,255,.45);display:flex;align-items:center;justify-content:center;font-size:28px;font-weight:800}
.profile-head h1{font-size:22px;font-weight:800}
.profile-head p{font-size:13px;opacity:.9;margin-top:4px}
.chip{display:inline-block;font-size:11px;font-weight:700;background:rgba(255,255,255,.22);padding:4px 10px;border-radius:50px;margin-top:8px}
.profile-body{padding:26px 32px 34px}
.alert{padding:12px 15px;border-radius:11px;font-size:13.5px;font-weight:600;margin-bottom:18px;display:flex;gap:9px;align-items:flex-start}
.alert-success{background:#ecfdf5;color:#065f46;border:1px solid #d1fae5}
.alert-danger{background:#fef2f2;color:#991b1b;border:1px solid #fee2e2}
.grid{display:grid;grid-template-columns:1fr 1fr;gap:18px}
@media(max-width:700px){.grid{grid-template-columns:1fr}}
.panel{border:1px solid #e2e8f0;border-radius:16px;padding:20px;background:#fbfdff}
.panel h2{font-size:15px;font-weight:800;margin-bottom:4px;display:flex;align-items:center;gap:8px}
.panel .sub{font-size:12px;color:#64748b;margin-bottom:16px}
.field{margin-bottom:13px}
.field label{display:block;font-size:11.5px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#64748b;margin-bottom:6px}
.field input{width:100%;padding:11px 13px;border:1px solid #d8e0ec;border-radius:10px;font-size:14px;font-family:inherit;background:#fff;outline:none;transition:border-color .2s,box-shadow .2s}
.field input:focus{border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,.14)}
.field input[readonly]{background:#f1f5f9;color:#64748b}
.btn{display:inline-flex;align-items:center;gap:8px;border:none;border-radius:11px;padding:11px 18px;font-size:13.5px;font-weight:700;cursor:pointer;transition:transform .2s,box-shadow .2s;font-family:inherit;text-decoration:none}
.btn:hover{transform:translateY(-1px)}
.btn-primary{background:linear-gradient(135deg,#4338ca,#7c3aed);color:#fff}
.btn-primary:hover{box-shadow:0 10px 24px rgba(67,56,202,.35)}
.btn-light{background:#f1f5f9;color:#334155;border:1px solid #e2e8f0}
.btn-danger{background:#fef2f2;color:#b91c1c;border:1px solid #fecaca}
.btn-sm{padding:7px 11px;font-size:12px;border-radius:9px}
.devices{margin-top:6px}
.device{display:flex;align-items:center;gap:12px;padding:12px;border:1px solid #e2e8f0;border-radius:12px;margin-bottom:9px;background:#fff}
.device-icon{width:38px;height:38px;border-radius:10px;background:#eef2ff;color:#4338ca;display:flex;align-items:center;justify-content:center;font-size:15px;flex:none}
.device-info{flex:1;min-width:0}
.device-info strong{display:block;font-size:13px}
.device-info span{display:block;font-size:11.5px;color:#64748b;margin-top:2px;word-break:break-word}
.empty{font-size:12.5px;color:#64748b;padding:10px 0}
.footer-actions{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-top:22px}
.back-link{font-size:13px;font-weight:700;color:#4338ca;text-decoration:none;display:inline-flex;align-items:center;gap:7px}
@media(max-width:520px){.profile-head,.profile-body{padding-left:20px;padding-right:20px}}
</style>
</head>
<body>
<div class="profile-wrap">
    <div class="profile-card">
        <div class="profile-head">
            <div class="avatar"><?php echo $h(strtoupper(substr($full_name, 0, 1))); ?></div>
            <div>
                <h1><?php echo $h($full_name); ?></h1>
                <p><?php echo $h($email_value); ?></p>
                <span class="chip"><?php echo $h($role_label); ?></span>
                <span class="chip">ID: <?php echo $h($account_id); ?></span>
            </div>
        </div>
        <div class="profile-body">
            <?php if (!empty($fatal)): ?>
                <div class="alert alert-danger"><i class="fas fa-times-circle"></i> <?php echo $h($fatal); ?></div>
            <?php endif; ?>
            <?php if ($notice): ?>
                <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $h($notice); ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger"><i class="fas fa-times-circle"></i> <?php echo $h($error); ?></div>
            <?php endif; ?>

            <?php if ($row): ?>
            <div class="grid">
                <div class="panel">
                    <h2><i class="fas fa-id-card"></i> Account details</h2>
                    <p class="sub">Update the email and phone number used to reach you.</p>
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="update_profile">
                        <div class="field">
                            <label>Full name</label>
                            <input type="text" value="<?php echo $h($full_name); ?>" readonly>
                        </div>
                        <?php if ($col('email')): ?>
                        <div class="field">
                            <label>Email address</label>
                            <input type="email" name="email" value="<?php echo $h($email_value); ?>" required>
                        </div>
                        <?php endif; ?>
                        <?php if ($col('phone')): ?>
                        <div class="field">
                            <label>Phone number</label>
                            <input type="text" name="phone" value="<?php echo $h($phone_value); ?>">
                        </div>
                        <?php endif; ?>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save changes</button>
                    </form>
                </div>

                <div class="panel">
                    <h2><i class="fas fa-lock"></i> Change password</h2>
                    <p class="sub">Use at least 6 characters. Other devices will be signed out.</p>
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="change_password">
                        <div class="field">
                            <label>Current password</label>
                            <input type="password" name="current_password" required autocomplete="current-password">
                        </div>
                        <div class="field">
                            <label>New password</label>
                            <input type="password" name="new_password" required minlength="6" autocomplete="new-password">
                        </div>
                        <div class="field">
                            <label>Confirm new password</label>
                            <input type="password" name="confirm_password" required minlength="6" autocomplete="new-password">
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-key"></i> Update password</button>
                    </form>
                </div>
            </div>

            <div class="panel" style="margin-top:18px;">
                <h2><i class="fas fa-shield-halved"></i> Remembered devices</h2>
                <p class="sub">Browsers that can sign in automatically with Remember Me.</p>
                <div class="devices">
                    <?php if (empty($devices)): ?>
                        <div class="empty">No remembered devices. Tick "Remember me" when signing in to add one.</div>
                    <?php else: ?>
                        <?php foreach ($devices as $device): ?>
                        <div class="device">
                            <div class="device-icon"><i class="fas fa-laptop"></i></div>
                            <div class="device-info">
                                <strong><?php echo $h($device['ip_address'] ? $device['ip_address'] : 'Unknown IP'); ?></strong>
                                <span><?php echo $h($device['user_agent'] ? $device['user_agent'] : 'Unknown browser'); ?></span>
                                <span>Last used: <?php echo $h($device['last_used_at'] ? $device['last_used_at'] : $device['created_at']); ?> &middot; Expires: <?php echo $h($device['expires_at']); ?></span>
                            </div>
                            <form method="POST" action="" onsubmit="return confirm('Sign this device out?');" style="margin:0;">
                                <input type="hidden" name="action" value="revoke_token">
                                <input type="hidden" name="token_id" value="<?php echo intval($device['id']); ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Sign out</button>
                            </form>
                        </div>
                        <?php endforeach; ?>
                        <form method="POST" action="" onsubmit="return confirm('Sign out all other devices?');" style="margin-top:12px;">
                            <input type="hidden" name="action" value="revoke_others">
                            <button type="submit" class="btn btn-light btn-sm"><i class="fas fa-right-from-bracket"></i> Sign out other devices</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <div class="footer-actions">
                <a class="back-link" href="<?php echo $h($back_url); ?>"><i class="fas fa-arrow-left"></i> Back to dashboard</a>
                <a class="btn btn-light" href="logout.php"><i class="fas fa-sign-out-alt"></i> Sign out</a>
            </div>
        </div>
    </div>
</div>
</body>
</html>
