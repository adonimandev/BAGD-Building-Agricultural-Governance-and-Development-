<?php
// update_delivery_status.php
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
$status = $data['status'];

require_once 'config/mysqli.php';
$conn = bagd_mysqli();

// Verify delivery belongs to this hauler
$check_sql = "SELECT d.*, o.id as order_id FROM deliveries d 
              JOIN orders o ON d.order_id = o.id
              WHERE d.id = ? AND d.hauler_id = ?";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("ii", $delivery_id, $currentUser['id']);
$check_stmt->execute();
$result = $check_stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Delivery not found']);
    exit;
}

$delivery = $result->fetch_assoc();

// Update delivery status
$update_delivery_sql = "";
$order_status = "";

switch ($status) {
    case 'picked_up':
        $update_delivery_sql = "UPDATE deliveries SET status = 'picked_up', picked_up_at = NOW() WHERE id = ?";
        $order_status = "in_transit";
        break;
    case 'delivered':
        $update_delivery_sql = "UPDATE deliveries SET status = 'delivered', delivered_at = NOW() WHERE id = ?";
        $order_status = "delivered";
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid status']);
        exit;
}

$conn->begin_transaction();

try {
    // Update delivery
    $update_stmt = $conn->prepare($update_delivery_sql);
    $update_stmt->bind_param("i", $delivery_id);
    $update_stmt->execute();
    
    // Update order status
    if ($order_status) {
        $update_order_sql = "UPDATE orders SET status = ? WHERE id = ?";
        $update_order_stmt = $conn->prepare($update_order_sql);
        $update_order_stmt->bind_param("si", $order_status, $delivery['order_id']);
        $update_order_stmt->execute();
    }
    
    $conn->commit();
    
    $message = $status === 'picked_up' ? 'Pickup confirmed' : 'Delivery completed';
    try {
        $etype = $status === 'picked_up' ? 'picked_up' : 'delivered';
        offers_add_order_event($conn, (int) $delivery['order_id'], $etype, $message, ['hauler_id' => (int) $currentUser['id']]);
    } catch (Throwable $e) {}
    echo json_encode(['success' => true, 'message' => $message]);
    
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => 'Failed to update status']);
}

?>