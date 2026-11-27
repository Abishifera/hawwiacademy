<?php
/**
 * ELMS Document Management System
 * Secure file/folder upload, preview, download, rename, delete with role-based access.
 * PHP 5.6 compatible.
 */
session_start();
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/core/AccessHelper.php';
require_once __DIR__ . '/core/ActivityLog.php';

$doc_user_type = access_current_user_type();
$doc_user_id   = access_current_user_id();
$doc_user_name = access_current_user_name();

if (!$doc_user_type || !$doc_user_id) {
    header("Location: login.php");
    exit();
}

$current_page = 'documents';
$msg = '';
$msg_type = '';

// ── Role-based access helpers ──
function doc_can_access_record($record, $user_type, $user_id) {
    // Owner and Admin bypass
    if ($user_type === 'owner' || $user_type === 'admin') {
        return true;
    }
    // Uploader owns it
    if (!empty($record['uploaded_by']) && intval($record['uploaded_by']) === intval($user_id)) {
        return true;
    }
    // Public
    if (!empty($record['is_public']) && intval($record['is_public']) === 1) {
        return true;
    }
    // Role listed in access_roles
    $roles = isset($record['access_roles']) ? $record['access_roles'] : '';
    if ($roles !== '') {
        $role_list = array_map('trim', explode(',', $roles));
        if (in_array($user_type, $role_list, true)) {
            return true;
        }
    }
    return false;
}

function doc_format_size($bytes) {
    $bytes = intval($bytes);
    if ($bytes >= 1073741824) { return number_format($bytes / 1073741824, 2) . ' GB'; }
    if ($bytes >= 1048576) { return number_format($bytes / 1048576, 2) . ' MB'; }
    if ($bytes >= 1024) { return number_format($bytes / 1024, 2) . ' KB'; }
    return $bytes . ' B';
}

function doc_file_icon($ext, $mime) {
    $ext = strtolower($ext);
    $mime = strtolower($mime);
    if (in_array($ext, array('pdf'))) return 'file-pdf';
    if (in_array($ext, array('doc', 'docx'))) return 'file-word';
    if (in_array($ext, array('xls', 'xlsx'))) return 'file-excel';
    if (in_array($ext, array('ppt', 'pptx'))) return 'file-powerpoint';
    if (in_array($ext, array('jpg', 'jpeg', 'png'))) return 'file-image';
    if (in_array($ext, array('txt', 'csv'))) return 'file-alt';
    if (in_array($ext, array('zip'))) return 'file-archive';
    return 'file';
}

function doc_previewable($ext) {
    return in_array(strtolower($ext), array('pdf', 'jpg', 'jpeg', 'png', 'txt', 'csv'));
}

// ── Prepared statement helper (PHP 5.6 safe) ──
function doc_db_exec($conn, $sql, $types, $params) {
    $stmt = $conn->prepare($sql);
    if (!$stmt) return false;
    if ($types !== '') {
        $all = array_merge(array($types), array_values($params));
        $refs = array();
        foreach ($all as $k => $v) { $refs[$k] = &$all[$k]; }
        call_user_func_array(array($stmt, 'bind_param'), $refs);
        $stmt->execute();
        $result = $stmt->get_result();
        $stmt->close();
        return $result;
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();
    return $result;
}

function doc_db_query($conn, $sql) {
    return $conn->query($sql);
}

// ── Actions (POST) ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    if ($action === 'mkdir') {
        $name = trim(isset($_POST['folder_name']) ? $_POST['folder_name'] : '');
        $parent = isset($_POST['parent_id']) ? intval($_POST['parent_id']) : 0;
        if ($name !== '') {
            $r = doc_db_exec($conn,
                "INSERT INTO elms_document_folders (name, parent_id, created_by, created_by_type, created_at)
                 VALUES (?, ?, ?, ?, NOW())",
                'siss', array($name, $parent, $doc_user_id, $doc_user_type));
            if ($r) {
                ActivityLog::add($conn, array(
                    'user_id' => $doc_user_id, 'user_type' => $doc_user_type, 'user_name' => $doc_user_name,
                    'action' => 'create_folder', 'activity_type' => 'documents',
                    'details' => 'Created folder: ' . $name, 'description' => 'Folder created: ' . $name,
                    'ip_address' => ActivityLog::clientIp(),
                ));
                $msg = 'Folder created.';
                $msg_type = 'success';
            } else {
                $msg = 'Failed to create folder.';
                $msg_type = 'danger';
            }
        } else {
            $msg = 'Folder name required.';
            $msg_type = 'danger';
        }
    } elseif ($action === 'rename') {
        $id = intval(isset($_POST['doc_id']) ? $_POST['doc_id'] : 0);
        $type = isset($_POST['doc_type']) ? $_POST['doc_type'] : 'file';
        $name = trim(isset($_POST['new_name']) ? $_POST['new_name'] : '');
        if ($id > 0 && $name !== '') {
            $table = ($type === 'folder') ? 'elms_document_folders' : 'elms_document_files';
            $col = ($type === 'folder') ? 'name' : 'original_name';
            // ownership/role check
            $row = null;
            if ($type === 'folder') {
                $r = doc_db_exec($conn, "SELECT * FROM elms_document_folders WHERE id = ?", 'i', array($id));
                if ($r) $row = $r->fetch_assoc();
            } else {
                $r = doc_db_exec($conn, "SELECT * FROM elms_document_files WHERE id = ?", 'i', array($id));
                if ($r) $row = $r->fetch_assoc();
            }
            if ($row && doc_can_access_record($row, $doc_user_type, $doc_user_id)) {
                $u = doc_db_exec($conn, "UPDATE $table SET $col = ? WHERE id = ?", 'si', array($name, $id));
                if ($u) {
                    ActivityLog::add($conn, array(
                        'user_id' => $doc_user_id, 'user_type' => $doc_user_type, 'user_name' => $doc_user_name,
                        'action' => 'rename_' . $type, 'activity_type' => 'documents',
                        'details' => 'Renamed ' . $type . ' #' . $id . ' to: ' . $name, 'description' => 'Renamed ' . $type . ': ' . $name,
                        'ip_address' => ActivityLog::clientIp(),
                    ));
                    $msg = $type . ' renamed.';
                    $msg_type = 'success';
                } else {
                    $msg = 'Rename failed.';
                    $msg_type = 'danger';
                }
            } else {
                $msg = 'Not authorized.';
                $msg_type = 'danger';
            }
        } else {
            $msg = 'Invalid request.';
            $msg_type = 'danger';
        }
    } elseif ($action === 'delete') {
        $id = intval(isset($_POST['doc_id']) ? $_POST['doc_id'] : 0);
        $type = isset($_POST['doc_type']) ? $_POST['doc_type'] : 'file';
        if ($id > 0) {
            $table = ($type === 'folder') ? 'elms_document_folders' : 'elms_document_files';
            $row = null;
            if ($type === 'folder') {
                $r = doc_db_exec($conn, "SELECT * FROM elms_document_folders WHERE id = ?", 'i', array($id));
                if ($r) $row = $r->fetch_assoc();
            } else {
                $r = doc_db_exec($conn, "SELECT * FROM elms_document_files WHERE id = ?", 'i', array($id));
                if ($r) $row = $r->fetch_assoc();
            }
            if ($row && doc_can_access_record($row, $doc_user_type, $doc_user_id)) {
                if ($type === 'file') {
                    // remove stored file
                    $stored = $row['stored_name'];
                    $fpath = __DIR__ . '/system_storage/' . basename($stored);
                    if (file_exists($fpath)) { @unlink($fpath); }
                }
                $u = doc_db_exec($conn, "DELETE FROM $table WHERE id = ?", 'i', array($id));
                if ($u) {
                    ActivityLog::add($conn, array(
                        'user_id' => $doc_user_id, 'user_type' => $doc_user_type, 'user_name' => $doc_user_name,
                        'action' => 'delete_' . $type, 'activity_type' => 'documents',
                        'details' => 'Deleted ' . $type . ' #' . $id . ': ' . (isset($row['original_name']) ? $row['original_name'] : (isset($row['name']) ? $row['name'] : '')),
                        'description' => 'Deleted ' . $type . ' #' . $id,
                        'ip_address' => ActivityLog::clientIp(),
                    ));
                    $msg = $type . ' deleted.';
                    $msg_type = 'success';
                } else {
                    $msg = 'Delete failed.';
                    $msg_type = 'danger';
                }
            } else {
                $msg = 'Not authorized.';
                $msg_type = 'danger';
            }
        } else {
            $msg = 'Invalid request.';
            $msg_type = 'danger';
        }
    }

    // Redirect to clear POST
    $folder = isset($_GET['folder']) ? intval($_GET['folder']) : 0;
    header("Location: documents.php" . ($folder > 0 ? "?folder=$folder" : ""));
    exit();
}

// ── Current folder ──
$current_folder = isset($_GET['folder']) ? intval($_GET['folder']) : 0;
$folder_path = array();
$folder_name = 'My Documents';
if ($current_folder > 0) {
    $r = doc_db_exec($conn, "SELECT * FROM elms_document_folders WHERE id = ?", 'i', array($current_folder));
    if ($r) { $cf = $r->fetch_assoc(); if ($cf) { $folder_name = $cf['name']; } }
    // breadcrumb
    $tmp = $current_folder;
    while ($tmp > 0) {
        $r = doc_db_exec($conn, "SELECT id, name, parent_id FROM elms_document_folders WHERE id = ?", 'i', array($tmp));
        if ($r) { $f = $r->fetch_assoc(); if ($f) { array_unshift($folder_path, $f); $tmp = intval($f['parent_id']); } else break; }
        else break;
    }
}

// ── Access condition SQL ──
$access_sql = "";
$access_params = array();
$access_types = '';
if ($doc_user_type !== 'owner' && $doc_user_type !== 'admin') {
    $access_sql = "AND (uploaded_by = ? OR is_public = 1 OR FIND_IN_SET(?, access_roles) > 0)";
    $access_params = array($doc_user_id, $doc_user_type);
    $access_types = 'is';
}

// ── Fetch folders ──
$folders = array();
$r = doc_db_exec($conn,
    "SELECT id, name, parent_id, created_by, created_by_type, created_at FROM elms_document_folders
     WHERE (parent_id IS NULL OR parent_id = 0 OR parent_id = ?)
     " . ($access_sql !== "" ? $access_sql : "") . "
     ORDER BY name ASC",
    $access_types !== '' ? 'i' . $access_types : '',
    array_merge(array($current_folder), $access_params));
if ($r) { while ($row = $r->fetch_assoc()) { $folders[] = $row; } }

// ── Fetch files ──
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$type_filter = isset($_GET['type']) ? trim($_GET['type']) : '';
$files = array();
$sql = "SELECT df.*, u.full_name AS uploader_name
        FROM elms_document_files df
        LEFT JOIN teachers u ON df.uploaded_by = u.id AND df.uploaded_by_type = 'teacher'
        WHERE df.folder_id IS NULL OR df.folder_id = 0 OR df.folder_id = ?
        " . ($access_sql !== "" ? $access_sql : "");
$sql_conds = array();
$sql_params = array($current_folder);
$sql_types = 'i';
array_push($sql_params, $doc_user_id);
$sql_types .= 'i';
array_push($sql_params, $doc_user_type);
$sql_types .= 's';
if ($search !== '') {
    $sql_conds[] = "df.original_name LIKE ?";
    $sql_params[] = "%$search%";
    $sql_types .= 's';
}
if ($type_filter !== '') {
    $sql_conds[] = "df.file_extension = ?";
    $sql_params[] = $type_filter;
    $sql_types .= 's';
}
if (!empty($sql_conds)) {
    $sql .= " AND " . implode(' AND ', $sql_conds);
}
$sql .= " ORDER BY df.uploaded_at DESC";
$r = doc_db_exec($conn, $sql, $sql_types, $sql_params);
if ($r) { while ($row = $r->fetch_assoc()) { $files[] = $row; } }

// ── Available extensions for filter ──
$ext_list = array();
$r = doc_db_exec($conn, "SELECT DISTINCT file_extension FROM elms_document_files WHERE file_extension IS NOT NULL AND file_extension <> '' ORDER BY file_extension ASC", '', array());
if ($r) { while ($row = $r->fetch_assoc()) { $ext_list[] = $row['file_extension']; } }

// ── Portal back link ──
$portal_links = array(
    'owner' => '../owner/dashboard.php',
    'director' => '../director/dashboard.php',
    'vdirector' => '../vdirector/dashboard.php',
    'admin' => '../admin/dashboard.php',
    'accountant' => '../accountant/dashboard.php',
    'hrm' => '../hrm/index.php',
    'librarian' => '../librarian/dashboard.php',
    'registrar' => '../registrar/dashboard.php',
    'teacher' => '../teacher/dashboard.php',
    'student' => '../student/dashboard.php',
    'parent' => '../parent/dashboard.php',
    'cashier' => '../cashier/dashboard.php',
    'staff' => '../staff/dashboard.php',
);
$portal_url = isset($portal_links[$doc_user_type]) ? $portal_links[$doc_user_type] : 'dashboard.php';

include 'includes/notify_widget.php' ; // optional, safe if exists
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document Management - ELMS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root{--primary:#2563eb;--primary-dark:#1d4ed8;--primary-light:#3b82f6;--accent:#f59e0b;--success:#10b981;--warning:#f59e0b;--danger:#ef4444;--info:#2563eb;--purple:#8b5cf6;--shadow:0 1px 3px rgba(15,23,42,0.08);--shadow-md:0 4px 12px rgba(15,23,42,0.1);--radius:14px;--radius-sm:10px;--bg:#f8fafc;--card:#ffffff;--text:#0f172a;--text-secondary:#475569;--muted:#94a3b8;--border:#e2e8f0;}
        *{margin:0;padding:0;box-sizing:border-box;}
        body{font-family:'Inter',system-ui,-apple-system,Segoe UI,sans-serif;background:var(--bg);color:var(--text);font-size:14px;line-height:1.6;}
        .doc-topbar{background:rgba(255,255,255,0.9);backdrop-filter:blur(12px);border-bottom:1px solid var(--border);position:sticky;top:0;z-index:100;}
        .doc-topbar .inner{display:flex;align-items:center;justify-content:space-between;padding:12px 24px;}
        .doc-topbar .brand{display:flex;align-items:center;gap:10px;font-size:16px;font-weight:700;color:var(--text);text-decoration:none;}
        .doc-topbar .brand i{color:var(--primary);}
        .doc-topbar .user{display:flex;align-items:center;gap:10px;color:var(--text-secondary);font-size:13px;}
        .doc-topbar .user b{color:var(--text);}
        .doc-container{max-width:1200px;margin:0 auto;padding:24px;}
        .doc-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;flex-wrap:wrap;gap:12px;}
        .doc-header h1{font-size:22px;font-weight:800;color:var(--text);display:flex;align-items:center;gap:10px;}
        .doc-header h1 i{color:var(--primary);}
        .doc-breadcrumb{font-size:12px;color:var(--muted);margin-bottom:12px;display:flex;align-items:center;gap:6px;flex-wrap:wrap;}
        .doc-breadcrumb a{color:var(--primary);text-decoration:none;font-size:12px;}
        .doc-breadcrumb a:hover{text-decoration:underline;}
        .doc-breadcrumb span{color:var(--text-secondary);}
        .toolbar{display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-bottom:16px;background:var(--card);padding:16px;border-radius:var(--radius);box-shadow:var(--shadow);}
        .search-box{position:relative;flex:1;min-width:220px;}
        .search-box input{width:100%;padding:10px 16px 10px 40px;border:1px solid var(--border);border-radius:var(--radius-sm);font-size:13px;font-family:inherit;background:var(--bg);}
        .search-box input:focus{outline:none;border-color:var(--primary);background:#fff;}
        .search-box i{position:absolute;left:14px;top:50%;transform:translateY(-50%);color:var(--muted);font-size:13px;}
        .type-filter{padding:10px 14px;border:1px solid var(--border);border-radius:var(--radius-sm);font-size:12px;font-family:inherit;background:#fff;color:var(--text);}
        .type-filter:focus{outline:none;border-color:var(--primary);}
        .btn{display:inline-flex;align-items:center;gap:6px;padding:10px 18px;border:none;border-radius:var(--radius-sm);font-size:13px;font-weight:600;cursor:pointer;font-family:inherit;text-decoration:none;}
        .btn-primary{background:var(--primary);color:#fff;}
        .btn-primary:hover{background:var(--primary-dark);}
        .btn-success{background:var(--success);color:#fff;}
        .btn-success:hover{background:#059669;}
        .btn-outline{background:transparent;color:var(--text-secondary);border:1px solid var(--border);}
        .btn-outline:hover{background:var(--bg);color:var(--text);border-color:var(--primary);}
        .btn-sm{padding:6px 12px;font-size:12px;}
        .btn-danger{background:var(--danger);color:#fff;font-size:11px;padding:5px 10px;}
        .btn-danger:hover{background:#dc2626;}
        .grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:16px;}
        .card{background:var(--card);border-radius:var(--radius);box-shadow:var(--shadow);border:1px solid var(--border);overflow:hidden;display:flex;flex-direction:column;transition:all .25s var(--spring);}
        .card:hover{transform:translateY(-4px);box-shadow:var(--shadow-md);border-color:var(--primary-light);}
        @keyframes spring{cubic-bezier(.34,1.56,.64,1)}
        .folder-card,.file-card{position:relative;}
        .card-body{padding:18px;display:flex;flex-direction:column;gap:10px;}
        .card-header{display:flex;align-items:center;gap:12px;}
        .icon-wrap{width:46px;height:46px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:20px;color:#fff;flex-shrink:0;}
        .icon-folder{background:linear-gradient(135deg,#f59e0b,#fbbf24);}
        .icon-pdf{background:linear-gradient(135deg,#dc2626,#f87171);}
        .icon-word{background:linear-gradient(135deg,#2563eb,#3b82f6);}
        .icon-excel{background:linear-gradient(135deg,#10b981,#34d399);}
        .icon-ppt{background:linear-gradient(135deg,#dc2626,#ef4444);}
        .icon-image{background:linear-gradient(135deg,#8b5cf6,#a78bfa);}
        .icon-text{background:linear-gradient(135deg,#64748b,#94a3b8);}
        .icon-archive{background:linear-gradient(135deg,#6366f1,#a78bfa);}
        .icon-default{background:linear-gradient(135deg,#94a3b8,#cbd5e1);}
        .card-info{flex:1;min-width:0;}
        .card-name{font-size:14px;font-weight:700;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
        .card-meta{font-size:11.5px;color:var(--text-secondary);display:flex;align-items:center;gap:6px;}
        .card-meta .dot{width:4px;height:4px;border-radius:50%;background:var(--muted);flex-shrink:0;}
        .card-actions{display:flex;align-items:center;gap:6px;padding:14px 18px;border-top:1px solid var(--border);background:#f8fafc;}
        .empty{text-align:center;padding:60px 20px;color:var(--text-secondary);}
        .empty i{font-size:56px;display:block;margin-bottom:16px;opacity:0.15;color:var(--primary);}
        .empty h4{font-size:17px;font-weight:700;color:var(--text);margin-bottom:6px;}
        .folder-row{background:#fff;border:1px solid var(--border);border-radius:var(--radius-sm);padding:12px 16px;display:flex;align-items:center;gap:12px;margin-bottom:8px;}
        .alert{padding:12px 16px;border-radius:var(--radius-sm);margin-bottom:16px;font-size:13px;font-weight:600;display:flex;align-items:center;gap:10px;}
        .alert-success{background:#f0fdf4;color:#166534;border:1px solid #bbf7d0;}
        .alert-danger{background:#fef2f2;color:#b91c1c;border:1px solid #fecaca;}
        .modal{display:none;position:fixed;inset:0;background:rgba(15,23,42,0.35);z-index:1000;backdrop-filter:blur(6px);}
        .modal.show{display:flex;align-items:center;justify-content:center;}
        .modal-content{background:var(--card);border-radius:var(--radius);padding:26px;width:90%;max-width:520px;box-shadow:var(--shadow-lg);animation:docIn .3s ease both;}
        @keyframes docIn{from{opacity:0;transform:translateY(24px);}to{opacity:1;transform:translateY(0);}}
        .modal h4{font-size:16px;font-weight:700;margin-bottom:20px;display:flex;align-items:center;gap:8px;}
        .modal h4 i{color:var(--primary);}
        .form-group{margin-bottom:16px;}
        .form-group label{display:block;font-size:12px;font-weight:700;color:var(--text-secondary);text-transform:uppercase;letter-spacing:.4px;margin-bottom:8px;}
        .form-group input,.form-group select,.form-group textarea{width:100%;padding:10px 14px;border:1px solid var(--border);border-radius:var(--radius-sm);font-size:13px;font-family:inherit;background:#fff;}
        .form-group input:focus,.form-group select:focus,.form-group textarea:focus{outline:none;border-color:var(--primary);box-shadow:0 0 0 3px rgba(37,99,235,0.1);}
        .form-actions{display:flex;gap:10px;margin-top:24px;justify-content:flex-end;}
        .drop-zone{border:2px dashed var(--border);border-radius:var(--radius);padding:32px 24px;text-align:center;background:#f8fafc;transition:all .2s;}
        .drop-zone.drag-over{border-color:var(--primary);background:#eef6ff;}
        .drop-zone i{font-size:34px;color:var(--muted);margin-bottom:12px;display:block;}
        .drop-zone p{color:var(--text-secondary);font-size:13px;margin-bottom:8px;}
        .drop-zone small{color:var(--muted);font-size:11.5px;}
        .file-list{margin-top:10px;max-height:200px;overflow-y:auto;border:1px solid var(--border);border-radius:var(--radius-sm);background:#fff;}
        .file-item{padding:10px 14px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:10px;font-size:12.5px;}
        .file-item:last-child{border-bottom:none;}
        .file-item i{color:var(--primary);font-size:14px;width:20px;text-align:center;}
        .file-item .name{flex:1;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;color:var(--text);}
        .file-item .size{color:var(--text-secondary);font-size:11px;}
        .role-chip{display:inline-block;padding:2px 8px;border-radius:10px;font-size:10px;font-weight:600;background:#f1f5f9;color:#475569;}
        .public-badge{display:inline-flex;align-items:center;gap:4px;padding:2px 8px;border-radius:10px;font-size:10px;font-weight:600;background:#d1fae5;color:#065f46;}
        .btn-ghost{padding:8px 14px;border:1px solid var(--border);border-radius:var(--radius-sm);background:transparent;color:var(--text-secondary);font-size:12px;font-weight:600;cursor:pointer;}
        .btn-ghost:hover{background:var(--bg);border-color:var(--primary);color:var(--text);}
        @media(max-width:640px){.doc-container{padding:14px;}.toolbar{flex-direction:column;align-items:stretch;}.search-box{min-width:auto;}.grid{grid-template-columns:1fr;}}
    </style>
</head>
<body>
<div class="doc-topbar">
    <div class="inner">
        <a class="brand" href="<?php echo htmlspecialchars($portal_url); ?>"><i class="fas fa-folder-open"></i> ELMS Documents</a>
        <div class="user"><i class="fas fa-user-circle"></i> <b><?php echo htmlspecialchars($doc_user_name); ?></b> <span style="opacity:.7;">&middot; <?php echo ucfirst($doc_user_type); ?></span></div>
    </div>
</div>

<div class="doc-container">
    <?php if ($msg): ?>
        <div class="alert alert-<?php echo $msg_type; ?>"><i class="fas fa-<?php echo $msg_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i> <?php echo htmlspecialchars($msg); ?></div>
    <?php endif; ?>

    <div class="doc-breadcrumb">
        <a href="documents.php">My Documents</a>
        <?php foreach ($folder_path as $fp): ?>
            <span>&rsaquo;</span> <a href="documents.php?folder=<?php echo intval($fp['id']); ?>"><?php echo htmlspecialchars($fp['name']); ?></a>
        <?php endforeach; ?>
        <?php if ($current_folder > 0): ?><span>&rsaquo;</span> <span><?php echo htmlspecialchars($folder_name); ?></span><?php endif; ?>
    </div>

    <div class="doc-header">
        <div>
            <h1><i class="fas fa-folder"></i> <?php echo htmlspecialchars($folder_name); ?></h1>
            <div style="font-size:12px;color:var(--text-secondary);"><?php echo count($folders); ?> folders &middot; <?php echo count($files); ?> files</div>
        </div>
        <div style="display:flex;gap:8px;">
            <button class="btn btn-outline btn-sm" onclick="openModal('folderModal')"><i class="fas fa-folder-plus"></i> New Folder</button>
            <button class="btn btn-primary" onclick="openModal('uploadModal')"><i class="fas fa-cloud-upload-alt"></i> Upload Files</button>
        </div>
    </div>

    <div class="toolbar">
        <div class="search-box">
            <i class="fas fa-search"></i>
            <input type="text" id="docSearch" placeholder="Search files by name..." value="<?php echo htmlspecialchars($search); ?>">
        </div>
        <select class="type-filter" id="docTypeFilter">
            <option value="">All file types</option>
            <?php foreach ($ext_list as $e): ?>
                <option value="<?php echo htmlspecialchars($e); ?>" <?php echo $type_filter === $e ? 'selected' : ''; ?>><?php echo strtoupper(htmlspecialchars($e)); ?></option>
            <?php endforeach; ?>
        </select>
        <div style="font-size:12px;color:var(--muted);">Tip: PDFs and images preview inline; Office docs open for download.</div>
    </div>

    <div class="grid">
        <?php foreach ($folders as $f): ?>
            <div class="card folder-card">
                <div class="card-body">
                    <div class="card-header">
                        <div class="icon-wrap icon-folder"><i class="fas fa-folder"></i></div>
                        <div class="card-info">
                            <div class="card-name"><?php echo htmlspecialchars($f['name']); ?></div>
                            <div class="card-meta"><span class="dot"></span> <span>Folder</span></div>
                        </div>
                    </div>
                    <div class="card-actions">
                        <a href="documents.php?folder=<?php echo intval($f['id']); ?>" class="btn btn-outline btn-sm"><i class="fas fa-folder-open"></i> Open</a>
                        <button class="btn btn-outline btn-sm" onclick="openRenameModal('folder', <?php echo intval($f['id']); ?>, '<?php echo addslashes(htmlspecialchars($f['name'])); ?>')"><i class="fas fa-edit"></i> Rename</button>
                        <button class="btn btn-danger btn-sm" onclick="confirmDelete('folder', <?php echo intval($f['id']); ?>, '<?php echo addslashes(htmlspecialchars($f['name'])); ?>')"><i class="fas fa-trash"></i> Delete</button>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        <?php foreach ($files as $fl): 
            $ext = strtolower(isset($fl['file_extension']) ? $fl['file_extension'] : '');
            $icon_class = doc_file_icon($ext, isset($fl['mime_type']) ? $fl['mime_type'] : '');
            $icon_style = 'icon-default';
            if ($ext==='pdf') $icon_style='icon-pdf';
            elseif (in_array($ext,array('doc','docx'))) $icon_style='icon-word';
            elseif (in_array($ext,array('xls','xlsx'))) $icon_style='icon-excel';
            elseif (in_array($ext,array('ppt','pptx'))) $icon_style='icon-ppt';
            elseif (in_array($ext,array('jpg','jpeg','png'))) $icon_style='icon-image';
            elseif (in_array($ext,array('txt','csv'))) $icon_style='icon-text';
            elseif ($ext==='zip') $icon_style='icon-archive';
        ?>
            <div class="card file-card">
                <div class="card-body">
                    <div class="card-header">
                        <div class="icon-wrap <?php echo $icon_style; ?>"><i class="fas fa-<?php echo $icon_class; ?>"></i></div>
                        <div class="card-info">
                            <div class="card-name" title="<?php echo htmlspecialchars($fl['original_name']); ?>"><?php echo htmlspecialchars($fl['original_name']); ?></div>
                            <div class="card-meta"><span class="dot"></span> <span><?php echo doc_format_size($fl['file_size']); ?></span></div>
                            <?php if (!empty($fl['uploader_name'])): ?>
                                <div style="font-size:11px;color:var(--text-secondary);"><?php echo htmlspecialchars($fl['uploader_name']); ?></div>
                            <?php endif; ?>
                            <?php if (intval($fl['is_public'])===1): ?><span class="public-badge"><i class="fas fa-globe"></i> Public</span><?php endif; ?>
                            <span class="role-chip"><?php echo htmlspecialchars($fl['uploaded_by_type']); ?></span>
                        </div>
                    </div>
                    <div class="card-actions">
                        <?php if (doc_previewable($ext)): ?>
                            <a href="document_handler.php?action=preview&id=<?php echo intval($fl['id']); ?>" class="btn btn-outline btn-sm" target="_blank"><i class="fas fa-eye"></i> Preview</a>
                        <?php else: ?>
                            <a href="document_handler.php?action=download&id=<?php echo intval($fl['id']); ?>" class="btn btn-outline btn-sm"><i class="fas fa-download"></i> Download</a>
                        <?php endif; ?>
                        <button class="btn btn-outline btn-sm" onclick="openRenameModal('file', <?php echo intval($fl['id']); ?>, '<?php echo addslashes(htmlspecialchars($fl['original_name'])); ?>')"><i class="fas fa-edit"></i> Rename</button>
                        <button class="btn btn-danger btn-sm" onclick="confirmDelete('file', <?php echo intval($fl['id']); ?>, '<?php echo addslashes(htmlspecialchars($fl['original_name'])); ?>')"><i class="fas fa-trash"></i> Delete</button>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        <?php if (empty($folders) && empty($files)): ?>
            <div style="grid-column:1/-1;">
                <div class="empty">
                    <i class="fas fa-folder"></i>
                    <h4>No documents found</h4>
                    <p>Upload your first file or create a folder to get started.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- New Folder Modal -->
<div class="modal" id="folderModal">
    <div class="modal-content">
        <form method="POST" action="documents.php<?php echo $current_folder > 0 ? '?folder=' . $current_folder : ''; ?>">
            <h4><i class="fas fa-folder-plus"></i> New Folder</h4>
            <div class="form-group">
                <label>Folder Name</label>
                <input type="text" name="folder_name" placeholder="Enter folder name" required>
            </div>
            <input type="hidden" name="action" value="mkdir">
            <input type="hidden" name="parent_id" value="<?php echo $current_folder; ?>">
            <div class="form-actions">
                <button type="button" class="btn-ghost" onclick="closeModal('folderModal')">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-folder-plus"></i> Create Folder</button>
            </div>
        </form>
    </div>
</div>

<!-- Upload Modal -->
<div class="modal" id="uploadModal">
    <div class="modal-content" style="max-width:640px;">
        <h4><i class="fas fa-cloud-upload-alt"></i> Upload Files</h4>
        <div class="drop-zone" id="dropZone">
            <i class="fas fa-cloud-upload-alt"></i>
            <p><strong>Drag &amp; drop files here</strong> or click to browse</p>
            <small>PDF, Word, Excel, PowerPoint, images, text, CSV, ZIP &nbsp;•&nbsp; Max 32 MB per file</small>
            <input type="file" id="fileInput" multiple style="display:none;" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.jpg,.jpeg,.png,.zip">
        </div>
        <div class="file-list" id="fileList"></div>
        <div style="margin-top:16px;text-align:right;">
            <button type="button" class="btn-ghost" onclick="closeModal('uploadModal')">Cancel</button>
            <button type="button" class="btn btn-primary" id="uploadBtn" onclick="startUpload()"><i class="fas fa-cloud-upload-alt"></i> Start Upload</button>
        </div>
    </div>
</div>

<script>
var selectedFiles = [];
var dropZone = document.getElementById('dropZone');
var fileInput = document.getElementById('fileInput');
var fileList = document.getElementById('fileList');

fileInput.addEventListener('change', function(){ addFiles(this.files); });
dropZone.addEventListener('click', function(){ fileInput.click(); });
dropZone.addEventListener('dragover', function(e){ e.preventDefault(); dropZone.classList.add('drag-over'); });
dropZone.addEventListener('dragleave', function(){ dropZone.classList.remove('drag-over'); });
dropZone.addEventListener('drop', function(e){
    e.preventDefault(); dropZone.classList.remove('drag-over'); addFiles(e.dataTransfer.files);
});

function addFiles(files){
    for(var i=0;i<files.length;i++){ selectedFiles.push(files[i]); }
    renderList();
}
function renderList(){
    fileList.innerHTML='';
    if(selectedFiles.length===0){ fileList.innerHTML='<div style="padding:16px;color:var(--muted);font-size:12px;">No files selected.</div>'; return; }
    for(var i=0;i<selectedFiles.length;i++){
        var f=selectedFiles[i];
        var d=document.createElement('div');
        d.className='file-item';
        d.innerHTML='<i class="fas fa-file"></i><span class="name">'+escapeHtml(f.name)+'</span><span class="size">'+formatSize(f.size)+'</span>';
        fileList.appendChild(d);
    }
}
function escapeHtml(t){var d=document.createElement('div');d.textContent=t;return d.innerHTML;}
function formatSize(b){if(b>=1073741824)return (b/1073741824).toFixed(2)+' GB';if(b>=1048576)return (b/1048576).toFixed(2)+' MB';if(b>=1024)return (b/1024).toFixed(2)+' KB';return b+' B';}
function startUpload(){
    if(selectedFiles.length===0){ alert('Please select files.'); return; }
    var btn=document.getElementById('uploadBtn'); btn.disabled=true; btn.innerHTML='<i class="fas fa-circle-notch fa-spin"></i> Uploading...';
    var folder = <?php echo $current_folder; ?>;
    var xhr = new XMLHttpRequest();
    var form = new FormData();
    form.append('action','upload');
    form.append('parent_id', folder);
    for(var i=0;i<selectedFiles.length;i++){ form.append('files[]', selectedFiles[i]); }
    xhr.upload.addEventListener('progress', function(e){
        if(e.lengthComputable){ var p=Math.round((e.loaded/e.total)*100); btn.innerHTML='Uploading... '+p+'%'; }
    });
    xhr.onload=function(){
        btn.disabled=false; btn.innerHTML='<i class="fas fa-cloud-upload-alt"></i> Start Upload';
        if(xhr.status===200){
            try{ var r=JSON.parse(xhr.responseText); }catch(e){ r={success:false,message:'Invalid response'}; }
            if(r.success){ location.reload(); } else { alert(r.message||'Upload failed.'); }
        } else { alert('Upload error: '+xhr.status); }
    };
    xhr.onerror=function(){ btn.disabled=false; btn.innerHTML='<i class="fas fa-cloud-upload-alt"></i> Start Upload'; alert('Network error.'); };
    xhr.open('POST','document_handler.php',true);
    xhr.send(form);
}

function openModal(id){document.getElementById(id).classList.add('show');}
function closeModal(id){document.getElementById(id).classList.remove('show');}
window.addEventListener('click',function(e){ if(e.target.classList.contains('modal')){ e.target.classList.remove('show'); } });

function openRenameModal(type,id,name){
    document.getElementById('r_type').value=type;
    document.getElementById('r_id').value=id;
    document.getElementById('r_name').value=name;
    document.getElementById('renameModal').classList.add('show');
}
function confirmDelete(type,id,name){
    if(!confirm('Delete "'+name+'" permanently?')) return;
    var fd=new FormData(); fd.append('action','delete'); fd.append('doc_type',type); fd.append('doc_id',id);
    fetch('document_handler.php',{method:'POST',body:fd}).then(function(r){return r.json();}).then(function(res){
        if(res.success){ location.reload(); } else { alert(res.message||'Delete failed.'); }
    });
}
</script>

<!-- Rename Modal -->
<div class="modal" id="renameModal">
    <div class="modal-content">
        <form method="POST" action="document_handler.php">
            <input type="hidden" name="action" value="rename">
            <input type="hidden" name="doc_type" id="r_type">
            <input type="hidden" name="doc_id" id="r_id">
            <h4><i class="fas fa-edit"></i> Rename</h4>
            <div class="form-group">
                <label>New Name</label>
                <input type="text" name="new_name" id="r_name" required>
            </div>
            <div class="form-actions">
                <button type="button" class="btn-ghost" onclick="closeModal('renameModal')">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save</button>
            </div>
        </form>
    </div>
</div>
</body>
</html>
