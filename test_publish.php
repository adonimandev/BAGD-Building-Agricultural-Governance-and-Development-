<?php
// test_publish.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'config/session.php';
require_once 'config/database.php';

header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

try {
    if(!$user->isLoggedIn()) {
        throw new Exception('Not logged in');
    }
    
    $database = new Database();
    $conn = $database->getConnection();
    
    if(!$conn) {
        throw new Exception('Database connection failed');
    }
    
    // Test 1: Check if products table exists
    $result = $conn->query("SHOW TABLES LIKE 'products'");
    if($result->rowCount() == 0) {
        throw new Exception('Products table does not exist');
    }
    
    // Test 2: Show table structure
    $columns = $conn->query("DESCRIBE products");
    $columnList = [];
    while($col = $columns->fetch(PDO::FETCH_ASSOC)) {
        $columnList[] = $col['Field'];
    }
    
    $response['table_exists'] = true;
    $response['columns'] = $columnList;
    $response['success'] = true;
    $response['message'] = 'Database check passed';
    
} catch(Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>