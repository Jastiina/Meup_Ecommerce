<?php
require_once __DIR__ . '/../includes/config.php';

// Set headers for JSON response
header('Content-Type: application/json');
date_default_timezone_set('Asia/Kathmandu');

// Get email from POST request
$email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);

// Validate email
if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(["status" => "error", "message" => "Email is required"]);
    exit;
}

try {
    // Check if user exists
    $stmt = $pdo->prepare("SELECT id, full_name, email FROM users WHERE email = ? AND is_active = 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if (!$user) {
        echo json_encode(["status" => "error", "message" => "Email not found"]);
        exit;
    }
    
    // Generate 6-digit OTP
    $otp = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
    $expiry = date("Y-m-d H:i:s", strtotime("+10 minutes"));
    
    // Save OTP to database
    $stmt = $pdo->prepare("UPDATE users SET reset_otp = ?, reset_otp_expiry = ? WHERE id = ?");
    $stmt->execute([$otp, $expiry, $user['id']]);
    
    // Store in session for verification
    $_SESSION['reset_email'] = $user['email'];
    $_SESSION['reset_user_id'] = $user['id'];
    
    // Send OTP Email using PHPMailer
    require_once __DIR__ . '/../includes/email.php';
    
    if (sendPasswordResetOTP($user['email'], $user['full_name'], $otp)) {
        echo json_encode([
            "status" => "success", 
            "message" => "OTP sent to your email",
            "email" => $user['email']
        ]);
    } else {
        echo json_encode(["status" => "error", "message" => "Failed to send OTP. Please try again."]);
    }
    
} catch(PDOException $e) {
    error_log("AJAX OTP error: " . $e->getMessage());
    echo json_encode(["status" => "error", "message" => "Database error. Please try again."]);
} catch(Exception $e) {
    error_log("AJAX OTP error: " . $e->getMessage());
    echo json_encode(["status" => "error", "message" => "An error occurred. Please try again."]);
}
?>