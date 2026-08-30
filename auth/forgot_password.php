<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/email.php';

$error = '';
$success = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address';
    } else {
        try {
            // Check if user exists
            $stmt = $pdo->prepare("SELECT id, full_name, email FROM users WHERE email = ? AND is_active = 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user) {
                // Generate 6-digit OTP
                $otp = sprintf("%06d", rand(100000, 999999));
                $expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
                
                // Save OTP to database
                $stmt = $pdo->prepare("UPDATE users SET reset_otp = ?, reset_otp_expiry = ? WHERE id = ?");
                $stmt->execute([$otp, $expiry, $user['id']]);
                
                // Send OTP email
                if (sendPasswordResetOTP($user['email'], $user['full_name'], $otp)) {
                    $_SESSION['reset_email'] = $user['email'];
                    $_SESSION['reset_user_id'] = $user['id'];
                    
                    // Redirect to OTP verification page
                    header("Location: " . SITE_URL . "auth/verify_otp.php");
                    exit();
                } else {
                    $error = 'Unable to send OTP. Please try again later.';
                }
            } else {
                $error = 'No account found with this email address.';
            }
        } catch(PDOException $e) {
            error_log("Password reset error: " . $e->getMessage());
            $error = 'An error occurred. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>assets/css/style.css">
    <style>
        .auth-wrapper {
            min-height: 80vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
            background: linear-gradient(135deg, var(--pink) 0%, var(--beige) 100%);
        }
        
        .auth-form {
            max-width: 440px;
            width: 100%;
            margin: 0;
            padding: 48px 40px;
            background: var(--white);
            border-radius: var(--radius);
            box-shadow: var(--shadow);
        }
        
        .auth-form h2 {
            font-size: 1.8rem;
            text-align: center;
            margin-bottom: 8px;
            color: var(--text);
        }
        
        .auth-form h2 span {
            color: var(--rose-dark);
        }
        
        .auth-form .subtitle {
            text-align: center;
            color: var(--text-light);
            margin-bottom: 28px;
            font-size: 0.95rem;
        }
        
        .auth-form .form-group {
            margin-bottom: 20px;
        }
        
        .auth-form .form-group label {
            display: block;
            font-weight: 600;
            font-size: 0.9rem;
            margin-bottom: 6px;
            color: var(--text);
        }
        
        .auth-form .form-group input {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e8e0da;
            border-radius: 10px;
            font-size: 0.95rem;
            background: var(--cream);
            transition: var(--transition);
        }
        
        .auth-form .form-group input:focus {
            border-color: var(--rose-dark);
            outline: none;
            box-shadow: 0 0 0 4px rgba(212, 138, 143, 0.15);
        }
        
        .auth-form .btn-primary {
            width: 100%;
            padding: 14px;
            font-size: 1rem;
            margin-top: 4px;
        }
        
        .auth-form .btn-primary .spinner {
            display: none;
            vertical-align: middle;
            margin-right: 8px;
        }
        
        .auth-form .btn-primary.loading .spinner {
            display: inline-block;
        }
        
        .auth-form .btn-primary.loading .btn-text {
            opacity: 0.7;
        }
        
        .auth-form .switch {
            text-align: center;
            margin-top: 24px;
            padding-top: 20px;
            border-top: 1px solid #f0e8e2;
            font-size: 0.95rem;
            color: var(--text-light);
        }
        
        .auth-form .switch a {
            color: var(--rose-dark);
            font-weight: 600;
        }
        
        .auth-form .switch a:hover {
            text-decoration: underline;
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
        
        .alert-success {
            background: #e6f7e6;
            color: #2d7a2d;
            border-left: 4px solid #2d7a2d;
        }
        
        @media (max-width: 480px) {
            .auth-form {
                padding: 28px 20px;
            }
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>

    <div class="auth-wrapper">
        <div class="auth-form">
            <h2>Forgot <span>Password</span></h2>
            <p class="subtitle">Enter your email to receive an OTP for password reset.</p>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" id="forgotForm" novalidate>
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>"
                        placeholder="Enter your email address"
                        required 
                        autocomplete="email"
                        autofocus
                    >
                </div>
                
                <button type="submit" class="btn btn-primary" id="resetBtn">
                    <span class="spinner"></span>
                    <span class="btn-text">Send OTP</span>
                </button>
            </form>
            
            <div class="switch">
                <a href="<?php echo SITE_URL; ?>auth/login.php">← Back to Login</a>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/../includes/footer.php'; ?>

    <script>
        document.getElementById('forgotForm').addEventListener('submit', function(e) {
            const btn = document.getElementById('resetBtn');
            const email = document.getElementById('email').value.trim();
            
            if (!email || !email.includes('@')) {
                e.preventDefault();
                alert('Please enter a valid email address');
                return;
            }
            
            btn.classList.add('loading');
            btn.disabled = true;
        });
    </script>
</body>
</html>