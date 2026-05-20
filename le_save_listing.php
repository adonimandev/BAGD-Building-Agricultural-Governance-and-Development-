<?php
require_once __DIR__ . '/le_require_farmer.php';
require_once __DIR__ . '/config/database.php';

header('Content-Type: application/json; charset=utf-8');

$db = new Database();
$conn = $db->getConnection();
$farmerId = (int) $leFarmer['id'];

function le_json_exit(array $a): void {
    echo json_encode($a);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    le_json_exit(['success' => false, 'message' => 'Method not allowed']);
}

$title = trim($_POST['title'] ?? '');
$region = trim($_POST['region'] ?? '');
$woreda = trim($_POST['woreda'] ?? '');
$gpsLat = $_POST['gps_lat'] ?? '';
$gpsLng = $_POST['gps_lng'] ?? '';
$size = $_POST['land_size_hectares'] ?? '';
$soil = trim($_POST['soil_type'] ?? '');
$water = trim($_POST['water_availability'] ?? '');
$condition = trim($_POST['land_condition'] ?? '');
$description = trim($_POST['description'] ?? '');
$listingId = isset($_POST['listing_id']) ? (int) $_POST['listing_id'] : 0;

if ($title === '' || $region === '' || $description === '' || $size === '' || !is_numeric($size)) {
    le_json_exit(['success' => false, 'message' => 'Title, region, land size, and description are required.']);
}

$lat = $gpsLat === '' ? null : (float) $gpsLat;
$lng = $gpsLng === '' ? null : (float) $gpsLng;
if ($lat !== null && ($lat < -90 || $lat > 90)) {
    $lat = null;
}
if ($lng !== null && ($lng < -180 || $lng > 180)) {
    $lng = null;
}

$uploadDir = __DIR__ . '/uploads/land/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$saveImages = function (int $lid) use ($conn, $uploadDir): void {
    if (empty($_FILES['images'])) {
        return;
    }
    $files = $_FILES['images'];
    $count = is_array($files['name']) ? count($files['name']) : 0;
    $count = min($count, 10);
    $order = 0;
    for ($i = 0; $i < $count; $i++) {
        if ($files['error'][$i] !== UPLOAD_ERR_OK) {
            continue;
        }
        $ext = strtolower(pathinfo($files['name'][$i], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
            continue;
        }
        if ($files['size'][$i] > 6 * 1024 * 1024) {
            continue;
        }
        $name = 'land_' . $lid . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $pathFs = $uploadDir . $name;
        if (!move_uploaded_file($files['tmp_name'][$i], $pathFs)) {
            continue;
        }
        $rel = 'uploads/land/' . $name;
        $st = $conn->prepare('INSERT INTO land_listing_images (listing_id, file_path, sort_order) VALUES (?,?,?)');
        $st->execute([$lid, $rel, $order++]);
    }
};

try {
    if ($listingId > 0) {
        $chk = $conn->prepare('SELECT id FROM land_listings WHERE id = ? AND farmer_id = ?');
        $chk->execute([$listingId, $farmerId]);
        if (!$chk->fetch()) {
            le_json_exit(['success' => false, 'message' => 'Listing not found.']);
        }
        $sql = 'UPDATE land_listings SET title=?, region=?, woreda=?, gps_lat=?, gps_lng=?, land_size_hectares=?,
                soil_type=?, water_availability=?, land_condition=?, description=?, updated_at=NOW() WHERE id=? AND farmer_id=?';
        $st = $conn->prepare($sql);
        $st->execute([
            $title, $region, $woreda, $lat, $lng, (float) $size,
            $soil, $water, $condition, $description, $listingId, $farmerId,
        ]);
        $saveImages($listingId);
        le_json_exit(['success' => true, 'listing_id' => $listingId]);
    }

    $sql = 'INSERT INTO land_listings (farmer_id, title, region, woreda, gps_lat, gps_lng, land_size_hectares,
            soil_type, water_availability, land_condition, description, status)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?)';
    $st = $conn->prepare($sql);
    $st->execute([
        $farmerId, $title, $region, $woreda, $lat, $lng, (float) $size,
        $soil, $water, $condition, $description, 'active',
    ]);
    $newId = (int) $conn->lastInsertId();
    $saveImages($newId);
    le_json_exit(['success' => true, 'listing_id' => $newId]);
} catch (Throwable $e) {
    error_log('le_save_listing: ' . $e->getMessage());
    le_json_exit(['success' => false, 'message' => 'Could not save listing. Ensure database tables exist (install_land_empowerment.sql).']);
}
