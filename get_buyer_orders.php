<?php
// get_buyer_orders.php
require_once 'config/session.php';
header('Content-Type: application/json');

if (!$user->isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$currentUser = $user->getCurrentUser();
if ($currentUser['user_type'] != 'buyer') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once 'config/mysqli.php';
$conn = bagd_mysqli();

// Get pending orders
$pending_sql = "SELECT o.*, p.crop, p.variety, u.full_name as farmer_name,
                u.phone as farmer_phone
                FROM orders o
                JOIN products p ON o.product_id = p.id
                JOIN users u ON o.farmer_id = u.id
                WHERE o.buyer_id = ? AND o.status = 'pending'
                ORDER BY o.created_at DESC";

$pending_stmt = $conn->prepare($pending_sql);
$pending_stmt->bind_param("i", $currentUser['id']);
$pending_stmt->execute();
$pending_result = $pending_stmt->get_result();

$pending_orders = [];
while ($row = $pending_result->fetch_assoc()) {
    $pending_orders[] = $row;
}

// Get in-transit orders
$transit_sql = "SELECT o.*, p.crop, p.variety, u_farmer.full_name as farmer_name,
                d.status as delivery_status, d.hauler_id,
                u_hauler.full_name as hauler_name, u_hauler.phone as hauler_phone
                FROM orders o
                JOIN products p ON o.product_id = p.id
                JOIN users u_farmer ON o.farmer_id = u_farmer.id
                LEFT JOIN deliveries d ON o.id = d.order_id
                LEFT JOIN users u_hauler ON d.hauler_id = u_hauler.id
                WHERE o.buyer_id = ? AND o.status IN ('accepted', 'in_transit')
                ORDER BY o.updated_at DESC";

$transit_stmt = $conn->prepare($transit_sql);
$transit_stmt->bind_param("i", $currentUser['id']);
$transit_stmt->execute();
$transit_result = $transit_stmt->get_result();

$transit_orders = [];
while ($row = $transit_result->fetch_assoc()) {
    $ds = $row['delivery_status'] ?? null;
    $has_hauler = !empty($row['hauler_name']);
    if (!$ds || $ds === 'pending') {
        $row['tracking_label'] = $has_hauler ? 'Hauler assigned' : 'Finding a hauler';
    } elseif ($ds === 'accepted') {
        $row['tracking_label'] = 'Pickup scheduled';
    } elseif ($ds === 'picked_up' || ($row['status'] ?? '') === 'in_transit') {
        $row['tracking_label'] = 'On the way';
    } else {
        $row['tracking_label'] = ucfirst(str_replace('_', ' ', (string) $ds));
    }
    $transit_orders[] = $row;
}

// Get delivered orders
$delivered_sql = "SELECT o.*, p.crop, p.variety, u_farmer.full_name as farmer_name,
                  r.rating, r.comment as review_comment
                  FROM orders o
                  JOIN products p ON o.product_id = p.id
                  JOIN users u_farmer ON o.farmer_id = u_farmer.id
                  LEFT JOIN reviews r ON o.id = r.order_id AND r.reviewed_id = o.farmer_id
                  WHERE o.buyer_id = ? AND o.status = 'delivered'
                  ORDER BY o.updated_at DESC
                  LIMIT 20";

$delivered_stmt = $conn->prepare($delivered_sql);
$delivered_stmt->bind_param("i", $currentUser['id']);
$delivered_stmt->execute();
$delivered_result = $delivered_stmt->get_result();

$delivered_orders = [];
while ($row = $delivered_result->fetch_assoc()) {
    $delivered_orders[] = $row;
}

echo json_encode([
    'success' => true,
    'pending' => $pending_orders,
    'transit' => $transit_orders,
    'delivered' => $delivered_orders
]);

?>