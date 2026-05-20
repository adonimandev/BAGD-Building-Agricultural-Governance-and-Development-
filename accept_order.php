<?php
// accept_order.php
require_once 'config/session.php';
require_once __DIR__ . '/offers/_lib.php';
header('Content-Type: application/json');

if (!$user->isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$currentUser = $user->getCurrentUser();
if ($currentUser['user_type'] != 'farmer') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$order_id = (int) ($data['order_id'] ?? 0);

if ($order_id < 1) {
    echo json_encode(['success' => false, 'message' => 'Invalid order']);
    exit;
}

require_once 'config/mysqli.php';
$conn = bagd_mysqli();

// Verify order belongs to this farmer
$check_sql = "SELECT * FROM orders WHERE id = ? AND farmer_id = ? AND status = 'pending'";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("ii", $order_id, $currentUser['id']);
$check_stmt->execute();
$result = $check_stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Order not found or already processed']);
    exit;
}

// Update order status
$update_sql = "UPDATE orders SET status = 'accepted', updated_at = NOW() WHERE id = ?";
$update_stmt = $conn->prepare($update_sql);
$update_stmt->bind_param("i", $order_id);

if ($update_stmt->execute()) {
    // Timeline event
    try {
        $oid = (int) $order_id;
        $conn2 = $conn; // same mysqli
        offers_add_order_event($conn2, $oid, 'order_accepted', 'Farmer accepted the order', ['by' => (int) $currentUser['id']]);
    } catch (Throwable $e) {}
    echo json_encode(['success' => true, 'message' => 'Order accepted successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to accept order']);
}

?>