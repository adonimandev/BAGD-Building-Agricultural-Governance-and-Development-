<?php
// IVR stub endpoint (provider-agnostic).
// Goal: demonstrate how an IVR provider would request the next prompt based on digits pressed.
//
// Example flow:
// - Call starts: step=welcome -> choose language (1=en,2=am,3=om,4=ti)
// - step=menu -> 1=submit product, 2=check prices (future), 3=find buyer (future)
// - step=submit_* -> collect product/location/qty/price via keypad
//
// This is a stub: it returns JSON so you can wire it to Twilio Voice / Africa's Talking / Vonage later.

require_once __DIR__ . '/_lib.php';

header('Content-Type: application/json; charset=utf-8');

$caller = sms_normalize_phone((string) ($_POST['from'] ?? $_POST['From'] ?? $_GET['from'] ?? ''));
$step = (string) ($_POST['step'] ?? $_GET['step'] ?? 'welcome');
$digits = trim((string) ($_POST['digits'] ?? $_GET['digits'] ?? ''));
$state = (string) ($_POST['state'] ?? $_GET['state'] ?? ''); // opaque client state

function ivr_resp(string $say, array $opts = [], string $nextStep = 'welcome', string $state = ''): void {
    echo json_encode([
        'say' => $say,
        'options' => $opts,   // [{"digit":"1","label":"..."}]
        'next_step' => $nextStep,
        'state' => $state,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit();
}

if ($step === 'welcome') {
    ivr_resp(
        'Welcome to Land Empowerment. For English press 1. ለአማርኛ 2. Afaan Oromo 3. ትግርኛ 4.',
        [
            ['digit' => '1', 'label' => 'English'],
            ['digit' => '2', 'label' => 'Amharic'],
            ['digit' => '3', 'label' => 'Afaan Oromo'],
            ['digit' => '4', 'label' => 'Tigrinya'],
        ],
        'lang',
        $state
    );
}

if ($step === 'lang') {
    $lang = in_array($digits, ['1','2','3','4'], true) ? $digits : '1';
    $langCode = ['1' => 'en', '2' => 'am', '3' => 'om', '4' => 'ti'][$lang];
    $state = json_encode(['lang' => $langCode], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    ivr_resp(
        'Main menu. Press 1 to submit product. Press 2 to check prices. Press 3 to find buyer.',
        [
            ['digit' => '1', 'label' => 'Submit product'],
            ['digit' => '2', 'label' => 'Check prices'],
            ['digit' => '3', 'label' => 'Find buyer'],
        ],
        'menu',
        $state
    );
}

if ($step === 'menu') {
    if ($digits === '1') {
        ivr_resp(
            'To submit quickly by SMS, send: NAME, LOCATION, PRODUCT, QUANTITY, PRICE. We will add full keypad entry here.',
            [],
            'end',
            $state
        );
    }
    if ($digits === '2') {
        ivr_resp('Price check is coming soon.', [], 'end', $state);
    }
    if ($digits === '3') {
        ivr_resp('Buyer matching is coming soon. You will receive SMS alerts.', [], 'end', $state);
    }
    ivr_resp('Invalid choice. Press 1, 2, or 3.', [], 'menu', $state);
}

ivr_resp('Goodbye.', [], 'end', $state);

