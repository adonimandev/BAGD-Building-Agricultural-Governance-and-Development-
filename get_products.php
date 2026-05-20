<?php
require_once 'config/database.php';

header('Content-Type: application/json');

$database = new Database();
$conn = $database->getConnection();

try {

    $sql = "SELECT p.*, u.full_name as farmer_name 
            FROM products p 
            JOIN users u ON p.farmer_id = u.id 
            WHERE p.status = 'available' 
            ORDER BY p.created_at DESC";

    $stmt = $conn->prepare($sql);
    $stmt->execute();

    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'products' => $products
    ]);

} catch (PDOException $e) {

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

$conn = null; // closes PDO connection properly
?>