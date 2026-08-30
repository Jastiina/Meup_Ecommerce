<?php
require_once '../includes/config.php';

if (!isLoggedIn() || isAdmin()) {
    redirect('auth/login.php');
}

$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Check current password if changing
    if (!empty($current_password)) {
        if (!password_verify($current_password, $user['password'])) {
            $error = 'Current password is incorrect';
        } elseif (!empty($new_password) && $new_password !== $confirm_password) {
            $error = 'New passwords do not match';
        } elseif (!empty($new_password) && strlen($new_password) < 6) {
            $error = 'New password must be at least 6 characters';
        }
    }
    
    if (!isset($error)) {
        $sql = "UPDATE users SET full_name = ?, email = ?";
        $params = [$full_name, $email];
        
        if (!empty($new_password)) {
            $sql .= ", password = ?";
            $params[] = password_hash($new_password, PASSWORD_DEFAULT);
        }
        
        $sql .= " WHERE id = ?";
        $params[] = $user_id;
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        $_SESSION['user_name'] = $full_name;
        $success = "Profile updated successfully!";
        
        // Refresh user data
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();
    }
}
?>
<?php include '../includes/header.php'; ?>
<div class="container">
    <div class="panel-header">
        <h2>My Profile</h2>
        <a href="index.php" class="btn btn-outline btn-sm">← Dashboard</a>
    </div>
    
    <div style="max-width: 600px; margin: 0 auto; background: white; padding: 32px; border-radius: 16px; box-shadow: var(--shadow);">
        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <label>Full Name *</label>
            <input type="text" name="full_name" value="<?php echo escape($user['full_name']); ?>" required>
            
            <label>Email *</label>
            <input type="email" name="email" value="<?php echo escape($user['email']); ?>" required>
            
            <hr style="margin: 24px 0; border-color: #f0e8e2;">
            <h4>Change Password (optional)</h4>