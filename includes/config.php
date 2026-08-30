<?php
// Session security settings
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Strict');
ini_set('session.use_strict_mode', 1);
ini_set('session.gc_maxlifetime', 3600);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database configuration
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'meup_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Application configuration
define('SITE_URL', 'http://localhost/meup/');
define('APP_NAME', 'MEup');

// Email Configuration (for PHPMailer)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'jastiinadangol@gmail.com');
define('SMTP_PASSWORD', 'mccpdfqohfpdfxgs'); // Replace with your app password
define('SMTP_FROM_EMAIL', 'jastiinadangol@meup.com');
define('SMTP_FROM_NAME', 'MEup');

// eSewa Configuration (TEST MODE)
define('ESEWA_MERCHANT_ID', 'EPAYTEST');
define('ESEWA_SECRET_KEY', '8gBm/:&EnhH.1/q');
define('ESEWA_TEST_URL', 'https://rc-epay.esewa.com.np/api/epay/main/v2/form');
define('ESEWA_SUCCESS_URL', SITE_URL . 'user/esewa_verify.php?status=success');
define('ESEWA_FAILURE_URL', SITE_URL . 'user/esewa_verify.php?status=failure');

// Security constants
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_TIME', 300);

try {
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true
    ];
    
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS, $options);
} catch(PDOException $e) {
    error_log("Database Connection Error: " . $e->getMessage());
    die("<h2>Database Connection Error</h2>
         <p>Please try again later. If the problem persists, contact support.</p>");
}

// ============ HELPER FUNCTIONS ============

function isLoggedIn() {
    if (!isset($_SESSION['user_id'])) return false;
    
    $fingerprint = $_SESSION['fingerprint'] ?? '';
    $current_fingerprint = md5($_SERVER['HTTP_USER_AGENT'] . $_SERVER['REMOTE_ADDR']);
    
    if ($fingerprint !== $current_fingerprint) {
        session_destroy();
        return false;
    }
    
    if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time'] > 3600)) {
        session_destroy();
        return false;
    }
    
    return true;
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function redirect($url) {
    header("Location: " . SITE_URL . ltrim($url, '/'));
    exit();
}

function escape($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

function getCartCount() {
    global $pdo;
    if (!isLoggedIn()) return 0;
    
    try {
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(quantity), 0) as total FROM cart WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $result = $stmt->fetch();
        return (int)($result['total'] ?? 0);
    } catch(PDOException $e) {
        error_log("Cart count error: " . $e->getMessage());
        return 0;
    }
}

// ============ CSRF TOKEN FUNCTIONS ============

function generateCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// ============ RATE LIMITING FUNCTIONS ============

function checkLoginAttempts($email) {
    if (!isset($_SESSION['login_attempts'])) {
        $_SESSION['login_attempts'] = [];
    }
    
    if (!isset($_SESSION['login_attempts'][$email])) {
        $_SESSION['login_attempts'][$email] = ['count' => 0, 'lockout_time' => 0];
    }
    
    $attempts = &$_SESSION['login_attempts'][$email];
    
    if ($attempts['lockout_time'] > 0 && time() < $attempts['lockout_time']) {
        return false;
    }
    
    if ($attempts['count'] >= MAX_LOGIN_ATTEMPTS) {
        $attempts['lockout_time'] = time() + LOGIN_LOCKOUT_TIME;
        return false;
    }
    
    return true;
}

function incrementLoginAttempts($email) {
    if (!isset($_SESSION['login_attempts'][$email])) {
        $_SESSION['login_attempts'][$email] = ['count' => 0, 'lockout_time' => 0];
    }
    $_SESSION['login_attempts'][$email]['count']++;
}

function resetLoginAttempts($email) {
    unset($_SESSION['login_attempts'][$email]);
}

// ============ USER MANAGEMENT FUNCTIONS ============

function getUserById($id) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    } catch(PDOException $e) {
        error_log("Get user error: " . $e->getMessage());
        return false;
    }
}

function updateLastLogin($userId) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
        return $stmt->execute([$userId]);
    } catch(PDOException $e) {
        error_log("Update last login error: " . $e->getMessage());
        return false;
    }
}

function logActivity($userId, $action, $details = '') {
    global $pdo;
    try {
        $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, details, ip_address, user_agent, created_at) 
                               VALUES (?, ?, ?, ?, ?, NOW())");
        return $stmt->execute([
            $userId, 
            $action, 
            $details, 
            $_SERVER['REMOTE_ADDR'], 
            $_SERVER['HTTP_USER_AGENT']
        ]);
    } catch(PDOException $e) {
        error_log("Activity log error: " . $e->getMessage());
        return false;
    }
}

// ============ ESEWA FUNCTIONS ============

function generateEsewaSignature($total_amount, $transaction_uuid, $product_code) {
    // Create the message string in the exact format eSewa expects
    $message = "total_amount=" . $total_amount . 
               ",transaction_uuid=" . $transaction_uuid . 
               ",product_code=" . $product_code;
    
    // Generate HMAC-SHA256 signature
    $secret = '8gBm/:&EnhH.1/q';
    $signature = hash_hmac('sha256', $message, $secret, true);
    return base64_encode($signature);
}

function generateEsewaForm($order_id, $amount) {
    $transaction_uuid = 'MEUP-' . $order_id . '-' . time();
    $product_code = ESEWA_MERCHANT_ID;
    $tax_amount = 0;
    $product_service_charge = 0;
    $product_delivery_charge = 0;
    $total_amount = number_format($amount, 2);
    $success_url = ESEWA_SUCCESS_URL;
    $failure_url = ESEWA_FAILURE_URL;
    $signed_field_names = 'total_amount,transaction_uuid,product_code';
    
    // Generate signature
    $signature = generateEsewaSignature($total_amount, $transaction_uuid, $product_code);
    
    return '
    <form action="' . ESEWA_TEST_URL . '" method="POST" id="esewaForm">
        <input type="hidden" name="amount" value="' . $total_amount . '">
        <input type="hidden" name="tax_amount" value="' . $tax_amount . '">
        <input type="hidden" name="total_amount" value="' . $total_amount . '">
        <input type="hidden" name="transaction_uuid" value="' . $transaction_uuid . '">
        <input type="hidden" name="product_code" value="' . $product_code . '">
        <input type="hidden" name="product_service_charge" value="' . $product_service_charge . '">
        <input type="hidden" name="product_delivery_charge" value="' . $product_delivery_charge . '">
        <input type="hidden" name="success_url" value="' . $success_url . '">
        <input type="hidden" name="failure_url" value="' . $failure_url . '">
        <input type="hidden" name="signed_field_names" value="' . $signed_field_names . '">
        <input type="hidden" name="signature" value="' . $signature . '">
        <button type="submit" class="btn btn-primary" style="width:100%;">Pay with eSewa</button>
    </form>
    ';
}
?>