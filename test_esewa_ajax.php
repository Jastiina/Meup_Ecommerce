<?php
// test_esewa_ajax.php
function generateEsewaSignature($total_amount, $transaction_uuid, $product_code) {
    $secret_key = '8gBm/:&EnhH.1/q';
    $message = "total_amount=" . $total_amount . 
               ",transaction_uuid=" . $transaction_uuid . 
               ",product_code=" . $product_code;
    $signature = hash_hmac('sha256', $message, $secret_key, true);
    return base64_encode($signature);
}

$amount = isset($_POST['total_amount_npr']) ? (float)$_POST['total_amount_npr'] : 100;
$tax = 0;
$total_amount = $amount + $tax;
$order_id = isset($_POST['order_id']) ? (int)$_POST['order_id'] : 0;
$transaction_uuid = 'AJAX-' . time() . '-' . rand(1000, 9999);
$product_code = 'EPAYTEST';
$success_url = 'http://localhost/meup/test_esewa_success.php';
$failure_url = 'http://localhost/meup/test_esewa_failure.php';
$signed_field_names = 'total_amount,transaction_uuid,product_code';
$signature = generateEsewaSignature($total_amount, $transaction_uuid, $product_code);
?>
<!DOCTYPE html>
<html>
<head>
    <title>eSewa AJAX Test</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/crypto-js/4.2.0/crypto-js.min.js"></script>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 500px; margin: 0 auto; background: #fff; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h2 { text-align: center; color: #333; }
        .btn { display: inline-block; padding: 12px 30px; background: #4caf50; color: #fff; border: none; border-radius: 5px; font-size: 16px; cursor: pointer; }
        .btn:hover { background: #388e3c; }
        .btn:disabled { opacity: 0.6; cursor: not-allowed; }
        .spinner { display: none; width: 20px; height: 20px; border: 3px solid rgba(255,255,255,0.3); border-top: 3px solid #fff; border-radius: 50%; animation: spin 1s linear infinite; vertical-align: middle; margin-right: 10px; }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
        .info { background: #e8f5e9; padding: 15px; border-radius: 8px; margin: 15px 0; border-left: 4px solid #4caf50; }
        #esewaForm { display: none; }
    </style>
</head>
<body>
    <div class="container">
        <h2>eSewa AJAX Test</h2>
        
        <div class="info">
            <strong>Test Mode</strong><br>
            Amount: रु <?php echo $amount; ?><br>
            Transaction ID: <?php echo $transaction_uuid; ?>
        </div>
        
        <button onclick="processPayment()" class="btn" id="payBtn" style="width:100%;">
            <span class="spinner" id="spinner"></span>
            Pay with eSewa
        </button>
        
        <div id="status" style="margin-top: 15px; text-align: center; color: #666;"></div>
    </div>
    
    <form id="esewaForm" action="https://rc-epay.esewa.com.np/api/epay/main/v2/form" method="POST" target="_blank">
        <input type="hidden" id="amount" name="amount">
        <input type="hidden" id="tax_amount" name="tax_amount">
        <input type="hidden" id="total_amount" name="total_amount">
        <input type="hidden" id="transaction_uuid" name="transaction_uuid">
        <input type="hidden" id="product_code" name="product_code">
        <input type="hidden" id="product_service_charge" name="product_service_charge">
        <input type="hidden" id="product_delivery_charge" name="product_delivery_charge">
        <input type="hidden" id="success_url" name="success_url">
        <input type="hidden" id="failure_url" name="failure_url">
        <input type="hidden" id="signed_field_names" name="signed_field_names">
        <input type="hidden" id="signature" name="signature">
    </form>

    <script>
    const esewaData = {
        amount: '<?php echo $amount; ?>',
        tax_amount: '<?php echo $tax; ?>',
        total_amount: '<?php echo $total_amount; ?>',
        transaction_uuid: '<?php echo $transaction_uuid; ?>',
        product_code: '<?php echo $product_code; ?>',
        product_service_charge: '0',
        product_delivery_charge: '0',
        success_url: '<?php echo $success_url; ?>',
        failure_url: '<?php echo $failure_url; ?>',
        signed_field_names: '<?php echo $signed_field_names; ?>',
        signature: '<?php echo $signature; ?>'
    };

    function processPayment() {
        const btn = document.getElementById('payBtn');
        const spinner = document.getElementById('spinner');
        const status = document.getElementById('status');
        
        // Show loading
        btn.disabled = true;
        spinner.style.display = 'inline-block';
        btn.innerHTML = '<span class="spinner" style="display:inline-block;"></span> Processing...';
        status.textContent = 'Generating payment request...';
        
        // Fill the form
        document.getElementById('amount').value = esewaData.amount;
        document.getElementById('tax_amount').value = esewaData.tax_amount;
        document.getElementById('total_amount').value = esewaData.total_amount;
        document.getElementById('transaction_uuid').value = esewaData.transaction_uuid;
        document.getElementById('product_code').value = esewaData.product_code;
        document.getElementById('product_service_charge').value = esewaData.product_service_charge;
        document.getElementById('product_delivery_charge').value = esewaData.product_delivery_charge;
        document.getElementById('success_url').value = esewaData.success_url;
        document.getElementById('failure_url').value = esewaData.failure_url;
        document.getElementById('signed_field_names').value = esewaData.signed_field_names;
        document.getElementById('signature').value = esewaData.signature;
        
        console.log('Submitting form with data:', esewaData);
        status.textContent = 'Redirecting to eSewa...';
        
        // Submit the form after a short delay
        setTimeout(() => {
            document.getElementById('esewaForm').submit();
        }, 1000);
    }
    </script>
</body>
</html>