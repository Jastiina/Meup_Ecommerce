<?php
// test_esewa.php - Test eSewa Integration

// Generate signature function
function generateEsewaSignature($total_amount, $transaction_uuid, $product_code) {
    $secret_key = '8gBm/:&EnhH.1/q';
    $message = "total_amount=" . $total_amount . 
               ",transaction_uuid=" . $transaction_uuid . 
               ",product_code=" . $product_code;
    $signature = hash_hmac('sha256', $message, $secret_key, true);
    return base64_encode($signature);
}

// Test data
$amount = 100;
$tax = 0;
$total_amount = $amount + $tax;
$transaction_uuid = 'TEST-' . time() . '-' . rand(1000, 9999);
$product_code = 'EPAYTEST';
$success_url = 'http://localhost/meup/test_esewa_success.php';
$failure_url = 'http://localhost/meup/test_esewa_failure.php';
$signed_field_names = 'total_amount,transaction_uuid,product_code';

// Generate signature
$signature = generateEsewaSignature($total_amount, $transaction_uuid, $product_code);

// Debug info
echo "<h2>eSewa Test Integration</h2>";
echo "<div style='background: #f0f0f0; padding: 15px; margin: 10px 0; border: 1px solid #ddd;'>";
echo "<h4>Debug Info:</h4>";
echo "Amount: $amount<br>";
echo "Total Amount: $total_amount<br>";
echo "Transaction UUID: $transaction_uuid<br>";
echo "Product Code: $product_code<br>";
echo "Signature: $signature<br>";
echo "Message: total_amount=$total_amount,transaction_uuid=$transaction_uuid,product_code=$product_code<br>";
echo "</div>";
?>
<!DOCTYPE html>
<html>
<head>
    <title>eSewa Test Integration</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 500px; margin: 0 auto; background: #fff; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h2 { text-align: center; color: #333; }
        .info { background: #e8f5e9; padding: 15px; border-radius: 8px; margin: 15px 0; border-left: 4px solid #4caf50; }
        .btn { display: inline-block; padding: 12px 30px; background: #4caf50; color: #fff; border: none; border-radius: 5px; font-size: 16px; cursor: pointer; text-decoration: none; }
        .btn:hover { background: #388e3c; }
        .debug { background: #f5f5f5; padding: 10px; border-radius: 5px; font-size: 12px; margin: 10px 0; overflow: auto; }
        .error { color: #d32f2f; background: #ffebee; padding: 10px; border-radius: 5px; }
        .success { color: #2e7d32; background: #e8f5e9; padding: 10px; border-radius: 5px; }
    </style>
</head>
<body>
    <div class="container">
        <h2>eSewa Test Payment</h2>
        
        <div class="info">
            <strong>Test Mode</strong><br>
            Amount: रु <?php echo $amount; ?><br>
            Transaction ID: <?php echo $transaction_uuid; ?>
        </div>
        
        <!-- Direct Form Submission -->
        <form action="https://rc-epay.esewa.com.np/api/epay/main/v2/form" method="POST" target="_blank">
            <input type="hidden" name="amount" value="<?php echo $amount; ?>">
            <input type="hidden" name="tax_amount" value="<?php echo $tax; ?>">
            <input type="hidden" name="total_amount" value="<?php echo $total_amount; ?>">
            <input type="hidden" name="transaction_uuid" value="<?php echo $transaction_uuid; ?>">
            <input type="hidden" name="product_code" value="<?php echo $product_code; ?>">
            <input type="hidden" name="product_service_charge" value="0">
            <input type="hidden" name="product_delivery_charge" value="0">
            <input type="hidden" name="success_url" value="<?php echo $success_url; ?>">
            <input type="hidden" name="failure_url" value="<?php echo $failure_url; ?>">
            <input type="hidden" name="signed_field_names" value="<?php echo $signed_field_names; ?>">
            <input type="hidden" name="signature" value="<?php echo $signature; ?>">
            
            <button type="submit" class="btn" style="width:100%;">Pay with eSewa</button>
        </form>
        
        <div style="margin-top: 15px; text-align: center;">
            <a href="test_esewa_ajax.php" style="color: #666; text-decoration: none; font-size: 14px;">Try AJAX Version</a>
        </div>
        
        <div class="debug">
            <strong>Debug Information:</strong><br>
            Message: total_amount=<?php echo $total_amount; ?>,transaction_uuid=<?php echo $transaction_uuid; ?>,product_code=<?php echo $product_code; ?><br>
            Signature: <?php echo $signature; ?><br>
            Secret Key: 8gBm/:&EnhH.1/q
        </div>
    </div>
</body>
</html>