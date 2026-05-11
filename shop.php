<?php
require_once 'includes/config.php';
$pageTitle = 'Shop';

$category_id = (int)($_GET['category'] ?? 0);
$search = sanitize($conn, $_GET['q'] ?? '');
$sort = sanitize($conn, $_GET['sort'] ?? 'id');

$sortOptions = [
    'id' => 'p.id DESC',
    'price_low' => 'p.price ASC',
    'price_high' => 'p.price DESC',
    'name' => 'p.name ASC',
    'rating' => 'avg_rating DESC'
];
$sortSQL = $sortOptions[$sort] ?? 'p.id DESC';

$where = "p.is_available=1";
if ($category_id > 0) $where .= " AND p.category_id=$category_id";
if ($search) $where .= " AND (p.name LIKE '%$search%' OR p.description LIKE '%$search%')";

$products = $conn->query("SELECT p.*, c.name as cat_name, c.icon as cat_icon, COALESCE(AVG(r.rating),0) as avg_rating, COUNT(r.id) as review_count FROM products p JOIN categories c ON p.category_id=c.id LEFT JOIN reviews r ON r.product_id=p.id WHERE $where GROUP BY p.id ORDER BY $sortSQL");
$categories = $conn->query("SELECT c.*, COUNT(p.id) as product_count FROM categories c LEFT JOIN products p ON p.category_id=c.id AND p.is_available=1 GROUP BY c.id");

$cartItems = [];
if (isLoggedIn()) {
    $cr = $conn->query("SELECT product_id, quantity FROM cart WHERE user_id=" . $_SESSION['user_id']);
    while ($row = $cr->fetch_assoc()) $cartItems[$row['product_id']] = $row['quantity'];
}
$total = $products->num_rows;
$currentCat = $category_id > 0 ? $conn->query("SELECT name FROM categories WHERE id=$category_id")->fetch_assoc() : null;
?>
<?php include 'includes/header.php'; ?>

<div class="page-header">
    <div class="container">
        <div class="breadcrumb">
            <a href="index.php">Home</a> <i class="fas fa-chevron-right" style="font-size:0.7rem"></i>
            <span>Shop</span>
            <?php if($currentCat): ?> <i class="fas fa-chevron-right" style="font-size:0.7rem"></i> <span><?= htmlspecialchars($currentCat['name']) ?></span><?php endif; ?>
        </div>
        <h1><?= $search ? "Search: \"$search\"" : ($currentCat ? $currentCat['name'] : 'All Products') ?></h1>
        <p><?= $total ?> products found</p>
    </div>
</div>

<div class="container">
    <!-- Category Pills -->
    <div style="display:flex; gap:10px; flex-wrap:wrap; margin-bottom:20px;">
        <a href="shop.php" class="cat-card <?= $category_id==0 ? 'active' : '' ?>" style="padding:12px 18px; display:flex; align-items:center; gap:8px; text-decoration:none; min-width:auto;">
            <span>🏠</span> <span class="cat-name">All</span>
        </a>
        <?php while($cat = $categories->fetch_assoc()): ?>
        <a href="shop.php?category=<?= $cat['id'] ?>" class="cat-card <?= $category_id==$cat['id'] ? 'active' : '' ?>" style="padding:12px 18px; display:flex; align-items:center; gap:8px; text-decoration:none; min-width:auto;">
            <span><?= $cat['icon'] ?></span> <span class="cat-name"><?= htmlspecialchars($cat['name']) ?></span>
        </a>
        <?php endwhile; ?>
    </div>

    <!-- Filter Bar -->
    <div class="filter-bar">
        <span class="filter-label">Sort by:</span>
        <select onchange="window.location='shop.php?<?= $category_id ? "category=$category_id&" : "" ?><?= $search ? "q=$search&" : "" ?>sort='+this.value">
            <option value="id" <?= $sort=='id'?'selected':'' ?>>Newest First</option>
            <option value="price_low" <?= $sort=='price_low'?'selected':'' ?>>Price: Low → High</option>
            <option value="price_high" <?= $sort=='price_high'?'selected':'' ?>>Price: High → Low</option>
            <option value="name" <?= $sort=='name'?'selected':'' ?>>Name A-Z</option>
            <option value="rating" <?= $sort=='rating'?'selected':'' ?>>Highest Rated</option>
        </select>
        <span class="result-count"><?= $total ?> products</span>
    </div>

    <!-- Products -->
    <?php if($total == 0): ?>
    <div style="text-align:center; padding:60px; background:white; border-radius:16px; box-shadow:var(--shadow);">
        <div style="font-size:4rem; margin-bottom:16px;">🔍</div>
        <h3 style="color:var(--dark); margin-bottom:8px;">No products found</h3>
        <p style="color:var(--text-muted);">Try a different search or category</p>
        <a href="shop.php" class="btn-primary" style="display:inline-flex; margin-top:20px;">Browse All Products</a>
    </div>
    <?php else: ?>
    <div class="products-grid">
        <?php while($p = $products->fetch_assoc()): ?>
        <div class="product-card">
            <div class="product-img">
                <?php if($p['image'] && file_exists('uploads/products/'.$p['image'])): ?>
                    <img src="uploads/products/<?= $p['image'] ?>" style="width:100%;height:100%;object-fit:cover;">
                <?php else: ?>
                    <?= $p['cat_icon'] ?>
                <?php endif; ?>
                <?php if($p['stock'] <= 5 && $p['stock'] > 0): ?>
                    <span class="product-badge">Only <?= $p['stock'] ?> left!</span>
                <?php endif; ?>
                <?php if($p['stock'] == 0): ?>
                    <div class="out-of-stock-overlay">Out of Stock</div>
                <?php endif; ?>
            </div>
            <div class="product-body">
                <div class="product-cat"><?= htmlspecialchars($p['cat_name']) ?></div>
                <div class="product-name"><?= htmlspecialchars($p['name']) ?></div>
                <?php if($p['review_count'] > 0): ?>
                    <?= renderStars(round($p['avg_rating'],1), $p['review_count'], true) ?>
                <?php else: ?>
                    <div class="star-rating stars-sm no-reviews"><i class="far fa-star"></i><i class="far fa-star"></i><i class="far fa-star"></i><i class="far fa-star"></i><i class="far fa-star"></i><span class="star-count">No reviews</span></div>
                <?php endif; ?>
                <div class="product-desc"><?= htmlspecialchars($p['description']) ?></div>
                <div class="product-footer">
                    <div>
                        <div class="product-price"><?= formatPrice($p['price']) ?></div>
                        <div class="product-unit">/ <?= $p['unit'] ?></div>
                    </div>
                    <?php if($p['stock'] > 0): ?>
                        <?php if(isset($cartItems[$p['id']])): ?>
                        <div class="qty-controls" id="qty-<?= $p['id'] ?>">
                            <button class="qty-btn" onclick="updateQty(<?= $p['id'] ?>, -1)">−</button>
                            <span class="qty-num" id="qnum-<?= $p['id'] ?>"><?= $cartItems[$p['id']] ?></span>
                            <button class="qty-btn" onclick="updateQty(<?= $p['id'] ?>, 1)">+</button>
                        </div>
                        <?php else: ?>
                        <button class="add-btn" onclick="<?= isLoggedIn() ? "addToCart({$p['id']}, this)" : "window.location='/hostel_cart/login.php'" ?>">
                            <i class="fas fa-plus"></i> Add
                        </button>
                        <?php endif; ?>
                    <?php else: ?>
                        <button class="add-btn" disabled>Sold Out</button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
    <?php endif; ?>

    <div style="height:40px;"></div>
</div>

<?php include 'includes/footer.php'; ?>
