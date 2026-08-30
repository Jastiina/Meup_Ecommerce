<?php
require_once __DIR__ . '/includes/config.php';

// Get cart count for header
$cart_count = getCartCount();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>assets/css/style.css">
    <style>
        .about-hero {
            background: linear-gradient(135deg, var(--pink) 0%, var(--beige) 100%);
            padding: 80px 0 60px;
            text-align: center;
            border-radius: 0 0 60px 60px;
            margin-bottom: 40px;
            position: relative;
            overflow: hidden;
        }
        
        .about-hero::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, rgba(232, 180, 184, 0.2) 0%, transparent 70%);
            border-radius: 50%;
        }
        
        .about-hero::after {
            content: '';
            position: absolute;
            bottom: -40%;
            left: -15%;
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, rgba(212, 175, 135, 0.15) 0%, transparent 70%);
            border-radius: 50%;
        }
        
        .about-hero-content {
            position: relative;
            z-index: 2;
            max-width: 720px;
            margin: 0 auto;
        }
        
        .about-hero h1 {
            font-size: 3rem;
            font-weight: 800;
            line-height: 1.15;
            color: var(--text);
            margin-bottom: 16px;
        }
        
        .about-hero h1 span {
            color: var(--rose-dark);
        }
        
        .about-hero p {
            font-size: 1.2rem;
            color: var(--text-light);
            line-height: 1.8;
        }
        
        .about-section {
            padding: 40px 0;
        }
        
        .about-text {
            max-width: 800px;
            margin: 0 auto;
            text-align: center;
        }
        
        .about-text h2 {
            font-size: 2rem;
            margin-bottom: 16px;
            color: var(--text);
        }
        
        .about-text h2 span {
            color: var(--rose-dark);
        }
        
        .about-text p {
            color: var(--text-light);
            line-height: 1.8;
            margin-bottom: 16px;
            font-size: 1.05rem;
        }
        
        .about-text .highlight {
            color: var(--rose-dark);
            font-weight: 600;
        }
        
        .values-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 30px;
            margin: 40px 0 60px;
        }
        
        .value-card {
            background: var(--white);
            padding: 30px 24px;
            border-radius: var(--radius);
            text-align: center;
            box-shadow: var(--shadow);
            transition: var(--transition);
        }
        
        .value-card:hover {
            transform: translateY(-6px);
            box-shadow: var(--shadow-hover);
        }
        
        .value-card .icon {
            font-size: 2.5rem;
            margin-bottom: 12px;
        }
        
        .value-card h4 {
            font-size: 1.1rem;
            margin-bottom: 8px;
            color: var(--text);
        }
        
        .value-card p {
            color: var(--text-light);
            font-size: 0.95rem;
            line-height: 1.6;
        }
        
        .cta-section {
            background: var(--white);
            padding: 60px 40px;
            border-radius: var(--radius);
            text-align: center;
            box-shadow: var(--shadow);
            margin: 40px 0 60px;
        }
        
        .cta-section h2 {
            font-size: 2rem;
            margin-bottom: 12px;
        }
        
        .cta-section h2 span {
            color: var(--rose-dark);
        }
        
        .cta-section p {
            color: var(--text-light);
            font-size: 1.05rem;
            max-width: 600px;
            margin: 0 auto 24px;
        }
        
        .cta-section .btn-group {
            display: flex;
            gap: 16px;
            justify-content: center;
            flex-wrap: wrap;
        }
        
        @media (max-width: 768px) {
            .about-hero h1 {
                font-size: 2.2rem;
            }
            
            .about-hero p {
                font-size: 1rem;
            }
            
            .values-grid {
                grid-template-columns: 1fr 1fr;
            }
        }
        
        @media (max-width: 480px) {
            .about-hero {
                padding: 50px 0 40px;
                border-radius: 0 0 30px 30px;
            }
            
            .about-hero h1 {
                font-size: 1.8rem;
            }
            
            .values-grid {
                grid-template-columns: 1fr;
            }
            
            .cta-section {
                padding: 40px 20px;
            }
            
            .cta-section h2 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <!-- About Hero -->
    <section class="about-hero">
        <div class="container">
            <div class="about-hero-content">
                <h1>About <span>MEup</span></h1>
                <p>We believe makeup is a form of self-expression. Our curated collection features products for every skin type, tone, and style.</p>
            </div>
        </div>
    </section>

    <div class="container">
        <!-- Our Story -->
        <section class="about-section">
            <div class="about-text">
                <h2>Our <span>Story</span></h2>
                <p>
                    MEup was born from a simple belief: <span class="highlight">makeup should be for everyone</span>. 
                    Founded to set out to create a space where beauty is accessible, inclusive, 
                    and empowering.
                </p>
                <p>
                    From bold lipsticks to natural foundations, every product in our collection is carefully 
                    selected to help you express your unique self. We celebrate diversity and believe that 
                    beauty comes in all shades, shapes, and styles.
                </p>
                <p>
                    <span class="highlight">Our mission</span> is to make beauty a joyful, inclusive experience 
                    for everyone.
                </p>
            </div>
        </section>

        <!-- Our Values -->
        <section class="about-section">
            <h2 class="section-title">Our <span>Values</span></h2>
            <div class="values-grid">
                <div class="value-card">
                    <h4>Inclusivity</h4>
                    <p>Beauty for every skin tone, type, and style. We celebrate diversity in all its forms.</p>
                </div>
                <div class="value-card">
                    
                    <h4>Quality</h4>
                    <p>We curate only the finest products that deliver exceptional results every time.</p>
                </div>
                <div class="value-card">
                    
                    <h4>Empowerment</h4>
                    <p>Makeup is a tool for self-expression. We empower you to be your most authentic self.</p>
                </div>
                <div class="value-card">
                    
                    <h4>Community</h4>
                    <p>Building a community where everyone feels seen, heard, and valued.</p>
                </div>
            </div>
        </section>

        <!-- Call to Action -->
        <section class="cta-section">
            <h2>Join the <span>MEup</span> Community</h2>
            <p>Discover products that celebrate your unique beauty and express your authentic self.</p>
            <div class="btn-group">
                <a href="<?php echo SITE_URL; ?>user/products.php" class="btn btn-primary">Shop Now</a>
                <a href="<?php echo SITE_URL; ?>auth/register.php" class="btn btn-outline">Join Us</a>
            </div>
        </section>
    </div>

    <?php include 'includes/footer.php'; ?>
</body>
</html>