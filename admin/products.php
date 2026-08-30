<?php
require_once '../includes/config.php';

if (!isAdmin()) {
    redirect('auth/login.php');
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: products.php?deleted=1");
    exit();
}

// Handle add/edit
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? null;
    $name = trim($_POST['name']);
    $brand = trim($_POST['brand']);
    $category = $_POST['category'];
    $price = floatval($_POST['price']);
    $description = trim($_POST['description']);
    $stock_quantity = intval($_POST['stock_quantity']);
    $featured = isset($_POST['featured']) ? 1 : 0;
    $image_path = $_POST['image_path'] ?? '';

    // Validate required fields
    if (empty($name) || empty($brand) || empty($category) || $price <= 0) {
        $error = "Please fill in all required fields correctly.";
    } else {
        // ====== IMAGE UPLOAD PATH ======
        $upload_dir = '/Applications/XAMPP/xamppfiles/htdocs/meup/assets/images/';

        // Create directory if it doesn't exist with proper permissions
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
            chmod($upload_dir, 0777);
        }

        // Also ensure the directory is writable
        if (!is_writable($upload_dir)) {
            chmod($upload_dir, 0777);
        }
        
        // Handle image upload
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            // Get file info
            $file_name = time() . '_' . basename($_FILES['image']['name']);
            $target_path = $upload_dir . $file_name;
            
            // Validate file type
            $imageFileType = strtolower(pathinfo($target_path, PATHINFO_EXTENSION));
            $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            
            if (!in_array($imageFileType, $allowed_types)) {
                $error = "Only JPG, JPEG, PNG, GIF & WEBP files are allowed.";
            } elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) {
                $error = "Image file is too large. Maximum size is 5MB.";
            } else {
                // Try to move the uploaded file
                if (move_uploaded_file($_FILES['image']['tmp_name'], $target_path)) {
                    $image_path = $file_name;
                    error_log("Image uploaded successfully: " . $target_path);
                } else {
                    // Alternative method using copy
                    if (copy($_FILES['image']['tmp_name'], $target_path)) {
                        $image_path = $file_name;
                        error_log("Image copied successfully: " . $target_path);
                    } else {
                        $error = "Failed to upload image. Please check folder permissions.";
                        error_log("Failed to upload image to: " . $target_path);
                        error_log("Upload error: " . $_FILES['image']['error']);
                    }
                }
            }
        } else {
            // No image uploaded or error occurred
            if (!$id && empty($image_path)) {
                $error = "Please upload a product image.";
            }
        }

        if (empty($error)) {
            if ($id) {
                // Update existing product
                $sql = "UPDATE products SET name=?, brand=?, category=?, price=?, description=?, stock_quantity=?, featured=?";
                $params = [$name, $brand, $category, $price, $description, $stock_quantity, $featured];
                
                if ($image_path) {
                    $sql .= ", image_path=?";
                    $params[] = $image_path;
                }
                
                $sql .= " WHERE id=?";
                $params[] = $id;
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                $success = "Product updated successfully!";
                
                header("Location: products.php?updated=1");
                exit();
            } else {
                // Insert new product
                if (empty($image_path)) {
                    $error = "Please upload a product image.";
                } else {
                    $stmt = $pdo->prepare("INSERT INTO products (name, brand, category, price, description, image_path, stock_quantity, featured) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$name, $brand, $category, $price, $description, $image_path, $stock_quantity, $featured]);
                    $success = "Product added successfully!";
                    
                    header("Location: products.php?added=1");
                    exit();
                }
            }
        }
    }
}

// Get all products
$products = $pdo->query("SELECT * FROM products ORDER BY created_at DESC")->fetchAll();

// Get product for editing
$edit_product = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $edit_product = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Management - MEup</title>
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
        
        .btn i {
            font-size: 0.95rem;
        }
        
        .form-container {
            background: var(--white);
            border-radius: var(--radius);
            padding: 30px;
            box-shadow: var(--shadow);
            margin-bottom: 30px;
            display: <?php echo $edit_product ? 'block' : 'none'; ?>;
        }
        
        .form-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            padding-bottom: 16px;
            border-bottom: 2px solid var(--beige);
        }
        
        .form-header h3 {
            font-size: 1.4rem;
            color: var(--text);
        }
        
        .form-header h3 i {
            color: var(--rose-dark);
            margin-right: 10px;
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
        
        .form-group .image-preview {
            margin-top: 10px;
            padding: 10px;
            background: var(--beige);
            border-radius: 10px;
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        
        .form-group .image-preview img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
        }
        
        .form-group .image-preview .file-name {
            color: var(--text-light);
            font-size: 0.9rem;
        }
        
        .form-group .image-preview .file-name i {
            color: var(--rose-dark);
            margin-right: 6px;
        }
        
        .form-group .image-preview .remove-image {
            cursor: pointer;
            color: #e74c3c;
            font-size: 0.85rem;
            margin-left: auto;
            background: none;
            border: none;
            padding: 4px 8px;
        }
        
        .form-group .image-preview .remove-image:hover {
            text-decoration: underline;
        }
        
        .form-group .checkbox-wrapper {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 0;
        }
        
        .form-group .checkbox-wrapper input[type="checkbox"] {
            width: 20px;
            height: 20px;
            accent-color: var(--rose-dark);
            cursor: pointer;
        }
        
        .form-group .checkbox-wrapper label {
            margin: 0;
            cursor: pointer;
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
        
        .table-container {
            background: var(--white);
            border-radius: var(--radius);
            padding: 24px;
            box-shadow: var(--shadow);
        }
        
        .table-container .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
            flex-wrap: wrap;
            gap: 12px;
        }
        
        .table-container .table-header h3 {
            font-size: 1.2rem;
        }
        
        .table-wrap {
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
        }
        
        table th {
            background: var(--beige);
            padding: 12px 16px;
            text-align: left;
            font-weight: 600;
            color: var(--text-light);
        }
        
        table td {
            padding: 10px 16px;
            border-bottom: 1px solid #f0e8e2;
        }
        
        table tr:last-child td {
            border-bottom: none;
        }
        
        table .thumbnail {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 8px;
            background: var(--beige);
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
        
        .featured-badge {
            color: #f39c12;
            font-size: 1.1rem;
        }
        
        .table-actions {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }
        
        .btn-confirm {
            background: #2ecc71;
            color: #fff;
            padding: 12px 32px;
            font-size: 1rem;
        }
        
        .btn-confirm:hover {
            background:rgb(128, 221, 167);
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(46, 204, 113, 0.4);
        }
        
        /* Product name link */
        .product-name-link {
            color: var(--text);
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
        }
        
        .product-name-link:hover {
            color: var(--rose-dark);
            text-decoration: underline;
        }
        
        @media (max-width: 768px) {
            .admin-sidebar {
                width: 200px;
            }
            
            .admin-main {
                margin-left: 200px;
                padding: 20px;
            }
            
            .form-grid {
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
            
            .admin-header {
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
                <h1><i class="fas fa-box"></i> Product Management</h1>
                <button onclick="toggleForm()" class="btn btn-primary" id="addProductBtn">
                    <i class="fas fa-plus"></i> Add New Product
                </button>
            </div>

            <?php if (isset($_GET['deleted'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> Product deleted successfully!
                </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['added'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> Product added successfully!
                </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['updated'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> Product updated successfully!
                </div>
            <?php endif; ?>
            
            <?php if (isset($error) && $error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <!-- Product Form -->
            <div class="form-container" id="productForm">
                <div class="form-header">
                    <h3><i class="fas fa-<?php echo $edit_product ? 'edit' : 'plus'; ?>"></i> <?php echo $edit_product ? 'Edit Product' : 'Add New Product'; ?></h3>
                    <button onclick="toggleForm()" class="btn btn-outline btn-sm">
                        <i class="fas fa-times"></i> Close
                    </button>
                </div>
                
                <form method="POST" enctype="multipart/form-data" id="productForm">
                    <?php if ($edit_product): ?>
                        <input type="hidden" name="id" value="<?php echo $edit_product['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label>Product Name <span class="required">*</span></label>
                            <input type="text" name="name" value="<?php echo $edit_product['name'] ?? ''; ?>" placeholder="Enter product name" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Brand <span class="required">*</span></label>
                            <input type="text" name="brand" value="<?php echo $edit_product['brand'] ?? ''; ?>" placeholder="Enter brand name" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Category <span class="required">*</span></label>
                            <select name="category" required>
                                <option value="">Select Category</option>
                                <option value="lipstick/lipgloss" <?php echo (isset($edit_product) && $edit_product['category'] == 'lipstick/lipgloss') ? 'selected' : ''; ?>>Lipstick/Lipgloss</option>
                                <option value="blush" <?php echo (isset($edit_product) && $edit_product['category'] == 'blush') ? 'selected' : ''; ?>>Blush</option>
                                <option value="foundation" <?php echo (isset($edit_product) && $edit_product['category'] == 'foundation') ? 'selected' : ''; ?>>Foundation</option>
                                <option value="eyeshadow" <?php echo (isset($edit_product) && $edit_product['category'] == 'eyeshadow') ? 'selected' : ''; ?>>Eyeshadow</option>
                                <option value="brush" <?php echo (isset($edit_product) && $edit_product['category'] == 'brush') ? 'selected' : ''; ?>>Brush</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Price ($) <span class="required">*</span></label>
                            <input type="number" step="0.01" name="price" value="<?php echo $edit_product['price'] ?? ''; ?>" placeholder="0.00" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Stock Quantity <span class="required">*</span></label>
                            <input type="number" name="stock_quantity" value="<?php echo $edit_product['stock_quantity'] ?? 10; ?>" placeholder="Quantity" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Product Image <?php if (!$edit_product): ?><span class="required">*</span><?php endif; ?></label>
                            <input type="file" name="image" accept="image/*" id="imageInput" onchange="previewImage(event)" <?php echo !$edit_product ? 'required' : ''; ?>>
                            <input type="hidden" name="image_path" value="<?php echo $edit_product['image_path'] ?? ''; ?>">
                            
                            <?php if ($edit_product && $edit_product['image_path']): ?>
                                <div class="image-preview" id="imagePreview">
                                    <img src="../assets/images/<?php echo $edit_product['image_path']; ?>" alt="Product image">
                                    <span class="file-name"><i class="fas fa-image"></i> <?php echo $edit_product['image_path']; ?></span>
                                    <button type="button" class="remove-image" onclick="removeImage()">
                                        <i class="fas fa-times"></i> Remove
                                    </button>
                                </div>
                            <?php else: ?>
                                <div class="image-preview" id="imagePreview" style="display: none;">
                                    <img id="previewImg" src="#" alt="Preview">
                                    <span class="file-name" id="fileName"><i class="fas fa-image"></i> No file selected</span>
                                    <button type="button" class="remove-image" onclick="removeImage()">
                                        <i class="fas fa-times"></i> Remove
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-group full-width">
                            <label>Description</label>
                            <textarea name="description" rows="3" placeholder="Enter product description"><?php echo $edit_product['description'] ?? ''; ?></textarea>
                        </div>
                        
                        <div class="form-group full-width">
                            <div class="checkbox-wrapper">
                                <input type="checkbox" name="featured" id="featured" <?php echo (isset($edit_product) && $edit_product['featured']) ? 'checked' : ''; ?>>
                                <label for="featured">⭐ Featured Product</label>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-success btn-confirm" id="confirmBtn">
                            <i class="fas fa-check-circle"></i> 
                            <?php echo $edit_product ? 'Update Product' : 'Confirm Add Product'; ?>
                        </button>
                        <button type="button" onclick="toggleForm()" class="btn btn-outline">
                            <i class="fas fa-times"></i> Cancel
                        </button>
                    </div>
                </form>
            </div>

            <!-- Product List -->
            <div class="table-container">
                <div class="table-header">
                    <h3><i class="fas fa-list"></i> All Products</h3>
                    <span style="color: var(--text-light); font-size: 0.9rem;"><?php echo count($products); ?> products</span>
                </div>
                
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Name</th>
                                <th>Brand</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th>Featured</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $product): ?>
                                <tr>
                                    <td>
                                        <?php if ($product['image_path']): ?>
                                            <img src="../assets/images/<?php echo $product['image_path']; ?>" class="thumbnail" alt="<?php echo $product['name']; ?>">
                                        <?php else: ?>
                                            <div class="thumbnail" style="display:flex;align-items:center;justify-content:center;background:var(--beige);color:#999;font-size:0.7rem;">
                                                No Image
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="product_detail.php?id=<?php echo $product['id']; ?>" class="product-name-link">
                                            <?php echo escape($product['name']); ?>
                                        </a>
                                    </td>
                                    <td><?php echo escape($product['brand']); ?></td>
                                    <td><?php echo escape($product['category']); ?></td>
                                    <td>$<?php echo number_format($product['price'], 2); ?></td>
                                    <td>
                                        <?php 
                                        $stockClass = $product['stock_quantity'] > 20 ? 'stock-high' : ($product['stock_quantity'] > 5 ? 'stock-medium' : 'stock-low');
                                        ?>
                                        <span class="stock-badge <?php echo $stockClass; ?>">
                                            <?php echo $product['stock_quantity']; ?>
                                        </span>
                                    </td>
                                    <td class="featured-badge"><?php echo $product['featured'] ? '⭐' : ''; ?></td>
                                    <td>
                                        <div class="table-actions">
                                            <a href="products.php?edit=<?php echo $product['id']; ?>" class="btn btn-outline btn-sm">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a href="products.php?delete=<?php echo $product['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this product?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            
                            <?php if (empty($products)): ?>
                                <tr>
                                    <td colspan="8" style="text-align:center;padding:40px;color:var(--text-light);">
                                        <i class="fas fa-box-open" style="font-size:2rem;display:block;margin-bottom:10px;"></i>
                                        No products found. Click "Add New Product" to get started.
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
        function toggleForm() {
            const form = document.getElementById('productForm');
            const btn = document.getElementById('addProductBtn');
            
            if (form.style.display === 'none' || form.style.display === '') {
                form.style.display = 'block';
                btn.innerHTML = '<i class="fas fa-times"></i> Close Form';
                form.scrollIntoView({ behavior: 'smooth', block: 'start' });
            } else {
                form.style.display = 'none';
                btn.innerHTML = '<i class="fas fa-plus"></i> Add New Product';
            }
        }

        function previewImage(event) {
            const preview = document.getElementById('imagePreview');
            const img = document.getElementById('previewImg');
            const fileName = document.getElementById('fileName');
            
            if (event.target.files && event.target.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    img.src = e.target.result;
                    preview.style.display = 'flex';
                    fileName.innerHTML = '<i class="fas fa-image"></i> ' + event.target.files[0].name;
                }
                reader.readAsDataURL(event.target.files[0]);
            }
        }

        function removeImage() {
            const preview = document.getElementById('imagePreview');
            const input = document.getElementById('imageInput');
            const hiddenInput = document.querySelector('input[name="image_path"]');
            
            preview.style.display = 'none';
            input.value = '';
            hiddenInput.value = '';
        }

        // Show form if editing
        <?php if ($edit_product): ?>
            document.addEventListener('DOMContentLoaded', function() {
                document.getElementById('productForm').style.display = 'block';
                document.getElementById('addProductBtn').innerHTML = '<i class="fas fa-times"></i> Close Form';
            });
        <?php endif; ?>
    </script>
</body>
</html>