<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/_lib.php';

if (!$user->isLoggedIn()) {
    offers_json(['success' => false, 'message' => 'Not logged in'], 401);
}
$me = $user->getCurrentUser();
if (($me['user_type'] ?? '') !== 'buyer') {
    offers_json(['success' => false, 'message' => 'Only buyers can send offers'], 403);
}

$data = json_decode(file_get_contents('php://input'), true) ?: [];
$productId = (int) ($data['product_id'] ?? 0);
$quantity = (float) ($data['quantity'] ?? 0);
$offerPrice = (float) ($data['offer_price'] ?? 0);
$deliveryDate = trim((string) ($data['delivery_date'] ?? ''));
$note = trim((string) ($data['message'] ?? ''));

if ($productId < 1 || $quantity <= 0 || $offerPrice <= 0) {
    offers_json(['success' => false, 'message' => 'Product, quantity, and offer price are required'], 400);
}

$conn = offers_conn();

// Validate product exists and is available; get farmer id
$p = $conn->prepare("SELECT id, farmer_id, crop, variety, price, status FROM products WHERE id = ? LIMIT 1");
$p->bind_param("i", $productId);
$p->execute();
$prod = $p->get_result()->fetch_assoc();
if (!$prod || ($prod['status'] ?? '') !== 'available') {
    offers_json(['success' => false, 'message' => 'Product not available'], 404);
}

$farmerId = (int) $prod['farmer_id'];

$conn->begin_transaction();
try {
    $dd = $deliveryDate !== '' ? $deliveryDate : null;
    $st = $conn->prepare("INSERT INTO offers (product_id, buyer_id, farmer_id, quantity, offer_price, delivery_date, status) VALUES (?, ?, ?, ?, ?, ?, 'open')");
    $buyerId = (int) $me['id'];
    $st->bind_param("iiidds", $productId, $buyerId, $farmerId, $quantity, $offerPrice, $dd);
    if (!$st->execute()) {
        throw new Exception('Failed to create offer');
    }
    $offerId = (int) $conn->insert_id;

    $title = trim(($prod['crop'] ?? 'Product') . ' ' . ($prod['variety'] ? '(' . $prod['variety'] . ')' : ''));
    $systemMsg = "Offer created for {$title}: {$quantity} kg at ETB {$offerPrice}/kg.";
    offers_add_message($conn, $offerId, 'system', null, $systemMsg);
    if ($note !== '') {
        offers_add_message($conn, $offerId, 'buyer', $buyerId, $note);
    }

    $conn->commit();
    offers_json(['success' => true, 'offer_id' => $offerId]);
} catch (Throwable $e) {
    $conn->rollback();
    offers_json(['success' => false, 'message' => $e->getMessage()], 500);
}

