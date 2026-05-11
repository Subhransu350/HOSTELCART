<?php
require_once 'includes/config.php';
$pageTitle = 'My Orders';
if (!isLoggedIn()) redirect('login.php');

$user_id = $_SESSION['user_id'];
$orders = $conn->query("SELECT * FROM orders WHERE user_id=$user_id ORDER BY created_at DESC");
$statusIcons = ['pending'=>'⏳','confirmed'=>'✅','preparing'=>'👨‍🍳','delivered'=>'🏠','cancelled'=>'❌'];

// Fetch user's existing reviews
$userReviews = [];
$revRes = $conn->query("SELECT product_id, order_id, rating, review_text FROM reviews WHERE user_id=$user_id");
if ($revRes) {
    while ($rv = $revRes->fetch_assoc()) {
        $userReviews[$rv['order_id'] . '_' . $rv['product_id']] = $rv;
    }
}

// Fetch new order details for popup
$newOrder = null;
$newOrderItems = [];
if (isset($_GET['new'])) {
    $newOrderId = (int)$_GET['new'];
    $res = $conn->query("SELECT * FROM orders WHERE id=$newOrderId AND user_id=$user_id");
    if ($res && $res->num_rows > 0) {
        $newOrder = $res->fetch_assoc();
        $oi = $conn->query("SELECT oi.*, p.name, cat.icon FROM order_items oi JOIN products p ON oi.product_id=p.id JOIN categories cat ON p.category_id=cat.id WHERE oi.order_id=$newOrderId");
        $newOrderItems = $oi->fetch_all(MYSQLI_ASSOC);
    }
}
?>
<?php include 'includes/header.php'; ?>

<div class="page-header">
    <div class="container">
        <div class="breadcrumb">
            <a href="index.php">Home</a> <i class="fas fa-chevron-right" style="font-size:0.7rem"></i> <span>My Orders</span>
        </div>
        <h1>📦 My Orders</h1>
        <p>Track all your hostel cart orders</p>
    </div>
</div>

<div class="container">
    <?php if($orders->num_rows == 0): ?>
    <div style="text-align:center; padding:60px; background:white; border-radius:16px; box-shadow:var(--shadow);">
        <div style="font-size:4rem; margin-bottom:16px;">📦</div>
        <h3 style="color:var(--dark); margin-bottom:8px;">No orders yet</h3>
        <p style="color:var(--text-muted);">Start shopping and place your first order!</p>
        <a href="shop.php" class="btn-primary" style="display:inline-flex; margin-top:20px;">Shop Now</a>
    </div>
    <?php else: ?>
    <div class="orders-list">
        <?php while($order = $orders->fetch_assoc()): 
            $oi = $conn->query("SELECT oi.*, p.name, cat.icon FROM order_items oi JOIN products p ON oi.product_id=p.id JOIN categories cat ON p.category_id=cat.id WHERE oi.order_id={$order['id']}");
            $orderItems = $oi->fetch_all(MYSQLI_ASSOC);
        ?>
        <div class="order-card">
            <div class="order-card-header">
                <div>
                    <div class="order-id">Order #<?= str_pad($order['id'], 5, '0', STR_PAD_LEFT) ?></div>
                    <div style="font-size:0.8rem; color:var(--text-muted); margin-top:2px;"><?= date('d M Y, h:i A', strtotime($order['created_at'])) ?></div>
                </div>
                <div style="display:flex; align-items:center; gap:12px;">
                    <a href="download_invoice.php?id=<?= $order['id'] ?>" target="_blank" style="background:#00C853; color:white; padding:6px 12px; border-radius:8px; font-size:0.8rem; font-weight:700; text-decoration:none; display:flex; align-items:center; gap:6px; box-shadow:0 4px 10px rgba(0,200,83,0.3);"><i class="fas fa-file-invoice"></i> Download Invoice</a>
                    <div class="order-total-amount"><?= formatPrice($order['total_amount']) ?></div>
                    <span class="order-status status-<?= $order['status'] ?>"><?= $statusIcons[$order['status']] ?> <?= ucfirst($order['status']) ?></span>
                </div>
            </div>
            <div class="order-card-body">
                <div class="order-meta">
                    <div class="order-meta-item"><i class="fas fa-map-marker-alt"></i> Room <?= htmlspecialchars($order['delivery_room']) ?></div>
                    <div class="order-meta-item"><i class="fas fa-credit-card"></i> <?= ucfirst($order['payment_method']) ?></div>
                    <div class="order-meta-item"><i class="fas fa-box"></i> <?= count($orderItems) ?> item(s)</div>
                </div>
                <div class="order-items-preview" style="margin-top:12px;">
                    <?php foreach($orderItems as $oi): 
                        $reviewKey = $order['id'] . '_' . $oi['product_id'];
                        $existingReview = $userReviews[$reviewKey] ?? null;
                    ?>
                    <span class="order-item-tag">
                        <?= $oi['icon'] ?> <?= htmlspecialchars($oi['name']) ?> × <?= $oi['quantity'] ?>
                        <?php if($order['status'] === 'delivered'): ?>
                            <?php if($existingReview): ?>
                                <span class="review-badge rated" title="You rated <?= $existingReview['rating'] ?>/5">
                                    <?php for($s=1;$s<=5;$s++): ?><i class="<?= $s<=$existingReview['rating']?'fas':'far' ?> fa-star"></i><?php endfor; ?>
                                </span>
                            <?php else: ?>
                                <button class="review-badge rate-btn" onclick="openReviewModal(<?= $oi['product_id'] ?>, <?= $order['id'] ?>, '<?= htmlspecialchars(addslashes($oi['name'])) ?>', '<?= $oi['icon'] ?>')">⭐ Rate</button>
                            <?php endif; ?>
                        <?php endif; ?>
                    </span>
                    <?php endforeach; ?>
                </div>
                <?php if($order['notes']): ?>
                <div style="margin-top:10px; font-size:0.82rem; color:var(--text-muted); font-style:italic;">📝 "<?= htmlspecialchars($order['notes']) ?>"</div>
                <?php endif; ?>

                <!-- Order Timeline -->
                <?php if($order['status'] !== 'cancelled'): ?>
                <div style="margin-top:16px; padding-top:14px; border-top:1px solid var(--border);">
                    <div style="display:flex; align-items:center; gap:0; position:relative;">
                        <?php 
                        $steps = ['pending','confirmed','preparing','delivered'];
                        $icons = ['⏳','✅','👨‍🍳','🏠'];
                        $labels = ['Placed','Confirmed','Preparing','Delivered'];
                        $currentStep = array_search($order['status'], $steps);
                        if($currentStep === false) $currentStep = -1;
                        foreach($steps as $i => $step): 
                            $done = $i <= $currentStep;
                        ?>
                        <div style="flex:1; text-align:center; position:relative;">
                            <div style="width:32px; height:32px; border-radius:50%; background:<?= $done ? 'var(--primary)' : 'var(--border)' ?>; color:<?= $done ? 'white' : 'var(--text-muted)' ?>; display:flex; align-items:center; justify-content:center; font-size:0.85rem; margin:0 auto; z-index:1; position:relative;"><?= $done ? $icons[$i] : ($i+1) ?></div>
                            <div style="font-size:0.7rem; font-weight:700; color:<?= $done ? 'var(--primary)' : 'var(--text-muted)' ?>; margin-top:5px;"><?= $labels[$i] ?></div>
                            <?php if($i < count($steps)-1): ?>
                            <div style="position:absolute; top:16px; left:50%; right:-50%; height:2px; background:<?= $i < $currentStep ? 'var(--primary)' : 'var(--border)' ?>; z-index:0;"></div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
    <?php endif; ?>
    <div style="height:40px;"></div>
</div>

<!-- ========== ORDER SUCCESS POPUP ========== -->
<?php if($newOrder): ?>
<style>
/* ---- Order Success Modal ---- */
.order-success-overlay {
    position: fixed;
    top: 0; left: 0;
    width: 100%; height: 100%;
    background: rgba(10, 10, 30, 0.75);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 20000;
    opacity: 0;
    animation: osOverlayIn 0.4s ease forwards;
}
@keyframes osOverlayIn {
    to { opacity: 1; }
}
.order-success-modal {
    background: #fff;
    width: 92%;
    max-width: 480px;
    border-radius: 28px;
    overflow: hidden;
    box-shadow: 0 30px 80px rgba(0,0,0,0.35);
    transform: scale(0.7) translateY(40px);
    animation: osModalIn 0.5s 0.15s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
    position: relative;
}
@keyframes osModalIn {
    to { transform: scale(1) translateY(0); }
}

/* Top gradient banner */
.os-banner {
    background: linear-gradient(135deg, #00C853 0%, #00E676 50%, #69F0AE 100%);
    padding: 40px 24px 32px;
    text-align: center;
    position: relative;
    overflow: hidden;
}
.os-banner::before {
    content: '';
    position: absolute;
    top: -50%; left: -50%;
    width: 200%; height: 200%;
    background: radial-gradient(circle, rgba(255,255,255,0.15) 0%, transparent 70%);
    animation: osPulse 3s ease-in-out infinite;
}
@keyframes osPulse {
    0%, 100% { transform: scale(1); opacity: 0.5; }
    50% { transform: scale(1.3); opacity: 0; }
}

/* Animated checkmark circle */
.os-check-wrap {
    width: 88px; height: 88px;
    margin: 0 auto 16px;
    position: relative;
}
.os-check-circle {
    width: 88px; height: 88px;
    border-radius: 50%;
    background: rgba(255,255,255,0.25);
    display: flex;
    align-items: center;
    justify-content: center;
    animation: osCheckBounce 0.6s 0.5s cubic-bezier(0.34, 1.56, 0.64, 1) both;
}
@keyframes osCheckBounce {
    from { transform: scale(0); }
    to { transform: scale(1); }
}
.os-check-circle svg {
    width: 48px; height: 48px;
}
.os-check-circle svg .checkmark-path {
    stroke: #fff;
    stroke-width: 3;
    stroke-linecap: round;
    stroke-linejoin: round;
    fill: none;
    stroke-dasharray: 48;
    stroke-dashoffset: 48;
    animation: osDrawCheck 0.5s 0.9s ease forwards;
}
@keyframes osDrawCheck {
    to { stroke-dashoffset: 0; }
}

.os-banner h2 {
    color: #fff;
    font-size: 1.6rem;
    font-weight: 900;
    margin: 0;
    text-shadow: 0 2px 10px rgba(0,0,0,0.15);
    letter-spacing: -0.5px;
}
.os-banner p {
    color: rgba(255,255,255,0.9);
    font-size: 0.95rem;
    margin: 6px 0 0;
    font-weight: 600;
}

/* Order details body */
.os-body {
    padding: 28px 28px 24px;
}
.os-order-id {
    text-align: center;
    font-size: 0.82rem;
    font-weight: 800;
    color: #00C853;
    background: #e8f5e9;
    display: inline-block;
    padding: 6px 18px;
    border-radius: 50px;
    margin: 0 auto 20px;
    letter-spacing: 0.5px;
}
.os-order-id-wrap {
    text-align: center;
}
.os-detail-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 14px;
    margin-bottom: 20px;
}
.os-detail-card {
    background: #f8f9fc;
    padding: 14px 16px;
    border-radius: 14px;
    border: 1px solid #eef0f5;
}
.os-detail-card .os-label {
    font-size: 0.7rem;
    font-weight: 800;
    color: #999;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 4px;
}
.os-detail-card .os-value {
    font-size: 0.95rem;
    font-weight: 800;
    color: #1a1a2e;
}

/* Items list */
.os-items {
    margin-bottom: 20px;
}
.os-items-title {
    font-size: 0.75rem;
    font-weight: 800;
    color: #999;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 10px;
}
.os-item-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 8px 0;
    border-bottom: 1px solid #f0f0f5;
}
.os-item-row:last-child {
    border-bottom: none;
}
.os-item-left {
    display: flex;
    align-items: center;
    gap: 10px;
}
.os-item-icon {
    font-size: 1.3rem;
}
.os-item-name {
    font-weight: 700;
    font-size: 0.88rem;
    color: #1a1a2e;
}
.os-item-qty {
    font-size: 0.78rem;
    color: #999;
    font-weight: 600;
}
.os-item-price {
    font-weight: 800;
    font-size: 0.88rem;
    color: #1a1a2e;
}

/* Total */
.os-total-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 14px 18px;
    background: linear-gradient(135deg, #f0fdf4, #e8f5e9);
    border-radius: 14px;
    margin-bottom: 22px;
    border: 1px solid #c8e6c9;
}
.os-total-label {
    font-weight: 800;
    font-size: 0.95rem;
    color: #2e7d32;
}
.os-total-amount {
    font-size: 1.3rem;
    font-weight: 900;
    color: #1b5e20;
}

/* Buttons */
.os-actions {
    display: flex;
    gap: 12px;
}
.os-btn-primary {
    flex: 2;
    background: linear-gradient(135deg, #00C853, #00E676);
    color: white;
    padding: 15px;
    border-radius: 14px;
    font-weight: 800;
    font-size: 1rem;
    border: none;
    cursor: pointer;
    transition: all 0.25s;
    text-decoration: none;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
}
.os-btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 25px rgba(0, 200, 83, 0.35);
}
.os-btn-secondary {
    flex: 1;
    background: #f0f2f5;
    color: #1a1a2e;
    padding: 15px;
    border-radius: 14px;
    font-weight: 800;
    font-size: 0.9rem;
    border: none;
    cursor: pointer;
    transition: all 0.25s;
    text-decoration: none;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
}
.os-btn-secondary:hover {
    background: #e4e6eb;
    transform: translateY(-2px);
}

/* Close button */
.os-close {
    position: absolute;
    top: 16px; right: 16px;
    width: 36px; height: 36px;
    background: rgba(255,255,255,0.25);
    border: none;
    border-radius: 50%;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.3rem;
    color: white;
    z-index: 10;
    transition: 0.25s;
    backdrop-filter: blur(4px);
}
.os-close:hover {
    background: rgba(255,255,255,0.4);
    transform: rotate(90deg);
}

/* Confetti canvas */
#confetti-canvas {
    position: fixed;
    top: 0; left: 0;
    width: 100%; height: 100%;
    pointer-events: none;
    z-index: 20001;
}

/* Delivery ETA */
.os-eta {
    text-align: center;
    margin-bottom: 20px;
    padding: 12px;
    background: #fff8e1;
    border-radius: 12px;
    border: 1px solid #ffe082;
}
.os-eta-icon {
    font-size: 1.5rem;
    display: block;
    margin-bottom: 4px;
}
.os-eta-text {
    font-weight: 800;
    color: #f57f17;
    font-size: 0.9rem;
}
.os-eta-sub {
    font-size: 0.78rem;
    color: #999;
    font-weight: 600;
}

/* Responsive */
@media (max-width: 500px) {
    .order-success-modal {
        width: 96%;
        border-radius: 22px;
    }
    .os-banner { padding: 30px 18px 24px; }
    .os-banner h2 { font-size: 1.35rem; }
    .os-body { padding: 20px 18px 18px; }
    .os-detail-grid { gap: 10px; }
    .os-actions { flex-direction: column; }
    .os-btn-secondary { flex: 1; }
}
</style>

<canvas id="confetti-canvas"></canvas>
<div class="order-success-overlay" id="orderSuccessModal">
    <div class="order-success-modal">
        <button class="os-close" id="osClose" title="Close">&times;</button>

        <!-- Green success banner -->
        <div class="os-banner">
            <div class="os-check-wrap">
                <div class="os-check-circle">
                    <svg viewBox="0 0 48 48">
                        <path class="checkmark-path" d="M12 24 L21 33 L36 16" />
                    </svg>
                </div>
            </div>
            <h2>Order Placed! 🎉</h2>
            <p>Your order is being prepared</p>
        </div>

        <!-- Order body -->
        <div class="os-body">
            <div class="os-order-id-wrap">
                <span class="os-order-id">ORDER #<?= str_pad($newOrder['id'], 5, '0', STR_PAD_LEFT) ?></span>
            </div>

            <!-- ETA -->
            <div class="os-eta">
                <span class="os-eta-icon">🛵</span>
                <div class="os-eta-text">Estimated Delivery: 15–25 mins</div>
                <div class="os-eta-sub">We'll deliver straight to your room!</div>
            </div>

            <!-- Details grid -->
            <div class="os-detail-grid">
                <div class="os-detail-card">
                    <div class="os-label">Delivery Room</div>
                    <div class="os-value">🚪 <?= htmlspecialchars($newOrder['delivery_room']) ?></div>
                </div>
                <div class="os-detail-card">
                    <div class="os-label">Payment</div>
                    <div class="os-value"><?= $newOrder['payment_method'] === 'cash' ? '💵' : ($newOrder['payment_method'] === 'upi' ? '📱' : '💳') ?> <?= ucfirst($newOrder['payment_method']) ?></div>
                </div>
            </div>

            <!-- Items list -->
            <div class="os-items">
                <div class="os-items-title">Order Items</div>
                <?php foreach($newOrderItems as $item): ?>
                <div class="os-item-row">
                    <div class="os-item-left">
                        <span class="os-item-icon"><?= $item['icon'] ?></span>
                        <div>
                            <div class="os-item-name"><?= htmlspecialchars($item['name']) ?></div>
                            <div class="os-item-qty">× <?= $item['quantity'] ?></div>
                        </div>
                    </div>
                    <div class="os-item-price"><?= formatPrice($item['price'] * $item['quantity']) ?></div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Total -->
            <div class="os-total-row">
                <span class="os-total-label">Total Paid</span>
                <span class="os-total-amount"><?= formatPrice($newOrder['total_amount']) ?></span>
            </div>

            <!-- Action buttons -->
            <div class="os-actions">
                <button class="os-btn-primary" onclick="document.getElementById('orderSuccessModal').style.display='none'; document.getElementById('confetti-canvas').style.display='none';">
                    <i class="fas fa-check"></i> View My Orders
                </button>
                <a class="os-btn-secondary" href="shop.php">
                    <i class="fas fa-store"></i> Shop More
                </a>
            </div>
        </div>
    </div>
</div>

<script>
// ---- Confetti Animation ----
(function() {
    const canvas = document.getElementById('confetti-canvas');
    const ctx = canvas.getContext('2d');
    canvas.width = window.innerWidth;
    canvas.height = window.innerHeight;

    const colors = ['#00C853','#FF6B35','#FFD600','#2979FF','#FF4081','#00BFA5','#AA00FF','#FF9100'];
    const confetti = [];
    const total = 150;

    for (let i = 0; i < total; i++) {
        confetti.push({
            x: Math.random() * canvas.width,
            y: Math.random() * canvas.height - canvas.height,
            w: Math.random() * 10 + 5,
            h: Math.random() * 6 + 3,
            color: colors[Math.floor(Math.random() * colors.length)],
            vx: (Math.random() - 0.5) * 4,
            vy: Math.random() * 3 + 2,
            rot: Math.random() * 360,
            rotSpeed: (Math.random() - 0.5) * 10,
            opacity: 1
        });
    }

    let frame = 0;
    const maxFrames = 200;

    function draw() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        frame++;

        confetti.forEach(c => {
            c.x += c.vx;
            c.y += c.vy;
            c.rot += c.rotSpeed;
            c.vy += 0.04;

            if (frame > maxFrames - 60) {
                c.opacity = Math.max(0, c.opacity - 0.02);
            }

            ctx.save();
            ctx.translate(c.x, c.y);
            ctx.rotate(c.rot * Math.PI / 180);
            ctx.globalAlpha = c.opacity;
            ctx.fillStyle = c.color;
            ctx.fillRect(-c.w / 2, -c.h / 2, c.w, c.h);
            ctx.restore();
        });

        if (frame < maxFrames) {
            requestAnimationFrame(draw);
        } else {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            canvas.style.display = 'none';
        }
    }

    draw();

    window.addEventListener('resize', () => {
        canvas.width = window.innerWidth;
        canvas.height = window.innerHeight;
    });
})();

// ---- Modal Controls ----
document.getElementById('osClose').addEventListener('click', function() {
    const modal = document.getElementById('orderSuccessModal');
    modal.style.opacity = '0';
    modal.style.transition = 'opacity 0.3s ease';
    setTimeout(() => { modal.style.display = 'none'; }, 300);
    document.getElementById('confetti-canvas').style.display = 'none';
});

document.getElementById('orderSuccessModal').addEventListener('click', function(e) {
    if (e.target === this) {
        this.style.opacity = '0';
        this.style.transition = 'opacity 0.3s ease';
        setTimeout(() => { this.style.display = 'none'; }, 300);
        document.getElementById('confetti-canvas').style.display = 'none';
    }
});
</script>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>

<!-- Review Modal -->
<div class="review-modal-overlay" id="reviewModal">
    <div class="review-modal">
        <button class="review-modal-close" onclick="closeReviewModal()">&times;</button>
        <div class="review-modal-header">
            <span class="review-modal-icon" id="reviewProductIcon"></span>
            <h3 id="reviewProductName"></h3>
            <p>How was this product?</p>
        </div>
        <div class="review-modal-body">
            <div class="star-picker" id="starPicker">
                <i class="far fa-star" data-rating="1"></i>
                <i class="far fa-star" data-rating="2"></i>
                <i class="far fa-star" data-rating="3"></i>
                <i class="far fa-star" data-rating="4"></i>
                <i class="far fa-star" data-rating="5"></i>
            </div>
            <div class="star-picker-label" id="starLabel">Tap a star to rate</div>
            <textarea id="reviewText" class="review-textarea" placeholder="Write a review (optional)..."></textarea>
            <input type="hidden" id="reviewProductId">
            <input type="hidden" id="reviewOrderId">
            <input type="hidden" id="reviewRating" value="0">
            <button class="review-submit-btn" id="reviewSubmitBtn" onclick="submitReview()" disabled>
                <i class="fas fa-paper-plane"></i> Submit Review
            </button>
        </div>
    </div>
</div>
