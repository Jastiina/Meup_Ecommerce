<?php
require_once '../includes/config.php';

// Check if logged in
if (!isLoggedIn()) {
    redirect('auth/login.php');
}

// Check if user is admin
if (!isAdmin()) {
    redirect('user/index.php');
}

// Get statistics
try {
    // Total users - FIXED: Count all users including admin
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
    $total_users = $stmt->fetch()['total'] ?? 0;

    // Total products
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM products");
    $total_products = $stmt->fetch()['total'] ?? 0;

    // Total orders
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM orders");
    $total_orders = $stmt->fetch()['total'] ?? 0;

    // Total revenue
    $stmt = $pdo->query("SELECT SUM(total_amount) as revenue FROM orders WHERE status IN ('paid', 'shipped', 'delivered')");
    $total_revenue = $stmt->fetch()['revenue'] ?? 0;

    // Recent orders
    $stmt = $pdo->query("SELECT o.*, u.full_name FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.order_date DESC LIMIT 10");
    $recent_orders = $stmt->fetchAll();
} catch(PDOException $e) {
    error_log("Admin dashboard error: " . $e->getMessage());
    $total_users = 0;
    $total_products = 0;
    $total_orders = 0;
    $total_revenue = 0;
    $recent_orders = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Reset and Base */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--cream);
            min-height: 100vh;
        }
        
        /* Admin Layout */
        .admin-wrapper {
            display: flex;
            min-height: 100vh;
        }
        
        /* Sidebar */
        .admin-sidebar {
            width: 250px;
            background: var(--text);
            color: #fff;
            padding: 20px 0;
            position: fixed;
            top: 0;
            left: 0;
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
            gap: 12px;
            font-size: 0.95rem;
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
        
        /* Main Content */
        .admin-main {
            margin-left: 250px;
            flex: 1;
            padding: 20px 30px;
            background: var(--cream);
            min-height: 100vh;
            width: 100%;
        }
        
        /* Header */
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
        
        .admin-user {
            display: flex;
            align-items: center;
            gap: 10px;
            background: var(--beige);
            padding: 8px 20px;
            border-radius: 50px;
            font-weight: 500;
            font-size: 0.95rem;
        }
        
        .admin-user i {
            color: var(--rose-dark);
        }
        
        /* Stats Grid - Now clickable */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: var(--white);
            padding: 24px;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            text-align: center;
            transition: var(--transition);
            border-left: 4px solid var(--rose-dark);
            text-decoration: none;
            color: inherit;
            display: block;
            cursor: pointer;
        }
        
        .stat-card:hover {
            transform: translateY(-6px);
            box-shadow: var(--shadow-hover);
        }
        
        .stat-card .number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--rose-dark);
        }
        
        .stat-card .label {
            color: var(--text-light);
            font-size: 0.9rem;
            margin-top: 4px;
        }
        
        .stat-card .arrow {
            color: var(--text-light);
            font-size: 0.8rem;
            margin-top: 8px;
            opacity: 0;
            transition: var(--transition);
        }
        
        .stat-card:hover .arrow {
            opacity: 1;
            color: var(--rose-dark);
        }
        
        /* Stat card colors */
        .stat-card.users {
            border-left-color: #4a6fa5;
        }
        .stat-card.users .number {
            color: #4a6fa5;
        }
        .stat-card.products {
            border-left-color: #d48a8f;
        }
        .stat-card.products .number {
            color: #d48a8f;
        }
        .stat-card.orders {
            border-left-color: #d4af87;
        }
        .stat-card.orders .number {
            color: #d4af87;
        }
        .stat-card.revenue {
            border-left-color: #2ecc71;
        }
        .stat-card.revenue .number {
            color: #2ecc71;
        }
        
        /* Recent Orders */
        .recent-orders-section {
            background: var(--white);
            border-radius: var(--radius);
            padding: 24px;
            box-shadow: var(--shadow);
        }
        
        .recent-orders-section .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .recent-orders-section h3 {
            color: var(--text);
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .recent-orders-section h3 i {
            color: var(--rose-dark);
        }
        
        /* Table */
        .table-wrap {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
            min-width: 600px;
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
        
        table tr:hover td {
            background: rgba(212, 138, 143, 0.05);
        }
        
        /* Badge */
        .badge {
            display: inline-block;
            padding: 2px 14px;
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
        
        /* Button */
        .btn {
            display: inline-block;
            padding: 6px 14px;
            border: none;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.8rem;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
        }
        
        .btn-outline {
            background: transparent;
            color: var(--rose-dark);
            border: 2px solid var(--rose-dark);
        }
        
        .btn-outline:hover {
            background: var(--rose-dark);
            color: #fff;
        }
        
        /* Mobile Menu Toggle */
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
            background: rgba(0,0,0,0.5);
            z-index: 999;
        }
        
        .sidebar-overlay.active {
            display: block;
        }
        
        /* Responsive */
        @media (max-width: 1024px) {
            .stats-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }
        
        @media (max-width: 768px) {
            .admin-sidebar {
                transform: translateX(-100%);
                width: 280px;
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
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 15px;
            }
            
            .admin-header {
                padding: 12px 16px;
            }
            
            .admin-header h1 {
                font-size: 1.2rem;
            }
            
            .stat-card .number {
                font-size: 2rem;
            }
        }
        
        @media (max-width: 480px) {
            .admin-main {
                padding: 10px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
                gap: 12px;
            }
            
            .admin-header {
                flex-direction: column;
                align-items: stretch;
                text-align: center;
            }
            
            .admin-user {
                justify-content: center;
            }
            
            .recent-orders-section {
                padding: 16px;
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
    <!-- Sidebar Overlay -->
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>
    
    <div class="admin-wrapper">
        <!-- Sidebar -->
        <aside class="admin-sidebar" id="adminSidebar">
            <div class="admin-logo">ME<span>up</span> Admin</div>
            <nav class="admin-nav">
                <a href="<?php echo SITE_URL; ?>admin/index.php" class="active">
                    <i class="fas fa-chart-pie"></i> Dashboard
                </a>
                <a href="<?php echo SITE_URL; ?>admin/products.php">
                    <i class="fas fa-box"></i> Products
                </a>
                <a href="<?php echo SITE_URL; ?>admin/orders.php">
                    <i class="fas fa-shopping-cart"></i> Orders
                </a>
                <a href="<?php echo SITE_URL; ?>admin/users.php">
                    <i class="fas fa-users"></i> Users
                </a>
                <a href="<?php echo SITE_URL; ?>auth/logout.php">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="admin-main">
            <div class="admin-header">
                <h1>
                    <button class="menu-toggle" onclick="toggleSidebar()" aria-label="Toggle menu">
                        <i class="fas fa-bars"></i>
                    </button>
                    <i class="fas fa-chart-pie"></i> Dashboard
                </h1>
                <div class="admin-user">
                    <i class="fas fa-user-circle"></i>
                    <?php echo escape($_SESSION['user_name'] ?? 'Admin'); ?>
                </div>
            </div>

            <!-- Stats Cards - NOW CLICKABLE -->
            <div class="stats-grid">
                <a href="<?php echo SITE_URL; ?>admin/users.php" class="stat-card users">
                    <div class="number"><?php echo $total_users; ?></div>
                    <div class="label">Total Users</div>
                    <div class="arrow"><i class="fas fa-arrow-right"></i> View All</div>
                </a>
                <a href="<?php echo SITE_URL; ?>admin/products.php" class="stat-card products">
                    <div class="number"><?php echo $total_products; ?></div>
                    <div class="label">Total Products</div>
                    <div class="arrow"><i class="fas fa-arrow-right"></i> View All</div>
                </a>
                <a href="<?php echo SITE_URL; ?>admin/orders.php" class="stat-card orders">
                    <div class="number"><?php echo $total_orders; ?></div>
                    <div class="label">Total Orders</div>
                    <div class="arrow"><i class="fas fa-arrow-right"></i> View All</div>
                </a>
                <a href="<?php echo SITE_URL; ?>admin/orders.php" class="stat-card revenue">
                    <div class="number">$<?php echo number_format($total_revenue, 2); ?></div>
                    <div class="label">Total Revenue</div>
                    <div class="arrow"><i class="fas fa-arrow-right"></i> View All</div>
                </a>
            </div>

            <!-- Recent Orders -->
            <div class="recent-orders-section">
                <div class="section-header">
                    <h3><i class="fas fa-clock"></i> Recent Orders</h3>
                    <a href="<?php echo SITE_URL; ?>admin/orders.php" class="btn btn-outline">
                        <i class="fas fa-eye"></i> View All
                    </a>
                </div>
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
                            <?php if (empty($recent_orders)): ?>
                                <tr>
                                    <td colspan="6" style="text-align: center; padding: 40px; color: var(--text-light);">
                                        <i class="fas fa-box-open" style="font-size: 2rem; display: block; margin-bottom: 10px;"></i>
                                        No orders found
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recent_orders as $order): ?>
                                    <tr>
                                        <td><strong>#<?php echo $order['id']; ?></strong></td>
                                        <td><?php echo escape($order['full_name']); ?></td>
                                        <td>$<?php echo number_format($order['total_amount'] ?? 0, 2); ?></td>
                                        <td>
                                            <span class="badge badge-<?php echo $order['status'] ?? 'pending'; ?>">
                                                <?php echo $order['status'] ?? 'Pending'; ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($order['order_date'] ?? 'now')); ?></td>
                                        <td>
                                            <a href="<?php echo SITE_URL; ?>admin/orders.php?view=<?php echo $order['id']; ?>" class="btn btn-outline">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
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
        
        // Close sidebar on window resize (desktop)
        window.addEventListener('resize', function() {
            if (window.innerWidth > 768) {
                const sidebar = document.getElementById('adminSidebar');
                const overlay = document.getElementById('sidebarOverlay');
                sidebar.classList.remove('open');
                overlay.classList.remove('active');
            }
        });
    </script>
</body>
</html>