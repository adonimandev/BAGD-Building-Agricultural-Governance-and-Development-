<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/_lib.php';

if (!$user->isLoggedIn()) {
    offers_json(['success' => false, 'message' => 'Not logged in'], 401);
}
$me = $user->getCurrentUser();
$role = (string) ($me['user_type'] ?? '');
$meId = (int) ($me['id'] ?? 0);

if (!in_array($role, ['buyer', 'farmer'], true)) {
    offers_json(['success' => false, 'message' => 'Unsupported user type'], 403);
}

$conn = offers_conn();

if ($role === 'buyer') {
    $st = $conn->prepare(
        "SELECT o.*, p.crop, p.variety, p.storage_location, u.full_name AS farmer_name
         FROM offers o
         JOIN products p ON o.product_id = p.id
         JOIN users u ON o.farmer_id = u.id
         WHERE o.buyer_id = ?
         ORDER BY o.updated_at DESC
         LIMIT 80"
    );
} else {
    $st = $conn->prepare(
        "SELECT o.*, p.crop, p.variety, p.storage_location, u.full_name AS buyer_name
         FROM offers o
         JOIN products p ON o.product_id = p.id
         JOIN users u ON o.buyer_id = u.id
         WHERE o.farmer_id = ?
         ORDER BY o.updated_at DESC
         LIMIT 80"
    );
}
$st->bind_param("i", $meId);
$st->execute();
$res = $st->get_result();
$rows = [];
while ($r = $res->fetch_assoc()) $rows[] = $r;

offers_json(['success' => true, 'offers' => $rows]);

