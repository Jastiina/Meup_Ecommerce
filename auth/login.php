<?php
require_once '../includes/config.php';

// Check if already logged in
if (isLoggedIn()) {
    redirect(isAdmin() ? 'admin/index.php' : 'user/index.php');
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token
    if (!isset($_POST['csrf_token']) || !verifyCsrfToken($_POST['csrf_token'])) {
        $error = 'Invalid request. Please try again.';
    } else {
        $email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
        $password = $_POST['password'] ?? '';
        $remember = isset($_POST['remember']) ? true : false;
        
        // Validate email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address';
        } elseif (empty($password)) {
            $error = 'Please enter your password';
        } elseif (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters';
        } else {
            // Check rate limiting
            if (!checkLoginAttempts($email)) {
                $error = 'Too many login attempts. Please try again in 5 minutes.';
            } else {
                // Add artificial delay to prevent timing attacks
                sleep(1);
                
                try {
                    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1");
                    $stmt->execute([$email]);
                    $user = $stmt->fetch();
                    
                    // ========== DEBUG CODE START ==========
                    if ($user) {
                        error_log("=== LOGIN DEBUG ===");
                        error_log("Login attempt - User found: " . $user['email']);
                        error_log("User role: " . $user['role']);
                        error_log("User is_active: " . $user['is_active']);
                        error_log("User full_name: " . $user['full_name']);
                        
                        $test_password = 'admin123';
                        $verify = password_verify($test_password, $user['password']);
                        error_log("Password 'admin123' verification: " . ($verify ? 'SUCCESS' : 'FAILED'));
                        error_log("Password entered: " . $password);
                        $verify_entered = password_verify($password, $user['password']);
                        error_log("Entered password verification: " . ($verify_entered ? 'SUCCESS' : 'FAILED'));
                    } else {
                        error_log("=== LOGIN DEBUG ===");
                        error_log("User NOT found with is_active=1 for email: " . $email);
                        
                        $stmt2 = $pdo->prepare("SELECT * FROM users WHERE email = ?");
                        $stmt2->execute([$email]);
                        $user_check = $stmt2->fetch();
                        if ($user_check) {
                            error_log("User exists but is_active = " . $user_check['is_active']);
                            $error = 'Account is inactive. Please contact support.';
                        } else {
                            error_log("User does not exist in database");
                            $error = 'Invalid email or password';
                        }
                    }
                    // ========== DEBUG CODE END ==========
                    
                    if (!$user) {
                        // Already handled above
                    } elseif ($user && password_verify($password, $user['password'])) {
                        // Reset login attempts
                        resetLoginAttempts($email);
                        
                        // Regenerate session ID
                        session_regenerate_id(true);
                        
                        // Set session variables
                        $_SESSION['user_id'] = (int)$user['id'];
                        $_SESSION['user_name'] = $user['full_name'];
                        $_SESSION['role'] = $user['role'];
                        $_SESSION['login_time'] = time();
                        $_SESSION['fingerprint'] = md5($_SERVER['HTTP_USER_AGENT'] . $_SERVER['REMOTE_ADDR']);
                        
                        error_log("Session set - Role: " . $_SESSION['role']);
                        error_log("Session set - User ID: " . $_SESSION['user_id']);
                        
                        // Update last login
                        updateLastLogin($user['id']);
                        
                        // Log login activity
                        logActivity($user['id'], 'Login', 'User logged in successfully');
                        
                        // Handle remember me
                        if ($remember) {
                            $token = bin2hex(random_bytes(32));
                            $expires = time() + (30 * 24 * 60 * 60);
                            setcookie('remember_token', $token, $expires, '/', '', false, true);
                            $stmt = $pdo->prepare("UPDATE users SET remember_token = ?, token_expiry = DATE_ADD(NOW(), INTERVAL 30 DAY) WHERE id = ?");
                            $stmt->execute([password_hash($token, PASSWORD_DEFAULT), $user['id']]);
                        }
                        
                        // Redirect based on role
                        if ($user['role'] === 'admin') {
                            error_log("Redirecting to admin/index.php");
                            redirect('admin/index.php');
                        } else {
                            error_log("Redirecting to user/index.php");
                            redirect('user/index.php');
                        }
                    } else {
                        incrementLoginAttempts($email);
                        $error = 'Invalid email or password';
                        logActivity(0, 'Failed Login', "Email: $email");
                        error_log("Login FAILED for email: " . $email . " - Password verification failed");
                    }
                } catch(PDOException $e) {
                    error_log("Login error: " . $e->getMessage());
                    $error = 'An error occurred. Please try again later.';
                }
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
    <title>Login - <?php echo APP_NAME; ?></title>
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
        
        .auth-form .form-options {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 20px 0 24px;
            flex-wrap: wrap;
            gap: 12px;
        }
        
        .auth-form .form-options label {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.9rem;
            color: var(--text-light);
            cursor: pointer;
        }
        
        .auth-form .form-options label input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: var(--rose-dark);
            cursor: pointer;
        }
        
        .auth-form .form-options a {
            color: var(--rose-dark);
            font-size: 0.9rem;
            font-weight: 500;
        }
        
        .auth-form .form-options a:hover {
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
        
        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
            border-left: 4px solid #0c5460;
        }
        
        @media (max-width: 480px) {
            .auth-form {
                padding: 28px 20px;
            }
            
            .auth-form .form-options {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>

    <div class="auth-wrapper">
        <div class="auth-form">
            <h2>Welcome to <span>MEup</span></h2>
            <p class="subtitle">Login to your account</p>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <?php echo escape($error); ?>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['registered']) && $_GET['registered'] === 'success'): ?>
                <div class="alert alert-success">
                    Registration successful! Please login.
                </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['logout']) && $_GET['logout'] === 'success'): ?>
                <div class="alert alert-info">
                    You have been logged out successfully.
                </div>
            <?php endif; ?>

            <!-- ===== ADD THIS SECTION - Password Reset Success Message ===== -->
            <?php if (isset($_GET['password_reset']) && $_GET['password_reset'] === 'success'): ?>
                <div class="alert alert-success">
                    Password reset successfully! Please login with your new password.
                </div>
            <?php endif; ?>
            <!-- ===== END OF ADDED SECTION ===== -->
            
            <form method="POST" action="<?php echo SITE_URL; ?>auth/login.php" id="loginForm" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo escape($csrf_token); ?>">
                
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        value="<?php echo escape($email); ?>"
                        placeholder="Enter your email"
                        required 
                        autocomplete="email"
                        autofocus
                    >
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="password-wrapper">
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            placeholder="Enter your password"
                            required 
                            autocomplete="current-password"
                            minlength="8"
                        >
                        <button type="button" class="password-toggle" onclick="togglePassword()" aria-label="Toggle password visibility">
                            Show
                        </button>
                    </div>
                </div>
                
                <div class="form-options">
                    <label>
                        <input type="checkbox" name="remember" id="remember">
                        Remember me
                    </label>
                    <a href="<?php echo SITE_URL; ?>auth/forgot_password.php">Forgot password?</a>
                </div>
                
                <button type="submit" class="btn btn-primary" id="loginBtn">
                    <span class="spinner"></span>
                    <span class="btn-text">Login</span>
                </button>
            </form>
            
            <div class="switch">
                Don't have an account? <a href="<?php echo SITE_URL; ?>auth/register.php">Register here</a>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>

    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleBtn = document.querySelector('.password-toggle');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleBtn.textContent = 'Hide';
            } else {
                passwordInput.type = 'password';
                toggleBtn.textContent = 'Show';
            }
        }

        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const btn = document.getElementById('loginBtn');
            
            const email = document.getElementById('email').value.trim();
            if (!email || !email.includes('@')) {
                e.preventDefault();
                showAlert('Please enter a valid email address', 'error');
                return;
            }
            
            const password = document.getElementById('password').value;
            if (!password || password.length < 8) {
                e.preventDefault();
                showAlert('Password must be at least 8 characters', 'error');
                return;
            }
            
            btn.classList.add('loading');
            btn.disabled = true;
        });

        function showAlert(message, type = 'error') {
            const existingAlert = document.querySelector('.alert');
            if (existingAlert) {
                existingAlert.remove();
            }
            
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type}`;
            alertDiv.textContent = message;
            
            const form = document.getElementById('loginForm');
            form.parentNode.insertBefore(alertDiv, form);
            
            setTimeout(() => {
                alertDiv.style.opacity = '0';
                alertDiv.style.transition = 'opacity 0.3s';
                setTimeout(() => alertDiv.remove(), 300);
            }, 5000);
        }
    </script>
</body>
</html>