<?php
/**
 * Legacy form endpoint — same as request_delivery but accepts POST fields.
 * Inserts into `deliveries` (not delivery_requests) so haulers see jobs.
 */
header('Content-Type: application/json');
require_once 'config/session.php';
require_once 'config/mysqli.php';

if (!$user->isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$currentUser = $user->getCurrentUser();
if (($currentUser['user_type'] ?? '') !== 'farmer') {
    echo json_encode(['success' => false, 'message' => 'Only farmers can request pickup']);
    exit;
}

$order_id = (int) ($_POST['order_id'] ?? 0);
$pickup = trim($_POST['pickup'] ?? '');
$dropoff = trim($_POST['dropoff'] ?? '');

if ($order_id < 1 || $pickup === '' || $dropoff === '') {
    echo json_encode(['success' => false, 'message' => 'All fields required']);
    exit;
}

$conn = bagd_mysqli();
$farmer_id = (int) $currentUser['id'];

$order_sql = "SELECT o.id, o.status FROM orders o WHERE o.id = ? AND o.farmer_id = ?";
$st = $conn->prepare($order_sql);
$st->bind_param("ii", $order_id, $farmer_id);
$st->execute();
$res = $st->get_result();
if ($res->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Order not found']);
    exit;
}
$row = $res->fetch_assoc();
if ($row['status'] !== 'accepted') {
    echo json_encode(['success' => false, 'message' => 'Accept the order first, then request a hauler']);
    exit;
}

$dup_sql = "SELECT id FROM deliveries WHERE order_id = ? AND status NOT IN ('delivered', 'cancelled') LIMIT 1";
$dup = $conn->prepare($dup_sql);
$dup->bind_param("i", $order_id);
$dup->execute();
if ($dup->get_result()->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'A delivery is already open for this order']);
    exit;
}

$ins = $conn->prepare(
    "INSERT INTO deliveries (order_id, pickup_location, dropoff_location, status) VALUES (?, ?, ?, 'pending')"
);
$ins->bind_param("iss", $order_id, $pickup, $dropoff);

if ($ins->execute()) {
    echo json_encode(['success' => true, 'message' => 'Pickup requested — haulers will see this job']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to save delivery']);
}
