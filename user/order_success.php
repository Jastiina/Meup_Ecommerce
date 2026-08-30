<?php
require_once '../includes/config.php';

if (!isLoggedIn() || isAdmin()) {
    redirect('auth/login.php');
}

$order_id = $_GET['order_id'] ?? 0;
if (!$order_id) {
    redirect('index.php');
}

// Get order details
$stmt = $pdo->prepare("
    SELECT o.*, u.full_name, u.email 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    WHERE o.id = ? AND o.user_id = ?
");
$stmt->execute([$order_id, $_SESSION['user_id']]);
$order = $stmt->fetch();

if (!$order) {
    redirect('index.php');
}

// Get order items
$stmt = $pdo->prepare("
    SELECT oi.*, p.name 
    FROM order_items oi 
    JOIN products p ON oi.product_id = p.id 
    WHERE oi.order_id = ?
");
$stmt->execute([$order_id]);
$order_items = $stmt->fetchAll();

// Clear any pending sessions
unset($_SESSION['pending_order_id']);
?>
<?php include '../includes/header.php'; ?>
<div class="container" style="max-width: 700px; margin: 40px auto;">
    <div style="background: white; padding: 40px; border-radius: 16px; box-shadow: var(--shadow); text-align: center;">
        <div style="font-size: 4rem; margin-bottom: 16px;">✅</div>
        <h2 style="color: #2d7a2d;">Payment Successful!</h2>
        <p style="font-size: 1.2rem; color: var(--text-light);">Order #<?php echo $order_id; ?></p>
        
        <div style="background: #f8f8f8; padding: 20px; border-radius: 12px; margin: 24px 0; text-align: left;">
            <h4>Order Details</h4>
            <div style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #e0e0e0;">
                <span><strong>Date:</strong></span>
                <span><?php echo date('M d, Y H:i', strtotime($order['order_date'])); ?></span>
            </div>
            <div style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #e0e0e0;">
                <span><strong>Total:</strong></span>
                <span>$<?php echo number_format($order['total_amount'], 2); ?></span>
            </div>
            <div style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #e0e0e0;">
                <span><strong>Payment Method:</strong></span>
                <span>eSewa</span>
            </div>
            <div style="display: flex; justify-content: space-between; padding: 8px 0;">
                <span><strong>Status:</strong></span>
                <span><span class="badge badge-paid">Paid</span></span>
            </div>
            <div style="display: flex; justify-content: space-between; padding: 8px 0; border-top: 1px solid #e0e0e0; margin-top: 8px; padding-top: 12px;">
                <span><strong>Shipping Address:</strong></span>
                <span style="text-align: right;"><?php echo escape($order['shipping_address']); ?></span>
            </div>
        </div>
        
        <div style="background: #f0f8ff; padding: 16px; border-radius: 12px; margin: 16px 0;">
            <h4>Items Ordered</h4>
            <?php foreach ($order_items as $item): ?>
                <div style="display: flex; justify-content: space-between; padding: 6px 0; border-bottom: 1px solid #e0e0e0;">
                    <span><?php echo $item['name']; ?> × <?php echo $item['quantity']; ?></span>
                    <span>$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div style="display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; margin-top: 24px;">
            <a href="index.php" class="btn btn-primary">Go to Dashboard</a>
            <a href="products.php" class="btn btn-outline">Shop More</a>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>