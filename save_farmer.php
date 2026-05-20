<?php
// save_farmer.php
require_once 'config/session.php';
header('Content-Type: application/json');

if (!$user->isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

$currentUser = $user->getCurrentUser();
if ($currentUser['user_type'] != 'buyer') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$farmer_id = $data['farmer_id'];

require_once 'config/mysqli.php';
$conn = bagd_mysqli();

$sql = "INSERT INTO saved_farmers (buyer_id, farmer_id) VALUES (?, ?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $currentUser['id'], $farmer_id);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Farmer saved successfully']);
} else {
    if ($conn->errno == 1062) { // Duplicate entry
        echo json_encode(['success' => false, 'message' => 'Farmer already saved']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to save farmer']);
    }
}

?>