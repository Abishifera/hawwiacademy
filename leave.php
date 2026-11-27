<?php
session_start();
require_once 'db.php';

// Check if user is logged in (any panel)
$is_logged_in = false;
$user_id = 0;
$user_name = '';
$user_type = '';
$user_table = '';

if (isset($_SESSION['teacher_id'])) {
    $is_logged_in = true;
    $user_id = $_SESSION['teacher_id'];
    $user_name = isset($_SESSION['teacher_name']) ? $_SESSION['teacher_name'] : 'Teacher';
    $user_type = 'teacher';
    $user_table = 'teachers';
} elseif (isset($_SESSION['student_id'])) {
    $is_logged_in = true;
    $user_id = $_SESSION['student_id'];
    $user_name = isset($_SESSION['student_name']) ? $_SESSION['student_name'] : 'Student';
    $user_type = 'student';
    $user_table = 'students';
} elseif (isset($_SESSION['parent_id'])) {
    $is_logged_in = true;
    $user_id = $_SESSION['parent_id'];
    $user_name = isset($_SESSION['parent_name']) ? $_SESSION['parent_name'] : 'Parent';
    $user_type = 'parent';
    $user_table = 'parents';
} elseif (isset($_SESSION['admin_id'])) {
    $is_logged_in = true;
    $user_id = $_SESSION['admin_id'];
    $user_name = isset($_SESSION['admin_name']) ? $_SESSION['admin_name'] : 'Admin';
    $user_type = 'admin';
    $user_table = 'admins';
} elseif (isset($_SESSION['accountant_id'])) {
    $is_logged_in = true;
    $user_id = $_SESSION['accountant_id'];
    $user_name = isset($_SESSION['accountant_name']) ? $_SESSION['accountant_name'] : 'Accountant';
    $user_type = 'accountant';
    $user_table = 'accountants';
} elseif (isset($_SESSION['director_id'])) {
    $is_logged_in = true;
    $user_id = $_SESSION['director_id'];
    $user_name = isset($_SESSION['director_name']) ? $_SESSION['director_name'] : 'Director';
    $user_type = 'director';
    $user_table = 'directors';
} elseif (isset($_SESSION['vdirector_id'])) {
    $is_logged_in = true;
    $user_id = $_SESSION['vdirector_id'];
    $user_name = isset($_SESSION['vdirector_name']) ? $_SESSION['vdirector_name'] : 'Vice Director';
    $user_type = 'vdirector';
    $user_table = 'vdirectors';
} elseif (isset($_SESSION['owner_id'])) {
    $is_logged_in = true;
    $user_id = $_SESSION['owner_id'];
    $user_name = isset($_SESSION['owner_name']) ? $_SESSION['owner_name'] : 'Owner';
    $user_type = 'owner';
    $user_table = 'owners';
}

// Create leave_requests table if not exists
$conn->query("CREATE TABLE IF NOT EXISTS `leave_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `user_type` varchar(50) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `leave_type` enum('sick','vacation','personal','emergency','maternity','paternity','study','other') NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `total_days` int(11) DEFAULT 0,
  `reason` text,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `approved_by` int(11) DEFAULT NULL,
  `approved_name` varchar(255) DEFAULT NULL,
  `approval_notes` text,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `user_type` (`user_type`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$message = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_leave'])) {
    if (!$is_logged_in) {
        $error = "Please login to submit a leave request.";
    } else {
        $leave_type = isset($_POST['leave_type']) ? mysqli_real_escape_string($conn, $_POST['leave_type']) : '';
        $start_date = isset($_POST['start_date']) ? mysqli_real_escape_string($conn, $_POST['start_date']) : '';
        $end_date = isset($_POST['end_date']) ? mysqli_real_escape_string($conn, $_POST['end_date']) : '';
        $reason = isset($_POST['reason']) ? mysqli_real_escape_string($conn, $_POST['reason']) : '';

        if (empty($leave_type) || empty($start_date) || empty($end_date)) {
            $error = "Please fill in all required fields.";
        } elseif (strtotime($end_date) < strtotime($start_date)) {
            $error = "End date must be after start date.";
        } else {
            $start_dt = new DateTime($start_date);
            $end_dt = new DateTime($end_date);
            $total_days = $start_dt->diff($end_dt)->days + 1;

            $sql = "INSERT INTO leave_requests (user_id, user_type, full_name, leave_type, start_date, end_date, total_days, reason, status) 
                    VALUES ('$user_id', '$user_type', '$user_name', '$leave_type', '$start_date', '$end_date', '$total_days', '$reason', 'pending')";
            
            if (mysqli_query($conn, $sql)) {
                $message = "Leave request submitted successfully! Awaiting approval.";
            } else {
                $error = "Database error: " . mysqli_error($conn);
            }
        }
    }
}

// Handle admin approval/rejection
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_leave'])) {
    $req_id = isset($_POST['req_id']) ? intval($_POST['req_id']) : 0;
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    $approval_notes = isset($_POST['approval_notes']) ? mysqli_real_escape_string($conn, $_POST['approval_notes']) : '';

    if ($req_id > 0 && ($action == 'approved' || $action == 'rejected')) {
        $approver = isset($_SESSION['admin_name']) ? $_SESSION['admin_name'] : 'Admin';
        $sql = "UPDATE leave_requests SET status='$action', approved_by='$user_id', approved_name='$approver', approval_notes='$approval_notes' WHERE id=$req_id";
        if (mysqli_query($conn, $sql)) {
            $message = "Leave request " . ($action == 'approved' ? 'approved' : 'rejected') . " successfully!";
        }
    }
}

// Get user's leave requests
$my_leaves = array();
if ($is_logged_in) {
    $res = $conn->query("SELECT * FROM leave_requests WHERE user_id=$user_id AND user_type='$user_type' ORDER BY created_at DESC LIMIT 50");
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $my_leaves[] = $row;
        }
    }
}

// Get all leave requests for admin view
$all_leaves = array();
$is_admin = ($user_type == 'admin' || $user_type == 'director' || $user_type == 'owner');
if ($is_logged_in && $is_admin) {
    $filter_status = isset($_GET['filter']) ? $_GET['filter'] : 'all';
    $where = "1=1";
    if ($filter_status != 'all') {
        $where .= " AND status='" . mysqli_real_escape_string($conn, $filter_status) . "'";
    }
    $res = $conn->query("SELECT * FROM leave_requests WHERE $where ORDER BY created_at DESC LIMIT 100");
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $all_leaves[] = $row;
        }
    }
}

// Stats
$pending_count = 0; $approved_count = 0; $rejected_count = 0;
if ($is_logged_in) {
    $s = $conn->query("SELECT status, COUNT(*) as cnt FROM leave_requests WHERE user_id=$user_id AND user_type='$user_type' GROUP BY status");
    if ($s) {
        while ($r = mysqli_fetch_assoc($s)) {
            if ($r['status'] == 'pending') $pending_count = $r['cnt'];
            if ($r['status'] == 'approved') $approved_count = $r['cnt'];
            if ($r['status'] == 'rejected') $rejected_count = $r['cnt'];
        }
    }
}
$admin_pending = 0;
if ($is_admin) {
    $r = $conn->query("SELECT COUNT(*) as cnt FROM leave_requests WHERE status='pending'");
    if ($r && $row = mysqli_fetch_assoc($r)) {
        $admin_pending = $row['cnt'];
    }
}

// Redirect to user's dashboard
$dashboard_url = 'index.php';
switch ($user_type) {
    case 'teacher': $dashboard_url = 'teacher/dashboard.php'; break;
    case 'student': $dashboard_url = 'student/dashboard.php'; break;
    case 'parent': $dashboard_url = 'parent/dashboard.php'; break;
    case 'admin': $dashboard_url = 'admin/dashboard.php'; break;
    case 'accountant': $dashboard_url = 'accountant/dashboard.php'; break;
    case 'director': $dashboard_url = 'director/dashboard.php'; break;
    case 'vdirector': $dashboard_url = 'vdirector/dashboard.php'; break;
    case 'owner': $dashboard_url = 'owner/dashboard.php'; break;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leave Permission - Hawwi Academy</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        body { background:#ffffff; min-height: 100vh; }
        .header { background:#ffffff; padding: 0 20px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 10px rgba(0,0,0,0.08); height: 55px; position: fixed; top: 0; left: 0; right: 0; z-index: 1000; }
        .header h1 { font-size: 18px; color: #667eea; display: flex; align-items: center; gap: 10px; }
        .header a { padding: 6px 14px; background: #64748b; color: white; text-decoration: none; border-radius: 16px; font-size: 12px; }
        .main { max-width: 1200px; margin: 75px auto 30px; padding: 0 20px; }
        .alert { padding: 12px 18px; border-radius: 8px; margin-bottom: 20px; font-size: 13px; }
        .alert-success { background: #e8f5e9; color: #2e7d32; border-left: 4px solid #2e7d32; }
        .alert-danger { background: #ffebee; color: #c62828; border-left: 4px solid #c62828; }
        .alert-warning { background:#ffffff3e0; color:#fb923c; border-left: 4px solid #e65100; }
        .not-logged { background:#ffffff; padding: 40px; border-radius: 12px; text-align: center; box-shadow: 0 2px 10px rgba(0,0,0,0.06); }
        .not-logged i { font-size: 50px; color: #667eea; margin-bottom: 15px; }
        .not-logged h2 { color:#000000; margin-bottom: 10px; }
        .not-logged p { color:#000000; margin-bottom: 20px; }
        .btn { padding: 10px 24px; background: linear-gradient(135deg, #667eea, #764ba2); color: white; border: none; border-radius: 8px; text-decoration: none; font-size: 13px; font-weight: 600; display: inline-flex; align-items: center; gap: 8px; cursor: pointer; }
        .btn-success { background: linear-gradient(135deg, #10b981, #059669); }
        .btn-danger { background: linear-gradient(135deg, #ef476f, #d90429); }
        .btn-sm { padding: 5px 12px; font-size: 11px; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; margin-bottom: 25px; }
        .stat-card { background:#ffffff; padding: 18px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.06); text-align: center; }
        .stat-card .value { font-size: 28px; font-weight: 700; }
        .stat-card .label { color:#000000; font-size: 11px; text-transform: uppercase; margin-top: 5px; }
        .stat-card.pending .value { color: #f59e0b; }
        .stat-card.approved .value { color: #10b981; }
        .stat-card.rejected .value { color: #ef476f; }
        .card { background:#ffffff; padding: 25px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.06); margin-bottom: 20px; }
        .card h2 { color:#000000; margin-bottom: 20px; font-size: 16px; display: flex; align-items: center; gap: 10px; }
        .card h2 i { color: #667eea; }
        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; margin-bottom: 6px; font-weight: 600; color:#000000; font-size: 13px; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px; border: 2px solid #e0e0e0; border-radius: 8px; font-size: 13px; }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { border-color: #667eea; outline: none; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #f8f9fa; padding: 10px; text-align: left; font-size: 11px; font-weight: 600; color:#000000; text-transform: uppercase; }
        td { padding: 10px; border-bottom: 1px solid #f0f0f0; font-size: 12px; }
        tr:hover { background: #f8f9fa; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 20px; font-size: 10px; font-weight: 600; }
        .badge-pending { background:#ffffff3e0; color:#fbbf24; }
        .badge-approved { background: #e8f5e9; color: #388e3c; }
        .badge-rejected { background: #ffebee; color: #c62828; }
        .badge-type { display: inline-block; padding: 2px 8px; border-radius: 10px; font-size: 10px; font-weight: 600; text-transform: capitalize; }
        .badge-type.sick { background: #fce4ec; color: #c2185b; }
        .badge-type.vacation { background: #e3f2fd; color: #1565c0; }
        .badge-type.personal { background: #f3e5f5; color: #7b1fa2; }
        .badge-type.emergency { background: #ffebee; color:#fb923c; }
        .badge-type.other { background: #e0f7fa; color: #00838f; }
        .table-responsive { overflow-x: auto; }
        .filter-bar { display: flex; gap: 10px; margin-bottom: 20px; }
        .filter-bar a { padding: 6px 14px; border-radius: 20px; text-decoration: none; font-size: 12px; font-weight: 600; }
        .filter-bar a.active { background: #667eea; color: white; }
        .filter-bar a { background: #f0f0f0; color:#000000; }
        .approval-form { background: #f8f9fa; padding: 12px; border-radius: 8px; margin-top: 8px; }
        .approval-form textarea { width: 100%; padding: 8px; border:1px solid rgba(255,255,255,0.07); border-radius: 6px; font-size: 12px; margin-bottom: 8px; }
        @media (max-width: 768px) { .form-row { grid-template-columns: 1fr; } .stats-grid { grid-template-columns: repeat(2, 1fr); } }
    </style>
</head>
<body>
    <div class="header">
        <h1><i class="fas fa-calendar-check"></i> Leave Permission Requests</h1>
        <?php if ($is_logged_in): ?>
        <a href="settings.php" title="My Settings" style="display:inline-flex;align-items:center;justify-content:center;width:36px;height:36px;border-radius:50%;background:rgba(255,255,255,0.15);color:#fff;text-decoration:none;transition:all .2s;"><i class="fas fa-cog"></i></a>
        <a href="<?php echo $dashboard_url; ?>"><i class="fas fa-arrow-left"></i> Back to Dashboard</a>
        <?php else: ?>
        <a href="index.php"><i class="fas fa-home"></i> Home</a>
        <?php endif; ?>
    </div>

    <div class="main">
        <?php if ($message): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $message; ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div><?php endif; ?>

        <?php if (!$is_logged_in): ?>
        <div class="not-logged">
            <i class="fas fa-user-lock"></i>
            <h2>Login Required</h2>
            <p>Please login with your account to submit or view leave requests.</p>
            <a href="index.php" class="btn"><i class="fas fa-sign-in-alt"></i> Go to Login</a>
        </div>
        <?php else: ?>
        
        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card pending">
                <div class="value"><?php echo $pending_count; ?></div>
                <div class="label">Pending</div>
            </div>
            <div class="stat-card approved">
                <div class="value"><?php echo $approved_count; ?></div>
                <div class="label">Approved</div>
            </div>
            <div class="stat-card rejected">
                <div class="value"><?php echo $rejected_count; ?></div>
                <div class="label">Rejected</div>
            </div>
        </div>

        <?php if ($is_admin): ?>
        <div class="alert alert-warning" style="display: flex; justify-content: space-between; align-items: center;">
            <span><i class="fas fa-info-circle"></i> You have <strong><?php echo $admin_pending; ?></strong> pending leave requests to review.</span>
        </div>
        <?php endif; ?>

        <!-- Request Form -->
        <div class="card">
            <h2><i class="fas fa-plus-circle"></i> Submit Leave Request</h2>
            <form method="POST" action="">
                <div class="form-row">
                    <div class="form-group">
                        <label>Leave Type *</label>
                        <select name="leave_type" required>
                            <option value="">Select type</option>
                            <option value="sick">Sick Leave</option>
                            <option value="vacation">Vacation</option>
                            <option value="personal">Personal Leave</option>
                            <option value="emergency">Emergency</option>
                            <option value="maternity">Maternity Leave</option>
                            <option value="paternity">Paternity Leave</option>
                            <option value="study">Study Leave</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Applicant</label>
                        <input type="text" value="<?php echo htmlspecialchars($user_name); ?> (<?php echo ucfirst($user_type); ?>)" readonly style="background:#f0f0f0;">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Start Date *</label>
                        <input type="date" name="start_date" required min="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <div class="form-group">
                        <label>End Date *</label>
                        <input type="date" name="end_date" required min="<?php echo date('Y-m-d'); ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label>Reason / Details</label>
                    <textarea name="reason" rows="3" placeholder="Explain the reason for your leave request..."></textarea>
                </div>
                <button type="submit" name="submit_leave" class="btn btn-success"><i class="fas fa-paper-plane"></i> Submit Request</button>
            </form>
        </div>

        <!-- Admin: Manage All Requests -->
        <?php if ($is_admin): ?>
        <div class="card">
            <h2><i class="fas fa-users"></i> Manage Leave Requests</h2>
            <div class="filter-bar">
                <a href="?filter=all" class="<?php echo (!isset($_GET['filter']) || $_GET['filter'] == 'all') ? 'active' : ''; ?>">All</a>
                <a href="?filter=pending" class="<?php echo (isset($_GET['filter']) && $_GET['filter'] == 'pending') ? 'active' : ''; ?>">Pending (<?php echo $admin_pending; ?>)</a>
                <a href="?filter=approved" class="<?php echo (isset($_GET['filter']) && $_GET['filter'] == 'approved') ? 'active' : ''; ?>">Approved</a>
                <a href="?filter=rejected" class="<?php echo (isset($_GET['filter']) && $_GET['filter'] == 'rejected') ? 'active' : ''; ?>">Rejected</a>
            </div>
            <div class="table-responsive">
                <?php if (!empty($all_leaves)): ?>
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Applicant</th>
                            <th>Type</th>
                            <th>Type</th>
                            <th>Start</th>
                            <th>End</th>
                            <th>Days</th>
                            <th>Reason</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $i = 1; foreach ($all_leaves as $l): ?>
                        <tr>
                            <td><?php echo $i++; ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($l['full_name']); ?></strong><br>
                                <span class="badge-type"><?php echo $l['user_type']; ?></span>
                            </td>
                            <td><span class="badge badge-<?php echo $l['status']; ?>"><?php echo ucfirst($l['status']); ?></span></td>
                            <td><span class="badge-type <?php echo $l['leave_type']; ?>"><?php echo ucfirst($l['leave_type']); ?></span></td>
                            <td><?php echo date('M d, Y', strtotime($l['start_date'])); ?></td>
                            <td><?php echo date('M d, Y', strtotime($l['end_date'])); ?></td>
                            <td><strong><?php echo $l['total_days']; ?></strong></td>
                            <td><?php echo htmlspecialchars(substr($l['reason'], 0, 50)) . (strlen($l['reason']) > 50 ? '...' : ''); ?></td>
                            <td>
                                <?php if ($l['status'] == 'pending'): ?>
                                <div class="approval-form">
                                    <form method="POST" action="">
                                        <input type="hidden" name="req_id" value="<?php echo $l['id']; ?>">
                                        <textarea name="approval_notes" placeholder="Approval notes (optional)"></textarea>
                                        <div style="display:flex; gap:5px;">
                                            <button type="submit" name="update_leave" value="1" onclick="this.form.action=''; this.form.querySelector('[name=action]').value='approved'" class="btn btn-sm btn-success">
                                                <i class="fas fa-check"></i> Approve
                                            </button>
                                            <button type="submit" name="update_leave" value="1" onclick="this.form.querySelector('[name=action]').value='rejected'" class="btn btn-sm btn-danger">
                                                <i class="fas fa-times"></i> Reject
                                            </button>
                                            <input type="hidden" name="action" value="">
                                        </div>
                                    </form>
                                </div>
                                <?php else: ?>
                                    <small style="color:#000000;">By: <?php echo htmlspecialchars($l['approved_name']); ?></small>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <div style="text-align:center; padding:30px; color:#000000;">
                    <i class="fas fa-inbox" style="font-size:30px; display:block; margin-bottom:10px; opacity:0.3;"></i>
                    <p>No leave requests found</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- My Leave Requests -->
        <div class="card">
            <h2><i class="fas fa-history"></i> My Leave Requests</h2>
            <div class="table-responsive">
                <?php if (!empty($my_leaves)): ?>
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Type</th>
                            <th>From</th>
                            <th>To</th>
                            <th>Days</th>
                            <th>Reason</th>
                            <th>Status</th>
                            <th>Submitted</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $i = 1; foreach ($my_leaves as $l): ?>
                        <tr>
                            <td><?php echo $i++; ?></td>
                            <td><span class="badge-type <?php echo $l['leave_type']; ?>"><?php echo ucfirst($l['leave_type']); ?></span></td>
                            <td><?php echo date('M d, Y', strtotime($l['start_date'])); ?></td>
                            <td><?php echo date('M d, Y', strtotime($l['end_date'])); ?></td>
                            <td><strong><?php echo $l['total_days']; ?></strong></td>
                            <td><?php echo htmlspecialchars(substr($l['reason'], 0, 40)) . (strlen($l['reason']) > 40 ? '...' : ''); ?></td>
                            <td><span class="badge badge-<?php echo $l['status']; ?>"><?php echo ucfirst($l['status']); ?></span></td>
                            <td><?php echo date('M d, H:i', strtotime($l['created_at'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <div style="text-align:center; padding:30px; color:#000000;">
                    <i class="fas fa-calendar-plus" style="font-size:30px; display:block; margin-bottom:10px; opacity:0.3;"></i>
                    <p>No leave requests yet. Submit your first request above!</p>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <?php endif; ?>
    </div>
</body>
</html>
