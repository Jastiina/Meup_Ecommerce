<?php
require_once '../includes/config.php';

if (!isLoggedIn() || isAdmin()) {
    redirect('auth/login.php');
}

// Get cart items
$stmt = $pdo->prepare("
    SELECT c.id as cart_id, c.quantity, c.product_id, p.* 
    FROM cart c 
    JOIN products p ON c.product_id = p.id 
    WHERE c.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$cart_items = $stmt->fetchAll();

if (empty($cart_items)) {
    redirect('cart.php');
}

// Exchange rate (1 USD = 135 NPR)
define('USD_TO_NPR', 135.00);

$total_usd = 0;
foreach ($cart_items as $item) {
    $total_usd += $item['price'] * $item['quantity'];
}
$total_npr = $total_usd * USD_TO_NPR;

$error = '';
$show_payment = false;
$order_id = 0;

// Handle order placement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $address = trim($_POST['address'] ?? '');

    if (empty($address)) {
        $error = 'Please enter shipping address';
    } else {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("INSERT INTO orders (user_id, total_amount, shipping_address, payment_method, status) VALUES (?, ?, ?, 'esewa', 'pending')");
            $stmt->execute([$_SESSION['user_id'], $total_npr, $address]);
            $order_id = $pdo->lastInsertId();

            foreach ($cart_items as $item) {
                $price_npr = $item['price'] * USD_TO_NPR;

                $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
                $stmt->execute([$order_id, $item['product_id'], $item['quantity'], $price_npr]);

                $stmt = $pdo->prepare("UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?");
                $stmt->execute([$item['quantity'], $item['product_id']]);
            }

            $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);

            $pdo->commit();

            $_SESSION['pending_order_id'] = $order_id;
            $show_payment = true;
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Error placing order: ' . $e->getMessage();
        }
    }
}
?>
<?php include '../includes/header.php'; ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>assets/css/style.css">
    <style>
        .checkout-wrapper {
            padding: 30px 0 60px;
        }

        .checkout-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
            margin-top: 20px;
        }

        .checkout-card {
            background: var(--white);
            padding: 30px;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
        }

        .checkout-card h3 {
            font-size: 1.3rem;
            margin-bottom: 20px;
            color: var(--text);
            padding-bottom: 12px;
            border-bottom: 2px solid var(--beige);
        }

        .checkout-card h3 span {
            color: var(--rose-dark);
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            font-size: 0.9rem;
            margin-bottom: 6px;
            color: var(--text);
        }

        .form-group label .required {
            color: #e74c3c;
            margin-left: 2px;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e8e0da;
            border-radius: 10px;
            font-size: 0.95rem;
            background: var(--cream);
            transition: var(--transition);
            font-family: inherit;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            border-color: var(--rose-dark);
            outline: none;
            box-shadow: 0 0 0 4px rgba(212, 138, 143, 0.15);
        }

        .form-group input:disabled {
            background: #f5f5f5;
            cursor: not-allowed;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .payment-methods {
            display: flex;
            gap: 16px;
            flex-wrap: wrap;
            margin: 12px 0;
        }

        .payment-method {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 14px 20px;
            border: 2px solid #e8e0da;
            border-radius: 10px;
            cursor: pointer;
            transition: var(--transition);
            flex: 1;
            min-width: 140px;
            justify-content: center;
            background: var(--cream);
        }

        .payment-method:hover {
            border-color: var(--rose-dark);
            background: var(--pink);
        }

        .payment-method.active {
            border-color: var(--rose-dark);
            background: var(--pink);
        }

        .payment-method input[type="radio"] {
            accent-color: var(--rose-dark);
            width: 18px;
            height: 18px;
            cursor: pointer;
        }

        .payment-method img {
            height: 30px;
            object-fit: contain;
        }

        .payment-method .method-name {
            font-weight: 500;
            color: var(--text);
        }

        .order-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #f0e8e2;
            font-size: 0.95rem;
        }

        .order-item:last-child {
            border-bottom: none;
        }

        .order-item .item-name {
            color: var(--text);
        }

        .order-item .item-price {
            color: var(--text-light);
            font-weight: 500;
        }

        .order-total {
            display: flex;
            justify-content: space-between;
            font-weight: 700;
            font-size: 1.2rem;
            padding-top: 16px;
            margin-top: 8px;
            border-top: 2px solid var(--gold);
        }

        .order-total .total-label {
            color: var(--text);
        }

        .order-total .total-price {
            color: var(--rose-dark);
        }

        .order-total-usd {
            display: flex;
            justify-content: space-between;
            font-size: 0.9rem;
            color: var(--text-light);
            padding: 4px 0;
        }

        .exchange-rate {
            text-align: right;
            font-size: 0.85rem;
            color: var(--text-light);
            margin-top: 4px;
            padding: 8px 0;
            border-top: 1px solid #f0e8e2;
        }

        .btn-primary {
            width: 100%;
            padding: 14px;
            font-size: 1rem;
            display: block;
            text-align: center;
            text-decoration: none;
        }

        .btn-primary:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .alert {
            padding: 12px 18px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .alert-error {
            background: #fde8e8;
            color: #b34a4a;
            border-left: 4px solid #b34a4a;
        }

        .spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
            vertical-align: middle;
            margin-right: 8px;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        @media (max-width: 768px) {
            .checkout-grid {
                grid-template-columns: 1fr;
            }

            .checkout-card {
                padding: 20px;
            }

            .payment-methods {
                flex-direction: column;
            }

            .payment-method {
                min-width: auto;
            }
        }

        @media (max-width: 480px) {
            .checkout-card {
                padding: 16px;
            }
        }
    </style>
</head>

<body>
    <div class="container checkout-wrapper">
        <div class="panel-header">
            <h2>Checkout</h2>
            <a href="cart.php" class="btn btn-outline btn-sm">← Back to Cart</a>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo escape($error); ?></div>
        <?php endif; ?>

        <!-- Checkout Form -->
        <div class="checkout-grid">
            <div class="checkout-card">
                <h3>Shipping <span>Information</span></h3>
                <form method="POST" id="checkoutForm" action="../test_esewa_ajax.php">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" value="<?php echo escape($_SESSION['user_name']); ?>" disabled>
                    </div>

                    <div class="form-group">
                        <label for="address">Shipping Address <span class="required">*</span></label>
                        <textarea id="address" name="address" rows="3" placeholder="Street, City, District" required></textarea>
                    </div>

                    <div class="form-group">
                        <label>Payment Method</label>
                        <div class="payment-methods">
                            <label class="payment-method active">
                                <input type="radio" name="payment_method" value="esewa" checked>
                                <img src="<?php echo SITE_URL; ?>assets/images/esewa.png" alt="eSewa">
                                <span class="method-name">eSewa</span>
                            </label>
                        </div>
                    </div>

                    <!-- Hidden fields to pass data to test_esewa_ajax.php -->
                    <input type="hidden" name="total_amount_npr" value="<?php echo $total_npr; ?>">
                    <input type="hidden" name="total_amount_usd" value="<?php echo $total_usd; ?>">
                    <input type="hidden" name="order_id" value="0">

                    <button type="submit" name="place_order" class="btn btn-primary" id="continueBtn">
                        <span class="spinner" style="display:none;"></span>
                        Continue to Payment - रु <?php echo number_format($total_npr, 2); ?>
                    </button>
                </form>
            </div>

            <div class="checkout-card">
                <h3>Order <span>Summary</span></h3>
                <?php foreach ($cart_items as $item): ?>
                    <?php
                    $item_price_npr = $item['price'] * USD_TO_NPR;
                    $item_total_npr = $item_price_npr * $item['quantity'];
                    ?>
                    <div class="order-item">
                        <span class="item-name"><?php echo escape($item['name']); ?> × <?php echo $item['quantity']; ?></span>
                        <span class="item-price">रु <?php echo number_format($item_total_npr, 2); ?></span>
                    </div>
                <?php endforeach; ?>

                <div class="order-total-usd">
                    <span>Subtotal (USD)</span>
                    <span>$<?php echo number_format($total_usd, 2); ?></span>
                </div>
                <div class="order-total-usd">
                    <span>Exchange Rate</span>
                    <span>1 USD = रु <?php echo number_format(USD_TO_NPR, 2); ?></span>
                </div>

                <div class="order-total">
                    <span class="total-label">Total (NPR)</span>
                    <span class="total-price">रु <?php echo number_format($total_npr, 2); ?></span>
                </div>

                <div class="exchange-rate">
                    * All prices are converted to Nepalese Rupees at checkout
                </div>
            </div>
        </div>
    </div>

    <script>
        // Validate form before submission
        document.getElementById('checkoutForm')?.addEventListener('submit', function(e) {
            const address = document.getElementById('address').value.trim();
            if (!address) {
                e.preventDefault();
                alert('Please enter your shipping address');
                return;
            }

            // Show loading state
            const btn = document.getElementById('continueBtn');
            const spinner = btn.querySelector('.spinner');
            btn.disabled = true;
            spinner.style.display = 'inline-block';
            btn.innerHTML = '<span class="spinner" style="display:inline-block;"></span> Processing...';
        });
    </script>

    <?php include '../includes/footer.php'; ?>
</body>

</html>