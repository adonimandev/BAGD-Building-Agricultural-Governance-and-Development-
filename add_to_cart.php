<?php
// add_to_cart.php
require_once 'config/session.php';
header('Content-Type: application/json');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    // Check if user is logged in
    if (!$user->isLoggedIn()) {
        echo json_encode(['success' => false, 'message' => 'Please login first']);
        exit;
    }

    $currentUser = $user->getCurrentUser();
    
    // Check if user is buyer
    if ($currentUser['user_type'] != 'buyer') {
        echo json_encode(['success' => false, 'message' => 'Only buyers can add to cart']);
        exit;
    }

    // Get POST data
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (!$data || !isset($data['product_id'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid request data']);
        exit;
    }

    $product_id = intval($data['product_id']);
    $quantity = isset($data['quantity']) ? floatval($data['quantity']) : 1;

    // Get database connection
    $database = new Database();
    $conn = $database->getConnection();

    if (!$conn) {
        echo json_encode(['success' => false, 'message' => 'Database connection failed']);
        exit;
    }

    // First, check if product exists and get its details
    $check_product = "SELECT * FROM products WHERE id = :product_id";
    $product_stmt = $conn->prepare($check_product);
    $product_stmt->bindParam(':product_id', $product_id, PDO::PARAM_INT);
    $product_stmt->execute();
    
    if ($product_stmt->rowCount() == 0) {
        echo json_encode(['success' => false, 'message' => 'Product not found']);
        exit;
    }

    $product = $product_stmt->fetch(PDO::FETCH_ASSOC);

    // Check if cart table exists, if not create it
    try {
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
    } catch (PDOException $e) {
        // Table might already exist
    }

    // Check if product already in cart
    $check_sql = "SELECT * FROM cart WHERE user_id = :user_id AND product_id = :product_id";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bindParam(':user_id', $currentUser['id'], PDO::PARAM_INT);
    $check_stmt->bindParam(':product_id', $product_id, PDO::PARAM_INT);
    $check_stmt->execute();

    if ($check_stmt->rowCount() > 0) {
        // Update quantity
        $update_sql = "UPDATE cart SET quantity = quantity + :quantity WHERE user_id = :user_id AND product_id = :product_id";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bindParam(':quantity', $quantity);
        $update_stmt->bindParam(':user_id', $currentUser['id'], PDO::PARAM_INT);
        $update_stmt->bindParam(':product_id', $product_id, PDO::PARAM_INT);
        
        if ($update_stmt->execute()) {
            // Get updated cart count
            $count_stmt = $conn->prepare("SELECT COUNT(*) as count FROM cart WHERE user_id = :user_id");
            $count_stmt->bindParam(':user_id', $currentUser['id'], PDO::PARAM_INT);
            $count_stmt->execute();
            $count = $count_stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            echo json_encode([
                'success' => true, 
                'message' => 'Cart updated successfully',
                'product' => $product['crop'],
                'cart_count' => $count
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update cart']);
        }
    } else {
        // Insert new cart item
        $insert_sql = "INSERT INTO cart (user_id, product_id, quantity) VALUES (:user_id, :product_id, :quantity)";
        $insert_stmt = $conn->prepare($insert_sql);
        $insert_stmt->bindParam(':user_id', $currentUser['id'], PDO::PARAM_INT);
        $insert_stmt->bindParam(':product_id', $product_id, PDO::PARAM_INT);
        $insert_stmt->bindParam(':quantity', $quantity);
        
        if ($insert_stmt->execute()) {
            // Get updated cart count
            $count_stmt = $conn->prepare("SELECT COUNT(*) as count FROM cart WHERE user_id = :user_id");
            $count_stmt->bindParam(':user_id', $currentUser['id'], PDO::PARAM_INT);
            $count_stmt->execute();
            $count = $count_stmt->fetch(PDO::FETCH_ASSOC)['count'];
            
            echo json_encode([
                'success' => true, 
                'message' => 'Product added to cart',
                'product' => $product['crop'],
                'cart_count' => $count
            ]);
        } else {
            $error = $insert_stmt->errorInfo();
            echo json_encode(['success' => false, 'message' => 'Failed to add to cart: ' . $error[2]]);
        }
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
exit;
?>