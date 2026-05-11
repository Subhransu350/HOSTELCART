<?php
// includes/config.php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'hostel_cart');
define('SITE_NAME', 'HostelCart');
define('CURRENCY', '₹');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die(json_encode(['error' => 'Database connection failed: ' . $conn->connect_error]));
}
$conn->set_charset('utf8mb4');

session_start();

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}
function redirect($url) {
    header("Location: $url");
    exit;
}
function sanitize($conn, $val) {
    return $conn->real_escape_string(trim($val));
}
function formatPrice($price) {
    return CURRENCY . number_format($price, 2);
}
function getCartCount($conn, $user_id) {
    $r = $conn->query("SELECT SUM(quantity) as cnt FROM cart WHERE user_id=$user_id");
    $row = $r->fetch_assoc();
    return $row['cnt'] ?? 0;
}
function getWalletBalance($conn, $user_id) {
    $r = $conn->query("SELECT balance FROM wallet WHERE user_id=$user_id");
    if ($r && $r->num_rows) return $r->fetch_assoc()['balance'];
    return 0;
}
function getProductRatings($conn, $productIds = []) {
    $ratings = [];
    if (empty($productIds)) {
        $res = $conn->query("SELECT product_id, AVG(rating) as avg_rating, COUNT(*) as review_count FROM reviews GROUP BY product_id");
    } else {
        $ids = implode(',', array_map('intval', $productIds));
        $res = $conn->query("SELECT product_id, AVG(rating) as avg_rating, COUNT(*) as review_count FROM reviews WHERE product_id IN ($ids) GROUP BY product_id");
    }
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $ratings[$row['product_id']] = [
                'avg' => round($row['avg_rating'], 1),
                'count' => (int)$row['review_count']
            ];
        }
    }
    return $ratings;
}

function renderStars($avg, $count = 0, $small = false) {
    $sizeClass = $small ? 'stars-sm' : '';
    $html = '<div class="star-rating ' . $sizeClass . '">';
    for ($i = 1; $i <= 5; $i++) {
        if ($i <= floor($avg)) {
            $html .= '<i class="fas fa-star"></i>';
        } elseif ($i - 0.5 <= $avg) {
            $html .= '<i class="fas fa-star-half-alt"></i>';
        } else {
            $html .= '<i class="far fa-star"></i>';
        }
    }
    if ($count > 0) {
        $html .= '<span class="star-count">(' . $count . ')</span>';
    }
    $html .= '</div>';
    return $html;
}
?>
