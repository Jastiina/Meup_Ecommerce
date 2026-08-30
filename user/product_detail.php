<?php
require_once '../includes/config.php';

if (!isLoggedIn() || isAdmin()) {
    redirect('auth/login.php');
}

$id = $_GET['id'] ?? 0;
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    redirect('products.php');
}

// Handle add to cart
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $quantity = intval($_POST['quantity'] ?? 1);
    
    // Check if already in cart
    $stmt = $pdo->prepare("SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?");
    $stmt->execute([$_SESSION['user_id'], $id]);
    $cart_item = $stmt->fetch();
    
    if ($cart_item) {
        $new_qty = $cart_item['quantity'] + $quantity;
        $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ?");
        $stmt->execute([$new_qty, $cart_item['id']]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'], $id, $quantity]);
    }
    
    // Redirect to cart with success message
    header("Location: cart.php?added=1");
    exit();
}
?>
<?php include '../includes/header.php'; ?>
<div class="container">
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 40px; margin: 40px 0;">
        <div>
            <img src="../assets/images/<?php echo $product['image_path']; ?>" alt="<?php echo $product['name']; ?>" style="width:100%; border-radius:16px; background: var(--beige); padding: 20px;">
        </div>
        <div>
            <div class="brand" style="font-size:0.9rem; color: var(--gold); font-weight:600; text-transform:uppercase;"><?php echo $product['brand']; ?></div>
            <h1 style="font-size:2rem; margin: 8px 0 12px;"><?php echo $product['name']; ?></h1>
            <div style="font-size:1.8rem; font-weight:700; color: var(--rose-dark);">$<?php echo number_format($product['price'], 2); ?></div>
            <p style="margin: 16px 0; color: var(--text-light);"><?php echo $product['description']; ?></p>
            <p><strong>Category:</strong> <?php echo ucfirst(str_replace('/', ' ', $product['category'])); ?></p>
            <p><strong>Stock:</strong> <?php echo $product['stock_quantity'] > 0 ? 'In Stock (' . $product['stock_quantity'] . ')' : 'Out of Stock'; ?></p>
            
            <?php if ($product['stock_quantity'] > 0): ?>
                <form method="POST" style="margin-top: 20px;">
                    <div style="display: flex; gap: 12px; align-items: center; flex-wrap: wrap;">
                        <label style="font-weight:600;">Quantity:</label>
                        <input type="number" name="quantity" value="1" min="1" max="<?php echo $product['stock_quantity']; ?>" style="width:70px; padding:8px; border-radius:8px; border:1px solid #ddd;">
                        <button type="submit" name="add_to_cart" class="btn btn-primary">Add to Cart</button>
                    </div>
                </form>
            <?php else: ?>
                <div class="alert alert-error" style="margin-top:20px;">Out of Stock</div>
            <?php endif; ?>
            
            <a href="products.php" style="display: inline-block; margin-top: 16px;">← Back to Products</a>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>