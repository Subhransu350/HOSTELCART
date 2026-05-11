<?php
require_once 'includes/config.php';
if (!isLoggedIn()) redirect('login.php');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('cart.php');

$user_id = $_SESSION['user_id'];
$room = sanitize($conn, $_POST['room'] ?? '');
$notes = sanitize($conn, $_POST['notes'] ?? '');
$payment = in_array($_POST['payment'] ?? '', ['cash','upi','wallet']) ? $_POST['payment'] : 'cash';

// Get cart
$cartItems = $conn->query("SELECT c.*, p.price, p.stock, p.name FROM cart c JOIN products p ON c.product_id=p.id WHERE c.user_id=$user_id");
$items = [];
$subtotal = 0;
while($item = $cartItems->fetch_assoc()) {
    $items[] = $item;
    $subtotal += $item['price'] * $item['quantity'];
}

if (empty($items)) { redirect('cart.php?error=Cart+is+empty'); }

$total = $subtotal + 10; // delivery

// Wallet check
if ($payment === 'wallet') {
    $walletBal = getWalletBalance($conn, $user_id);
    if ($walletBal < $total) {
        redirect('cart.php?error=Insufficient+wallet+balance');
    }
}

// Stock check
foreach ($items as $item) {
    if ($item['quantity'] > $item['stock']) {
        redirect('cart.php?error=' . urlencode($item['name'] . ' has insufficient stock'));
    }
}

// Create order
$conn->begin_transaction();
try {
    $conn->query("INSERT INTO orders (user_id, total_amount, delivery_room, payment_method, notes) VALUES ($user_id, $total, '$room', '$payment', '$notes')");
    $order_id = $conn->insert_id;

    foreach ($items as $item) {
        $price = $item['price'];
        $qty = $item['quantity'];
        $pid = $item['product_id'];
        $conn->query("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES ($order_id, $pid, $qty, $price)");
        // Deduct stock
        $conn->query("UPDATE products SET stock = stock - $qty WHERE id=$pid");
    }

    // Deduct wallet if selected
    if ($payment === 'wallet') {
        $conn->query("UPDATE wallet SET balance = balance - $total WHERE user_id=$user_id");
    }

    // Update room in profile
    $conn->query("UPDATE users SET room_number='$room' WHERE id=$user_id");
    $_SESSION['room'] = $room;

    // Clear cart
    $conn->query("DELETE FROM cart WHERE user_id=$user_id");

    $conn->commit();
    redirect('orders.php?new=' . $order_id);
} catch (Exception $e) {
    $conn->rollback();
    redirect('cart.php?error=' . urlencode('Order failed: ' . $e->getMessage()));
}
?>
