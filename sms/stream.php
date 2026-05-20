<?php
// Server-Sent Events stream of recent SMS submissions.
require_once __DIR__ . '/_lib.php';

header('Content-Type: text/event-stream; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');

$conn = sms_db();

$sinceId = isset($_GET['since_id']) ? (int) $_GET['since_id'] : 0;
$lastId = $sinceId;

// Keep connection for up to ~25s so browsers can reconnect.
$start = time();
$maxSeconds = 25;

while (true) {
    $st = $conn->prepare(
        'SELECT id, phone, status, name, location_text, product, quantity, unit, price, currency, created_at, error_code, error_message
         FROM sms_submissions
         WHERE id > ?
         ORDER BY id ASC
         LIMIT 50'
    );
    $st->execute([$lastId]);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as $r) {
        $lastId = max($lastId, (int) $r['id']);
        echo "id: " . (int) $r['id'] . "\n";
        echo "event: sms_submission\n";
        echo "data: " . json_encode($r, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n\n";
        @ob_flush();
        @flush();
    }

    // Heartbeat to keep proxies from closing.
    echo "event: ping\n";
    echo "data: " . json_encode(['ts' => time(), 'last_id' => $lastId]) . "\n\n";
    @ob_flush();
    @flush();

    if ((time() - $start) >= $maxSeconds) {
        break;
    }
    usleep(700000); // 0.7s
}

