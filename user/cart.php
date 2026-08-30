<?php
require_once '../includes/config.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('auth/login.php');
}

// If admin, redirect to admin panel
if (isAdmin()) {
    redirect('admin/index.php');
}

// Handle quantity update - AUTOMATIC UPDATE WITHOUT BUTTON
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_cart'])) {
    foreach ($_POST['quantities'] as $cart_id => $qty) {
        if ($qty <= 0) {
            $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
            $stmt->execute([$cart_id, $_SESSION['user_id']]);
        } else {
            $stmt = $pdo->prepare("UPDATE cart SET quantity = ? WHERE id = ? AND user_id = ?");
            $stmt->execute([$qty, $cart_id, $_SESSION['user_id']]);
        }
    }
    header("Location: cart.php");
    exit();
}

// Handle remove item
if (isset($_GET['remove'])) {
    $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
    $stmt->execute([$_GET['remove'], $_SESSION['user_id']]);
    header("Location: cart.php");
    exit();
}

// Get cart items
$stmt = $pdo->prepare("
    SELECT c.id as cart_id, c.quantity, p.* 
    FROM cart c 
    JOIN products p ON c.product_id = p.id 
    WHERE c.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$cart_items = $stmt->fetchAll();

$total = 0;
foreach ($cart_items as $item) {
    $total += $item['price'] * $item['quantity'];
}
?>
<?php include '../includes/header.php'; ?>
<div class="container">
    <div class="panel-header">
        <h2>Shopping Cart</h2>
        <a href="products.php" class="btn btn-outline btn-sm">Continue Shopping</a>
    </div>

    <?php if (isset($_GET['added'])): ?>
        <div class="alert alert-success">Product added to cart!</div>
    <?php endif; ?>

    <?php if (empty($cart_items)): ?>
        <div class="empty-state">
            <h3>Your cart is empty</h3>
            <p>Start exploring our collection.</p>
            <a href="products.php" class="btn btn-primary" style="margin-top:16px;">Shop Now</a>
        </div>
    <?php else: ?>
        <form method="POST">
            <?php foreach ($cart_items as $item): ?>
                <div class="cart-item">
                    <img src="<?php echo SITE_URL; ?>assets/images/<?php echo $item['image_path']; ?>" alt="<?php echo $item['name']; ?>">
                    <div class="details">
                        <h4><?php echo $item['name']; ?></h4>
                        <div class="price">$<?php echo number_format($item['price'], 2); ?></div>
                    </div>
                    <input type="number" name="quantities[<?php echo $item['cart_id']; ?>]" value="<?php echo $item['quantity']; ?>" min="1" max="<?php echo $item['stock_quantity']; ?>" onchange="this.form.submit()">
                    <a href="cart.php?remove=<?php echo $item['cart_id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Remove this item from cart?')">Remove</a>
                </div>
            <?php endforeach; ?>
            
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; margin-top: 20px;">
                <div class="cart-total">
                    Total: $<?php echo number_format($total, 2); ?>
                </div>
            </div>
        </form>
        
        <div style="text-align: right; margin-top: 20px;">
            <a href="checkout.php" class="btn btn-primary">Proceed to Checkout →</a>
        </div>
    <?php endif; ?>
</div>
<?php include '../includes/footer.php'; ?>