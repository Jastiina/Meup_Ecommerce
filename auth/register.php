<?php
require_once __DIR__ . '/../includes/config.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect('user/index.php');
}

$error = '';
$success = '';
$full_name = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !verifyCsrfToken($_POST['csrf_token'])) {
        $error = 'Invalid request. Please try again.';
    } else {
        $full_name = trim($_POST['full_name'] ?? '');
        $email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        $terms = isset($_POST['terms']) ? true : false;
        
        // Validation
        if (empty($full_name)) {
            $error = 'Please enter your full name';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address';
        } elseif (empty($password)) {
            $error = 'Please enter a password';
        } elseif (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters';
        } elseif ($password !== $confirm_password) {
            $error = 'Passwords do not match';
        } elseif (!$terms) {
            $error = 'You must agree to the Terms and Conditions';
        } else {
            try {
                // Check if email exists
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    $error = 'Email already registered';
                } else {
                    // Hash password and insert user
                    $hashed = password_hash($password, PASSWORD_DEFAULT);
                    
                    // Check what columns exist in your users table
                    $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password, role, is_active, created_at) 
                                           VALUES (?, ?, ?, 'user', 1, NOW())");
                    $result = $stmt->execute([$full_name, $email, $hashed]);
                    
                    if ($result) {
                        $success = 'Registration successful! You can now login.';
                        
                        // Log registration
                        logActivity(0, 'Registration', "New user registered: $email");
                        
                        // Clear form
                        $full_name = '';
                        $email = '';
                        
                        // Redirect to login after 2 seconds
                        header("Refresh: 2; url=" . SITE_URL . "auth/login.php?registered=success");
                        exit();
                    } else {
                        $error = 'Registration failed. Please try again.';
                    }
                }
            } catch(PDOException $e) {
                error_log("Registration error: " . $e->getMessage());
                $error = 'An error occurred: ' . $e->getMessage();
            }
        }
    }
}

// Generate CSRF token
$csrf_token = generateCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - <?php echo APP_NAME; ?></title>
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
            margin-bottom: 18px;
        }
        
        .auth-form .form-group label {
            display: block;
            font-weight: 600;
            font-size: 0.9rem;
            margin-bottom: 6px;
            color: var(--text);
        }
        
        .auth-form .form-group label .required {
            color: #e74c3c;
            margin-left: 2px;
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
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #999;
            background: none;
            border: none;
            font-size: 0.85rem;
            padding: 4px 8px;
            font-weight: 500;
            transition: var(--transition);
        }
        
        .auth-form .form-group .password-toggle:hover {
            color: var(--text);
        }
        
        .auth-form .password-strength {
            margin-top: 6px;
            font-size: 0.8rem;
        }
        
        .auth-form .password-strength .strength-bar {
            height: 4px;
            background: #e0d6d0;
            border-radius: 4px;
            margin-top: 4px;
            overflow: hidden;
        }
        
        .auth-form .password-strength .strength-bar .bar {
            height: 100%;
            width: 0;
            transition: width 0.3s ease, background 0.3s ease;
            border-radius: 4px;
        }
        
        .auth-form .password-strength .strength-text {
            margin-top: 4px;
            display: block;
        }
        
        .auth-form .form-group .field-hint {
            font-size: 0.8rem;
            color: var(--text-light);
            margin-top: 4px;
        }
        
        .auth-form .form-group .field-error {
            font-size: 0.8rem;
            color: #e74c3c;
            margin-top: 4px;
            display: none;
        }
        
        .auth-form .form-group .field-error.show {
            display: block;
        }
        
        .auth-form .terms-group {
            margin: 20px 0 24px;
        }
        
        .auth-form .terms-group label {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            font-size: 0.9rem;
            color: var(--text-light);
            cursor: pointer;
            line-height: 1.5;
        }
        
        .auth-form .terms-group label input[type="checkbox"] {
            width: 18px;
            height: 18px;
            min-width: 18px;
            accent-color: var(--rose-dark);
            cursor: pointer;
            margin-top: 2px;
        }
        
        .auth-form .terms-group label a {
            color: var(--rose-dark);
            font-weight: 500;
        }
        
        .auth-form .terms-group label a:hover {
            text-decoration: underline;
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
            <h2>Create <span>Account</span></h2>
            <p class="subtitle">Join the MEup community today</p>
            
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
            
            <form method="POST" action="<?php echo SITE_URL; ?>auth/register.php" id="registerForm" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                
                <div class="form-group">
                    <label for="full_name">Full Name <span class="required">*</span></label>
                    <input 
                        type="text" 
                        id="full_name" 
                        name="full_name" 
                        value="<?php echo htmlspecialchars($full_name, ENT_QUOTES, 'UTF-8'); ?>"
                        placeholder="Enter your full name"
                        required 
                        autocomplete="name"
                        autofocus
                    >
                    <div class="field-error" id="nameError">Please enter your full name</div>
                </div>
                
                <div class="form-group">
                    <label for="email">Email Address <span class="required">*</span></label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>"
                        placeholder="Enter your email"
                        required 
                        autocomplete="email"
                    >
                    <div class="field-error" id="emailError">Please enter a valid email address</div>
                </div>
                
                <div class="form-group">
                    <label for="password">Password <span class="required">*</span></label>
                    <div class="password-wrapper">
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            placeholder="Enter your password"
                            required 
                            autocomplete="new-password"
                            minlength="8"
                        >
                        <button type="button" class="password-toggle" id="togglePassword" aria-label="Toggle password visibility">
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
                    <div class="field-error" id="passwordError">Password must be at least 8 characters</div>
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm Password <span class="required">*</span></label>
                    <div class="password-wrapper">
                        <input 
                            type="password" 
                            id="confirm_password" 
                            name="confirm_password" 
                            placeholder="Confirm your password"
                            required 
                            autocomplete="new-password"
                        >
                        <button type="button" class="password-toggle" id="toggleConfirmPassword" aria-label="Toggle password visibility">
                            Show
                        </button>
                    </div>
                    <div class="field-error" id="confirmError">Passwords do not match</div>
                </div>
                
                <div class="terms-group">
                    <label>
                        <input type="checkbox" name="terms" id="terms" required>
                        I agree to the <a href="<?php echo SITE_URL; ?>terms.php" target="_blank">Terms and Conditions</a> and <a href="<?php echo SITE_URL; ?>privacy.php" target="_blank">Privacy Policy</a>
                    </label>
                    <div class="field-error" id="termsError">You must agree to the terms</div>
                </div>
                
                <button type="submit" class="btn btn-primary" id="registerBtn">
                    <span class="spinner"></span>
                    <span class="btn-text">Create Account</span>
                </button>
            </form>
            
            <div class="switch">
                Already have an account? <a href="<?php echo SITE_URL; ?>auth/login.php">Login here</a>
            </div>
        </div>
    </div>
    
    <?php include __DIR__ . '/../includes/footer.php'; ?>
    
    <script>
        // Toggle password visibility
        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                this.textContent = 'Hide';
            } else {
                passwordInput.type = 'password';
                this.textContent = 'Show';
            }
        });

        document.getElementById('toggleConfirmPassword').addEventListener('click', function() {
            const confirmInput = document.getElementById('confirm_password');
            if (confirmInput.type === 'password') {
                confirmInput.type = 'text';
                this.textContent = 'Hide';
            } else {
                confirmInput.type = 'password';
                this.textContent = 'Show';
            }
        });

        // Password strength checker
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

        // Form validation
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const btn = document.getElementById('registerBtn');
            let isValid = true;
            
            // Validate name
            const name = document.getElementById('full_name');
            if (name.value.trim().length < 2) {
                name.classList.add('error');
                document.getElementById('nameError').classList.add('show');
                isValid = false;
            }
            
            // Validate email
            const email = document.getElementById('email');
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email.value)) {
                email.classList.add('error');
                document.getElementById('emailError').classList.add('show');
                isValid = false;
            }
            
            // Validate password
            const password = document.getElementById('password');
            if (password.value.length < 8) {
                password.classList.add('error');
                document.getElementById('passwordError').classList.add('show');
                isValid = false;
            }
            
            // Validate confirm password
            const confirm = document.getElementById('confirm_password');
            if (confirm.value !== password.value) {
                confirm.classList.add('error');
                document.getElementById('confirmError').classList.add('show');
                isValid = false;
            }
            
            // Validate terms
            const terms = document.getElementById('terms');
            if (!terms.checked) {
                document.getElementById('termsError').classList.add('show');
                isValid = false;
            }
            
            if (!isValid) {
                e.preventDefault();
                const firstError = document.querySelector('.form-group input.error');
                if (firstError) {
                    firstError.focus();
                }
                return false;
            }
            
            btn.classList.add('loading');
            btn.disabled = true;
        });
    </script>
</body>
</html>