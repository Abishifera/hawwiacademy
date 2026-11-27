<?php
ob_start(); require 'C:/xampp/htdocs/ELMS/db.php'; ob_end_clean();
foreach (array('fee_structure','fee_structures','fee_components','student_fees') as $t) {
  $x=$conn->query("SHOW TABLES LIKE '$t'");
  if (!$x || !$x->num_rows) { echo "  $t : MISSING\n"; continue; }
  $c=array(); $r=$conn->query("SHOW COLUMNS FROM `$t`"); while($y=$r->fetch_assoc()) $c[]=$y['Field'];
  $n=$conn->query("SELECT COUNT(*) c FROM `$t`"); echo "  $t (" . $n->fetch_assoc()['c'] . " rows): " . implode(', ', $c) . "\n";
}
