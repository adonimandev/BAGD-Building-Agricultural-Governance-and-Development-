<?php
// USSD stub endpoint (provider-agnostic).
// Many providers POST fields like: sessionId, serviceCode, phoneNumber, text
// Where "text" is a *-separated path of user inputs (e.g. "1*2*Maize*10*1200").
//
// This stub returns JSON for demo; provider integrations usually require plain text "CON " / "END ".

require_once __DIR__ . '/_lib.php';

header('Content-Type: application/json; charset=utf-8');

$phone = sms_normalize_phone((string) ($_POST['phoneNumber'] ?? $_POST['msisdn'] ?? $_GET['phone'] ?? ''));
$text = (string) ($_POST['text'] ?? $_GET['text'] ?? '');
$parts = $text === '' ? [] : explode('*', $text);

function ussd_resp(string $type, string $text, array $meta = []): void {
    echo json_encode(['type' => $type, 'text' => $text] + $meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit();
}

if (count($parts) === 0) {
    ussd_resp('CON', "Land Empowerment\n1) Add Product\n2) Check Prices\n3) Find Buyer");
}

if ($parts[0] === '1') {
    if (count($parts) === 1) ussd_resp('CON', "Enter Product (e.g. Maize)");
    if (count($parts) === 2) ussd_resp('CON', "Enter Location (e.g. Oromia/Adama)");
    if (count($parts) === 3) ussd_resp('CON', "Enter Quantity (e.g. 10)");
    if (count($parts) === 4) ussd_resp('CON', "Enter Price (e.g. 1200)");
    if (count($parts) >= 5) {
        // Convert the USSD path into an SMS-like record for the same pipeline.
        $sms = "NAME: USSD Farmer, PRODUCT: {$parts[1]}, LOCATION: {$parts[2]}, QUANTITY: {$parts[3]}, PRICE: {$parts[4]}";
        $conn = sms_db();
        $lang = 'en';
        sms_queue_outbound($conn, $phone, $lang, 'USSD submission received. Thank you!', null, null, 'queued');

        $parsed = sms_parse_structured($sms);
        $qty = sms_parse_decimal($parsed['quantity_raw']);
        $price = sms_parse_decimal($parsed['price_raw']);

        $sub = $conn->prepare(
            'INSERT INTO sms_submissions (farmer_id, phone, raw_text, parsed_json, status, name, location_text, product, quantity, unit, price, currency)
             VALUES (NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $sub->execute([
            $phone,
            $sms,
            json_encode($parsed, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'accepted',
            'USSD Farmer',
            $parsed['location_text'],
            $parsed['product'],
            $qty,
            $parsed['unit'],
            $price,
            'ETB',
        ]);
        ussd_resp('END', "Saved. You will get SMS updates.");
    }
}

ussd_resp('END', "Invalid choice.");

