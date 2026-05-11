<?php
// ajax/cart.php
require_once '../includes/config.php';
header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';
$product_id = (int)($_POST['product_id'] ?? 0);

if ($action === 'add') {
    // Check product exists & in stock
    $pq = $conn->query("SELECT id, name, stock FROM products WHERE id=$product_id AND is_available=1");
    if (!$pq || $pq->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Product not available']);
        exit;
    }
    $product = $pq->fetch_assoc();
    if ($product['stock'] <= 0) {
        echo json_encode(['success' => false, 'message' => 'Out of stock!']);
        exit;
    }
    // Add or increment
    $existing = $conn->query("SELECT id, quantity FROM cart WHERE user_id=$user_id AND product_id=$product_id");
    if ($existing->num_rows > 0) {
        $row = $existing->fetch_assoc();
        $newQty = $row['quantity'] + 1;
        if ($newQty > $product['stock']) {
            echo json_encode(['success' => false, 'message' => 'Max stock reached!']);
            exit;
        }
        $conn->query("UPDATE cart SET quantity=$newQty WHERE user_id=$user_id AND product_id=$product_id");
    } else {
        $conn->query("INSERT INTO cart (user_id, product_id, quantity) VALUES ($user_id, $product_id, 1)");
        $newQty = 1;
    }
    echo json_encode([
        'success' => true,
        'message' => $product['name'] . ' added to cart!',
        'qty' => $newQty,
        'cart_count' => getCartCount($conn, $user_id)
    ]);

} elseif ($action === 'update') {
    $delta = (int)($_POST['delta'] ?? 0);
    $existing = $conn->query("SELECT id, quantity FROM cart WHERE user_id=$user_id AND product_id=$product_id");
    if ($existing->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Item not in cart']);
        exit;
    }
    $row = $existing->fetch_assoc();
    $newQty = $row['quantity'] + $delta;
    if ($newQty <= 0) {
        $conn->query("DELETE FROM cart WHERE user_id=$user_id AND product_id=$product_id");
        $newQty = 0;
    } else {
        // Check stock
        $pq = $conn->query("SELECT stock FROM products WHERE id=$product_id");
        $stock = $pq->fetch_assoc()['stock'];
        if ($newQty > $stock) {
            echo json_encode(['success' => false, 'message' => 'Max stock reached!', 'qty' => $row['quantity']]);
            exit;
        }
        $conn->query("UPDATE cart SET quantity=$newQty WHERE user_id=$user_id AND product_id=$product_id");
    }
    echo json_encode([
        'success' => true,
        'qty' => $newQty,
        'cart_count' => getCartCount($conn, $user_id)
    ]);

} elseif ($action === 'remove') {
    $conn->query("DELETE FROM cart WHERE user_id=$user_id AND product_id=$product_id");
    echo json_encode(['success' => true, 'cart_count' => getCartCount($conn, $user_id)]);

} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
?>
