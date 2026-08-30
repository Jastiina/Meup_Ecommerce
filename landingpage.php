<?php
// Fix the path - use relative path from root
require_once __DIR__ . '/includes/config.php';

// Get featured products
$featured_products = [];

try {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE featured = 1 LIMIT 6");
    $stmt->execute();
    $featured_products = $stmt->fetchAll();
} catch(PDOException $e) {
    error_log("Featured products error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MEup – Makeup for All</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .hero .btn-group {
            display: flex;
            gap: 16px;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .hero .hero-image {
            margin-top: 30px;
            max-width: 100%;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
        }
        
        .hero .hero-image img {
            width: 100%;
            max-height: 400px;
            object-fit: cover;
            border-radius: var(--radius);
        }
        
        .product-grid {
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
        }
        
        .product-card .info .stock-badge {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 50px;
            font-size: 0.7rem;
            font-weight: 600;
            margin-top: 4px;
        }
        
        .product-card .info .stock-badge.in-stock {
            background: #d4edda;
            color: #155724;
        }
        
        .product-card .info .stock-badge.low-stock {
            background: #fff3cd;
            color: #856404;
        }
        
        .product-card .info .stock-badge.out-of-stock {
            background: #fde8e8;
            color: #b34a4a;
        }
        
        .featured-section {
            margin: 40px 0 20px;
        }
        
        .view-all {
            text-align: center;
            margin: 20px 0 40px;
        }
        
        .product-card .img-wrap {
            height: 200px;
            background: var(--beige);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
            overflow: hidden;
        }
        
        .product-card .img-wrap img {
            max-height: 100%;
            max-width: 100%;
            object-fit: contain;
            transition: var(--transition);
        }
        
        .product-card:hover .img-wrap img {
            transform: scale(1.05);
        }
        
        .about {
            background: var(--white);
            padding: 60px 0;
            border-radius: 40px;
            margin: 40px 0 60px;
            text-align: center;
            box-shadow: var(--shadow);
        }
        
        .about h2 {
            font-size: 2rem;
            margin-bottom: 16px;
        }
        
        .about h2 span {
            color: var(--rose-dark);
        }
        
        .about p {
            max-width: 640px;
            margin: 0 auto 8px;
            color: var(--text-light);
            font-size: 1.05rem;
        }
        
        .hero-image-wrap {
            width: 100%;
            height: 400px;
            background: var(--beige);
            border-radius: var(--radius);
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-top: 30px;
            box-shadow: var(--shadow);
        }
        
        .hero-image-wrap img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: var(--transition);
        }
        
        .hero-image-wrap:hover img {
            transform: scale(1.02);
        }
        
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: var(--text-light);
        }
        
        .empty-state h3 {
            font-size: 1.4rem;
            margin-bottom: 8px;
        }
        
        /* Category Cards - Clean text only */
        .category-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 20px;
            margin: 40px 0 60px;
        }
        
        .category-card {
            background: var(--white);
            padding: 32px 16px;
            border-radius: var(--radius);
            text-align: center;
            box-shadow: var(--shadow);
            transition: var(--transition);
            text-decoration: none;
            color: var(--text);
            font-weight: 600;
            font-size: 1.1rem;
            letter-spacing: 0.5px;
        }
        
        .category-card:hover {
            transform: translateY(-6px);
            box-shadow: var(--shadow-hover);
            color: var(--rose-dark);
        }
        
        @media (max-width: 1024px) {
            .category-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }
        
        @media (max-width: 768px) {
            .category-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 12px;
            }
        }
        
        @media (max-width: 480px) {
            .hero .btn-group .btn {
                width: 100%;
            }
            
            .hero-image-wrap {
                height: 200px;
            }
            
            .category-grid {
                grid-template-columns: 1fr 1fr;
                gap: 10px;
            }
            
            .category-card {
                padding: 20px 12px;
                font-size: 0.95rem;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <div class="hero-content">
                <h1>Makeup for <span>All</span>,<br>to Express <span>Oneself</span></h1>
                <p>Discover our curated collection of premium makeup for every skin tone and style.</p>
                <div class="btn-group">
                    <a href="user/products.php" class="btn btn-primary">Shop Now →</a>
                    <a href="#about" class="btn btn-outline">Learn More</a>
                </div>
                
            </div>
        </div>
    </section>

    <div class="container">
        <!-- Category Grid -->
        <h2 class="section-title">Shop by <span>Category</span></h2>
        <div class="category-grid">
            <a href="user/products.php?category=lipstick/lipgloss" class="category-card">Lipstick</a>
            <a href="user/products.php?category=blush" class="category-card">Blush</a>
            <a href="user/products.php?category=foundation" class="category-card">Foundation</a>
            <a href="user/products.php?category=eyeshadow" class="category-card">Eyeshadow</a>
            <a href="user/products.php?category=brush" class="category-card">Brush</a>
        </div>

        <!-- Featured Products -->
        <h2 class="section-title">Featured <span>Products</span></h2>
        
        <?php if (empty($featured_products)): ?>
            <div class="empty-state">
                <h3>No Featured Products</h3>
                <p>Please run the SQL file to populate the database.</p>
            </div>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($featured_products as $product): ?>
                    <div class="product-card">
                        <div class="img-wrap">
                            <?php if (!empty($product['image_path'])): ?>
                                <img src="assets/images/<?php echo htmlspecialchars($product['image_path']); ?>" 
                                     alt="<?php echo htmlspecialchars($product['name']); ?>">
                            <?php else: ?>
                                <img src="assets/images/placeholder.png" alt="<?php echo htmlspecialchars($product['name']); ?>">
                            <?php endif; ?>
                        </div>
                        <div class="info">
                            <div class="brand"><?php echo htmlspecialchars($product['brand'] ?? 'MEup'); ?></div>
                            <h4><?php echo htmlspecialchars($product['name']); ?></h4>
                            <div class="price">$<?php echo number_format($product['price'], 2); ?></div>
                            <div class="stock-badge <?php 
                                echo ($product['stock_quantity'] ?? 0) > 10 ? 'in-stock' : (($product['stock_quantity'] ?? 0) > 0 ? 'low-stock' : 'out-of-stock'); 
                            ?>">
                                <?php 
                                    echo ($product['stock_quantity'] ?? 0) > 10 ? 'In Stock' : (($product['stock_quantity'] ?? 0) > 0 ? 'Low Stock' : 'Out of Stock'); 
                                ?>
                            </div>
                            <a href="user/product_detail.php?id=<?php echo $product['id']; ?>" class="btn btn-primary btn-sm">View Details</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="view-all">
                <a href="user/products.php" class="btn btn-outline">View All Products</a>
            </div>
        <?php endif; ?>

        <!-- About Section -->
        <section class="about" id="about">
            <div class="container">
                <h2>Makeup for <span>Everyone</span></h2>
                <p>At MEup, we believe that makeup is a form of self-expression. Our curated collection features products for every skin type, tone, and style.</p>
                <p>From bold lipsticks to natural foundations, find your perfect match and express yourself.</p>
            </div>
        </section>
    </div>

    <?php include 'includes/footer.php'; ?>
</body>
</html>