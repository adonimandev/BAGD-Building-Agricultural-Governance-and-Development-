<?php
require_once __DIR__ . '/../config/mysqli.php';

function offers_conn(): mysqli {
    return bagd_mysqli();
}

function offers_json(array $payload, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit();
}

function offers_add_message(mysqli $conn, int $offerId, string $senderRole, ?int $senderId, string $body): void {
    $st = $conn->prepare("INSERT INTO offer_messages (offer_id, sender_role, sender_id, body) VALUES (?, ?, ?, ?)");
    $sid = $senderId ? $senderId : null;
    $st->bind_param("isis", $offerId, $senderRole, $sid, $body);
    $st->execute();
}

function offers_add_order_event(mysqli $conn, int $orderId, string $type, string $message = '', array $meta = []): void {
    $metaJson = $meta ? json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null;
    $st = $conn->prepare("INSERT INTO order_events (order_id, event_type, message, meta_json) VALUES (?, ?, ?, ?)");
    $st->bind_param("isss", $orderId, $type, $message, $metaJson);
    $st->execute();
}

