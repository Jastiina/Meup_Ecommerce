<?php
require_once __DIR__ . '/includes/config.php';

$cart_count = getCartCount();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>assets/css/style.css">
    <style>
        .contact-hero {
            background: linear-gradient(135deg, var(--pink) 0%, var(--beige) 100%);
            padding: 60px 0 40px;
            text-align: center;
            border-radius: 0 0 60px 60px;
            margin-bottom: 40px;
            position: relative;
            overflow: hidden;
        }
        
        .contact-hero::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, rgba(232, 180, 184, 0.2) 0%, transparent 70%);
            border-radius: 50%;
        }
        
        .contact-hero-content {
            position: relative;
            z-index: 2;
            max-width: 720px;
            margin: 0 auto;
        }
        
        .contact-hero h1 {
            font-size: 3rem;
            font-weight: 800;
            color: var(--text);
            margin-bottom: 16px;
        }
        
        .contact-hero h1 span {
            color: var(--rose-dark);
        }
        
        .contact-hero p {
            font-size: 1.2rem;
            color: var(--text-light);
            line-height: 1.8;
        }
        
        .contact-wrapper {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            margin: 20px 0 60px;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .contact-card {
            background: var(--white);
            padding: 40px 30px;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            text-align: center;
            transition: var(--transition);
        }
        
        .contact-card:hover {
            transform: translateY(-6px);
            box-shadow: var(--shadow-hover);
        }
        
        .contact-card .icon {
            font-size: 3rem;
            margin-bottom: 16px;
        }
        
        .contact-card h3 {
            font-size: 1.1rem;
            color: var(--text-light);
            font-weight: 600;
            margin-bottom: 8px;
        }
        
        .contact-card .value {
            font-size: 1.1rem;
            color: var(--text);
            font-weight: 500;
        }
        
        .contact-card .value a {
            color: var(--rose-dark);
            text-decoration: none;
            transition: var(--transition);
        }
        
        .contact-card .value a:hover {
            text-decoration: underline;
        }
        
        @media (max-width: 768px) {
            .contact-hero h1 {
                font-size: 2.2rem;
            }
            
            .contact-hero p {
                font-size: 1rem;
            }
            
            .contact-wrapper {
                grid-template-columns: 1fr;
                max-width: 400px;
            }
        }
        
        @media (max-width: 480px) {
            .contact-hero {
                padding: 40px 0 30px;
                border-radius: 0 0 30px 30px;
            }
            
            .contact-hero h1 {
                font-size: 1.8rem;
            }
            
            .contact-card {
                padding: 30px 20px;
            }
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <!-- Contact Hero -->
    <section class="contact-hero">
        <div class="container">
            <div class="contact-hero-content">
                <h1>Contact <span>Us</span></h1>
                <p>We'd love to hear from you. Reach out to us anytime.</p>
            </div>
        </div>
    </section>

    <div class="container">
        <div class="contact-wrapper">
            <!-- Email -->
            <div class="contact-card">
                <div class="icon">📧</div>
                <h3>Email</h3>
                <div class="value">
                    <a href="mailto:info@meup.com">info@meup.com</a>
                </div>
            </div>

            <!-- Location -->
            <div class="contact-card">
                <div class="icon">📍</div>
                <h3>Location</h3>
                <div class="value">Nepal</div>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>
</body>
</html>