<?php
// test_esewa_success.php
?>
<!DOCTYPE html>
<html>
<head>
    <title>Payment Successful - Test</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; display: flex; justify-content: center; align-items: center; height: 100vh; }
        .container { max-width: 500px; background: #fff; padding: 40px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); text-align: center; }
        .icon { font-size: 60px; color: #4caf50; }
        h2 { color: #333; }
        p { color: #666; }
        .btn { display: inline-block; padding: 10px 25px; background: #4caf50; color: #fff; border: none; border-radius: 5px; text-decoration: none; }
        .btn:hover { background: #388e3c; }
    </style>
</head>
<body>
    <div class="container">
        <div class="icon">✅</div>
        <h2>Payment Successful!</h2>
        <p>Your test payment was completed successfully.</p>
        <p style="font-size: 14px; color: #999;">This is a test success page.</p>
        <br>
        <a href="test_esewa.php" class="btn">Back to Test</a>
        <a href="user/index.php" class="btn" style="background: #666;">Home</a>
    </div>
</body>
</html>