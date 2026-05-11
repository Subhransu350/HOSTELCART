<?php
require_once 'includes/config.php';
$pageTitle = 'Login';
if (isLoggedIn()) redirect('index.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($conn, $_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    $user = $conn->query("SELECT * FROM users WHERE email='$email'")->fetch_assoc();
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['name'] = $user['name'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['room'] = $user['room_number'];
        redirect($user['role'] === 'admin' ? 'admin/dashboard.php' : 'index.php');
    } else {
        $error = 'Invalid email or password';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | HostelCart</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/hostel_cart/css/style.css">
</head>
<body>
<div class="auth-page">
    <div class="auth-card">
        <div class="auth-logo">
            <div class="emoji">🛒</div>
            <h1>Welcome Back!</h1>
            <p>Login to your HostelCart account</p>
        </div>
        
        <?php if($error): ?>
        <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" placeholder="your@email.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="••••••••" required>
            </div>
            <button type="submit" class="form-submit">
                <i class="fas fa-sign-in-alt"></i> Login to HostelCart
            </button>
        </form>

        <div style="margin-top:20px; padding:14px; background:var(--bg); border-radius:12px; font-size:0.82rem; color:var(--text-muted);">
            <strong>Demo accounts:</strong><br>
            Student: rahul@student.com / student123<br>
            Admin: admin@hostel.com / admin123
        </div>

        <div class="auth-link">
            Don't have an account? <a href="register.php">Sign up free</a>
        </div>
    </div>
</div>
</body>
</html>
