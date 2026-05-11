<?php
require_once '../includes/config.php';
$pageTitle = 'Admin Dashboard';
if (!isLoggedIn() || !isAdmin()) redirect('../login.php');

// Stats
$totalOrders = $conn->query("SELECT COUNT(*) as c FROM orders")->fetch_assoc()['c'];
$pendingOrders = $conn->query("SELECT COUNT(*) as c FROM orders WHERE status='pending'")->fetch_assoc()['c'];
$totalRevenue = $conn->query("SELECT COALESCE(SUM(total_amount),0) as s FROM orders WHERE status='delivered'")->fetch_assoc()['s'];
$totalStudents = $conn->query("SELECT COUNT(*) as c FROM users WHERE role='student'")->fetch_assoc()['c'];
$totalProducts = $conn->query("SELECT COUNT(*) as c FROM products")->fetch_assoc()['c'];
$lowStock = $conn->query("SELECT COUNT(*) as c FROM products WHERE stock <= 5 AND is_available=1")->fetch_assoc()['c'];

// Recent orders
$recentOrders = $conn->query("SELECT o.*, u.name as student_name FROM orders o JOIN users u ON o.user_id=u.id ORDER BY o.created_at DESC LIMIT 10");

// Update order status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $oid = (int)$_POST['order_id'];
    $status = sanitize($conn, $_POST['status']);
    $conn->query("UPDATE orders SET status='$status' WHERE id=$oid");
    redirect('dashboard.php');
}
?>
<?php include '../includes/header.php'; ?>

<div class="admin-layout">
    <!-- Sidebar -->
    <div class="admin-sidebar">
        <a href="dashboard.php" class="sidebar-link active"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        <a href="orders.php" class="sidebar-link"><i class="fas fa-shopping-bag"></i> Orders <?php if($pendingOrders>0):?><span style="background:var(--primary);color:white;padding:2px 8px;border-radius:20px;font-size:0.7rem;margin-left:5px;"><?=$pendingOrders?></span><?php endif;?></a>
        <a href="products.php" class="sidebar-link"><i class="fas fa-box"></i> Products</a>
        <a href="categories.php" class="sidebar-link"><i class="fas fa-tags"></i> Categories</a>
        <a href="students.php" class="sidebar-link"><i class="fas fa-users"></i> Students</a>
        <div class="sidebar-title">Quick Links</div>
        <a href="../index.php" class="sidebar-link"><i class="fas fa-store"></i> View Shop</a>
        <a href="../logout.php" class="sidebar-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>

    <div class="admin-content">
        <h1 class="admin-page-title">Dashboard</h1>

        <!-- Stat Cards -->
        <div class="stats-cards">
            <div class="stat-card">
                <div class="stat-card-num"><?= $totalOrders ?></div>
                <div class="stat-card-label">Total Orders</div>
            </div>
            <div class="stat-card green">
                <div class="stat-card-num"><?= formatPrice($totalRevenue) ?></div>
                <div class="stat-card-label">Revenue</div>
            </div>
            <div class="stat-card blue">
                <div class="stat-card-num"><?= $totalStudents ?></div>
                <div class="stat-card-label">Students</div>
            </div>
            <div class="stat-card yellow">
                <div class="stat-card-num"><?= $pendingOrders ?></div>
                <div class="stat-card-label">Pending Orders</div>
            </div>
        </div>

        <?php if($lowStock > 0): ?>
        <div class="alert alert-danger" style="margin-bottom:20px;"><i class="fas fa-exclamation-triangle"></i> ⚠️ <?= $lowStock ?> products have low stock! <a href="products.php" style="color:var(--danger); font-weight:800;">Review now →</a></div>
        <?php endif; ?>

        <!-- Recent Orders -->
        <div class="data-table">
            <div class="table-header">
                <h3>📦 Recent Orders</h3>
                <a href="orders.php" class="btn-sm btn-info">View All</a>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Student</th>
                        <th>Room</th>
                        <th>Amount</th>
                        <th>Payment</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($order = $recentOrders->fetch_assoc()): ?>
                    <tr>
                        <td><strong style="font-family:'Space Mono',monospace;">#<?= str_pad($order['id'],5,'0',STR_PAD_LEFT) ?></strong></td>
                        <td><?= htmlspecialchars($order['student_name']) ?></td>
                        <td><?= htmlspecialchars($order['delivery_room']) ?></td>
                        <td><strong style="color:var(--primary); font-family:'Space Mono',monospace;"><?= formatPrice($order['total_amount']) ?></strong></td>
                        <td><?= ucfirst($order['payment_method']) ?></td>
                        <td><?= date('d M, h:i A', strtotime($order['created_at'])) ?></td>
                        <td><span class="order-status status-<?= $order['status'] ?>"><?= ucfirst($order['status']) ?></span></td>
                        <td>
                            <form method="POST" style="display:flex; gap:4px;">
                                <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                <select name="status" style="padding:5px 8px; border:1px solid var(--border); border-radius:8px; font-family:'Nunito',sans-serif; font-size:0.78rem;">
                                    <option value="pending" <?= $order['status']==='pending'?'selected':'' ?>>Pending</option>
                                    <option value="confirmed" <?= $order['status']==='confirmed'?'selected':'' ?>>Confirmed</option>
                                    <option value="preparing" <?= $order['status']==='preparing'?'selected':'' ?>>Preparing</option>
                                    <option value="delivered" <?= $order['status']==='delivered'?'selected':'' ?>>Delivered</option>
                                    <option value="cancelled" <?= $order['status']==='cancelled'?'selected':'' ?>>Cancelled</option>
                                </select>
                                <button type="submit" name="update_status" class="btn-sm btn-success">✓</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
