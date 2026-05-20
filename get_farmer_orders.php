<?php
// get_farmer_orders.php
require_once 'config/session.php';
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

require_once 'config/mysqli.php';
$conn = bagd_mysqli();

// Get pending orders
$pending_sql = "SELECT o.*, u.full_name as buyer_name, u.phone as buyer_phone,
                p.crop, p.variety, p.storage_location
                FROM orders o
                JOIN users u ON o.buyer_id = u.id
                JOIN products p ON o.product_id = p.id
                WHERE o.farmer_id = ? AND o.status = 'pending'
                ORDER BY o.created_at DESC";

$pending_stmt = $conn->prepare($pending_sql);
$pending_stmt->bind_param("i", $currentUser['id']);
$pending_stmt->execute();
$pending_result = $pending_stmt->get_result();

$pending_orders = [];
while ($row = $pending_result->fetch_assoc()) {
    $pending_orders[] = $row;
}

// Get accepted/in-transit orders
$active_sql = "SELECT o.*, u.full_name as buyer_name, u.phone as buyer_phone,
               p.crop, p.variety, p.storage_location,
               d.id as delivery_id, d.status as delivery_status,
               d.hauler_id, h.full_name as hauler_name
               FROM orders o
               JOIN users u ON o.buyer_id = u.id
               JOIN products p ON o.product_id = p.id
               LEFT JOIN deliveries d ON o.id = d.order_id
               LEFT JOIN users h ON d.hauler_id = h.id
               WHERE o.farmer_id = ? AND o.status IN ('accepted', 'in_transit')
               ORDER BY o.updated_at DESC";

$active_stmt = $conn->prepare($active_sql);
$active_stmt->bind_param("i", $currentUser['id']);
$active_stmt->execute();
$active_result = $active_stmt->get_result();

$active_orders = [];
while ($row = $active_result->fetch_assoc()) {
    $active_orders[] = $row;
}

// Get completed orders
$completed_sql = "SELECT o.*, u.full_name as buyer_name, p.crop, p.variety,
                  r.rating, r.comment as review_comment
                  FROM orders o
                  JOIN users u ON o.buyer_id = u.id
                  JOIN products p ON o.product_id = p.id
                  LEFT JOIN reviews r ON o.id = r.order_id AND r.reviewed_id = o.farmer_id
                  WHERE o.farmer_id = ? AND o.status = 'delivered'
                  ORDER BY o.updated_at DESC
                  LIMIT 10";

$completed_stmt = $conn->prepare($completed_sql);
$completed_stmt->bind_param("i", $currentUser['id']);
$completed_stmt->execute();
$completed_result = $completed_stmt->get_result();

$completed_orders = [];
while ($row = $completed_result->fetch_assoc()) {
    $completed_orders[] = $row;
}

echo json_encode([
    'success' => true,
    'pending' => $pending_orders,
    'active' => $active_orders,
    'completed' => $completed_orders
]);

?>