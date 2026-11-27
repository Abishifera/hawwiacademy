<?php
ob_start(); require 'C:/xampp/htdocs/ELMS/db.php'; ob_end_clean();
$c=array(); $r=$conn->query("SHOW COLUMNS FROM hrm_employee_attendance"); while($x=$r->fetch_assoc()) $c[]=$x['Field'];
echo "  " . implode(', ', $c) . "\n";
$n=$conn->query("SELECT COUNT(*) c FROM hrm_employee_attendance"); echo "  rows: " . $n->fetch_assoc()['c'] . "\n";
