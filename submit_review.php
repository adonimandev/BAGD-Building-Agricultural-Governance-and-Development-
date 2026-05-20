<?php
// submit_review.php
require_once 'config/session.php';
header('Content-Type: application/json');

if (!$user->isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$currentUser = $user->getCurrentUser();
$data = json_decode(file_get_contents('php://input'), true);

require_once 'config/mysqli.php';
$conn = bagd_mysqli();

// Verify order belongs to this buyer
$check_sql = "SELECT * FROM orders WHERE id = ? AND buyer_id = ? AND status = 'delivered'";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("ii", $data['order_id'], $currentUser['id']);
$check_stmt->execute();
$result = $check_stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Order not found or cannot be reviewed']);
    exit;
}

$order = $result->fetch_assoc();

// Insert review
$review_sql = "INSERT INTO reviews (order_id, reviewer_id, reviewed_id, rating, comment) 
               VALUES (?, ?, ?, ?, ?)";
$review_stmt = $conn->prepare($review_sql);
$review_stmt->bind_param(
    "iiiis",
    $data['order_id'],
    $currentUser['id'],
    $order['farmer_id'],
    $data['rating'],
    $data['comment']
);

if ($review_stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Review submitted successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to submit review']);
}

?>