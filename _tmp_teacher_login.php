<?php
session_start();
$_SESSION['teacher_id'] = 1;
$_SESSION['teacher_name'] = 'Test Teacher';
$_SESSION['role'] = 'teacher';
echo 'ok';
