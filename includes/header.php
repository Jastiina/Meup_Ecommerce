<?php
// Get cart count if user is logged in
$cart_count = isLoggedIn() ? getCartCount() : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> – Makeup for All</title>
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>assets/css/style.css">
</head>
<body>
    <header class="header">
        <div class="container header-inner">
            <a href="<?php echo SITE_URL; ?>" class="logo">ME<span>up</span></a>
            <button class="hamburger" id="hamburger" onclick="toggleMenu()">☰</button>
            <nav class="nav" id="nav">
                <a href="<?php echo SITE_URL; ?>landingpage.php">Home</a>
                <a href="<?php echo SITE_URL; ?>user/products.php">Shop</a>
                <a href="<?php echo SITE_URL; ?>about.php">About</a>
                <a href="<?php echo SITE_URL; ?>contact.php">Contact</a>
                
                <?php if (isLoggedIn()): ?>
                    <?php if (isAdmin()): ?>
                        <a href="<?php echo SITE_URL; ?>admin/">Admin Panel</a>
                    <?php else: ?>
                        <a href="<?php echo SITE_URL; ?>user/">Dashboard</a>
                        <a href="<?php echo SITE_URL; ?>user/cart.php">Cart (<?php echo $cart_count; ?>)</a>
                    <?php endif; ?>
                    <a href="<?php echo SITE_URL; ?>auth/logout.php" class="btn btn-outline btn-sm">Logout</a>
                <?php else: ?>
                    <a href="<?php echo SITE_URL; ?>auth/login.php" class="btn btn-outline btn-sm">Login</a>
                    <a href="<?php echo SITE_URL; ?>auth/register.php" class="btn btn-primary btn-sm">Register</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>
    <main>