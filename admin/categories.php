<?php
require_once '../includes/config.php';
$pageTitle = 'Categories';
if (!isLoggedIn() || !isAdmin()) redirect('../login.php');

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($conn, $_POST['name']);
    $icon = sanitize($conn, $_POST['icon']);
    $color = sanitize($conn, $_POST['color']);
    $desc = sanitize($conn, $_POST['description']);
    $conn->query("INSERT INTO categories (name, icon, color, description) VALUES ('$name','$icon','$color','$desc')");
    $msg = 'Category added!';
}
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM categories WHERE id=$id");
    redirect('categories.php');
}

$categories = $conn->query("SELECT c.*, COUNT(p.id) as product_count FROM categories c LEFT JOIN products p ON p.category_id=c.id GROUP BY c.id");
?>
<?php include '../includes/header.php'; ?>
<div class="admin-layout">
    <div class="admin-sidebar">
        <a href="dashboard.php" class="sidebar-link"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        <a href="orders.php" class="sidebar-link"><i class="fas fa-shopping-bag"></i> Orders</a>
        <a href="products.php" class="sidebar-link"><i class="fas fa-box"></i> Products</a>
        <a href="categories.php" class="sidebar-link active"><i class="fas fa-tags"></i> Categories</a>
        <a href="students.php" class="sidebar-link"><i class="fas fa-users"></i> Students</a>
        <div class="sidebar-title">Quick Links</div>
        <a href="../index.php" class="sidebar-link"><i class="fas fa-store"></i> View Shop</a>
        <a href="../logout.php" class="sidebar-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
    <div class="admin-content">
        <h1 class="admin-page-title">🏷️ Categories</h1>
        <?php if($msg): ?><div class="alert alert-success"><i class="fas fa-check"></i> <?= $msg ?></div><?php endif; ?>
        
        <div class="add-product-form" style="margin-bottom:24px;">
            <h3 style="font-weight:900; margin-bottom:18px;">Add Category</h3>
            <form method="POST">
                <div style="display:grid; grid-template-columns:2fr 1fr 1fr 2fr auto; gap:14px; align-items:end;">
                    <div class="form-group" style="margin:0;"><label>Name *</label><input type="text" name="name" placeholder="Food & Meals" required></div>
                    <div class="form-group" style="margin:0;"><label>Emoji Icon *</label><input type="text" name="icon" placeholder="🍱" required></div>
                    <div class="form-group" style="margin:0;"><label>Color</label><input type="color" name="color" value="#FF6B6B" style="height:46px; cursor:pointer;"></div>
                    <div class="form-group" style="margin:0;"><label>Description</label><input type="text" name="description" placeholder="Brief description"></div>
                    <button type="submit" class="btn-primary" style="height:46px; white-space:nowrap;">Add</button>
                </div>
            </form>
        </div>

        <div class="data-table">
            <table>
                <thead><tr><th>#</th><th>Icon</th><th>Name</th><th>Color</th><th>Description</th><th>Products</th><th>Action</th></tr></thead>
                <tbody>
                <?php while($c = $categories->fetch_assoc()): ?>
                <tr>
                    <td><?= $c['id'] ?></td>
                    <td style="font-size:1.5rem;"><?= $c['icon'] ?></td>
                    <td><strong><?= htmlspecialchars($c['name']) ?></strong></td>
                    <td><div style="width:24px;height:24px;border-radius:6px;background:<?= $c['color'] ?>;display:inline-block;"></div></td>
                    <td style="color:var(--text-muted);"><?= htmlspecialchars($c['description']) ?></td>
                    <td><span class="badge badge-success"><?= $c['product_count'] ?></span></td>
                    <td>
                        <?php if($c['product_count'] == 0): ?>
                        <a href="categories.php?delete=<?= $c['id'] ?>" class="btn-sm btn-danger" onclick="return confirm('Delete?')">Delete</a>
                        <?php else: ?>
                        <span style="color:var(--text-muted); font-size:0.8rem;">Has products</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
