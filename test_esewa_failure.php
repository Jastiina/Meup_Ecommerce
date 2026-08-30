<?php
// test_esewa_failure.php
?>
<!DOCTYPE html>
<html>
<head>
    <title>Payment Failed - Test</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; display: flex; justify-content: center; align-items: center; height: 100vh; }
        .container { max-width: 500px; background: #fff; padding: 40px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); text-align: center; }
        .icon { font-size: 60px; color: #f44336; }
        h2 { color: #333; }
        p { color: #666; }
        .btn { display: inline-block; padding: 10px 25px; background: #f44336; color: #fff; border: none; border-radius: 5px; text-decoration: none; }
        .btn:hover { background: #d32f2f; }
    </style>
</head>
<body>
    <div class="container">
        <div class="icon">❌</div>
        <h2>Payment Failed</h2>
        <p>Your test payment was not completed.</p>
        <p style="font-size: 14px; color: #999;">This is a test failure page.</p>
        <br>
        <a href="test_esewa.php" class="btn">Try Again</a>
    </div>
</body>
</html>