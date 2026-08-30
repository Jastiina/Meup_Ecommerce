<?php
require_once __DIR__ . '/../includes/config.php';

// Check if user is verified
if (!isset($_SESSION['reset_verified']) || $_SESSION['reset_verified'] !== true) {
    header("Location: " . SITE_URL . "auth/login.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($password)) {
        $error = 'Please enter a password';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } else {
        try {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $pdo->prepare("UPDATE users SET password = ?, reset_otp = NULL, reset_otp_expiry = NULL WHERE id = ?");
            $stmt->execute([$hashed, $_SESSION['reset_user_id']]);
            
            // Clear session
            unset($_SESSION['reset_verified']);
            unset($_SESSION['reset_user_id']);
            unset($_SESSION['reset_email']);
            unset($_SESSION['reset_user_name']);
            
            $success = 'Password reset successfully!';
            
            header("Refresh: 2; url=" . SITE_URL . "auth/login.php?password_reset=success");
            exit();
            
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
    <title>Reset Password - <?php echo APP_NAME; ?></title>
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
        
        .auth-form .form-group .password-wrapper {
            position: relative;
        }
        
        .auth-form .form-group .password-toggle {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #999;
            background: none;
            border: none;
            font-size: 0.9rem;
            transition: var(--transition);
            padding: 4px 8px;
        }
        
        .auth-form .form-group .password-toggle:hover {
            color: var(--text);
        }
        
        .auth-form .form-group .field-hint {
            font-size: 0.8rem;
            color: var(--text-light);
            margin-top: 4px;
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
        
        .password-strength {
            margin-top: 6px;
            font-size: 0.8rem;
        }
        
        .password-strength .strength-bar {
            height: 4px;
            background: #e0d6d0;
            border-radius: 4px;
            margin-top: 4px;
            overflow: hidden;
        }
        
        .password-strength .strength-bar .bar {
            height: 100%;
            width: 0;
            transition: width 0.3s ease, background 0.3s ease;
            border-radius: 4px;
        }
        
        .password-strength .strength-text {
            margin-top: 4px;
            display: block;
        }
        
        .strength-weak .bar { background: #e74c3c; width: 25%; }
        .strength-medium .bar { background: #f39c12; width: 50%; }
        .strength-strong .bar { background: #2ecc71; width: 75%; }
        .strength-very-strong .bar { background: #27ae60; width: 100%; }
        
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
            <h2>Reset <span>Password</span></h2>
            <p class="subtitle">Create a new password for your account.</p>
            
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
            
            <?php if (isset($_SESSION['reset_user_name'])): ?>
                <div style="text-align:center;color:var(--text-light);margin-bottom:20px;">
                    Hi, <strong><?php echo htmlspecialchars($_SESSION['reset_user_name'], ENT_QUOTES, 'UTF-8'); ?></strong>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" id="resetForm" novalidate>
                <div class="form-group">
                    <label for="password">New Password <span class="required">*</span></label>
                    <div class="password-wrapper">
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            placeholder="Enter new password"
                            required 
                            autocomplete="new-password"
                            minlength="8"
                        >
                        <button type="button" class="password-toggle" onclick="togglePassword('password')">
                            Show
                        </button>
                    </div>
                    <div class="password-strength">
                        <div class="strength-bar">
                            <div class="bar" id="strengthBar"></div>
                        </div>
                        <span class="strength-text" id="strengthText">Password strength</span>
                    </div>
                    <div class="field-hint">Must be at least 8 characters with letters and numbers</div>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm Password <span class="required">*</span></label>
                    <div class="password-wrapper">
                        <input 
                            type="password" 
                            id="confirm_password" 
                            name="confirm_password" 
                            placeholder="Confirm new password"
                            required 
                            autocomplete="new-password"
                            minlength="8"
                        >
                        <button type="button" class="password-toggle" onclick="togglePassword('confirm_password')">
                            Show
                        </button>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary" id="resetBtn">
                    <span class="spinner"></span>
                    <span class="btn-text">Reset Password</span>
                </button>
            </form>
            
            <div class="switch">
                <a href="<?php echo SITE_URL; ?>auth/login.php">← Back to Login</a>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/../includes/footer.php'; ?>

    <script>
        function togglePassword(fieldId) {
            const input = document.getElementById(fieldId);
            const toggleBtn = input.parentElement.querySelector('.password-toggle');
            
            if (input.type === 'password') {
                input.type = 'text';
                toggleBtn.textContent = 'Hide';
            } else {
                input.type = 'password';
                toggleBtn.textContent = 'Show';
            }
        }

        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;
            const strengthBar = document.getElementById('strengthBar');
            const strengthText = document.getElementById('strengthText');
            
            let strength = 0;
            let message = '';
            
            if (password.length >= 8) strength++;
            if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength++;
            if (password.match(/\d/)) strength++;
            if (password.match(/[^a-zA-Z\d]/)) strength++;
            
            if (password.length === 0) {
                strengthBar.style.width = '0';
                strengthText.textContent = 'Password strength';
                document.querySelector('.password-strength').className = 'password-strength';
                return;
            }
            
            if (strength <= 1) {
                document.querySelector('.password-strength').className = 'password-strength strength-weak';
                message = 'Weak';
            } else if (strength === 2) {
                document.querySelector('.password-strength').className = 'password-strength strength-medium';
                message = 'Medium';
            } else if (strength === 3) {
                document.querySelector('.password-strength').className = 'password-strength strength-strong';
                message = 'Strong';
            } else {
                document.querySelector('.password-strength').className = 'password-strength strength-very-strong';
                message = 'Very Strong';
            }
            
            strengthText.textContent = 'Strength: ' + message;
        });

        document.getElementById('confirm_password').addEventListener('input', function() {
            const password = document.getElementById('password').value;
            if (this.value !== password) {
                this.style.borderColor = '#e74c3c';
            } else {
                this.style.borderColor = '#2ecc71';
            }
        });

        document.getElementById('resetForm').addEventListener('submit', function(e) {
            const btn = document.getElementById('resetBtn');
            const password = document.getElementById('password').value;
            const confirm = document.getElementById('confirm_password').value;
            
            if (!password || password.length < 8) {
                e.preventDefault();
                alert('Password must be at least 8 characters');
                return;
            }
            
            if (password !== confirm) {
                e.preventDefault();
                alert('Passwords do not match');
                return;
            }
            
            btn.classList.add('loading');
            btn.disabled = true;
        });
    </script>
</body>
</html>