<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/core/Auth.php';

$u = elms_current_user();
if ($u) {
    elms_log_activity('User logged out', 'logged_out', 'User logged out from ' . $u['type'] . ' portal', 'User logout', 'auth');
}

Auth::logout();
