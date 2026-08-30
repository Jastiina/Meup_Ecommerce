<?php
require_once '../includes/config.php';

if (!isLoggedIn() || isAdmin()) {
    redirect('auth/login.php');
}

// Get order count
$stmt = $pdo->prepare("SELECT COUNT(*) as total FROM orders WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$order_count = $stmt->fetch()['total'];

// Get cart count
$cart_count = getCartCount();

// Get recent orders
$stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY order_date DESC LIMIT 5");
$stmt->execute([$_SESSION['user_id']]);
$recent_orders = $stmt->fetchAll();
?>
<?php include '../includes/header.php'; ?>
<div class="container">
    <div class="panel-header">
        <h2>Welcome, <?php echo escape($_SESSION['user_name']); ?>!</h2>
        <div class="user-badge">👤 User</div>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="number"><?php echo $order_count; ?></div>
            <div class="label">Total Orders</div>
        </div>
        <div class="stat-card">
            <div class="number"><?php echo $cart_count; ?></div>
            <div class="label">Cart Items</div>
        </div>
        <div class="stat-card">
            <div class="number">🎨</div>
            <div class="label">Explore Products</div>
        </div>
    </div>

    <div style="display: flex; gap: 16px; flex-wrap: wrap; margin-bottom: 32px;">
        <a href="products.php" class="btn btn-primary">Browse Products</a>
        <a href="cart.php" class="btn btn-outline">View Cart</a>
        <a href="profile.php" class="btn btn-outline">My Profile</a>
    </div>

    <h3>Recent Orders</h3>
    <?php if (empty($recent_orders)): ?>
        <p style="color: var(--text-light);">No orders yet. Start shopping!</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Date</th>
                        <th>Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_orders as $order): ?>
                        <tr>
                            <td>#<?php echo $order['id']; ?></td>
                            <td><?php echo date('M d, Y', strtotime($order['order_date'])); ?></td>
                            <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                            <td><span class="badge badge-<?php echo $order['status']; ?>"><?php echo $order['status']; ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php include '../includes/footer.php'; ?>