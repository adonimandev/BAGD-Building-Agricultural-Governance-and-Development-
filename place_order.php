<?php
// place_order.php
require_once 'config/session.php';
header('Content-Type: application/json');

if (!$user->isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login first']);
    exit;
}

$currentUser = $user->getCurrentUser();
if ($currentUser['user_type'] != 'buyer') {
    echo json_encode(['success' => false, 'message' => 'Only buyers can place orders']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

require_once 'config/mysqli.php';
$conn = bagd_mysqli();
$conn->begin_transaction();

try {
    $order_number = 'ORD-' . date('Ymd') . '-' . uniqid();
    
    // Insert order
    $order_sql = "INSERT INTO orders (order_number, buyer_id, farmer_id, product_id, quantity, 
                  total_amount, delivery_fee, tax, payment_method, delivery_address, 
                  delivery_instructions, status, payment_status) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', 'pending')";
    
    $order_stmt = $conn->prepare($order_sql);
    $order_stmt->bind_param(
        "siiidddsss",
        $order_number,
        $currentUser['id'],
        $data['farmer_id'],
        $data['product_id'],
        $data['quantity'],
        $data['total_amount'],
        $data['delivery_fee'],
        $data['tax'],
        $data['payment_method'],
        $data['delivery_address'],
        $data['delivery_instructions']
    );
    
    if (!$order_stmt->execute()) {
        throw new Exception("Failed to create order");
    }
    
    $order_id = $conn->insert_id;
    
    // Update product status
    $update_product_sql = "UPDATE products SET status = 'sold' WHERE id = ?";
    $update_product_stmt = $conn->prepare($update_product_sql);
    $update_product_stmt->bind_param("i", $data['product_id']);
    $update_product_stmt->execute();
    
    // Remove from cart
    $delete_cart_sql = "DELETE FROM cart WHERE user_id = ? AND product_id = ?";
    $delete_cart_stmt = $conn->prepare($delete_cart_sql);
    $delete_cart_stmt->bind_param("ii", $currentUser['id'], $data['product_id']);
    $delete_cart_stmt->execute();
    
    $conn->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Order placed successfully',
        'order_id' => $order_id,
        'order_number' => $order_number
    ]);
    
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

?>