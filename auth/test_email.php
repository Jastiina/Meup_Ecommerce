<?php
// test_email.php
require_once 'includes/config.php';
require_once 'includes/email.php';

// Test with your email
$test_email = 'jastiinadangol@gmail.com'; // Change to your email
$test_name = 'Test User';
$test_otp = '123456';

echo "<h2>Testing Email Sending</h2>";
echo "<p>Sending test email to: " . $test_email . "</p>";

$result = sendPasswordResetOTP($test_email, $test_name, $test_otp);

if ($result) {
    echo "<p style='color:green;'>✅ Email sent successfully! Check your inbox.</p>";
} else {
    echo "<p style='color:red;'>❌ Email failed to send. Check error logs.</p>";
}
?>