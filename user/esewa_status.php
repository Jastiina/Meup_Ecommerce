<?php
require_once '../includes/config.php';

$product_code = $_GET['product_code'] ?? 'EPAYTEST';
$total_amount = $_GET['total_amount'] ?? 0;
$transaction_uuid = $_GET['transaction_uuid'] ?? '';

if (empty($transaction_uuid)) {
    die('Transaction UUID is required');
}

$url = "https://rc.esewa.com.np/api/epay/transaction/status/?product_code=" . urlencode($product_code) . 
       "&total_amount=" . urlencode($total_amount) . 
       "&transaction_uuid=" . urlencode($transaction_uuid);

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
$response = curl_exec($ch);
curl_close($ch);

$data = json_decode($response, true);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Status Check - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>assets/css/style.css">
    <style>
        .status-wrapper {
            min-height: 60vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
        }
        
        .status-card {
            max-width: 600px;
            width: 100%;
            padding: 40px;
            background: var(--white);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
        }
        
        .status-card h2 {
            text-align: center;
            margin-bottom: 20px;
        }
        
        .status-card .info {
            background: var(--cream);
            padding: 16px;
            border-radius: 10px;
            margin: 12px 0;
        }
        
        .status-card .info .label {
            color: var(--text-light);
            font-size: 0.85rem;
        }
        
        .status-card .info .value {
            font-weight: 600;
            color: var(--text);
            font-size: 1.05rem;
        }
        
        .status-badge {
            display: inline-block;
            padding: 4px 16px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.85rem;
        }
        
        .status-badge.complete {
            background: #d4edda;
            color: #155724;
        }
        
        .status-badge.pending {
            background: #fff3cd;
            color: #856404;
        }
        
        .status-badge.failed {
            background: #fde8e8;
            color: #b34a4a;
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="status-wrapper">
        <div class="status-card">
            <h2>Payment Status</h2>
            
            <?php if ($data && isset($data['status'])): ?>
                <div class="info">
                    <div class="label">Transaction Status</div>
                    <div class="value">
                        <span class="status-badge <?php echo strtolower($data['status']); ?>">
                            <?php echo $data['status']; ?>
                        </span>
                    </div>
                </div>
                
                <div class="info">
                    <div class="label">Transaction Code</div>
                    <div class="value"><?php echo $data['transaction_code'] ?? 'N/A'; ?></div>
                </div>
                
                <div class="info">
                    <div class="label">Total Amount</div>
                    <div class="value">रु <?php echo number_format($data['total_amount'] ?? 0, 2); ?></div>
                </div>
                
                <div class="info">
                    <div class="label">Transaction UUID</div>
                    <div class="value"><?php echo $data['transaction_uuid'] ?? 'N/A'; ?></div>
                </div>
                
                <?php if ($data['status'] === 'COMPLETE'): ?>
                    <div style="text-align: center; margin-top: 20px;">
                        <a href="<?php echo SITE_URL; ?>user/orders.php" class="btn btn-primary">View Orders</a>
                    </div>
                <?php endif; ?>
                
            <?php else: ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> 
                    Unable to fetch payment status. Please try again.
                </div>
                <div style="text-align: center; margin-top: 20px;">
                    <a href="<?php echo SITE_URL; ?>user/cart.php" class="btn btn-primary">Back to Cart</a>
                </div>
            <?php endif; ?>
            
            <div style="text-align: center; margin-top: 16px;">
                <a href="<?php echo SITE_URL; ?>" class="btn btn-outline btn-sm">Continue Shopping</a>
            </div>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>