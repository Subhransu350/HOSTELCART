<?php
// includes/header.php
$cartCount = isLoggedIn() ? getCartCount($conn, $_SESSION['user_id']) : 0;
$walletBal = isLoggedIn() ? getWalletBalance($conn, $_SESSION['user_id']) : 0;
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? $pageTitle . ' | ' : '' ?>HostelCart 🛒</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/hostel_cart/css/style.css">
</head>
<body>

<nav class="navbar">
    <div class="nav-inner">
        <a href="/hostel_cart/index.php" class="brand">
            <span class="brand-icon">🛒</span>
            <span class="brand-text">Hostel<span>Cart</span></span>
        </a>

        <div class="nav-search">
            <form action="/hostel_cart/shop.php" method="GET">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" name="q" placeholder="Search food, snacks, medicine..." 
                           value="<?= isset($_GET['q']) ? htmlspecialchars($_GET['q']) : '' ?>">
                    <button type="submit">Search</button>
                </div>
            </form>
        </div>

        <div class="nav-actions">
            <?php if(isLoggedIn()): ?>
            <div class="wallet-badge">
                <i class="fas fa-wallet"></i>
                <span><?= formatPrice($walletBal) ?></span>
            </div>
            <a href="/hostel_cart/cart.php" class="cart-btn">
                <i class="fas fa-shopping-cart"></i>
                <?php if($cartCount > 0): ?>
                <span class="cart-badge"><?= $cartCount ?></span>
                <?php endif; ?>
            </a>
            <div class="user-dropdown">
                <button class="user-btn">
                    <div class="avatar"><?= strtoupper(substr($_SESSION['name'], 0, 1)) ?></div>
                    <span><?= htmlspecialchars(explode(' ', $_SESSION['name'])[0]) ?></span>
                    <i class="fas fa-chevron-down"></i>
                </button>
                <div class="dropdown-menu">
                    <a href="/hostel_cart/orders.php"><i class="fas fa-box"></i> My Orders</a>
                    <a href="/hostel_cart/profile.php"><i class="fas fa-user"></i> Profile</a>
                    <?php if(isAdmin()): ?>
                    <a href="/hostel_cart/admin/dashboard.php"><i class="fas fa-cog"></i> Admin Panel</a>
                    <?php endif; ?>
                    <hr>
                    <a href="/hostel_cart/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                </div>
            </div>
            <?php else: ?>
            <a href="/hostel_cart/login.php" class="btn-login">Login</a>
            <a href="/hostel_cart/register.php" class="btn-register">Register</a>
            <?php endif; ?>
        </div>
    </div>
</nav>
