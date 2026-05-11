<?php
require_once '../includes/config.php';
$pageTitle = 'Manage Orders';
if (!isLoggedIn() || !isAdmin()) redirect('../login.php');

// Update status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $oid = (int)$_POST['order_id'];
    $status = sanitize($conn, $_POST['status']);
    $conn->query("UPDATE orders SET status='$status' WHERE id=$oid");
    redirect('orders.php');
}

$filter = sanitize($conn, $_GET['status'] ?? '');
$where = $filter ? "WHERE o.status='$filter'" : '';
$orders = $conn->query("SELECT o.*, u.name as student_name, u.phone FROM orders o JOIN users u ON o.user_id=u.id $where ORDER BY o.created_at DESC");
$statusCounts = $conn->query("SELECT status, COUNT(*) as c FROM orders GROUP BY status");
$counts = [];
while($r = $statusCounts->fetch_assoc()) $counts[$r['status']] = $r['c'];
?>
<?php include '../includes/header.php'; ?>
<div class="admin-layout">
    <div class="admin-sidebar">
        <a href="dashboard.php" class="sidebar-link"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        <a href="orders.php" class="sidebar-link active"><i class="fas fa-shopping-bag"></i> Orders</a>
        <a href="products.php" class="sidebar-link"><i class="fas fa-box"></i> Products</a>
        <a href="categories.php" class="sidebar-link"><i class="fas fa-tags"></i> Categories</a>
        <a href="students.php" class="sidebar-link"><i class="fas fa-users"></i> Students</a>
        <div class="sidebar-title">Quick Links</div>
        <a href="../index.php" class="sidebar-link"><i class="fas fa-store"></i> View Shop</a>
        <a href="../logout.php" class="sidebar-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
    <div class="admin-content">
        <h1 class="admin-page-title">🛍️ Orders Management</h1>

        <!-- Filter Tabs -->
        <div style="display:flex; gap:10px; flex-wrap:wrap; margin-bottom:24px;">
            <a href="orders.php" class="pay-opt <?= !$filter?'active':'' ?>" style="text-decoration:none; min-width:auto;">All (<?= array_sum($counts) ?>)</a>
            <?php foreach(['pending','confirmed','preparing','delivered','cancelled'] as $s): ?>
            <a href="orders.php?status=<?= $s ?>" class="pay-opt <?= $filter===$s?'active':'' ?>" style="text-decoration:none; min-width:auto;">
                <?= ucfirst($s) ?> (<?= $counts[$s] ?? 0 ?>)
            </a>
            <?php endforeach; ?>
        </div>

        <div class="data-table">
            <div class="table-header">
                <h3>Orders (<?= $orders->num_rows ?>)</h3>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Student</th>
                        <th>Room</th>
                        <th>Items</th>
                        <th>Amount</th>
                        <th>Payment</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Update</th>
                    </tr>
                </thead>
                <tbody>
                <?php if($orders->num_rows == 0): ?>
                    <tr><td colspan="9" style="text-align:center; padding:40px; color:var(--text-muted);">No orders found</td></tr>
                <?php else: while($order = $orders->fetch_assoc()): 
                    $itemCount = $conn->query("SELECT SUM(quantity) as c FROM order_items WHERE order_id={$order['id']}")->fetch_assoc()['c'];
                ?>
                    <tr>
                        <td><strong style="font-family:'Space Mono',monospace;">#<?= str_pad($order['id'],5,'0',STR_PAD_LEFT) ?></strong></td>
                        <td>
                            <strong><?= htmlspecialchars($order['student_name']) ?></strong>
                            <?php if($order['phone']): ?><div style="font-size:0.75rem; color:var(--text-muted);"><?= $order['phone'] ?></div><?php endif; ?>
                        </td>
                        <td>🏠 <?= htmlspecialchars($order['delivery_room']) ?></td>
                        <td><?= $itemCount ?> item(s)</td>
                        <td><strong style="color:var(--primary); font-family:'Space Mono',monospace;"><?= formatPrice($order['total_amount']) ?></strong></td>
                        <td><?= ucfirst($order['payment_method']) ?></td>
                        <td><?= date('d M, h:i A', strtotime($order['created_at'])) ?></td>
                        <td><span class="order-status status-<?= $order['status'] ?>"><?= ucfirst($order['status']) ?></span></td>
                        <td>
                            <form method="POST" style="display:flex; gap:4px;">
                                <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                <select name="status" style="padding:5px 8px; border:1px solid var(--border); border-radius:8px; font-family:'Nunito',sans-serif; font-size:0.78rem;">
                                    <?php foreach(['pending','confirmed','preparing','delivered','cancelled'] as $s): ?>
                                    <option value="<?= $s ?>" <?= $order['status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" name="update_status" class="btn-sm btn-success">✓</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
