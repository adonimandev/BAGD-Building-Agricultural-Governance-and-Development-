<?php
require_once __DIR__ . '/le_require_institution.php';
require_once __DIR__ . '/config/database.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

$action = $_POST['action'] ?? '';
$db = new Database();
$conn = $db->getConnection();
$instId = (int) $leInstitution['id'];

function le_fail(string $m): void {
    echo json_encode(['success' => false, 'message' => $m]);
    exit();
}

try {
    if ($action === 'toggle_bookmark') {
        $lid = (int) ($_POST['listing_id'] ?? 0);
        if ($lid <= 0) {
            le_fail('Invalid listing');
        }
        $ex = $conn->prepare('SELECT 1 FROM le_bookmarks WHERE institution_id = ? AND listing_id = ?');
        $ex->execute([$instId, $lid]);
        if ($ex->fetch()) {
            $conn->prepare('DELETE FROM le_bookmarks WHERE institution_id = ? AND listing_id = ?')->execute([$instId, $lid]);
            echo json_encode(['success' => true, 'bookmarked' => false]);
            exit();
        }
        $conn->prepare('INSERT INTO le_bookmarks (institution_id, listing_id) VALUES (?,?)')->execute([$instId, $lid]);
        echo json_encode(['success' => true, 'bookmarked' => true]);
        exit();
    }

    if ($action === 'send_message' || $action === 'send_proposal') {
        $lid = (int) ($_POST['listing_id'] ?? 0);
        $body = trim($_POST['body'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        if ($lid <= 0 || $body === '') {
            le_fail('Listing and message are required.');
        }
        if ($action === 'send_proposal' && $subject === '') {
            le_fail('Proposal title is required.');
        }
        $ls = $conn->prepare('SELECT id, farmer_id FROM land_listings WHERE id = ? AND status = ?');
        $ls->execute([$lid, 'active']);
        $row = $ls->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            le_fail('Listing not available.');
        }
        $farmerId = (int) $row['farmer_id'];
        $type = $action === 'send_proposal' ? 'proposal' : 'message';
        $ins = $conn->prepare(
            'INSERT INTO le_messages (listing_id, farmer_id, institution_id, sender, message_type, subject, body, read_by_farmer, read_by_institution)
             VALUES (?,?,?,?,?,?,?,0,1)'
        );
        $ins->execute([$lid, $farmerId, $instId, 'institution', $type, $subject ?: null, $body]);
        echo json_encode(['success' => true, 'id' => (int) $conn->lastInsertId()]);
        exit();
    }

    if ($action === 'mark_read') {
        $mid = (int) ($_POST['message_id'] ?? 0);
        if ($mid <= 0) {
            le_fail('Invalid message');
        }
        $chk = $conn->prepare('SELECT id FROM le_messages WHERE id = ? AND institution_id = ?');
        $chk->execute([$mid, $instId]);
        if (!$chk->fetch()) {
            le_fail('Not found');
        }
        $conn->prepare('UPDATE le_messages SET read_by_institution = 1 WHERE id = ?')->execute([$mid]);
        echo json_encode(['success' => true]);
        exit();
    }

    le_fail('Unknown action');
} catch (Throwable $e) {
    error_log('le_institution_post: ' . $e->getMessage());
    le_fail('Request failed');
}
