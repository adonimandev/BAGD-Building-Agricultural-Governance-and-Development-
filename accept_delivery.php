<?php
// accept_delivery.php
require_once 'config/session.php';
require_once __DIR__ . '/offers/_lib.php';
header('Content-Type: application/json');

if (!$user->isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$currentUser = $user->getCurrentUser();
if ($currentUser['user_type'] != 'hauler') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$delivery_id = $data['delivery_id'];

require_once 'config/mysqli.php';
$conn = bagd_mysqli();

// Check if delivery is still available
$check_sql = "SELECT * FROM deliveries WHERE id = ? AND status = 'pending'";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("i", $delivery_id);
$check_stmt->execute();
$result = $check_stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Delivery no longer available']);
    exit;
}

// Update delivery
$update_sql = "UPDATE deliveries SET hauler_id = ?, status = 'accepted', accepted_at = NOW() 
               WHERE id = ?";
$update_stmt = $conn->prepare($update_sql);
$update_stmt->bind_param("ii", $currentUser['id'], $delivery_id);

if ($update_stmt->execute()) {
    // Timeline event
    try {
        // get order_id for this delivery
        $oid = null;
        $od = $conn->prepare("SELECT order_id FROM deliveries WHERE id = ? LIMIT 1");
        $od->bind_param("i", $delivery_id);
        $od->execute();
        $oid = (int) ($od->get_result()->fetch_assoc()['order_id'] ?? 0);
        if ($oid > 0) {
            offers_add_order_event($conn, $oid, 'hauler_assigned', 'Hauler accepted the delivery job', ['hauler_id' => (int) $currentUser['id']]);
        }
    } catch (Throwable $e) {}
    echo json_encode(['success' => true, 'message' => 'Delivery accepted successfully']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to accept delivery']);
}

?>