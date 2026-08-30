<?php
// test_debug.php - Run this to debug the forgot password system

echo "<h2>🔍 MEup Debug - Forgot Password System</h2>";

// 1. Check PHPMailer files
echo "<h3>1. Checking PHPMailer Files:</h3>";
$phpmailer_files = [
    'PHPMailer/Exception.php',
    'PHPMailer/PHPMailer.php',
    'PHPMailer/SMTP.php'
];

foreach ($phpmailer_files as $file) {
    $path = __DIR__ . '/' . $file;
    if (file_exists($path)) {
        echo "<p style='color:green;'>✅ " . $file . " exists</p>";
    } else {
        echo "<p style='color:red;'>❌ " . $file . " NOT found at: " . $path . "</p>";
    }
}

// 2. Check includes
echo "<h3>2. Checking Include Files:</h3>";
$includes = [
    'includes/config.php',
    'includes/email.php',
    'includes/header.php',
    'includes/footer.php'
];

foreach ($includes as $file) {
    $path = __DIR__ . '/' . $file;
    if (file_exists($path)) {
        echo "<p style='color:green;'>✅ " . $file . " exists</p>";
    } else {
        echo "<p style='color:red;'>❌ " . $file . " NOT found at: " . $path . "</p>";
    }
}

// 3. Test database connection
echo "<h3>3. Testing Database:</h3>";
try {
    require_once 'includes/config.php';
    $stmt = $pdo->query("SELECT 1");
    echo "<p style='color:green;'>✅ Database connected successfully</p>";
} catch (Exception $e) {
    echo "<p style='color:red;'>❌ Database error: " . $e->getMessage() . "</p>";
}

// 4. Check users table
echo "<h3>4. Checking Users Table:</h3>";
try {
    $stmt = $pdo->query("SELECT id, email, full_name, is_active FROM users LIMIT 5");
    echo "<p style='color:green;'>✅ Users table exists</p>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>ID</th><th>Email</th><th>Name</th><th>Active</th></tr>";
    while ($row = $stmt->fetch()) {
        echo "<tr>";
        echo "<td>" . $row['id'] . "</td>";
        echo "<td>" . $row['email'] . "</td>";
        echo "<td>" . $row['full_name'] . "</td>";
        echo "<td>" . ($row['is_active'] ? '✅' : '❌') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} catch (Exception $e) {
    echo "<p style='color:red;'>❌ Error: " . $e->getMessage() . "</p>";
}

// 5. Check OTP columns
echo "<h3>5. Checking OTP Columns:</h3>";
try {
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'reset_otp'");
    if ($stmt->fetch()) {
        echo "<p style='color:green;'>✅ reset_otp column exists</p>";
    } else {
        echo "<p style='color:orange;'>⚠️ reset_otp column missing - Run SQL to add it</p>";
        echo "<pre style='background:#f0f0f0;padding:10px;'>";
        echo "ALTER TABLE users ADD COLUMN reset_otp VARCHAR(10) NULL;";
        echo "ALTER TABLE users ADD COLUMN reset_otp_expiry DATETIME NULL;";
        echo "</pre>";
    }
} catch (Exception $e) {
    echo "<p style='color:red;'>❌ Error: " . $e->getMessage() . "</p>";
}

// 6. Test email function
echo "<h3>6. Testing Email Function:</h3>";
try {
    require_once 'includes/email.php';
    echo "<p style='color:green;'>✅ Email helper loaded</p>";
    
    // Test with your email
    $test_email = 'your-email@gmail.com'; // Change to your email
    $test_result = sendPasswordResetOTP($test_email, 'Test User', '123456');
    
    if ($test_result) {
        echo "<p style='color:green;'>✅ Test email sent successfully to " . $test_email . "</p>";
    } else {
        echo "<p style='color:red;'>❌ Test email failed - Check your Gmail password/app password</p>";
    }
} catch (Exception $e) {
    echo "<p style='color:red;'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<h3>7. PHPMailer Error Log:</h3>";
$log_file = ini_get('error_log');
if ($log_file && file_exists($log_file)) {
    echo "<p>Error log location: " . $log_file . "</p>";
    echo "<pre style='background:#f0f0f0;padding:10px;max-height:200px;overflow:auto;'>";
    $lines = file($log_file);
    $last_lines = array_slice($lines, -20);
    echo implode('', $last_lines);
    echo "</pre>";
} else {
    echo "<p>No error log found or error log is disabled.</p>";
}
?>