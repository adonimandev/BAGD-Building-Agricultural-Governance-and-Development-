<?php
// Provider-agnostic inbound SMS webhook.
// Accepts common fields:
// - from / From / msisdn: sender phone
// - text / Body / message: sms content
// Optional:
// - provider (string) and format=twilio for TwiML responses.

require_once __DIR__ . '/_lib.php';

function sms_http_json(int $code, array $payload): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit();
}

function sms_http_twiml(string $message): void {
    header('Content-Type: application/xml; charset=utf-8');
    $safe = htmlspecialchars($message, ENT_XML1 | ENT_COMPAT, 'UTF-8');
    echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<Response><Message>{$safe}</Message></Response>";
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sms_http_json(405, ['ok' => false, 'error' => 'POST only']);
}

$from = $_POST['from'] ?? $_POST['From'] ?? $_POST['msisdn'] ?? '';
$text = $_POST['text'] ?? $_POST['Body'] ?? $_POST['message'] ?? '';
$provider = (string) ($_POST['provider'] ?? $_GET['provider'] ?? '');
$format = (string) ($_GET['format'] ?? '');

$phone = sms_normalize_phone((string) $from);
$body = trim((string) $text);

if ($phone === '' || $body === '') {
    sms_http_json(400, ['ok' => false, 'error' => 'Missing from/text']);
}

$conn = sms_db();

// Load / upsert farmer by phone.
$farmer = null;
$st = $conn->prepare('SELECT * FROM sms_farmers WHERE phone = ? LIMIT 1');
$st->execute([$phone]);
$farmer = $st->fetch(PDO::FETCH_ASSOC) ?: null;

$detLang = sms_detect_lang($body);
$parsed = sms_parse_structured($body);
$lang = sms_pick_lang($parsed['lang'] ?? null, $farmer['preferred_lang'] ?? null, $detLang);

$errors = [];
if (empty($parsed['name'])) $errors[] = 'NAME';
if (empty($parsed['location_text'])) $errors[] = 'LOCATION';
if (empty($parsed['product'])) $errors[] = 'PRODUCT';

$qty = sms_parse_decimal($parsed['quantity_raw']);
$price = sms_parse_decimal($parsed['price_raw']);
if ($qty === null || $qty <= 0) $errors[] = 'QUANTITY';
if ($price === null || $price <= 0) $errors[] = 'PRICE';

$status = 'accepted';
$errorCode = null;
$errorMessage = null;

if (count($parsed['_kv'] ?? []) < 2) {
    $status = 'rejected';
    $errorCode = 'BAD_FORMAT';
    $errorMessage = 'Too few key:value pairs';
    $reply = sms_template($lang, 'bad_format');
} elseif ($errors) {
    $status = 'rejected';
    $errorCode = 'MISSING_FIELDS';
    $errorMessage = 'Missing or invalid: ' . implode(',', $errors);
    $reply = sms_template($lang, 'missing', ['fields' => implode(', ', $errors)]);
} else {
    $unit = $parsed['unit'] ? trim((string) $parsed['unit']) : '';
    $cur = $parsed['currency'] ? trim((string) $parsed['currency']) : 'ETB';
    $reply = sms_template($lang, 'ok', [
        'product' => $parsed['product'],
        'qty' => $qty,
        'unit' => $unit ? (' ' . $unit) : '',
        'price' => $price,
        'cur' => $cur,
    ]);
}

// Upsert farmer record (even on reject) so language preference can be remembered.
try {
    if ($farmer) {
        $upd = $conn->prepare('UPDATE sms_farmers SET full_name = COALESCE(NULLIF(?, \'\'), full_name), preferred_lang = ?, location_text = COALESCE(NULLIF(?, \'\'), location_text) WHERE id = ?');
        $upd->execute([(string) ($parsed['name'] ?? ''), $lang, (string) ($parsed['location_text'] ?? ''), (int) $farmer['id']]);
        $farmerId = (int) $farmer['id'];
    } else {
        $ins = $conn->prepare('INSERT INTO sms_farmers (phone, full_name, preferred_lang, location_text) VALUES (?, ?, ?, ?)');
        $ins->execute([$phone, (string) ($parsed['name'] ?? null), $lang, (string) ($parsed['location_text'] ?? null)]);
        $farmerId = (int) $conn->lastInsertId();
    }
} catch (Throwable $e) {
    // If farmer upsert fails, still record submission without farmer_id.
    $farmerId = null;
}

// Store submission.
$parsedJson = json_encode($parsed, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$sub = $conn->prepare(
    'INSERT INTO sms_submissions
     (farmer_id, phone, raw_text, parsed_json, status, error_code, error_message, name, location_text, product, quantity, unit, price, currency)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
);
$sub->execute([
    $farmerId,
    $phone,
    $body,
    $parsedJson,
    $status,
    $errorCode,
    $errorMessage,
    $parsed['name'],
    $parsed['location_text'],
    $parsed['product'],
    $qty,
    $parsed['unit'],
    $price,
    $parsed['currency'] ?: 'ETB',
]);
$submissionId = (int) $conn->lastInsertId();

// Publish accepted SMS as a normal marketplace product so it shows under "Available Products".
// Only possible if the sender phone matches a farmer user account.
$publishedProductId = null;
if ($status === 'accepted') {
    $farmerUserId = sms_find_farmer_user_id_by_phone($conn, $phone);
    if ($farmerUserId) {
        $publishedProductId = sms_publish_product($conn, (int) $farmerUserId, $parsed, $qty, $price);
    }
}

// Queue outbound SMS reply (provider integration can be added later).
sms_queue_outbound($conn, $phone, $lang, $reply, $provider ?: null, null, 'queued');

// Respond in a format your SMS provider understands.
if ($format === 'twilio' || strcasecmp($provider, 'twilio') === 0) {
    sms_http_twiml($reply);
}

sms_http_json(200, [
    'ok' => true,
    'submission_id' => $submissionId,
    'status' => $status,
    'published_product_id' => $publishedProductId,
    'reply' => $reply,
    'lang' => $lang,
]);

