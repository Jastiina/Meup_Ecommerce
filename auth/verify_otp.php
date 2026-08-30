<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/email.php';

// Check if user has requested OTP
if (!isset($_SESSION['reset_email']) || !isset($_SESSION['reset_user_id'])) {
    header("Location: " . SITE_URL . "auth/login.php");
    exit();
}

$error = '';
$success = '';

// ====== DEBUG - Check what's in the database ======
if (isset($_SESSION['reset_user_id'])) {
    try {
        $stmt = $pdo->prepare("SELECT id, email, reset_otp, reset_otp_expiry FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['reset_user_id']]);
        $debug_user = $stmt->fetch();
        
        // Log debug info
        error_log("=== VERIFY OTP DEBUG ===");
        error_log("User ID: " . $_SESSION['reset_user_id']);
        error_log("Email: " . ($debug_user['email'] ?? 'Not found'));
        error_log("OTP in Database: " . ($debug_user['reset_otp'] ?? 'NULL'));
        error_log("OTP Expiry: " . ($debug_user['reset_otp_expiry'] ?? 'NULL'));
        error_log("Current Time: " . date('Y-m-d H:i:s'));
        
        // Display debug info on page (remove after testing)
        echo "<div style='background: #f0f0f0; padding: 15px; margin: 10px; border: 1px solid #ccc; border-radius: 5px;'>";
        echo "<h4>🔍 Debug Info:</h4>";
        echo "User ID: " . $_SESSION['reset_user_id'] . "<br>";
        echo "Email: " . ($debug_user['email'] ?? 'Not found') . "<br>";
        echo "OTP in Database: <strong>" . ($debug_user['reset_otp'] ?? 'NULL') . "</strong><br>";
        echo "OTP Expiry: " . ($debug_user['reset_otp_expiry'] ?? 'NULL') . "<br>";
        echo "Current Time: " . date('Y-m-d H:i:s') . "<br>";
        if ($debug_user && $debug_user['reset_otp']) {
            echo "OTP Expired: " . (strtotime($debug_user['reset_otp_expiry']) < time() ? 'YES' : 'NO') . "<br>";
        }
        echo "</div>";
    } catch(PDOException $e) {
        error_log("Debug error: " . $e->getMessage());
    }
}
// ====== END DEBUG ======

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $otp = trim($_POST['otp'] ?? '');
    
    error_log("OTP entered by user: " . $otp);
    
    if (empty($otp)) {
        $error = 'Please enter the OTP';
    } elseif (!preg_match('/^\d{6}$/', $otp)) {
        $error = 'Please enter a valid 6-digit OTP';
    } else {
        try {
            // First get the user's OTP from database
            $stmt = $pdo->prepare("SELECT id, full_name, reset_otp, reset_otp_expiry FROM users WHERE id = ? AND is_active = 1");
            $stmt->execute([$_SESSION['reset_user_id']]);
            $user = $stmt->fetch();
            
            error_log("User found: " . ($user ? 'YES' : 'NO'));
            if ($user) {
                error_log("OTP in DB: " . $user['reset_otp']);
                error_log("OTP entered: " . $otp);
                error_log("OTP match: " . ($user['reset_otp'] === $otp ? 'YES' : 'NO'));
            }
            
            if ($user && $user['reset_otp'] === $otp) {
                // Check if OTP is expired
                if (strtotime($user['reset_otp_expiry']) > time()) {
                    // OTP is valid
                    $stmt = $pdo->prepare("UPDATE users SET reset_otp = NULL, reset_otp_expiry = NULL WHERE id = ?");
                    $stmt->execute([$_SESSION['reset_user_id']]);
                    
                    $_SESSION['reset_verified'] = true;
                    $_SESSION['reset_user_name'] = $user['full_name'];
                    
                    error_log("OTP verified successfully! Redirecting to reset password.");
                    
                    header("Location: " . SITE_URL . "auth/reset_password.php");
                    exit();
                } else {
                    $error = 'OTP has expired. Please request a new one.';
                    error_log("OTP expired. Expiry: " . $user['reset_otp_expiry']);
                }
            } else {
                $error = 'Invalid OTP. Please try again.';
                error_log("OTP verification failed - OTP does not match");
            }
        } catch(PDOException $e) {
            error_log("OTP verification error: " . $e->getMessage());
            $error = 'An error occurred. Please try again.';
        }
    }
}

// Resend OTP
if (isset($_GET['resend'])) {
    try {
        $stmt = $pdo->prepare("SELECT full_name, email FROM users WHERE id = ? AND is_active = 1");
        $stmt->execute([$_SESSION['reset_user_id']]);
        $user = $stmt->fetch();
        
        if ($user) {
            $otp = sprintf("%06d", rand(100000, 999999));
            $expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
            
            $stmt = $pdo->prepare("UPDATE users SET reset_otp = ?, reset_otp_expiry = ? WHERE id = ?");
            $stmt->execute([$otp, $expiry, $_SESSION['reset_user_id']]);
            
            // Verify OTP was saved
            $check = $pdo->prepare("SELECT reset_otp FROM users WHERE id = ?");
            $check->execute([$_SESSION['reset_user_id']]);
            $saved = $check->fetch();
            error_log("Resend - OTP saved in DB: " . ($saved['reset_otp'] ?? 'NULL'));
            
            if (sendPasswordResetOTP($user['email'], $user['full_name'], $otp)) {
                $success = 'New OTP sent to your email.';
            } else {
                $error = 'Failed to send OTP. Please try again.';
            }
        }
    } catch(PDOException $e) {
        error_log("Resend OTP error: " . $e->getMessage());
        $error = 'An error occurred. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP - <?php echo APP_NAME; ?></title>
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
            text-align: center;
            letter-spacing: 10px;
            font-size: 1.5rem;
            font-weight: 600;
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
        
        .resend-link {
            text-align: center;
            margin-top: 12px;
            font-size: 0.9rem;
            color: var(--text-light);
        }
        
        .resend-link a {
            color: var(--rose-dark);
            font-weight: 500;
        }
        
        .resend-link a:hover {
            text-decoration: underline;
        }
        
        .email-display {
            text-align: center;
            color: var(--rose-dark);
            font-weight: 600;
            margin-bottom: 20px;
        }
        
        .debug-box {
            background: #f8f9fa;
            padding: 15px;
            margin: 10px 0;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 13px;
            font-family: monospace;
        }
        
        .debug-box h4 {
            margin-bottom: 8px;
            color: #333;
        }
        
        .debug-box .label {
            color: #666;
        }
        
        .debug-box .value {
            color: #d48a8f;
            font-weight: bold;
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
            <h2>Verify <span>OTP</span></h2>
            <p class="subtitle">Enter the 6-digit code sent to your email.</p>
            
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
            
            <div class="email-display">
                📧 <?php echo htmlspecialchars($_SESSION['reset_email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
            </div>
            
            <form method="POST" action="" id="otpForm" novalidate>
                <div class="form-group">
                    <label for="otp">Enter OTP</label>
                    <input 
                        type="text" 
                        id="otp" 
                        name="otp" 
                        placeholder="123456"
                        maxlength="6"
                        required 
                        autocomplete="off"
                        autofocus
                    >
                </div>
                
                <button type="submit" class="btn btn-primary" id="verifyBtn">
                    <span class="spinner"></span>
                    <span class="btn-text">Verify OTP</span>
                </button>
            </form>
            
            <div class="resend-link">
                Didn't receive OTP? <a href="<?php echo SITE_URL; ?>auth/verify_otp.php?resend=true">Resend OTP</a>
            </div>
            
            <div class="switch">
                <a href="<?php echo SITE_URL; ?>auth/login.php">← Back to Login</a>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/../includes/footer.php'; ?>

    <script>
        document.getElementById('otp').addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '').slice(0, 6);
        });

        document.getElementById('otpForm').addEventListener('submit', function(e) {
            const btn = document.getElementById('verifyBtn');
            const otp = document.getElementById('otp').value.trim();
            
            if (!otp || otp.length !== 6 || !/^\d{6}$/.test(otp)) {
                e.preventDefault();
                alert('Please enter a valid 6-digit OTP');
                return;
            }
            
            btn.classList.add('loading');
            btn.disabled = true;
        });
    </script>
</body>
</html>