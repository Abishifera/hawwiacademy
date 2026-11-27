<?php
/**
 * Payment Webhook Handler - Receives callbacks from Chapa/Telebirr/CBE Birr
 * This file is called by payment gateways after a transaction completes.
 * It updates the payment status in the database and records the transaction.
 */
session_start();
require_once 'db.php';
require_once 'includes/payment_gateway.php';

ensure_payment_tables($conn);

$gateway = isset($_GET['gateway']) ? $_GET['gateway'] : '';
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $raw_body = file_get_contents('php://input');
    $payload = json_decode($raw_body, true);
    if (!$payload) $payload = $_POST;

    $config = get_payment_config($conn);

    // ── Chapa Webhook ──────────────────────────────────────
    if ($gateway === 'chapa' || (isset($payload['event']) && strpos($payload['event'], 'chapa') !== false)) {
        $tx_ref = isset($payload['data']['tx_ref']) ? $payload['data']['tx_ref'] : (isset($payload['tx_ref']) ? $payload['tx_ref'] : '');
        $status_code = isset($payload['data']['status']) ? $payload['data']['status'] : (isset($payload['status']) ? $payload['status'] : '');

        if (empty($tx_ref)) {
            http_response_code(400);
            echo json_encode(array('status' => 'error', 'message' => 'Missing tx_ref'));
            exit();
        }

        // Verify with Chapa API
        if (!empty($config['chapa_secret_key'])) {
            $verify = chapa_verify_payment($config, $tx_ref);
            if ($verify['success']) {
                update_payment_status($conn, $tx_ref, 'success', $raw_body);
                credit_student_wallet_on_payment($conn, $tx_ref);
                log_payment_webhook($conn, 'chapa', $tx_ref, 'success', $raw_body);
            } elseif ($status_code === 'failed' || $status_code === 'cancelled') {
                update_payment_status($conn, $tx_ref, 'failed', $raw_body);
                log_payment_webhook($conn, 'chapa', $tx_ref, 'failed', $raw_body);
            } else {
                // Still pending - verify again later
                log_payment_webhook($conn, 'chapa', $tx_ref, 'pending', $raw_body);
            }
        } else {
            // No secret key - trust the callback
            if ($status_code === 'success') {
                update_payment_status($conn, $tx_ref, 'success', $raw_body);
                credit_student_wallet_on_payment($conn, $tx_ref);
            } elseif ($status_code === 'failed' || $status_code === 'cancelled') {
                update_payment_status($conn, $tx_ref, 'failed', $raw_body);
            }
            log_payment_webhook($conn, 'chapa', $tx_ref, $status_code, $raw_body);
        }

        http_response_code(200);
        echo json_encode(array('status' => 'ok'));
        exit();
    }

    // ── Telebirr Webhook ───────────────────────────────────
    if ($gateway === 'telebirr' || (isset($payload['outTradeNo']) || isset($payload['tradeNo']) || isset($payload['notifyData']))) {
        $notify_payload = telebirr_normalize_payload($payload);

        $tx_ref = telebirr_extract_field($notify_payload, array('outTradeNo', 'tradeNo', 'orderId', 'tx_ref'));
        if ($tx_ref === '') $tx_ref = telebirr_extract_field($payload, array('outTradeNo', 'tradeNo', 'orderId', 'tx_ref'));

        $trade_status = telebirr_extract_field($notify_payload, array('tradeStatus', 'status', 'orderStatus'));
        if ($trade_status === '') $trade_status = telebirr_extract_field($payload, array('tradeStatus', 'status', 'orderStatus'));

        if (empty($tx_ref)) {
            http_response_code(400);
            echo json_encode(array('status' => 'error', 'message' => 'Missing order reference'));
            exit();
        }

        $trade_status_upper = strtoupper(trim((string)$trade_status));
        if (in_array($trade_status_upper, array('SUCCESS', 'TRADE_SUCCESS', 'PAY_SUCCESS', 'PAID', 'SUCCESSFUL'), true)) {
            update_payment_status($conn, $tx_ref, 'success', $raw_body);
            $conn->query("UPDATE online_payments SET payment_method = 'telebirr', notes = CONCAT(notes, ' | telepay') WHERE transaction_ref = '" . $conn->real_escape_string($tx_ref) . "'");
            credit_student_wallet_on_payment($conn, $tx_ref);
            log_payment_webhook($conn, 'telebirr', $tx_ref, 'success', $raw_body);
        } elseif (in_array($trade_status_upper, array('FAILED', 'FAIL', 'CLOSED', 'CANCELED', 'CANCELLED', 'TIMEOUT', 'REJECTED'), true)) {
            update_payment_status($conn, $tx_ref, 'failed', $raw_body);
            log_payment_webhook($conn, 'telebirr', $tx_ref, 'failed', $raw_body);
        } else {
            log_payment_webhook($conn, 'telebirr', $tx_ref, $trade_status, $raw_body);
        }

        http_response_code(200);
        echo json_encode(array('status' => 'ok'));
        exit();
    }

    // ── CBE Birr Webhook ───────────────────────────────────
    if ($gateway === 'cbe_birr' || (isset($payload['merchantID']) || isset($payload['invoiceNumber']))) {
        $tx_ref = isset($payload['invoiceNumber']) ? $payload['invoiceNumber'] : (isset($payload['tx_ref']) ? $payload['tx_ref'] : '');
        $resp_code = isset($payload['responseCode']) ? $payload['responseCode'] : (isset($payload['status']) ? $payload['status'] : '');

        if (empty($tx_ref)) {
            http_response_code(400);
            echo json_encode(array('status' => 'error', 'message' => 'Missing invoice reference'));
            exit();
        }

        if ($resp_code === '00' || $resp_code === '000' || $resp_code === 'success') {
            update_payment_status($conn, $tx_ref, 'success', $raw_body);
            credit_student_wallet_on_payment($conn, $tx_ref);
        } elseif ($resp_code === '01' || $resp_code === 'failed') {
            update_payment_status($conn, $tx_ref, 'failed', $raw_body);
        } else {
            log_payment_webhook($conn, 'cbe_birr', $tx_ref, 'pending', $raw_body);
        }

        log_payment_webhook($conn, 'cbe_birr', $tx_ref, $resp_code, $raw_body);

        http_response_code(200);
        echo json_encode(array('status' => 'ok'));
        exit();
    }
}

// ── Verify endpoint (called by admin/return URL) ──────────
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['verify'])) {
    $tx_ref = $_GET['verify'];
    $config = get_payment_config($conn);
    $result = chapa_verify_payment($config, $tx_ref);
    header('Content-Type: application/json');
    echo json_encode($result);
    exit();
}

// ── Telebirr status polling (return-URL: ?gateway=telebirr&status=<tx_ref>) ──
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['gateway']) && $_GET['gateway'] === 'telebirr' && isset($_GET['status'])) {
    header('Content-Type: application/json');
    $tx_ref = $conn->real_escape_string($_GET['status']);
    $r = $conn->query("SELECT transaction_ref, transaction_status, payment_method, amount, created_at FROM online_payments WHERE transaction_ref = '$tx_ref' LIMIT 1");
    if ($r && $r->num_rows > 0) {
        $row = $r->fetch_assoc();
        echo json_encode(array(
            'status' => 'ok',
            'gateway' => 'telebirr',
            'tx_ref' => $tx_ref,
            'payment_status' => $row['transaction_status'],
            'method' => $row['payment_method'],
            'amount' => $row['amount'],
            'created_at' => $row['created_at']
        ));
    } else {
        echo json_encode(array('status' => 'error', 'message' => 'Transaction not found'));
    }
    exit();
}

// ── Default response ──────────────────────────────────────
http_response_code(200);
echo json_encode(array('status' => 'received'));

/**
 * Normalize a Telebirr callback: the order data may be nested inside
 * `notifyData` (base64-encoded JSON) or `data`.
 */
function telebirr_normalize_payload($payload) {
    $nested = null;
    if (isset($payload['notifyData']) && is_string($payload['notifyData'])) {
        $decoded = base64_decode($payload['notifyData'], true);
        if ($decoded !== false) {
            $json = json_decode($decoded, true);
            if (is_array($json)) $nested = $json;
        }
    } elseif (isset($payload['data']) && is_array($payload['data'])) {
        $nested = $payload['data'];
    }
    if (!is_array($nested)) $nested = $payload;
    return $nested;
}

/**
 * Return the first non-empty value for any of the given keys.
 */
function telebirr_extract_field($arr, $keys) {
    if (!is_array($arr)) return '';
    foreach ($keys as $key) {
        if (isset($arr[$key]) && $arr[$key] !== '' && $arr[$key] !== null) {
            return $arr[$key];
        }
    }
    return '';
}

/**
 * Credit student wallet after successful payment
 */
function credit_student_wallet_on_payment($conn, $tx_ref) {    $tx_ref = $conn->real_escape_string($tx_ref);
    $r = $conn->query("SELECT * FROM online_payments WHERE transaction_ref = '$tx_ref' AND transaction_status = 'completed' LIMIT 1");
    if (!$r || $r->num_rows == 0) return;

    $payment = $r->fetch_assoc();
    $student_id = intval($payment['student_id']);
    $amount = floatval($payment['amount']);

    if ($student_id <= 0) return;

    // Check if already credited
    $check = $conn->query("SELECT id FROM payments WHERE reference_no = '$tx_ref' LIMIT 1");
    if ($check && $check->num_rows > 0) return;

    // Record in payments table for consistency
    $method = ucwords(str_replace('_', ' ', $payment['payment_method']));
    $desc = 'Online payment via ' . $method . ' (Ref: ' . $tx_ref . ')';
    $stmt = $conn->prepare("INSERT INTO payments (student_id, payment_type, amount, payment_method, reference_no, payment_date, status, description) VALUES (?, 'online_fee', ?, ?, ?, CURDATE(), 'completed', ?)");
    $stmt->bind_param("sdsss", $student_id, $amount, $method, $tx_ref, $desc);
    $stmt->execute();
    $stmt->close();
}

/**
 * Log webhook calls for debugging
 */
function log_payment_webhook($conn, $gateway, $tx_ref, $status, $raw_body) {
    $gateway = $conn->real_escape_string($gateway);
    $tx_ref = $conn->real_escape_string($tx_ref);
    $status = $conn->real_escape_string($status);
    $raw = $conn->real_escape_string($raw_body);

    $conn->query("INSERT INTO payment_webhook_log (gateway, tx_ref, status, request_body, created_at) VALUES ('$gateway', '$tx_ref', '$status', '$raw', NOW())");
}

// Ensure webhook log table exists
$conn->query("CREATE TABLE IF NOT EXISTS payment_webhook_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    gateway VARCHAR(50) NOT NULL,
    tx_ref VARCHAR(100) NOT NULL,
    status VARCHAR(50) DEFAULT 'pending',
    request_body TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_tx_ref (tx_ref)
) ENGINE=InnoDB DEFAULT CHARSET=utf8");
