<?php
// request_delivery.php — creates a row in `deliveries` so haulers see jobs in get_hauler_jobs.php.
// Order stays `accepted` until hauler confirms pickup (then in_transit).
require_once 'config/session.php';
require_once 'config/mysqli.php';
require_once __DIR__ . '/offers/_lib.php';
header('Content-Type: application/json');

if (!$user->isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$currentUser = $user->getCurrentUser();
if ($currentUser['user_type'] != 'farmer') {
    echo json_encode(['success' => false, 'message' => 'Only farmers can request delivery']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$order_id = isset($data['order_id']) ? (int) $data['order_id'] : 0;
$pickup = trim($data['pickup_location'] ?? '');
$dropoff = trim($data['dropoff_location'] ?? '');

if ($order_id < 1 || $pickup === '' || $dropoff === '') {
    echo json_encode(['success' => false, 'message' => 'Order id, pickup, and dropoff are required']);
    exit;
}

$conn = bagd_mysqli();
$farmer_id = (int) $currentUser['id'];

$order_sql = "SELECT o.id, o.status FROM orders o
              WHERE o.id = ? AND o.farmer_id = ?";
$order_stmt = $conn->prepare($order_sql);
$order_stmt->bind_param("ii", $order_id, $farmer_id);
$order_stmt->execute();
$order_result = $order_stmt->get_result();

if ($order_result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Order not found']);
    exit;
}

$order = $order_result->fetch_assoc();
if ($order['status'] !== 'accepted') {
    echo json_encode(['success' => false, 'message' => 'Accept the order first, then request a hauler']);
    exit;
}

$dup_sql = "SELECT id FROM deliveries WHERE order_id = ? AND status NOT IN ('delivered', 'cancelled') LIMIT 1";
$dup_stmt = $conn->prepare($dup_sql);
$dup_stmt->bind_param("i", $order_id);
$dup_stmt->execute();
if ($dup_stmt->get_result()->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'A delivery is already open for this order']);
    exit;
}

$delivery_sql = "INSERT INTO deliveries (order_id, pickup_location, dropoff_location, status)
                 VALUES (?, ?, ?, 'pending')";
$delivery_stmt = $conn->prepare($delivery_sql);
$delivery_stmt->bind_param("iss", $order_id, $pickup, $dropoff);

if ($delivery_stmt->execute()) {
    try {
        offers_add_order_event($conn, $order_id, 'delivery_requested', 'Farmer requested a hauler', [
            'pickup_location' => $pickup,
            'dropoff_location' => $dropoff
        ]);
    } catch (Throwable $e) {}
    echo json_encode(['success' => true, 'message' => 'Haulers can now see this job. Order stays accepted until pickup.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to request delivery']);
}
?>