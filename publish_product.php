<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', 'php_errors.log');

ob_clean();

header('Content-Type: application/json');


require_once 'config/session.php';

$response = ['success' => false, 'message' => ''];

try {
    // Log the request
    error_log("publish_product.php called");
    
    if(!isset($user)) {
        throw new Exception('User object not initialized');
    }
    
    if(!$user->isLoggedIn()) {
        throw new Exception('Please login first');
    }

    $currentUser = $user->getCurrentUser();
    if($currentUser['user_type'] != 'farmer') {
        throw new Exception('Unauthorized: Not a farmer');
    }

    if ($_SERVER["REQUEST_METHOD"] != "POST") {
        throw new Exception('Invalid request method');
    }

    // Get form data
    $name = $_POST['name'] ?? '';
    $crop = $_POST['crop'] ?? '';
    $variety = $_POST['variety'] ?? '';
    $weight = $_POST['weight'] ?? 0;
    $price = $_POST['price'] ?? 0;
    $harvest_date = $_POST['harvest_date'] ?? '';
    $storage_location = $_POST['storage_location'] ?? '';

    error_log("Received data: name=$name, crop=$crop, variety=$variety, weight=$weight, price=$price");

    // Validate
    if(empty($name) || empty($crop) || empty($variety) || empty($weight) || empty($price) || empty($harvest_date) || empty($storage_location)) {
        throw new Exception('All fields are required');
    }

    require_once 'config/mysqli.php';
    $conn = bagd_mysqli();

    error_log("Database connected");

    $sql = "INSERT INTO products (farmer_id, name, crop, variety, weight, price, harvest_date, storage_location, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'available')";
    
    $stmt = $conn->prepare($sql);
    if(!$stmt) {
        throw new Exception('Prepare failed: ' . $conn->error);
    }

    $farmer_id = $currentUser['id'];
    $stmt->bind_param("isssdiss", $farmer_id, $name, $crop, $variety, $weight, $price, $harvest_date, $storage_location);
    
    if ($stmt->execute()) {
        $response['success'] = true;
        $response['message'] = 'Product published successfully!';
        $response['product_id'] = $stmt->insert_id;
        error_log("Product inserted with ID: " . $stmt->insert_id);
    } else {
        throw new Exception('Execute failed: ' . $stmt->error);
    }
    
    $stmt->close();

} catch (Exception $e) {
    $response['message'] = $e->getMessage();
    error_log("Error in publish_product.php: " . $e->getMessage());
}

// Clear any output buffers
while (ob_get_level()) {
    ob_end_clean();
}

echo json_encode($response);
exit;
?>