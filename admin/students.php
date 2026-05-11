<?php
require_once '../includes/config.php';
$pageTitle = 'Students';
if (!isLoggedIn() || !isAdmin()) redirect('../login.php');

$students = $conn->query("SELECT u.*, w.balance, (SELECT COUNT(*) FROM orders WHERE user_id=u.id) as order_count FROM users u LEFT JOIN wallet w ON w.user_id=u.id WHERE u.role='student' ORDER BY u.created_at DESC");
?>
<?php include '../includes/header.php'; ?>
<div class="admin-layout">
    <div class="admin-sidebar">
        <a href="dashboard.php" class="sidebar-link"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        <a href="orders.php" class="sidebar-link"><i class="fas fa-shopping-bag"></i> Orders</a>
        <a href="products.php" class="sidebar-link"><i class="fas fa-box"></i> Products</a>
        <a href="categories.php" class="sidebar-link"><i class="fas fa-tags"></i> Categories</a>
        <a href="students.php" class="sidebar-link active"><i class="fas fa-users"></i> Students</a>
        <div class="sidebar-title">Quick Links</div>
        <a href="../index.php" class="sidebar-link"><i class="fas fa-store"></i> View Shop</a>
        <a href="../logout.php" class="sidebar-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
    <div class="admin-content">
        <h1 class="admin-page-title">👨‍🎓 Students</h1>
        <div class="data-table">
            <div class="table-header">
                <h3>All Students (<?= $students->num_rows ?>)</h3>
            </div>
            <table>
                <thead>
                    <tr><th>#</th><th>Name</th><th>Email</th><th>Room</th><th>Phone</th><th>Wallet</th><th>Orders</th><th>Joined</th></tr>
                </thead>
                <tbody>
                    <?php while($s = $students->fetch_assoc()): ?>
                    <tr>
                        <td><?= $s['id'] ?></td>
                        <td><strong><?= htmlspecialchars($s['name']) ?></strong></td>
                        <td><?= htmlspecialchars($s['email']) ?></td>
                        <td><?= htmlspecialchars($s['room_number'] ?: '-') ?></td>
                        <td><?= htmlspecialchars($s['phone'] ?: '-') ?></td>
                        <td style="color:var(--success); font-weight:700; font-family:'Space Mono',monospace;"><?= formatPrice($s['balance'] ?? 0) ?></td>
                        <td><?= $s['order_count'] ?></td>
                        <td style="color:var(--text-muted); font-size:0.82rem;"><?= date('d M Y', strtotime($s['created_at'])) ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
