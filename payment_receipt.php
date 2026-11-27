<?php
session_start();
require_once 'db.php';
require_once 'includes/payment_gateway.php';

ensure_payment_tables($conn);

$payment_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($payment_id <= 0) {
    // Try tx_ref
    $tx_ref = isset($_GET['ref']) ? $conn->real_escape_string($_GET['ref']) : '';
    if ($tx_ref) {
        $r = $conn->query("SELECT id FROM online_payments WHERE tx_ref = '$tx_ref' LIMIT 1");
        if ($r && $r->num_rows > 0) {
            $payment_id = intval($r->fetch_assoc()['id']);
        }
    }
}

if ($payment_id <= 0) {
    echo '<!DOCTYPE html><html><head><title>Receipt Not Found</title><style>body{font-family:sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;background:rgba(20,28,46,0.6);} .box{background:#ffffff;padding:40px;border-radius:16px;text-align:center;box-shadow:0 4px 20px rgba(0,0,0,0.1);}</style></head><body><div class="box"><h2 style="color:#fca5a5;">Receipt Not Found</h2><p>The requested payment receipt could not be found.</p><a href="javascript:window.close()" style="color:#000000;">Close</a></div></body></html>';
    exit();
}

$receipt_html = generate_receipt_html($conn, $payment_id);
if ($receipt_html) {
    echo $receipt_html;
} else {
    echo '<!DOCTYPE html><html><head><title>Receipt Not Found</title><style>body{font-family:sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;background:rgba(20,28,46,0.6);} .box{background:#ffffff;padding:40px;border-radius:16px;text-align:center;box-shadow:0 4px 20px rgba(0,0,0,0.1);}</style></head><body><div class="box"><h2 style="color:#fca5a5;">Receipt Not Found</h2><p>The requested payment receipt could not be found.</p><a href="javascript:window.close()" style="color:#000000;">Close</a></div></body></html>';
}
?>
