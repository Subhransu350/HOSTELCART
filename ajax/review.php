<?php
// ajax/review.php
require_once '../includes/config.php';
header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

$user_id = $_SESSION['user_id'];
$action = $_POST['action'] ?? '';

if ($action === 'submit') {
    $product_id = (int)($_POST['product_id'] ?? 0);
    $order_id = (int)($_POST['order_id'] ?? 0);
    $rating = (int)($_POST['rating'] ?? 0);
    $review_text = sanitize($conn, $_POST['review_text'] ?? '');

    // Validate rating
    if ($rating < 1 || $rating > 5) {
        echo json_encode(['success' => false, 'message' => 'Rating must be between 1 and 5']);
        exit;
    }

    // Verify order belongs to user and is delivered
    $order = $conn->query("SELECT id, status FROM orders WHERE id=$order_id AND user_id=$user_id")->fetch_assoc();
    if (!$order) {
        echo json_encode(['success' => false, 'message' => 'Order not found']);
        exit;
    }
    if ($order['status'] !== 'delivered') {
        echo json_encode(['success' => false, 'message' => 'You can only review delivered orders']);
        exit;
    }

    // Verify product was in this order
    $inOrder = $conn->query("SELECT id FROM order_items WHERE order_id=$order_id AND product_id=$product_id")->num_rows;
    if (!$inOrder) {
        echo json_encode(['success' => false, 'message' => 'Product not in this order']);
        exit;
    }

    // Check if already reviewed
    $exists = $conn->query("SELECT id FROM reviews WHERE user_id=$user_id AND product_id=$product_id AND order_id=$order_id")->num_rows;
    if ($exists) {
        echo json_encode(['success' => false, 'message' => 'You already reviewed this product for this order']);
        exit;
    }

    // Insert review
    $stmt = $conn->prepare("INSERT INTO reviews (user_id, product_id, order_id, rating, review_text) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("iiiis", $user_id, $product_id, $order_id, $rating, $review_text);

    if ($stmt->execute()) {
        // Get updated average
        $avg = $conn->query("SELECT AVG(rating) as avg_rating, COUNT(*) as cnt FROM reviews WHERE product_id=$product_id")->fetch_assoc();
        echo json_encode([
            'success' => true,
            'message' => 'Review submitted successfully!',
            'avg_rating' => round($avg['avg_rating'], 1),
            'review_count' => (int)$avg['cnt']
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to submit review']);
    }
    $stmt->close();

} else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
?>
