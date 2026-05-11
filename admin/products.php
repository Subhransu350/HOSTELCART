<?php
require_once '../includes/config.php';
$pageTitle = 'Manage Products';
if (!isLoggedIn() || !isAdmin()) redirect('../login.php');

$msg = $err = '';

// Add product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    $name = sanitize($conn, $_POST['name']);
    $cat = (int)$_POST['category_id'];
    $desc = sanitize($conn, $_POST['description']);
    $price = (float)$_POST['price'];
    $stock = (int)$_POST['stock'];
    $unit = sanitize($conn, $_POST['unit']);
    if ($name && $cat && $price > 0) {
        $conn->query("INSERT INTO products (category_id, name, description, price, stock, unit) VALUES ($cat, '$name', '$desc', $price, $stock, '$unit')");
        $msg = 'Product added!';
    } else $err = 'Fill all required fields';
}

// Delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM products WHERE id=$id");
    redirect('products.php?msg=deleted');
}

// Toggle availability
if (isset($_GET['toggle'])) {
    $id = (int)$_GET['toggle'];
    $conn->query("UPDATE products SET is_available = 1 - is_available WHERE id=$id");
    redirect('products.php');
}

// Update stock
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_stock') {
    $id = (int)$_POST['product_id'];
    $stock = (int)$_POST['stock'];
    $conn->query("UPDATE products SET stock=$stock WHERE id=$id");
    $msg = 'Stock updated!';
}

$products = $conn->query("SELECT p.*, c.name as cat_name FROM products p JOIN categories c ON p.category_id=c.id ORDER BY p.id DESC");
$categories = $conn->query("SELECT * FROM categories ORDER BY name");
?>
<?php include '../includes/header.php'; ?>
<div class="admin-layout">
    <div class="admin-sidebar">
        <a href="dashboard.php" class="sidebar-link"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        <a href="orders.php" class="sidebar-link"><i class="fas fa-shopping-bag"></i> Orders</a>
        <a href="products.php" class="sidebar-link active"><i class="fas fa-box"></i> Products</a>
        <a href="categories.php" class="sidebar-link"><i class="fas fa-tags"></i> Categories</a>
        <a href="students.php" class="sidebar-link"><i class="fas fa-users"></i> Students</a>
        <div class="sidebar-title">Quick Links</div>
        <a href="../index.php" class="sidebar-link"><i class="fas fa-store"></i> View Shop</a>
        <a href="../logout.php" class="sidebar-link"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
    <div class="admin-content">
        <h1 class="admin-page-title">📦 Products Management</h1>
        
        <?php if($msg): ?><div class="alert alert-success"><i class="fas fa-check"></i> <?= $msg ?></div><?php endif; ?>
        <?php if($err): ?><div class="alert alert-danger"><i class="fas fa-exclamation"></i> <?= $err ?></div><?php endif; ?>
        <?php if(isset($_GET['msg'])): ?><div class="alert alert-success"><i class="fas fa-check"></i> Product deleted.</div><?php endif; ?>

        <!-- Add Product Form -->
        <div class="add-product-form">
            <h3 style="font-size:1.1rem; font-weight:900; margin-bottom:20px;">➕ Add New Product</h3>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                <div style="display:grid; grid-template-columns: 2fr 1fr 1fr 1fr; gap:16px; margin-bottom:16px;">
                    <div class="form-group" style="margin:0;">
                        <label>Product Name *</label>
                        <input type="text" name="name" placeholder="e.g. Maggi Noodles" required>
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label>Category *</label>
                        <select name="category_id" required>
                            <option value="">Select...</option>
                            <?php $categories->data_seek(0); while($c = $categories->fetch_assoc()): ?>
                            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label>Price (₹) *</label>
                        <input type="number" name="price" min="0.01" step="0.01" placeholder="25.00" required>
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label>Unit</label>
                        <select name="unit">
                            <option>piece</option><option>pack</option><option>plate</option>
                            <option>cup</option><option>bottle</option><option>glass</option>
                            <option>strip</option><option>sachet</option><option>loaf</option>
                            <option>carton</option><option>set</option><option>ream</option>
                        </select>
                    </div>
                </div>
                <div style="display:grid; grid-template-columns: 3fr 1fr auto; gap:16px; align-items:end;">
                    <div class="form-group" style="margin:0;">
                        <label>Description</label>
                        <input type="text" name="description" placeholder="Brief description...">
                    </div>
                    <div class="form-group" style="margin:0;">
                        <label>Initial Stock *</label>
                        <input type="number" name="stock" min="0" placeholder="100" required>
                    </div>
                    <button type="submit" class="btn-primary" style="height:46px; white-space:nowrap;">Add Product</button>
                </div>
            </form>
        </div>

        <!-- Products Table -->
        <div class="data-table">
            <div class="table-header">
                <h3>All Products (<?= $products->num_rows ?>)</h3>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($p = $products->fetch_assoc()): ?>
                    <tr>
                        <td><?= $p['id'] ?></td>
                        <td>
                            <strong><?= htmlspecialchars($p['name']) ?></strong>
                            <?php if($p['description']): ?>
                            <div style="font-size:0.75rem; color:var(--text-muted);"><?= htmlspecialchars(substr($p['description'],0,50)) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($p['cat_name']) ?></td>
                        <td><strong style="font-family:'Space Mono',monospace; color:var(--primary);"><?= formatPrice($p['price']) ?></strong></td>
                        <td>
                            <form method="POST" style="display:flex; gap:6px; align-items:center;">
                                <input type="hidden" name="action" value="update_stock">
                                <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                                <input type="number" name="stock" value="<?= $p['stock'] ?>" min="0" style="width:70px; padding:5px 8px; border:1.5px solid <?= $p['stock']<=5 ? 'var(--danger)':'var(--border)' ?>; border-radius:8px; font-family:'Nunito',sans-serif; font-weight:700; font-size:0.85rem; outline:none;">
                                <button type="submit" class="btn-sm btn-success" title="Update stock">✓</button>
                            </form>
                        </td>
                        <td>
                            <span class="badge <?= $p['is_available'] ? 'badge-success' : 'badge-danger' ?>">
                                <?= $p['is_available'] ? 'Active' : 'Hidden' ?>
                            </span>
                        </td>
                        <td style="display:flex; gap:6px;">
                            <a href="products.php?toggle=<?= $p['id'] ?>" class="btn-sm <?= $p['is_available'] ? 'btn-danger' : 'btn-success' ?>">
                                <?= $p['is_available'] ? 'Hide' : 'Show' ?>
                            </a>
                            <a href="products.php?delete=<?= $p['id'] ?>" class="btn-sm btn-danger" onclick="return confirm('Delete this product?')">
                                <i class="fas fa-trash"></i>
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
