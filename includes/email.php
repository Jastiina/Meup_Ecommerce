<?php
// includes/email.php - REAL EMAIL MODE with PHPMailer

// Include PHPMailer files
require_once __DIR__ . '/../PHPMailer/Exception.php';
require_once __DIR__ . '/../PHPMailer/PHPMailer.php';
require_once __DIR__ . '/../PHPMailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function sendPasswordResetOTP($email, $fullName, $otp) {
    $mail = new PHPMailer(true);

    try {
        // Server settings
        $mail->SMTPDebug = 0; // Set to 2 for debugging
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'jastiinadangol@gmail.com'; // Your Gmail
        $mail->Password   = 'mccpdfqohfpdfxgs'; // YOUR APP PASSWORD HERE
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        // Recipients
        $mail->setFrom('jastiinadangol@gmail.com', 'MEup');
        $mail->addAddress($email);

        // Content
        $mail->isHTML(true);
        $mail->Subject = 'Password Reset OTP - MEup';
        
        $mail->Body = '
        <html>
        <head>
            <title>Password Reset OTP</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 500px; margin: 0 auto; padding: 20px; }
                .header { background: #d48a8f; color: #fff; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
                .content { background: #fff; padding: 30px; border: 1px solid #e0d6d0; border-radius: 0 0 10px 10px; }
                .otp-box { background: #f5f5f5; padding: 20px; text-align: center; font-size: 2rem; font-weight: 700; letter-spacing: 10px; border-radius: 10px; margin: 20px 0; color: #d48a8f; }
                .footer { text-align: center; margin-top: 20px; color: #999; font-size: 0.85rem; }
                .warning { color: #e74c3c; font-size: 0.9rem; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h2>Password Reset OTP</h2>
                </div>
                <div class="content">
                    <p>Hello <strong>' . htmlspecialchars($fullName) . '</strong>,</p>
                    <p>You requested to reset your password. Use the OTP below:</p>
                    <div class="otp-box">' . $otp . '</div>
                    <p><strong>This OTP will expire in 10 minutes.</strong></p>
                    <p class="warning">If you did not request this, please ignore this email.</p>
                </div>
                <div class="footer">
                    <p>&copy; ' . date('Y') . ' MEup. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
        ';
        
        $mail->AltBody = "Password Reset OTP\n\n";
        $mail->AltBody .= "Hello " . $fullName . ",\n\n";
        $mail->AltBody .= "Your OTP is: " . $otp . "\n\n";
        $mail->AltBody .= "This OTP will expire in 10 minutes.\n\n";
        $mail->AltBody .= "If you did not request this, please ignore this email.";

        $mail->send();
        return true;

    } catch (Exception $e) {
        error_log("Mailer Error: " . $mail->ErrorInfo);
        return false;
    }
}
?>