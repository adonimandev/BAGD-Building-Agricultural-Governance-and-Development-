<?php
// Smart matching job (MVP): match accepted SMS submissions to buyer interests by product keyword + region text.
// This endpoint can be hit by cron, or manually from browser for demo.
require_once __DIR__ . '/_lib.php';

header('Content-Type: application/json; charset=utf-8');

$conn = sms_db();
$max = isset($_GET['max']) ? max(1, min(200, (int) $_GET['max'])) : 50;

// Find accepted submissions with no match events yet.
$st = $conn->prepare(
    'SELECT s.*
     FROM sms_submissions s
     LEFT JOIN sms_match_events e ON e.submission_id = s.id
     WHERE s.status = \'accepted\' AND e.id IS NULL
     ORDER BY s.id DESC
     LIMIT ' . (int) $max
);
$st->execute();
$subs = $st->fetchAll(PDO::FETCH_ASSOC);

$created = 0;
$notified = 0;

foreach ($subs as $s) {
    $product = trim((string) ($s['product'] ?? ''));
    $loc = trim((string) ($s['location_text'] ?? ''));
    if ($product === '') continue;

    // Simple match score: keyword in product + optional region in location_text.
    $q = $conn->prepare(
        'SELECT i.buyer_user_id, i.product_keyword, i.region
         FROM buyer_product_interests i
         WHERE LOWER(?) LIKE CONCAT(\'%\', LOWER(i.product_keyword), \'%\')
           AND (i.region IS NULL OR i.region = \'\' OR LOWER(?) LIKE CONCAT(\'%\', LOWER(i.region), \'%\'))
         LIMIT 10'
    );
    $q->execute([$product, $loc]);
    $matches = $q->fetchAll(PDO::FETCH_ASSOC);
    if (!$matches) continue;

    foreach ($matches as $m) {
        $score = 50;
        if (!empty($m['region']) && stripos($loc, (string) $m['region']) !== false) $score += 30;
        if (stripos($product, (string) $m['product_keyword']) !== false) $score += 20;

        $ins = $conn->prepare('INSERT INTO sms_match_events (submission_id, buyer_user_id, match_score) VALUES (?, ?, ?)');
        $ins->execute([(int) $s['id'], (int) $m['buyer_user_id'], (int) $score]);
        $created++;
    }

    // Queue a farmer notification (generic text) if we created any match events for this submission.
    if ($created > 0) {
        $count = count($matches);
        $phone = (string) ($s['phone'] ?? '');
        $farmerLang = 'en';
        try {
            $fst = $conn->prepare('SELECT preferred_lang FROM sms_farmers WHERE phone = ? LIMIT 1');
            $fst->execute([$phone]);
            $farmerLang = (string) ($fst->fetchColumn() ?: 'en');
        } catch (Throwable $e) {}

        $msg = [
            'en' => "Update: {$count} buyers may be interested in your {$product} near \"{$loc}\". We'll share details soon.",
            'am' => "ማሳወቂያ፡ ከ\"{$loc}\" አካባቢ የ{$product} ምርትዎን ሊፈልጉ የሚችሉ {$count} ገዢዎች ተገኝተዋል።",
            'om' => "Odeeffannoo: Gurgurtoonni {$count} \"{$loc}\" naannoo keessatti {$product} kee irratti fedhii qabaachuu danda'u.",
            'ti' => "ሓበሬታ፡ ኣብ \"{$loc}\" ከባቢ ን{$product} ዝኾነ {$count} ገዛእቲ ክርከቡ ይኽእሉ።",
        ];
        $out = $msg[in_array($farmerLang, ['en','am','om','ti'], true) ? $farmerLang : 'en'];
        sms_queue_outbound($conn, $phone, $farmerLang, $out, null, null, 'queued');
        $notified++;
    }
}

echo json_encode([
    'ok' => true,
    'checked' => count($subs),
    'match_events_created' => $created,
    'farmer_notifications_queued' => $notified,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

