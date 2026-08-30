<?php
require_once '../includes/config.php';

if (!isAdmin()) {
    redirect('auth/login.php');
}

$id = $_GET['id'] ?? 0;
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    redirect('admin/products.php');
}

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_product'])) {
    $name = trim($_POST['name']);
    $brand = trim($_POST['brand']);
    $category = $_POST['category'];
    $price = floatval($_POST['price']);
    $description = trim($_POST['description']);
    $stock_quantity = intval($_POST['stock_quantity']);
    $featured = isset($_POST['featured']) ? 1 : 0;
    $image_path = $product['image_path'];
    
    // Handle image upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = '/Applications/XAMPP/xamppfiles/htdocs/meup/assets/images/';
        $file_name = time() . '_' . basename($_FILES['image']['name']);
        $target_path = $upload_dir . $file_name;
        
        $imageFileType = strtolower(pathinfo($target_path, PATHINFO_EXTENSION));
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (in_array($imageFileType, $allowed_types) && $_FILES['image']['size'] <= 5 * 1024 * 1024) {
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target_path)) {
                $image_path = $file_name;
            }
        }
    }
    
    $stmt = $pdo->prepare("UPDATE products SET name=?, brand=?, category=?, price=?, description=?, stock_quantity=?, featured=?, image_path=? WHERE id=?");
    $stmt->execute([$name, $brand, $category, $price, $description, $stock_quantity, $featured, $image_path, $id]);
    
    $_SESSION['success'] = "Product updated successfully!";
    header("Location: product_detail.php?id=" . $id);
    exit();
}

// Handle delete
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: products.php?deleted=1");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product - MEup</title>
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
            z-index: 100;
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
            gap: 4px;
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
        
        .admin-nav a:hover,
        .admin-nav a.active {
            background: rgba(255,255,255,0.05);
            color: #fff;
            border-left-color: var(--gold);
        }
        
        .admin-main {
            margin-left: 250px;
            flex: 1;
            padding: 30px;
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
        }
        
        .admin-header h1 {
            font-size: 1.8rem;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .admin-header h1 i {
            color: var(--rose-dark);
        }
        
        .btn {
            padding: 10px 24px;
            border: none;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.9rem;
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }
        
        .btn-primary {
            background: var(--rose-dark);
            color: #fff;
        }
        
        .btn-primary:hover {
            background: #c07a7e;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(212, 138, 143, 0.4);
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
        
        .btn-danger {
            background: #e74c3c;
            color: #fff;
        }
        
        .btn-danger:hover {
            background: #c0392b;
            transform: translateY(-2px);
        }
        
        .btn-success {
            background: #2ecc71;
            color: #fff;
        }
        
        .btn-success:hover {
            background: #27ae60;
            transform: translateY(-2px);
        }
        
        .btn-sm {
            padding: 6px 16px;
            font-size: 0.8rem;
        }
        
        .detail-container {
            background: var(--white);
            border-radius: var(--radius);
            padding: 30px;
            box-shadow: var(--shadow);
        }
        
        .detail-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 24px;
            padding-bottom: 16px;
            border-bottom: 2px solid var(--beige);
        }
        
        .detail-header h2 {
            font-size: 1.5rem;
        }
        
        .detail-header h2 i {
            color: var(--rose-dark);
            margin-right: 10px;
        }
        
        .product-display {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 30px;
            margin-bottom: 24px;
        }
        
        .product-image-display {
            background: var(--beige);
            border-radius: var(--radius);
            padding: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 300px;
        }
        
        .product-image-display img {
            max-width: 100%;
            max-height: 280px;
            object-fit: contain;
        }
        
        .product-info-display {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }
        
        .info-item {
            padding: 12px 16px;
            background: var(--cream);
            border-radius: 10px;
        }
        
        .info-item .label {
            font-size: 0.8rem;
            color: var(--text-light);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .info-item .value {
            font-weight: 600;
            color: var(--text);
            font-size: 1rem;
            margin-top: 2px;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        .form-group.full-width {
            grid-column: 1 / -1;
        }
        
        .form-group label {
            font-weight: 600;
            font-size: 0.9rem;
            color: var(--text);
            margin-bottom: 6px;
        }
        
        .form-group label .required {
            color: #e74c3c;
            margin-left: 2px;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 10px 14px;
            border: 2px solid #e8e0da;
            border-radius: 10px;
            font-size: 0.95rem;
            background: var(--cream);
            transition: var(--transition);
            font-family: inherit;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: var(--rose-dark);
            outline: none;
            box-shadow: 0 0 0 4px rgba(212, 138, 143, 0.15);
        }
        
        .form-group input[type="file"] {
            padding: 8px;
            background: var(--cream);
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .form-actions {
            display: flex;
            gap: 12px;
            margin-top: 24px;
            padding-top: 20px;
            border-top: 2px solid var(--beige);
            flex-wrap: wrap;
        }
        
        .alert {
            padding: 14px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .alert-success {
            background: #e6f7e6;
            color: #2d7a2d;
            border-left: 4px solid #2d7a2d;
        }
        
        .alert-error {
            background: #fde8e8;
            color: #b34a4a;
            border-left: 4px solid #b34a4a;
        }
        
        .alert i {
            font-size: 1.2rem;
        }
        
        .checkbox-wrapper {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 0;
        }
        
        .checkbox-wrapper input[type="checkbox"] {
            width: 20px;
            height: 20px;
            accent-color: var(--rose-dark);
            cursor: pointer;
        }
        
        .checkbox-wrapper label {
            margin: 0;
            cursor: pointer;
        }
        
        .stock-badge {
            display: inline-block;
            padding: 2px 12px;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .stock-high {
            background: #d4edda;
            color: #155724;
        }
        
        .stock-medium {
            background: #fff3cd;
            color: #856404;
        }
        
        .stock-low {
            background: #fde8e8;
            color: #b34a4a;
        }
        
        .image-preview {
            margin-top: 10px;
            padding: 10px;
            background: var(--beige);
            border-radius: 10px;
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        
        .image-preview img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
        }
        
        @media (max-width: 768px) {
            .admin-sidebar {
                width: 200px;
            }
            
            .admin-main {
                margin-left: 200px;
                padding: 20px;
            }
            
            .product-display {
                grid-template-columns: 1fr;
            }
            
            .form-grid {
                grid-template-columns: 1fr;
            }
            
            .product-info-display {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 480px) {
            .admin-sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            
            .admin-main {
                margin-left: 0;
            }
            
            .detail-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .form-actions {
                flex-direction: column;
            }
            
            .form-actions .btn {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <div class="admin-wrapper">
        <aside class="admin-sidebar">
            <div class="admin-logo">ME<span>up</span> Admin</div>
            <nav class="admin-nav">
                <a href="index.php"><i class="fas fa-chart-pie"></i> Dashboard</a>
                <a href="products.php" class="active"><i class="fas fa-box"></i> Products</a>
                <a href="orders.php"><i class="fas fa-shopping-cart"></i> Orders</a>
                <a href="users.php"><i class="fas fa-users"></i> Users</a>
                <a href="../auth/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </nav>
        </aside>

        <main class="admin-main">
            <div class="admin-header">
                <h1><i class="fas fa-edit"></i> Edit Product</h1>
                <a href="products.php" class="btn btn-outline btn-sm">
                    <i class="fas fa-arrow-left"></i> Back to Products
                </a>
            </div>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>

            <div class="detail-container">
                <!-- Product Display -->
                <div class="product-display">
                    <div class="product-image-display">
                        <?php if (!empty($product['image_path'])): ?>
                            <img src="../assets/images/<?php echo $product['image_path']; ?>" alt="<?php echo $product['name']; ?>">
                        <?php else: ?>
                            <div style="color: #999;">No Image</div>
                        <?php endif; ?>
                    </div>
                    <div class="product-info-display">
                        <div class="info-item">
                            <div class="label">Product ID</div>
                            <div class="value">#<?php echo $product['id']; ?></div>
                        </div>
                        <div class="info-item">
                            <div class="label">Status</div>
                            <div class="value">
                                <span class="stock-badge <?php echo $product['stock_quantity'] > 10 ? 'stock-high' : ($product['stock_quantity'] > 0 ? 'stock-medium' : 'stock-low'); ?>">
                                    <?php echo $product['stock_quantity'] > 10 ? 'In Stock' : ($product['stock_quantity'] > 0 ? 'Low Stock' : 'Out of Stock'); ?>
                                </span>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="label">Featured</div>
                            <div class="value"><?php echo $product['featured'] ? '⭐ Yes' : 'No'; ?></div>
                        </div>
                        <div class="info-item">
                            <div class="label">Created</div>
                            <div class="value"><?php echo date('M d, Y', strtotime($product['created_at'])); ?></div>
                        </div>
                    </div>
                </div>

                <!-- Edit Form -->
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Product Name <span class="required">*</span></label>
                            <input type="text" name="name" value="<?php echo htmlspecialchars($product['name']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Brand <span class="required">*</span></label>
                            <input type="text" name="brand" value="<?php echo htmlspecialchars($product['brand']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Category <span class="required">*</span></label>
                            <select name="category" required>
                                <option value="lipstick/lipgloss" <?php echo $product['category'] == 'lipstick/lipgloss' ? 'selected' : ''; ?>>Lipstick/Lipgloss</option>
                                <option value="blush" <?php echo $product['category'] == 'blush' ? 'selected' : ''; ?>>Blush</option>
                                <option value="foundation" <?php echo $product['category'] == 'foundation' ? 'selected' : ''; ?>>Foundation</option>
                                <option value="eyeshadow" <?php echo $product['category'] == 'eyeshadow' ? 'selected' : ''; ?>>Eyeshadow</option>
                                <option value="brush" <?php echo $product['category'] == 'brush' ? 'selected' : ''; ?>>Brush</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Price ($) <span class="required">*</span></label>
                            <input type="number" step="0.01" name="price" value="<?php echo $product['price']; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Stock Quantity <span class="required">*</span></label>
                            <input type="number" name="stock_quantity" value="<?php echo $product['stock_quantity']; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Product Image</label>
                            <input type="file" name="image" accept="image/*" id="imageInput" onchange="previewImage(event)">
                            <?php if (!empty($product['image_path'])): ?>
                                <div class="image-preview" id="imagePreview">
                                    <img src="../assets/images/<?php echo $product['image_path']; ?>" alt="Current image">
                                    <span class="file-name">Current: <?php echo $product['image_path']; ?></span>
                                </div>
                            <?php else: ?>
                                <div class="image-preview" id="imagePreview" style="display: none;">
                                    <img id="previewImg" src="#" alt="Preview">
                                    <span class="file-name" id="fileName">No file selected</span>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-group full-width">
                            <label>Description</label>
                            <textarea name="description" rows="3"><?php echo htmlspecialchars($product['description']); ?></textarea>
                        </div>
                        
                        <div class="form-group full-width">
                            <div class="checkbox-wrapper">
                                <input type="checkbox" name="featured" id="featured" <?php echo $product['featured'] ? 'checked' : ''; ?>>
                                <label for="featured">⭐ Featured Product</label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="update_product" class="btn btn-success">
                            <i class="fas fa-save"></i> Update Product
                        </button>
                        <a href="products.php?delete=<?php echo $product['id']; ?>" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this product?')">
                            <i class="fas fa-trash"></i> Delete Product
                        </a>
                        <a href="products.php" class="btn btn-outline">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script>
        function previewImage(event) {
            const preview = document.getElementById('imagePreview');
            const img = document.getElementById('previewImg');
            const fileName = document.getElementById('fileName');
            
            if (event.target.files && event.target.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    img.src = e.target.result;
                    preview.style.display = 'flex';
                    fileName.innerHTML = event.target.files[0].name;
                }
                reader.readAsDataURL(event.target.files[0]);
            }
        }
    </script>
</body>
</html>