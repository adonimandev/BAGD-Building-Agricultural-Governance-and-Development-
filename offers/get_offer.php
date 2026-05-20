<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/_lib.php';

if (!$user->isLoggedIn()) {
    offers_json(['success' => false, 'message' => 'Not logged in'], 401);
}
$me = $user->getCurrentUser();
$offerId = (int) ($_GET['offer_id'] ?? 0);
if ($offerId < 1) {
    offers_json(['success' => false, 'message' => 'Missing offer_id'], 400);
}

$conn = offers_conn();

$o = $conn->prepare(
    "SELECT o.*, p.crop, p.variety, p.storage_location, b.full_name AS buyer_name, f.full_name AS farmer_name
     FROM offers o
     JOIN products p ON o.product_id = p.id
     JOIN users b ON o.buyer_id = b.id
     JOIN users f ON o.farmer_id = f.id
     WHERE o.id = ? LIMIT 1"
);
$o->bind_param("i", $offerId);
$o->execute();
$offer = $o->get_result()->fetch_assoc();
if (!$offer) {
    offers_json(['success' => false, 'message' => 'Offer not found'], 404);
}

$role = (string) ($me['user_type'] ?? '');
$meId = (int) ($me['id'] ?? 0);
$allowed = ($role === 'buyer' && $meId === (int) $offer['buyer_id']) || ($role === 'farmer' && $meId === (int) $offer['farmer_id']);
if (!$allowed) {
    offers_json(['success' => false, 'message' => 'Unauthorized'], 403);
}

$m = $conn->prepare("SELECT * FROM offer_messages WHERE offer_id = ? ORDER BY id ASC LIMIT 200");
$m->bind_param("i", $offerId);
$m->execute();
$res = $m->get_result();
$msgs = [];
while ($row = $res->fetch_assoc()) $msgs[] = $row;

offers_json(['success' => true, 'offer' => $offer, 'messages' => $msgs]);

