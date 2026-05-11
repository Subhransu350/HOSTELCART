<?php
require_once 'includes/config.php';
$pageTitle = 'Home';

// Get categories with product count
$cats = $conn->query("SELECT c.*, COUNT(p.id) as product_count FROM categories c LEFT JOIN products p ON p.category_id = c.id AND p.is_available=1 GROUP BY c.id ORDER BY c.id");

// Get featured products (latest 8)
$featured = $conn->query("SELECT p.*, c.name as cat_name, c.icon as cat_icon FROM products p JOIN categories c ON p.category_id = c.id WHERE p.is_available=1 ORDER BY p.id DESC LIMIT 8");

// Get ratings for all available products
$allRatings = getProductRatings($conn);

// Get cart items for current user
$cartItems = [];
if (isLoggedIn()) {
    $cr = $conn->query("SELECT product_id, quantity FROM cart WHERE user_id=" . $_SESSION['user_id']);
    while ($row = $cr->fetch_assoc()) $cartItems[$row['product_id']] = $row['quantity'];
}

// Stats
$totalProds = $conn->query("SELECT COUNT(*) as c FROM products WHERE is_available=1")->fetch_assoc()['c'];
$totalOrders = $conn->query("SELECT COUNT(*) as c FROM orders")->fetch_assoc()['c'];
$totalStudents = $conn->query("SELECT COUNT(*) as c FROM users WHERE role='student'")->fetch_assoc()['c'];
?>
<?php include 'includes/header.php'; ?>

<!-- HERO -->
<section class="hero">
    <div class="hero-content">
        <div class="hero-tag">🏠 Hostel Students' Favourite Store</div>
        <h1>Everything You Need, <span>Delivered to Your Room</span></h1>
        <p>Food, snacks, medicine, grocery & more — order from your hostel and get it fast!</p>
        <div class="hero-btns">
            <a href="shop.php" class="btn-primary"><i class="fas fa-store"></i> Shop Now</a>
            <?php if(!isLoggedIn()): ?>
            <a href="register.php" class="btn-outline-white">Create Account →</a>
            <?php else: ?>
            <a href="orders.php" class="btn-outline-white">My Orders →</a>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- STATS -->
<div class="stats-bar">
    <div class="stats-inner">
        <div class="stat-item">
            <div class="stat-num"><?= $totalProds ?>+</div>
            <div class="stat-label">Products</div>
        </div>
        <div class="stat-item">
            <div class="stat-num">8</div>
            <div class="stat-label">Categories</div>
        </div>
        <div class="stat-item">
            <div class="stat-num"><?= $totalOrders ?>+</div>
            <div class="stat-label">Orders Delivered</div>
        </div>
        <div class="stat-item">
            <div class="stat-num"><?= $totalStudents ?>+</div>
            <div class="stat-label">Happy Students</div>
        </div>
    </div>
</div>

<!-- CATEGORIES -->
<div class="container">
    <div class="section">
        <div class="section-header">
            <h2 class="section-title">Shop by <span>Category</span></h2>
            <a href="shop.php" class="see-all">See All <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="categories-grid">
            <?php while($cat = $cats->fetch_assoc()): ?>
            <a href="shop.php?category=<?= $cat['id'] ?>" class="cat-card">
                <span class="cat-icon"><?= $cat['icon'] ?></span>
                <div class="cat-name"><?= htmlspecialchars($cat['name']) ?></div>
                <div class="cat-count"><?= $cat['product_count'] ?> items</div>
            </a>
            <?php endwhile; ?>
        </div>
    </div>

    <!-- FEATURED PRODUCTS -->
    <div class="section">
        <div class="section-header">
            <h2 class="section-title">🔥 Popular <span>Products</span></h2>
            <a href="shop.php" class="see-all">View All <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="products-grid">
            <?php while($p = $featured->fetch_assoc()): ?>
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
                    <?php if(isset($allRatings[$p['id']])): ?>
                        <?= renderStars($allRatings[$p['id']]['avg'], $allRatings[$p['id']]['count'], true) ?>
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
    </div>

    <!-- PROMO BANNER -->
    <div class="section">
        <div style="background: linear-gradient(135deg, var(--dark), #0F3460); border-radius: 20px; padding: 40px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 20px;">
            <div>
                <div style="color: var(--primary); font-weight: 800; font-size: 0.9rem; margin-bottom: 8px;">🎉 STUDENT OFFER</div>
                <div style="color: white; font-size: 1.8rem; font-weight: 900; margin-bottom: 8px;">Add ₹500 to Wallet<br><span style="color: var(--accent);">Get ₹50 Bonus!</span></div>
                <div style="color: rgba(255,255,255,0.6); font-size: 0.95rem;">Use wallet for faster checkout on all orders</div>
            </div>
            <a href="<?= isLoggedIn() ? 'profile.php' : 'register.php' ?>" class="btn-primary" style="font-size: 1rem;">
                <?= isLoggedIn() ? 'Top Up Wallet' : 'Sign Up Now' ?> <i class="fas fa-arrow-right"></i>
            </a>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
