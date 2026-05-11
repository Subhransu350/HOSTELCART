<?php
require_once 'includes/config.php';
$pageTitle = 'My Cart';
if (!isLoggedIn()) redirect('login.php');

$user_id = $_SESSION['user_id'];
$cartItems = $conn->query("SELECT c.*, p.name, p.price, p.stock, p.unit, p.description, p.image, cat.icon as cat_icon FROM cart c JOIN products p ON c.product_id=p.id JOIN categories cat ON p.category_id=cat.id WHERE c.user_id=$user_id ORDER BY c.added_at DESC");

$subtotal = 0;
$items = [];
while($item = $cartItems->fetch_assoc()) {
    $item['line_total'] = $item['price'] * $item['quantity'];
    $subtotal += $item['line_total'];
    $items[] = $item;
}
$delivery = count($items) > 0 ? 10 : 0;
$total = $subtotal + $delivery;
$walletBal = getWalletBalance($conn, $user_id);
?>
<?php include 'includes/header.php'; ?>

<div class="page-header">
    <div class="container">
        <div class="breadcrumb">
            <a href="index.php">Home</a> <i class="fas fa-chevron-right" style="font-size:0.7rem"></i> <span>Cart</span>
        </div>
        <h1>🛒 My Cart</h1>
        <p><?= count($items) ?> item(s) in your cart</p>
    </div>
</div>

<div class="container">
    <?php if(isset($_GET['success'])): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> Order placed successfully! Check your orders.</div>
    <?php endif; ?>
    <?php if(isset($_GET['error'])): ?>
    <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($_GET['error']) ?></div>
    <?php endif; ?>

    <?php if(empty($items)): ?>
    <div class="cart-items">
        <div class="cart-empty">
            <div class="emoji">🛒</div>
            <p>Your cart is empty!</p>
            <a href="shop.php" class="btn-primary" style="display:inline-flex; margin-top:20px;"><i class="fas fa-store"></i> Start Shopping</a>
        </div>
    </div>
    <?php else: ?>
    <div class="cart-layout">
        <!-- Cart Items -->
        <div class="cart-items">
            <div class="cart-header">
                <h2>Cart Items</h2>
                <form method="POST" action="ajax/clear_cart.php" onsubmit="return confirm('Clear entire cart?')">
                    <button type="submit" class="btn-sm btn-danger"><i class="fas fa-trash"></i> Clear Cart</button>
                </form>
            </div>
            <?php foreach($items as $item): ?>
            <div class="cart-item" id="cart-row-<?= $item['product_id'] ?>">
                <div class="cart-item-icon"><?= $item['cat_icon'] ?></div>
                <div class="cart-item-info">
                    <div class="cart-item-name"><?= htmlspecialchars($item['name']) ?></div>
                    <div class="cart-item-price"><?= formatPrice($item['price']) ?> / <?= $item['unit'] ?></div>
                    <?php if($item['stock'] <= 5): ?>
                    <div style="font-size:0.75rem; color:var(--warning); font-weight:700; margin-top:3px;">⚠️ Only <?= $item['stock'] ?> in stock</div>
                    <?php endif; ?>
                </div>
                <div class="qty-controls" id="qty-<?= $item['product_id'] ?>">
                    <button class="qty-btn" onclick="updateQty(<?= $item['product_id'] ?>, -1)">−</button>
                    <span class="qty-num" id="qnum-<?= $item['product_id'] ?>"><?= $item['quantity'] ?></span>
                    <button class="qty-btn" onclick="updateQty(<?= $item['product_id'] ?>, 1)">+</button>
                </div>
                <div class="cart-item-subtotal"><?= formatPrice($item['line_total']) ?></div>
                <button class="cart-item-remove" onclick="removeFromCart(<?= $item['product_id'] ?>)">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <?php endforeach; ?>
            <div style="padding:16px 24px; text-align:right; border-top:1px solid var(--border);">
                <a href="shop.php" style="color:var(--primary); font-weight:700; text-decoration:none; font-size:0.9rem;"><i class="fas fa-plus"></i> Add more items</a>
            </div>
        </div>

        <!-- Order Summary -->
        <div class="order-summary">
            <h3>Order Summary</h3>
            <div class="summary-row">
                <span>Subtotal</span>
                <span id="subtotal"><?= formatPrice($subtotal) ?></span>
            </div>
            <div class="summary-row">
                <span>Delivery Charge</span>
                <span><?= formatPrice($delivery) ?></span>
            </div>
            <div class="summary-row">
                <span>Discount</span>
                <span style="color:var(--success);">- ₹0.00</span>
            </div>
            <div class="summary-row total">
                <span>Total</span>
                <span id="total"><?= formatPrice($total) ?></span>
            </div>

            <form action="checkout.php" method="POST">
                <div style="margin: 16px 0;">
                    <label class="form-group" style="font-size:0.8rem; font-weight:800; color:var(--text-muted); display:block; margin-bottom:8px; text-transform:uppercase; letter-spacing:0.5px;">Delivery Room</label>
                    <input type="text" name="room" value="<?= htmlspecialchars($_SESSION['room'] ?? '') ?>" placeholder="e.g. A-101" style="width:100%; padding:11px 14px; border:2px solid var(--border); border-radius:12px; font-family:'Nunito',sans-serif; font-size:0.95rem; font-weight:600; outline:none;" required>
                </div>
                <div style="margin-bottom: 16px;">
                    <label style="font-size:0.8rem; font-weight:800; color:var(--text-muted); display:block; margin-bottom:8px; text-transform:uppercase; letter-spacing:0.5px;">Special Notes</label>
                    <textarea name="notes" placeholder="Any special instructions..." style="width:100%; padding:11px 14px; border:2px solid var(--border); border-radius:12px; font-family:'Nunito',sans-serif; font-size:0.9rem; outline:none; resize:none; height:72px;"></textarea>
                </div>

                <div class="payment-methods">
                    <label>Payment Method</label>
                    <div class="pay-options">
                        <label class="pay-opt active">
                            <input type="radio" name="payment" value="cash" checked>
                            💵 Cash
                        </label>
                        <label class="pay-opt">
                            <input type="radio" name="payment" value="upi">
                            📱 UPI
                        </label>
                        <label class="pay-opt <?= $walletBal >= $total ? '' : '' ?>" title="Balance: <?= formatPrice($walletBal) ?>">
                            <input type="radio" name="payment" value="wallet">
                            💳 Wallet (<?= formatPrice($walletBal) ?>)
                        </label>
                    </div>
                </div>

                <button type="submit" class="checkout-btn">
                    <i class="fas fa-lock"></i> Place Order · <?= formatPrice($total) ?>
                </button>
            </form>
        </div>
    </div>
    <?php endif; ?>
    <div style="height:40px;"></div>
</div>

<?php include 'includes/footer.php'; ?>
