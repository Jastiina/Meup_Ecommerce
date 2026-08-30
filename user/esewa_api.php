<?php
require_once '../includes/config.php';

header('Content-Type: application/json');

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Get POST data
$order_id = $_POST['order_id'] ?? 0;
$amount = $_POST['amount'] ?? 0;
$transaction_uuid = $_POST['transaction_uuid'] ?? '';
$product_code = $_POST['product_code'] ?? 'EPAYTEST';
$success_url = $_POST['success_url'] ?? '';
$failure_url = $_POST['failure_url'] ?? '';

// Validate data
if (empty($order_id) || empty($amount) || empty($transaction_uuid)) {
    echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
    exit;
}

// eSewa configuration
$tax_amount = 0;
$product_service_charge = 0;
$product_delivery_charge = 0;
$total_amount = number_format($amount, 2);
$signed_field_names = 'total_amount,transaction_uuid,product_code';

// Generate signature (same as PHP example)
function generateEsewaSignature($total_amount, $transaction_uuid, $product_code) {
    $secret_key = '8gBm/:&EnhH.1/q';
    $message = "total_amount=" . $total_amount . 
               ",transaction_uuid=" . $transaction_uuid . 
               ",product_code=" . $product_code;
    $signature = hash_hmac('sha256', $message, $secret_key, true);
    return base64_encode($signature);
}

$signature = generateEsewaSignature($total_amount, $transaction_uuid, $product_code);

// Log the request for debugging
error_log("eSewa API Request - Order ID: $order_id, Amount: $total_amount, UUID: $transaction_uuid");

// Return eSewa form data
echo json_encode([
    'success' => true,
    'form_data' => [
        'amount' => $total_amount,
        'tax_amount' => $tax_amount,
        'total_amount' => $total_amount,
        'transaction_uuid' => $transaction_uuid,
        'product_code' => $product_code,
        'product_service_charge' => $product_service_charge,
        'product_delivery_charge' => $product_delivery_charge,
        'success_url' => $success_url,
        'failure_url' => $failure_url,
        'signed_field_names' => $signed_field_names,
        'signature' => $signature
    ]
]);
?>