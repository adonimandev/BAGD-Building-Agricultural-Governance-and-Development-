<?php
require_once __DIR__ . '/le_require_farmer.php';
require_once __DIR__ . '/config/database.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

$action = $_POST['action'] ?? '';
$db = new Database();
$conn = $db->getConnection();
$farmerId = (int) $leFarmer['id'];

function le_farmer_fail(string $m): void {
    echo json_encode(['success' => false, 'message' => $m]);
    exit();
}

try {
    if ($action === 'send_message') {
        $lid = (int) ($_POST['listing_id'] ?? 0);
        $iid = (int) ($_POST['institution_id'] ?? 0);
        $body = trim($_POST['body'] ?? '');
        if ($lid <= 0 || $iid <= 0 || $body === '') {
            le_farmer_fail('All fields are required.');
        }
        $own = $conn->prepare('SELECT id FROM land_listings WHERE id = ? AND farmer_id = ? AND status = ?');
        $own->execute([$lid, $farmerId, 'active']);
        if (!$own->fetch()) {
            le_farmer_fail('Invalid listing.');
        }
        $instOk = $conn->prepare('SELECT id FROM le_institutions WHERE id = ? AND is_active = 1');
        $instOk->execute([$iid]);
        if (!$instOk->fetch()) {
            le_farmer_fail('Invalid institution.');
        }
        $ins = $conn->prepare(
            'INSERT INTO le_messages (listing_id, farmer_id, institution_id, sender, message_type, subject, body, read_by_farmer, read_by_institution)
             VALUES (?,?,?,?,?,?,?,1,0)'
        );
        $ins->execute([$lid, $farmerId, $iid, 'farmer', 'message', null, $body]);
        echo json_encode(['success' => true, 'id' => (int) $conn->lastInsertId()]);
        exit();
    }

    if ($action === 'mark_read') {
        $mid = (int) ($_POST['message_id'] ?? 0);
        if ($mid <= 0) {
            le_farmer_fail('Invalid message');
        }
        $chk = $conn->prepare('SELECT id FROM le_messages WHERE id = ? AND farmer_id = ?');
        $chk->execute([$mid, $farmerId]);
        if (!$chk->fetch()) {
            le_farmer_fail('Not found');
        }
        $conn->prepare('UPDATE le_messages SET read_by_farmer = 1 WHERE id = ?')->execute([$mid]);
        echo json_encode(['success' => true]);
        exit();
    }

    le_farmer_fail('Unknown action');
} catch (Throwable $e) {
    error_log('le_farmer_post: ' . $e->getMessage());
    le_farmer_fail('Request failed');
}
