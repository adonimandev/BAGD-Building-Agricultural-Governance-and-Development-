<?php
require_once __DIR__ . '/le_require_farmer.php';
require_once __DIR__ . '/config/database.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false]);
    exit();
}

$imageId = (int) ($_POST['image_id'] ?? 0);
$db = new Database();
$conn = $db->getConnection();
$farmerId = (int) $leFarmer['id'];

$st = $conn->prepare(
    'SELECT li.id, li.file_path FROM land_listing_images li
     INNER JOIN land_listings l ON l.id = li.listing_id
     WHERE li.id = ? AND l.farmer_id = ?'
);
$st->execute([$imageId, $farmerId]);
$row = $st->fetch(PDO::FETCH_ASSOC);
if (!$row) {
    echo json_encode(['success' => false, 'message' => 'Not found']);
    exit();
}

$conn->prepare('DELETE FROM land_listing_images WHERE id = ?')->execute([$imageId]);
$full = __DIR__ . '/' . ltrim(str_replace('\\', '/', $row['file_path']), '/');
if (is_file($full)) {
    @unlink($full);
}
echo json_encode(['success' => true]);
