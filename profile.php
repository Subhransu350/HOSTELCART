<?php
require_once 'includes/config.php';
$pageTitle = 'Profile';
if (!isLoggedIn()) redirect('login.php');

$user_id = $_SESSION['user_id'];
$user = $conn->query("SELECT * FROM users WHERE id=$user_id")->fetch_assoc();
$wallet = getWalletBalance($conn, $user_id);
$orderCount = $conn->query("SELECT COUNT(*) as c FROM orders WHERE user_id=$user_id")->fetch_assoc()['c'];
$totalSpent = $conn->query("SELECT COALESCE(SUM(total_amount),0) as s FROM orders WHERE user_id=$user_id AND status='delivered'")->fetch_assoc()['s'];

$msg = $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'profile') {
        $name = sanitize($conn, $_POST['name']);
        $phone = sanitize($conn, $_POST['phone']);
        $room = sanitize($conn, $_POST['room_number']);
        $conn->query("UPDATE users SET name='$name', phone='$phone', room_number='$room' WHERE id=$user_id");
        $_SESSION['name'] = $name;
        $_SESSION['room'] = $room;
        $msg = 'Profile updated!';
        $user = $conn->query("SELECT * FROM users WHERE id=$user_id")->fetch_assoc();
    } elseif ($action === 'wallet') {
        $amount = (float)($_POST['amount'] ?? 0);
        if ($amount >= 10 && $amount <= 5000) {
            $conn->query("UPDATE wallet SET balance = balance + $amount WHERE user_id=$user_id");
            $wallet = getWalletBalance($conn, $user_id);
            $msg = formatPrice($amount) . ' added to your wallet!';
        } else {
            $err = 'Enter amount between ₹10 and ₹5000';
        }
    } elseif ($action === 'password') {
        $old = $_POST['old_password'];
        $new = $_POST['new_password'];
        if (password_verify($old, $user['password'])) {
            if (strlen($new) >= 6) {
                $hash = password_hash($new, PASSWORD_DEFAULT);
                $conn->query("UPDATE users SET password='$hash' WHERE id=$user_id");
                $msg = 'Password changed!';
            } else $err = 'New password must be 6+ chars';
        } else $err = 'Wrong current password';
    }
}
?>
<?php include 'includes/header.php'; ?>
<div class="page-header">
    <div class="container">
        <h1>👤 My Profile</h1>
        <p>Manage your account settings</p>
    </div>
</div>
<div class="container">
    <?php if($msg): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $msg ?></div><?php endif; ?>
    <?php if($err): ?><div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= $err ?></div><?php endif; ?>
    
    <div class="profile-layout">
        <!-- Sidebar -->
        <div>
            <div class="profile-card">
                <div class="profile-avatar"><?= strtoupper(substr($user['name'], 0, 1)) ?></div>
                <div class="profile-name"><?= htmlspecialchars($user['name']) ?></div>
                <div class="profile-email"><?= htmlspecialchars($user['email']) ?></div>
                <div style="margin-top:12px; padding:8px 16px; background:rgba(78,205,196,0.1); border-radius:10px; font-size:0.8rem; color:var(--secondary); font-weight:700;">
                    🏠 Room <?= htmlspecialchars($user['room_number'] ?: 'Not set') ?>
                </div>
                <div class="profile-stats">
                    <div class="profile-stat">
                        <div class="profile-stat-num"><?= $orderCount ?></div>
                        <div class="profile-stat-label">Orders</div>
                    </div>
                    <div class="profile-stat">
                        <div class="profile-stat-num"><?= formatPrice($wallet) ?></div>
                        <div class="profile-stat-label">Wallet</div>
                    </div>
                </div>
                <div style="margin-top:12px; text-align:center; font-size:0.8rem; color:var(--text-muted);">
                    Total Spent: <strong style="color:var(--primary);"><?= formatPrice($totalSpent) ?></strong>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div>
            <!-- Wallet -->
            <div style="background:linear-gradient(135deg, var(--dark), #0F3460); border-radius:var(--radius); padding:24px; margin-bottom:20px; color:white;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
                    <div>
                        <div style="font-size:0.8rem; opacity:0.6; margin-bottom:4px;">WALLET BALANCE</div>
                        <div style="font-size:2rem; font-weight:900; font-family:'Space Mono',monospace; color:var(--accent);"><?= formatPrice($wallet) ?></div>
                    </div>
                    <div style="font-size:3rem;">💳</div>
                </div>
                <form method="POST" style="display:flex; gap:10px;">
                    <input type="hidden" name="action" value="wallet">
                    <input type="number" name="amount" min="10" max="5000" step="10" placeholder="Amount (₹10–₹5000)"
                           style="flex:1; padding:12px 16px; border-radius:12px; border:none; font-family:'Nunito',sans-serif; font-weight:700; font-size:0.95rem; outline:none;">
                    <button type="submit" class="btn-primary">Add Money</button>
                </form>
            </div>

            <!-- Edit Profile -->
            <div style="background:white; border-radius:var(--radius); box-shadow:var(--shadow); padding:24px; margin-bottom:20px;">
                <h3 style="font-size:1.1rem; font-weight:900; margin-bottom:20px;">Edit Profile</h3>
                <form method="POST">
                    <input type="hidden" name="action" value="profile">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Full Name</label>
                            <input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Phone</label>
                            <input type="tel" name="phone" value="<?= htmlspecialchars($user['phone']) ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Room Number</label>
                        <input type="text" name="room_number" value="<?= htmlspecialchars($user['room_number']) ?>" placeholder="e.g. A-101">
                    </div>
                    <button type="submit" class="btn-primary">Update Profile</button>
                </form>
            </div>

            <!-- Change Password -->
            <div style="background:white; border-radius:var(--radius); box-shadow:var(--shadow); padding:24px;">
                <h3 style="font-size:1.1rem; font-weight:900; margin-bottom:20px;">Change Password</h3>
                <form method="POST">
                    <input type="hidden" name="action" value="password">
                    <div class="form-group">
                        <label>Current Password</label>
                        <input type="password" name="old_password" placeholder="Current password" required>
                    </div>
                    <div class="form-group">
                        <label>New Password</label>
                        <input type="password" name="new_password" placeholder="Min 6 characters" required>
                    </div>
                    <button type="submit" class="btn-primary">Change Password</button>
                </form>
            </div>
        </div>
    </div>
    <div style="height:40px;"></div>
</div>
<?php include 'includes/footer.php'; ?>
