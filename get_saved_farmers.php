<?php
// get_saved_farmers.php
require_once 'config/session.php';
header('Content-Type: application/json');

if (!$user->isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$currentUser = $user->getCurrentUser();

require_once 'config/mysqli.php';
$conn = bagd_mysqli();

$sql = "SELECT u.id, u.full_name, u.phone, up.business_name, up.location, up.rating,
        (SELECT COUNT(*) FROM products WHERE farmer_id = u.id AND status = 'available') as active_products
        FROM saved_farmers sf
        JOIN users u ON sf.farmer_id = u.id
        LEFT JOIN user_profiles up ON u.id = up.user_id
        WHERE sf.buyer_id = ?
        ORDER BY sf.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $currentUser['id']);
$stmt->execute();
$result = $stmt->get_result();

$farmers = [];
while ($row = $result->fetch_assoc()) {
    $farmers[] = $row;
}

echo json_encode(['success' => true, 'farmers' => $farmers]);

?>