<?php
// get_cart.php
require_once 'config/session.php';
header('Content-Type: application/json');

try {
    if (!$user->isLoggedIn()) {
        echo json_encode(['success' => false, 'message' => 'Not logged in', 'items' => [], 'total' => 0]);
        exit;
    }

    $currentUser = $user->getCurrentUser();

    $database = new Database();
    $conn = $database->getConnection();

    // Check if cart table exists
    $conn->exec("CREATE TABLE IF NOT EXISTS cart (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        product_id INT NOT NULL,
        quantity DECIMAL(10,2) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX (user_id),
        INDEX (product_id),
        UNIQUE KEY unique_cart_item (user_id, product_id)
    )");

    // Get cart items with product details using PDO
    $sql = "SELECT c.*, p.crop, p.variety, p.price, p.weight as available_weight, 
                   p.storage_location, u.full_name as farmer_name, u.id as farmer_id
            FROM cart c
            JOIN products p ON c.product_id = p.id
            JOIN users u ON p.farmer_id = u.id
            WHERE c.user_id = :user_id
            ORDER BY c.created_at DESC";

    $stmt = $conn->prepare($sql);
    $stmt->bindParam(':user_id', $currentUser['id'], PDO::PARAM_INT);
    $stmt->execute();

    $cart_items = [];
    $total = 0;

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $row['item_total'] = $row['price'] * $row['quantity'];
        $total += $row['item_total'];
        $cart_items[] = $row;
    }

    $tax = $total * 0.15;
    $delivery_fee = 150;
    $grand_total = $total + $delivery_fee + $tax;

    echo json_encode([
        'success' => true,
        'items' => $cart_items,
        'total' => $total,
        'subtotal' => $total,
        'delivery_fee' => $delivery_fee,
        'tax' => $tax,
        'grand_total' => $grand_total,
        'count' => count($cart_items)
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Error: ' . $e->getMessage(),
        'items' => [],
        'total' => 0,
        'count' => 0
    ]);
}
?>