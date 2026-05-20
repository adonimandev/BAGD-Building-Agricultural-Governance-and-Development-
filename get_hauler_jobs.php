<?php
// get_hauler_jobs.php
require_once 'config/session.php';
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

require_once 'config/mysqli.php';
$conn = bagd_mysqli();

// Get available deliveries
$jobs_sql = "SELECT d.*, o.order_number, o.buyer_id, o.farmer_id,
             CONCAT(p.crop, ' (', p.variety, ')') as product_name,
             o.quantity, u_farmer.full_name as farmer_name,
             u_buyer.full_name as buyer_name, u_buyer.phone as buyer_phone
             FROM deliveries d
             JOIN orders o ON d.order_id = o.id
             JOIN products p ON o.product_id = p.id
             JOIN users u_farmer ON o.farmer_id = u_farmer.id
             JOIN users u_buyer ON o.buyer_id = u_buyer.id
             WHERE d.status = 'pending'
             ORDER BY d.created_at DESC";

$jobs_result = $conn->query($jobs_sql);

$jobs = [];
while ($row = $jobs_result->fetch_assoc()) {
    $jobs[] = $row;
}

// Get hauler's active job
$active_sql = "SELECT d.*, o.order_number, o.buyer_id, o.farmer_id,
               CONCAT(p.crop, ' (', p.variety, ')') as product_name,
               o.quantity, u_farmer.full_name as farmer_name,
               u_buyer.full_name as buyer_name, u_buyer.phone as buyer_phone
               FROM deliveries d
               JOIN orders o ON d.order_id = o.id
               JOIN products p ON o.product_id = p.id
               JOIN users u_farmer ON o.farmer_id = u_farmer.id
               JOIN users u_buyer ON o.buyer_id = u_buyer.id
               WHERE d.hauler_id = ? AND d.status IN ('accepted', 'picked_up', 'in_transit')
               ORDER BY d.created_at DESC
               LIMIT 1";

$active_stmt = $conn->prepare($active_sql);
$active_stmt->bind_param("i", $currentUser['id']);
$active_stmt->execute();
$active_result = $active_stmt->get_result();
$active_job = $active_result->fetch_assoc();

echo json_encode([
    'success' => true,
    'jobs' => $jobs,
    'active_job' => $active_job
]);

?>