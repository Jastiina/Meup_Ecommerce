<?php
require_once '../includes/config.php';

$status = $_GET['status'] ?? '';
$message = '';
$type = '';

if ($status === 'success') {
    if (isset($_SESSION['pending_order_id'])) {
        $order_id = $_SESSION['pending_order_id'];
        
        try {
            $stmt = $pdo->prepare("UPDATE orders SET status = 'paid' WHERE id = ?");
            $stmt->execute([$order_id]);
            
            unset($_SESSION['pending_order_id']);
            
            $message = 'Payment successful! Your order has been confirmed.';
            $type = 'success';
        } catch(PDOException $e) {
            $message = 'Error updating order status. Please contact support.';
            $type = 'error';
        }
    } else {
        $message = 'Order not found. Please contact support.';
        $type = 'error';
    }
} elseif ($status === 'failure') {
    $message = 'Payment failed. Please try again or use another payment method.';
    $type = 'error';
} else {
    $message = 'Invalid request.';
    $type = 'error';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Status - <?php echo APP_NAME; ?></title>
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
            max-width: 500px;
            width: 100%;
            padding: 48px 40px;
            background: var(--white);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            text-align: center;
        }
        
        .status-card .icon {
            font-size: 4rem;
            margin-bottom: 16px;
        }
        
        .status-card h2 {
            font-size: 1.8rem;
            margin-bottom: 8px;
        }
        
        .status-card p {
            color: var(--text-light);
            margin-bottom: 24px;
            line-height: 1.6;
        }
        
        .status-card .btn-group {
            display: flex;
            gap: 12px;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .status-card .btn-group .btn {
            min-width: 150px;
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="status-wrapper">
        <div class="status-card">
            <?php if ($type === 'success'): ?>
                <div class="icon">✅</div>
                <h2>Payment Successful!</h2>
                <p><?php echo $message; ?></p>
                <div class="btn-group">
                    <a href="<?php echo SITE_URL; ?>user/orders.php" class="btn btn-primary">View Orders</a>
                    <a href="<?php echo SITE_URL; ?>" class="btn btn-outline">Continue Shopping</a>
                </div>
            <?php else: ?>
                <div class="icon">❌</div>
                <h2>Payment Failed</h2>
                <p><?php echo $message; ?></p>
                <div class="btn-group">
                    <a href="<?php echo SITE_URL; ?>user/cart.php" class="btn btn-primary">Back to Cart</a>
                    <a href="<?php echo SITE_URL; ?>" class="btn btn-outline">Continue Shopping</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <?php include '../includes/footer.php'; ?>
</body>
</html>