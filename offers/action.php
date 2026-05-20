<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/_lib.php';

if (!$user->isLoggedIn()) {
    offers_json(['success' => false, 'message' => 'Not logged in'], 401);
}
$me = $user->getCurrentUser();
$role = (string) ($me['user_type'] ?? '');
$meId = (int) ($me['id'] ?? 0);

$data = json_decode(file_get_contents('php://input'), true) ?: [];
$offerId = (int) ($data['offer_id'] ?? 0);
$action = trim((string) ($data['action'] ?? '')); // accept|reject|counter|message|cancel
$message = trim((string) ($data['message'] ?? ''));

if ($offerId < 1 || $action === '') {
    offers_json(['success' => false, 'message' => 'Missing offer_id/action'], 400);
}

$conn = offers_conn();
$o = $conn->prepare("SELECT o.*, p.crop, p.variety, p.status AS product_status FROM offers o JOIN products p ON o.product_id = p.id WHERE o.id = ? LIMIT 1");
$o->bind_param("i", $offerId);
$o->execute();
$offer = $o->get_result()->fetch_assoc();
if (!$offer) offers_json(['success' => false, 'message' => 'Offer not found'], 404);

$isBuyer = $role === 'buyer' && $meId === (int) $offer['buyer_id'];
$isFarmer = $role === 'farmer' && $meId === (int) $offer['farmer_id'];
if (!$isBuyer && !$isFarmer) offers_json(['success' => false, 'message' => 'Unauthorized'], 403);

$conn->begin_transaction();
try {
    $newStatus = null;

    if ($action === 'message') {
        if ($message === '') throw new Exception('Message required');
        offers_add_message($conn, $offerId, $isBuyer ? 'buyer' : 'farmer', $meId, $message);
    } elseif ($action === 'cancel') {
        if (!$isBuyer) throw new Exception('Only buyer can cancel');
        $newStatus = 'cancelled';
        offers_add_message($conn, $offerId, 'system', null, 'Buyer cancelled the offer.');
    } elseif ($action === 'reject') {
        if (!$isFarmer) throw new Exception('Only farmer can reject');
        $newStatus = 'rejected';
        offers_add_message($conn, $offerId, 'system', null, 'Farmer rejected the offer.');
        if ($message !== '') offers_add_message($conn, $offerId, 'farmer', $meId, $message);
    } elseif ($action === 'counter') {
        if (!$isFarmer) throw new Exception('Only farmer can counter');
        $qty = isset($data['quantity']) ? (float) $data['quantity'] : (float) $offer['quantity'];
        $price = isset($data['offer_price']) ? (float) $data['offer_price'] : (float) $offer['offer_price'];
        if ($qty <= 0 || $price <= 0) throw new Exception('Invalid counter values');
        $newStatus = 'countered';
        $st = $conn->prepare("UPDATE offers SET quantity = ?, offer_price = ?, status = 'countered' WHERE id = ?");
        $st->bind_param("ddi", $qty, $price, $offerId);
        $st->execute();
        offers_add_message($conn, $offerId, 'system', null, "Farmer countered: {$qty} kg at ETB {$price}/kg.");
        if ($message !== '') offers_add_message($conn, $offerId, 'farmer', $meId, $message);
    } elseif ($action === 'accept') {
        if (!$isFarmer) throw new Exception('Only farmer can accept');
        if (($offer['status'] ?? '') === 'accepted') throw new Exception('Offer already accepted');
        if (($offer['product_status'] ?? '') !== 'available') throw new Exception('Product is no longer available');

        $newStatus = 'accepted';
        offers_add_message($conn, $offerId, 'system', null, 'Farmer accepted the offer.');
        if ($message !== '') offers_add_message($conn, $offerId, 'farmer', $meId, $message);

        // Create an order immediately so delivery tracking can start (connected flow).
        $orderNumber = 'OFF-' . date('Ymd') . '-' . uniqid();
        $buyerId = (int) $offer['buyer_id'];
        $farmerId = (int) $offer['farmer_id'];
        $productId = (int) $offer['product_id'];
        $quantity = (float) $offer['quantity'];
        $offerPrice = (float) $offer['offer_price'];
        $totalAmount = $quantity * $offerPrice;
        $deliveryFee = 150.0;
        $tax = $totalAmount * 0.15;

        // Delivery address/instructions can be updated later by buyer in a real app; keep placeholders for demo.
        $deliveryAddress = 'To be confirmed by buyer';
        $deliveryInstructions = '';
        $paymentMethod = 'offer';

        $ins = $conn->prepare(
            "INSERT INTO orders (order_number, buyer_id, farmer_id, product_id, quantity, total_amount, delivery_fee, tax, payment_method, delivery_address, delivery_instructions, status, payment_status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'accepted', 'pending')"
        );
        $ins->bind_param(
            "siiidddssss",
            $orderNumber,
            $buyerId,
            $farmerId,
            $productId,
            $quantity,
            $totalAmount,
            $deliveryFee,
            $tax,
            $paymentMethod,
            $deliveryAddress,
            $deliveryInstructions
        );
        if (!$ins->execute()) throw new Exception('Failed to create order');
        $orderId = (int) $conn->insert_id;

        offers_add_order_event($conn, $orderId, 'offer_accepted', 'Order created from accepted offer', [
            'offer_id' => $offerId,
            'quantity' => $quantity,
            'offer_price' => $offerPrice,
        ]);

        // Mark product as sold to prevent duplicate purchases.
        $up = $conn->prepare("UPDATE products SET status = 'sold' WHERE id = ?");
        $up->bind_param("i", $productId);
        $up->execute();
    } else {
        throw new Exception('Unknown action');
    }

    if ($newStatus && $action !== 'counter') {
        $st = $conn->prepare("UPDATE offers SET status = ? WHERE id = ?");
        $st->bind_param("si", $newStatus, $offerId);
        $st->execute();
    }

    $conn->commit();
    offers_json(['success' => true, 'message' => 'OK']);
} catch (Throwable $e) {
    $conn->rollback();
    offers_json(['success' => false, 'message' => $e->getMessage()], 500);
}

