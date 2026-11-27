<?php
/**
 * ELMS Document Handler
 * Processes upload, download, preview, rename, delete actions via POST/GET.
 * Returns JSON for AJAX actions; serves files with proper headers for download/preview.
 * PHP 5.6 compatible.
 */
session_start();
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/core/AccessHelper.php';
require_once __DIR__ . '/core/ActivityLog.php';

$h_user_type = access_current_user_type();
$h_user_id   = access_current_user_id();
$h_user_name = access_current_user_name();

header('Content-Type: application/json');

if (!$h_user_type || !$h_user_id) {
    http_response_code(401);
    echo json_encode(array('success' => false, 'message' => 'Not authenticated.'));
    exit();
}

function h_can_access_record($record, $user_type, $user_id) {
    if ($user_type === 'owner' || $user_type === 'admin') { return true; }
    if (!empty($record['uploaded_by']) && intval($record['uploaded_by']) === intval($user_id)) { return true; }
    if (!empty($record['is_public']) && intval($record['is_public']) === 1) { return true; }
    $roles = isset($record['access_roles']) ? $record['access_roles'] : '';
    if ($roles !== '') {
        $role_list = array_map('trim', explode(',', $roles));
        if (in_array($user_type, $role_list, true)) { return true; }
    }
    return false;
}

function h_db_exec($conn, $sql, $types, $params) {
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

function h_response($success, $message, $extra = array()) {
    $out = array_merge(array('success' => $success, 'message' => $message), $extra);
    echo json_encode($out);
    exit();
}

$action = isset($_POST['action']) ? $_POST['action'] : (isset($_GET['action']) ? $_GET['action'] : '');

if ($action === 'upload') {
    // ---- Upload ----
    $parent_id = isset($_POST['parent_id']) ? intval($_POST['parent_id']) : 0;
    $allowed_ext = array('pdf','doc','docx','xls','xlsx','ppt','pptx','txt','csv','jpg','jpeg','png','zip');
    $allowed_mime = array(
        'pdf' => 'application/pdf',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'xls' => 'application/vnd.ms-excel',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'ppt' => 'application/vnd.ms-powerpoint',
        'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'txt' => 'text/plain',
        'csv' => 'text/csv',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'zip' => 'application/zip',
    );
    $max_size = 32 * 1024 * 1024; // 32 MB

    if (!isset($_FILES['files']) || !is_array($_FILES['files']['name'])) {
        h_response(false, 'No files uploaded.');
    }

    $names = $_FILES['files']['name'];
    $tmp_names = $_FILES['files']['tmp_name'];
    $sizes = $_FILES['files']['size'];
    $errors = $_FILES['files']['error'];
    $count = count($names);

    $uploaded = 0;
    $conn->autocommit(FALSE);
    try {
        for ($i = 0; $i < $count; $i++) {
            if ($errors[$i] !== UPLOAD_ERR_OK) continue;
            $orig = basename($names[$i]);
            $size = intval($sizes[$i]);
            if ($size === 0 || $size > $max_size) continue;
            $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed_ext, true)) continue;

            // MIME validation
            $finfo = @finfo_open(FILEINFO_MIME_TYPE);
            $real_mime = $finfo ? @finfo_file($finfo, $tmp_names[$i]) : @mime_content_type($tmp_names[$i]);
            if ($finfo) @finfo_close($finfo);
            if ($real_mime === false) $real_mime = '';
            $expected = isset($allowed_mime[$ext]) ? $allowed_mime[$ext] : '';
            if ($expected !== '' && $real_mime !== $expected && strpos($real_mime, $expected) === false) {
                // allow subtype variance for office docs
                if (!preg_match('#' . preg_quote($expected, '#') . '#i', $real_mime)) continue;
            }

            // Prevent executables / double extensions
            if (preg_match('/\.(php|phtml|php3|php4|php5|cgi|pl|py|sh|exe|bat|cmd|asp|aspx)$/i', $orig)) continue;

            $stored = 'doc_' . uniqid('', true) . '_' . time() . '.' . $ext;
            $storage_dir = __DIR__ . '/system_storage/';
            if (!is_dir($storage_dir)) @mkdir($storage_dir, 0755, true);
            $dest = $storage_dir . $stored;
            if (!@move_uploaded_file($tmp_names[$i], $dest)) continue;
            @chmod($dest, 0644);

            $rel_path = 'system_storage/' . $stored;
            $stmt = $conn->prepare("INSERT INTO elms_document_files (folder_id, original_name, stored_name, file_path, file_size, mime_type, file_extension, uploaded_by, uploaded_by_type, uploaded_at, is_public, access_roles) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), 0, '')");
            if (!$stmt) continue;
            $stmt->bind_param('isssssisis', $parent_id, $orig, $stored, $rel_path, $size, $real_mime, $ext, $h_user_id, $h_user_type);
            $stmt->execute();
            $stmt->close();
            $uploaded++;
        }
        $conn->commit();

        ActivityLog::add($conn, array(
            'user_id' => $h_user_id, 'user_type' => $h_user_type, 'user_name' => $h_user_name,
            'action' => 'upload_files', 'activity_type' => 'documents',
            'details' => 'Uploaded ' . $uploaded . ' file(s) to folder #' . $parent_id, 'description' => 'Uploaded ' . $uploaded . ' document(s)',
            'ip_address' => ActivityLog::clientIp(),
        ));
        h_response(true, 'Uploaded ' . $uploaded . ' file(s).', array('uploaded' => $uploaded));
    } catch (Exception $e) {
        $conn->rollback();
        h_response(false, 'Upload failed: ' . $e->getMessage());
    }
}

if ($action === 'download' || $action === 'preview') {
    // ---- Download / Preview ----
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    if ($id === 0) {
        http_response_code(400);
        h_response(false, 'Invalid file ID.');
    }
    $r = h_db_exec($conn, "SELECT * FROM elms_document_files WHERE id = ?", 'i', array($id));
    if (!$r) { http_response_code(500); h_response(false, 'Database error.'); }
    $file = $r->fetch_assoc();
    if (!$file) { http_response_code(404); h_response(false, 'File not found.'); }
    if (!h_can_access_record($file, $h_user_type, $h_user_id)) {
        http_response_code(403);
        h_response(false, 'Not authorized to access this file.');
    }

    $fpath = __DIR__ . '/' . $file['file_path'];
    if (!file_exists($fpath)) { http_response_code(404); h_response(false, 'Stored file missing.'); }

    $size = filesize($fpath);
    $mime = $file['mime_type'] ? $file['mime_type'] : 'application/octet-stream';
    $ext = strtolower($file['file_extension']);

    // Log download
    ActivityLog::add($conn, array(
        'user_id' => $h_user_id, 'user_type' => $h_user_type, 'user_name' => $h_user_name,
        'action' => ($action === 'preview' ? 'preview_file' : 'download_file'), 'activity_type' => 'documents',
        'details' => ($action === 'preview' ? 'Previewed' : 'Downloaded') . ' file: ' . $file['original_name'],
        'description' => ($action === 'preview' ? 'Previewed' : 'Downloaded') . ': ' . $file['original_name'],
        'ip_address' => ActivityLog::clientIp(),
    ));

    // Prevent caching for sensitive docs
    header('Cache-Control: private, no-cache, no-store, must-revalidate');
    header('Pragma: no-cache');
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . $size);
    header('Content-Disposition: ' . ($action === 'preview' && in_array($ext, array('pdf','jpg','jpeg','png','txt','csv')) ? 'inline' : 'attachment') . '; filename="' . basename($file['original_name']) . '"');
    header('X-Content-Type-Options: nosniff');
    readfile($fpath);
    exit();
}

if ($action === 'rename') {
    // ---- Rename ----
    $id = intval(isset($_POST['doc_id']) ? $_POST['doc_id'] : 0);
    $type = isset($_POST['doc_type']) ? $_POST['doc_type'] : 'file';
    $name = trim(isset($_POST['new_name']) ? $_POST['new_name'] : '');
    if ($id === 0 || $name === '') { h_response(false, 'Invalid request.'); }
    $table = ($type === 'folder') ? 'elms_document_folders' : 'elms_document_files';
    $col = ($type === 'folder') ? 'name' : 'original_name';
    $r = h_db_exec($conn, "SELECT * FROM $table WHERE id = ?", 'i', array($id));
    if (!$r) { h_response(false, 'Record not found.'); }
    $row = $r->fetch_assoc();
    if (!$row) { h_response(false, 'Record not found.'); }
    if (!h_can_access_record($row, $h_user_type, $h_user_id)) { h_response(false, 'Not authorized.'); }
    $u = $conn->prepare("UPDATE $table SET $col = ? WHERE id = ?");
    if (!$u) { h_response(false, 'Rename failed.'); }
    $u->bind_param('si', $name, $id);
    $ok = $u->execute();
    $u->close();
    if ($ok) {
        ActivityLog::add($conn, array(
            'user_id' => $h_user_id, 'user_type' => $h_user_type, 'user_name' => $h_user_name,
            'action' => 'rename_' . $type, 'activity_type' => 'documents',
            'details' => 'Renamed ' . $type . ' #' . $id . ' to: ' . $name, 'description' => 'Renamed ' . $type . ': ' . $name,
            'ip_address' => ActivityLog::clientIp(),
        ));
        h_response(true, $type . ' renamed.');
    } else {
        h_response(false, 'Rename failed.');
    }
}

if ($action === 'delete') {
    // ---- Delete ----
    $id = intval(isset($_POST['doc_id']) ? $_POST['doc_id'] : 0);
    $type = isset($_POST['doc_type']) ? $_POST['doc_type'] : 'file';
    if ($id === 0) { h_response(false, 'Invalid request.'); }
    $table = ($type === 'folder') ? 'elms_document_folders' : 'elms_document_files';
    $r = h_db_exec($conn, "SELECT * FROM $table WHERE id = ?", 'i', array($id));
    if (!$r) { h_response(false, 'Record not found.'); }
    $row = $r->fetch_assoc();
    if (!$row) { h_response(false, 'Record not found.'); }
    if (!h_can_access_record($row, $h_user_type, $h_user_id)) { h_response(false, 'Not authorized.'); }
    if ($type === 'file') {
        $stored = basename($row['stored_name']);
        $fpath = __DIR__ . '/system_storage/' . $stored;
        if (file_exists($fpath)) { @unlink($fpath); }
    }
    $u = $conn->prepare("DELETE FROM $table WHERE id = ?");
    $u->bind_param('i', $id);
    $ok = $u->execute();
    $u->close();
    if ($ok) {
        ActivityLog::add($conn, array(
            'user_id' => $h_user_id, 'user_type' => $h_user_type, 'user_name' => $h_user_name,
            'action' => 'delete_' . $type, 'activity_type' => 'documents',
            'details' => 'Deleted ' . $type . ' #' . $id, 'description' => 'Deleted ' . $type . ' #' . $id,
            'ip_address' => ActivityLog::clientIp(),
        ));
        h_response(true, $type . ' deleted.');
    } else {
        h_response(false, 'Delete failed.');
    }
}

h_response(false, 'Unknown action.');
