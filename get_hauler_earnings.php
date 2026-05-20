<?php
// get_hauler_earnings.php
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

// Get completed deliveries for this hauler
$sql = "SELECT 
            DATE(d.delivered_at) as date,
            CONCAT(d.pickup_location, ' → ', d.dropoff_location) as route,
            d.estimated_fare as fare
        FROM deliveries d
        WHERE d.hauler_id = ? AND d.status = 'delivered'
        ORDER BY d.delivered_at DESC
        LIMIT 10";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $currentUser['id']);
$stmt->execute();
$result = $stmt->get_result();

$earnings = [];
while ($row = $result->fetch_assoc()) {
    $earnings[] = $row;
}

// Get total earnings
$total_sql = "SELECT COALESCE(SUM(estimated_fare), 0) as total 
              FROM deliveries 
              WHERE hauler_id = ? AND status = 'delivered'";
$total_stmt = $conn->prepare($total_sql);
$total_stmt->bind_param("i", $currentUser['id']);
$total_stmt->execute();
$total_result = $total_stmt->get_result();
$total_row = $total_result->fetch_assoc();

echo json_encode([
    'success' => true,
    'earnings' => $earnings,
    'total' => $total_row['total']
]);

?>