<?php
require_once '../includes/config.php';

if (!isLoggedIn() || isAdmin()) {
    redirect('auth/login.php');
}

$category_filter = $_GET['category'] ?? 'all';
$search = $_GET['search'] ?? '';

$sql = "SELECT * FROM products WHERE 1=1";
$params = [];

if ($category_filter !== 'all') {
    $sql .= " AND category = ?";
    $params[] = $category_filter;
}

if (!empty($search)) {
    $sql .= " AND (name LIKE ? OR brand LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Get categories for filter
$stmt = $pdo->query("SELECT DISTINCT category FROM products");
$categories = $stmt->fetchAll();
?>
<?php include '../includes/header.php'; ?>
<div class="container">
    <div class="panel-header">
        <h2>Shop All Products</h2>
        <a href="cart.php" class="btn btn-outline btn-sm">🛒 Cart (<?php echo getCartCount(); ?>)</a>
    </div>

    <!-- Filters -->
    <div style="display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 24px;">
        <a href="products.php?category=all" class="btn <?php echo $category_filter === 'all' ? 'btn-primary' : 'btn-outline'; ?> btn-sm">All</a>
        <?php foreach ($categories as $cat): ?>
            <a href="products.php?category=<?php echo $cat['category']; ?>" 
               class="btn <?php echo $category_filter === $cat['category'] ? 'btn-primary' : 'btn-outline'; ?> btn-sm">
                <?php echo ucfirst(str_replace('/', ' ', $cat['category'])); ?>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Search -->
    <form method="GET" style="margin-bottom: 24px;">
        <div style="display: flex; gap: 10px; max-width: 400px;">
            <input type="text" name="search" placeholder="Search products..." value="<?php echo escape($search); ?>" style="flex:1; padding:10px; border-radius:10px; border:1px solid #ddd;">
            <button type="submit" class="btn btn-primary btn-sm">Search</button>
        </div>
    </form>

    <div class="product-grid">
        <?php if (empty($products)): ?>
            <div class="empty-state" style="grid-column: 1/-1;">
                <div class="icon">🔍</div>
                <p>No products found</p>
            </div>
        <?php else: ?>
            <?php foreach ($products as $product): ?>
                <div class="product-card">
                    <div class="img-wrap">
                        <img src="../assets/images/<?php echo $product['image_path']; ?>" alt="<?php echo $product['name']; ?>">
                    </div>
                    <div class="info">
                        <div class="brand"><?php echo $product['brand']; ?></div>
                        <h4><?php echo $product['name']; ?></h4>
                        <div class="price">$<?php echo number_format($product['price'], 2); ?></div>
                        <a href="product_detail.php?id=<?php echo $product['id']; ?>" class="btn btn-primary btn-sm">View Details</a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
<?php include '../includes/footer.php'; ?>