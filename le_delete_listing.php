<?php
require_once __DIR__ . '/le_require_farmer.php';
require_once __DIR__ . '/config/database.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

$id = (int) ($_POST['listing_id'] ?? 0);
if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid listing']);
    exit();
}

$db = new Database();
$conn = $db->getConnection();
$farmerId = (int) $leFarmer['id'];

try {
    $st = $conn->prepare('SELECT id FROM land_listings WHERE id = ? AND farmer_id = ?');
    $st->execute([$id, $farmerId]);
    if (!$st->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Not found']);
        exit();
    }
    $img = $conn->prepare('SELECT file_path FROM land_listing_images WHERE listing_id = ?');
    $img->execute([$id]);
    $paths = $img->fetchAll(PDO::FETCH_COLUMN);
    $del = $conn->prepare('DELETE FROM land_listings WHERE id = ? AND farmer_id = ?');
    $del->execute([$id, $farmerId]);
    foreach ($paths as $p) {
        $full = __DIR__ . '/' . ltrim(str_replace('\\', '/', $p), '/');
        if (is_file($full)) {
            @unlink($full);
        }
    }
    echo json_encode(['success' => true]);
} catch (Throwable $e) {
    error_log('le_delete_listing: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Delete failed']);
}
