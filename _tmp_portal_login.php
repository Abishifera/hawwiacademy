<?php
session_start();
$role = isset($_GET['role']) ? $_GET['role'] : '';
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($role === 'teacher') {
    $_SESSION['teacher_id'] = $id;
    $_SESSION['teacher_name'] = 'Test Teacher';
    $_SESSION['role'] = 'teacher';
} elseif ($role === 'student') {
    $_SESSION['student_id'] = $id;
    $_SESSION['student_name'] = 'Test Student';
    $_SESSION['role'] = 'student';
} elseif ($role === 'parent') {
    $_SESSION['parent_id'] = $id;
    $_SESSION['parent_name'] = 'Test Parent';
    $_SESSION['role'] = 'parent';
    $_SESSION['selected_student_id'] = 11;
}
echo 'ok';
