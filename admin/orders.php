<?php
require_once '../includes/config.php';

if (!isAdmin()) {
    redirect('auth/login.php');
}

$success = '';
$error = '';
$status_updated = false;

// Update order status
if (isset($_POST['update_status'])) {
    $order_id = (int)$_POST['order_id'];
    $status = $_POST['status'];
    
    $valid_statuses = ['pending', 'paid', 'shipped', 'delivered'];
    if (!in_array($status, $valid_statuses)) {
        $error = "Invalid status selected.";
    } else {
        try {
            // Check if status is actually changing
            $stmt = $pdo->prepare("SELECT status FROM orders WHERE id = ?");
            $stmt->execute([$order_id]);
            $current_status = $stmt->fetch()['status'];
            
            if ($current_status === $status) {
                $error = "Status is already set to " . ucfirst($status);
            } else {
                $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
                $stmt->execute([$status, $order_id]);
                $success = "Order #$order_id status updated to " . ucfirst($status) . "!";
                $status_updated = true;
                
                logActivity($_SESSION['user_id'], 'Order Status Update', "Order #$order_id updated to $status");
            }
        } catch(PDOException $e) {
            $error = "Failed to update order status: " . $e->getMessage();
        }
    }
}

// Get order details for viewing
$order_details = null;
$order_items = [];
if (isset($_GET['view'])) {
    $view_id = (int)$_GET['view'];
    
    try {
        $stmt = $pdo->prepare("
            SELECT o.*, u.full_name, u.email 
            FROM orders o 
            JOIN users u ON o.user_id = u.id 
            WHERE o.id = ?
        ");
        $stmt->execute([$view_id]);
        $order_details = $stmt->fetch();
        
        if ($order_details) {
            $stmt = $pdo->prepare("
                SELECT oi.*, p.name 
                FROM order_items oi 
                JOIN products p ON oi.product_id = p.id 
                WHERE oi.order_id = ?
            ");
            $stmt->execute([$view_id]);
            $order_items = $stmt->fetchAll();
        }
    } catch(PDOException $e) {
        error_log("Order view error: " . $e->getMessage());
    }
}

// Get all orders
$orders = $pdo->query("
    SELECT o.*, u.full_name 
    FROM orders o 
    JOIN users u ON o.user_id = u.id 
    ORDER BY o.order_date DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Management - MEup</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .admin-wrapper {
            display: flex;
            min-height: 100vh;
        }
        
        .admin-sidebar {
            width: 250px;
            background: var(--text);
            color: #fff;
            padding: 20px 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            z-index: 1000;
            transition: transform 0.3s ease;
        }
        
        .admin-sidebar::-webkit-scrollbar {
            width: 5px;
        }
        
        .admin-sidebar::-webkit-scrollbar-track {
            background: rgba(255,255,255,0.05);
        }
        
        .admin-sidebar::-webkit-scrollbar-thumb {
            background: var(--gold);
            border-radius: 10px;
        }
        
        .admin-logo {
            font-size: 1.5rem;
            font-weight: 700;
            padding: 0 20px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 20px;
        }
        
        .admin-logo span {
            color: var(--gold);
        }
        
        .admin-nav {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }
        
        .admin-nav a {
            padding: 12px 20px;
            color: #bbb;
            text-decoration: none;
            transition: var(--transition);
            border-left: 3px solid transparent;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .admin-nav a i {
            width: 20px;
            text-align: center;
        }
        
        .admin-nav a:hover,
        .admin-nav a.active {
            background: rgba(255,255,255,0.05);
            color: #fff;
            border-left-color: var(--gold);
        }
        
        .admin-main {
            margin-left: 250px;
            flex: 1;
            padding: 20px 30px;
            background: var(--cream);
            min-height: 100vh;
        }
        
        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 12px;
            background: var(--white);
            padding: 16px 24px;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
        }
        
        .admin-header h1 {
            font-size: 1.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .admin-header h1 i {
            color: var(--rose-dark);
        }
        
        .menu-toggle {
            display: none;
            background: none;
            border: none;
            color: var(--text);
            font-size: 1.5rem;
            cursor: pointer;
            padding: 8px;
        }
        
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.4);
            z-index: 999;
        }
        
        .sidebar-overlay.active {
            display: block;
        }
        
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 20px;
            border: none;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.85rem;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
        }
        
        .btn-primary {
            background: var(--rose-dark);
            color: #fff;
        }
        
        .btn-primary:hover {
            background: #c07a7e;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(212, 138, 143, 0.3);
        }
        
        .btn-outline {
            background: transparent;
            color: var(--rose-dark);
            border: 2px solid var(--rose-dark);
        }
        
        .btn-outline:hover {
            background: var(--rose-dark);
            color: #fff;
            transform: translateY(-2px);
        }
        
        .btn-sm {
            padding: 5px 14px;
            font-size: 0.75rem;
        }
        
        .alert {
            padding: 14px 20px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left: 4px solid #28a745;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border-left: 4px solid #dc3545;
        }
        
        .alert i {
            font-size: 1.2rem;
        }
        
        .order-detail-card {
            background: var(--white);
            border-radius: var(--radius);
            padding: 24px;
            box-shadow: var(--shadow);
            margin-bottom: 24px;
            border: 1px solid #f0e8e2;
        }
        
        .order-detail-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            padding-bottom: 16px;
            border-bottom: 2px solid var(--beige);
        }
        
        .order-detail-header h3 {
            font-size: 1.3rem;
            color: var(--text);
        }
        
        .order-detail-header h3 i {
            color: var(--rose-dark);
            margin-right: 8px;
        }
        
        .order-info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            margin: 16px 0;
            padding: 16px;
            background: var(--cream);
            border-radius: 12px;
        }
        
        .order-info-item {
            display: flex;
            flex-direction: column;
        }
        
        .order-info-item .label {
            font-size: 0.75rem;
            color: var(--text-light);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .order-info-item .value {
            font-weight: 600;
            color: var(--text);
            margin-top: 2px;
        }
        
        .status-update-form {
            display: flex;
            gap: 12px;
            align-items: center;
            flex-wrap: wrap;
            margin: 16px 0;
            padding: 16px;
            background: var(--cream);
            border-radius: 12px;
        }
        
        .status-update-form label {
            font-weight: 600;
            color: var(--text);
        }
        
        .status-update-form select {
            padding: 8px 16px;
            border: 2px solid #e0d6d0;
            border-radius: 10px;
            font-size: 0.9rem;
            background: var(--white);
            color: var(--text);
            outline: none;
            transition: var(--transition);
        }
        
        .status-update-form select:focus {
            border-color: var(--rose-dark);
            box-shadow: 0 0 0 4px rgba(212, 138, 143, 0.15);
        }
        
        .table-container {
            background: var(--white);
            border-radius: var(--radius);
            padding: 20px;
            box-shadow: var(--shadow);
        }
        
        .table-wrap {
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
            min-width: 700px;
        }
        
        table th {
            background: var(--beige);
            padding: 12px 16px;
            text-align: left;
            font-weight: 600;
            color: var(--text-light);
            white-space: nowrap;
        }
        
        table td {
            padding: 10px 16px;
            border-bottom: 1px solid #f0e8e2;
        }
        
        table tr:last-child td {
            border-bottom: none;
        }
        
        .badge {
            display: inline-block;
            padding: 3px 16px;
            border-radius: 50px;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .badge-pending {
            background: #fff3cd;
            color: #856404;
        }
        
        .badge-paid {
            background: #d4edda;
            color: #155724;
        }
        
        .badge-shipped {
            background: #cce5ff;
            color: #004085;
        }
        
        .badge-delivered {
            background: #d6d8db;
            color: #383d41;
        }
        
        .status-message {
            margin-left: auto;
            font-size: 0.85rem;
            color: var(--text-light);
        }
        
        .status-message.success {
            color: #28a745;
        }
        
        .status-message.error {
            color: #dc3545;
        }
        
        @media (max-width: 768px) {
            .admin-sidebar {
                width: 200px;
                transform: translateX(-100%);
            }
            
            .admin-sidebar.open {
                transform: translateX(0);
            }
            
            .admin-main {
                margin-left: 0;
                padding: 15px;
            }
            
            .menu-toggle {
                display: block;
            }
            
            .order-info-grid {
                grid-template-columns: 1fr 1fr;
            }
        }
        
        @media (max-width: 480px) {
            .admin-main {
                padding: 10px;
            }
            
            .admin-header {
                flex-direction: column;
                align-items: stretch;
                text-align: center;
            }
            
            .order-info-grid {
                grid-template-columns: 1fr;
            }
            
            .status-update-form {
                flex-direction: column;
                align-items: stretch;
            }
            
            table {
                font-size: 0.8rem;
                min-width: 500px;
            }
            
            table th,
            table td {
                padding: 8px 10px;
            }
        }
    </style>
</head>
<body>
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>
    
    <div class="admin-wrapper">
        <aside class="admin-sidebar" id="adminSidebar">
            <div class="admin-logo">ME<span>up</span> Admin</div>
            <nav class="admin-nav">
                <a href="index.php"><i class="fas fa-chart-pie"></i> Dashboard</a>
                <a href="products.php"><i class="fas fa-box"></i> Products</a>
                <a href="orders.php" class="active"><i class="fas fa-shopping-cart"></i> Orders</a>
                <a href="users.php"><i class="fas fa-users"></i> Users</a>
                <a href="../auth/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </nav>
        </aside>

        <main class="admin-main">
            <div class="admin-header">
                <h1>
                    <button class="menu-toggle" onclick="toggleSidebar()" aria-label="Toggle menu">
                        <i class="fas fa-bars"></i>
                    </button>
                    <i class="fas fa-shopping-cart"></i> Order Management
                </h1>
            </div>

            <?php if ($success && $status_updated): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <?php if ($order_details): ?>
                <!-- Order Detail View -->
                <div class="order-detail-card">
                    <div class="order-detail-header">
                        <h3><i class="fas fa-receipt"></i> Order #<?php echo $order_details['id']; ?></h3>
                        <a href="orders.php" class="btn btn-outline btn-sm">
                            <i class="fas fa-arrow-left"></i> Back to Orders
                        </a>
                    </div>
                    
                    <div class="order-info-grid">
                        <div class="order-info-item">
                            <span class="label">Customer</span>
                            <span class="value"><?php echo escape($order_details['full_name']); ?></span>
                        </div>
                        <div class="order-info-item">
                            <span class="label">Email</span>
                            <span class="value"><?php echo escape($order_details['email']); ?></span>
                        </div>
                        <div class="order-info-item">
                            <span class="label">Date</span>
                            <span class="value"><?php echo date('M d, Y H:i', strtotime($order_details['order_date'])); ?></span>
                        </div>
                        <div class="order-info-item">
                            <span class="label">Total</span>
                            <span class="value">$<?php echo number_format($order_details['total_amount'], 2); ?></span>
                        </div>
                        <div class="order-info-item">
                            <span class="label">Payment</span>
                            <span class="value"><?php echo ucfirst($order_details['payment_method']); ?></span>
                        </div>
                        <div class="order-info-item" style="grid-column: 1 / -1;">
                            <span class="label">Shipping Address</span>
                            <span class="value"><?php echo escape($order_details['shipping_address']); ?></span>
                        </div>
                    </div>

                    <!-- Status Update Form -->
                    <form method="POST" class="status-update-form" id="statusForm">
                        <input type="hidden" name="order_id" value="<?php echo $order_details['id']; ?>">
                        <label><strong>Update Status:</strong></label>
                        <select name="status" id="statusSelect">
                            <option value="pending" <?php echo $order_details['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="paid" <?php echo $order_details['status'] == 'paid' ? 'selected' : ''; ?>>Paid</option>
                            <option value="shipped" <?php echo $order_details['status'] == 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                            <option value="delivered" <?php echo $order_details['status'] == 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                        </select>
                        <button type="submit" name="update_status" class="btn btn-primary btn-sm" id="updateBtn">
                            <i class="fas fa-save"></i> Update
                        </button>
                        <span id="statusMessage" class="status-message"></span>
                    </form>

                    <!-- Order Items -->
                    <h4 style="margin: 16px 0 12px; color: var(--text);">Order Items</h4>
                    <div class="table-wrap">
                        <table>
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Quantity</th>
                                    <th>Price</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $subtotal = 0;
                                foreach ($order_items as $item): 
                                    $item_total = $item['price'] * $item['quantity'];
                                    $subtotal += $item_total;
                                ?>
                                    <tr>
                                        <td><?php echo escape($item['name']); ?></td>
                                        <td><?php echo $item['quantity']; ?></td>
                                        <td>$<?php echo number_format($item['price'], 2); ?></td>
                                        <td>$<?php echo number_format($item_total, 2); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>

            <!-- All Orders -->
            <div class="table-container">
                <h3>All Orders</h3>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Customer</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td><strong>#<?php echo $order['id']; ?></strong></td>
                                    <td><?php echo escape($order['full_name']); ?></td>
                                    <td>$<?php echo number_format($order['total_amount'], 2); ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo $order['status']; ?>">
                                            <?php echo ucfirst($order['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($order['order_date'])); ?></td>
                                    <td>
                                        <a href="orders.php?view=<?php echo $order['id']; ?>" class="btn btn-outline btn-sm">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            
                            <?php if (empty($orders)): ?>
                                <tr>
                                    <td colspan="6" style="text-align: center; padding: 40px; color: var(--text-light);">
                                        <i class="fas fa-box-open" style="font-size: 2rem; display: block; margin-bottom: 10px;"></i>
                                        No orders found
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('adminSidebar');
            const overlay = document.getElementById('sidebarOverlay');
            sidebar.classList.toggle('open');
            overlay.classList.toggle('active');
        }
        
        function closeSidebar() {
            const sidebar = document.getElementById('adminSidebar');
            const overlay = document.getElementById('sidebarOverlay');
            sidebar.classList.remove('open');
            overlay.classList.remove('active');
        }
        
        window.addEventListener('resize', function() {
            if (window.innerWidth > 768) {
                const sidebar = document.getElementById('adminSidebar');
                const overlay = document.getElementById('sidebarOverlay');
                sidebar.classList.remove('open');
                overlay.classList.remove('active');
            }
        });
        
        // Status update with confirmation
        document.getElementById('statusForm').addEventListener('submit', function(e) {
            const select = document.getElementById('statusSelect');
            const currentStatus = '<?php echo $order_details['status'] ?? ''; ?>';
            const newStatus = select.value;
            const messageSpan = document.getElementById('statusMessage');
            
            if (currentStatus === newStatus) {
                e.preventDefault();
                messageSpan.className = 'status-message error';
                messageSpan.innerHTML = '<i class="fas fa-info-circle"></i> Status is already set to ' + currentStatus;
                setTimeout(() => {
                    messageSpan.innerHTML = '';
                }, 3000);
            } else {
                const confirmUpdate = confirm('Are you sure you want to change status from "' + currentStatus + '" to "' + newStatus + '"?');
                if (!confirmUpdate) {
                    e.preventDefault();
                } else {
                    messageSpan.className = 'status-message success';
                    messageSpan.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';
                }
            }
        });
    </script>
</body>
</html>