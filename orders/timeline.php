<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/mysqli.php';

header('Content-Type: application/json; charset=utf-8');

if (!$user->isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}
$me = $user->getCurrentUser();
$orderId = (int) ($_GET['order_id'] ?? 0);
if ($orderId < 1) {
    echo json_encode(['success' => false, 'message' => 'Missing order_id']);
    exit;
}

$conn = bagd_mysqli();

$o = $conn->prepare("SELECT * FROM orders WHERE id = ? LIMIT 1");
$o->bind_param("i", $orderId);
$o->execute();
$order = $o->get_result()->fetch_assoc();
if (!$order) {
    echo json_encode(['success' => false, 'message' => 'Order not found']);
    exit;
}

$meId = (int) ($me['id'] ?? 0);
$role = (string) ($me['user_type'] ?? '');
$allowed = ($role === 'buyer' && $meId === (int) $order['buyer_id']) || ($role === 'farmer' && $meId === (int) $order['farmer_id']) || ($role === 'hauler');
if (!$allowed) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

// Load events + delivery info (if any)
$ev = $conn->prepare("SELECT * FROM order_events WHERE order_id = ? ORDER BY created_at ASC, id ASC LIMIT 200");
$ev->bind_param("i", $orderId);
$ev->execute();
$events = [];
$r = $ev->get_result();
while ($row = $r->fetch_assoc()) $events[] = $row;

$d = $conn->prepare("SELECT * FROM deliveries WHERE order_id = ? LIMIT 1");
$d->bind_param("i", $orderId);
$d->execute();
$delivery = $d->get_result()->fetch_assoc();

echo json_encode(['success' => true, 'order' => $order, 'events' => $events, 'delivery' => $delivery], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

