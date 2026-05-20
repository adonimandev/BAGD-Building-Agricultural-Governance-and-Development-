<?php
require_once __DIR__ . '/../config/database.php';

function sms_normalize_phone(string $phone): string {
    $p = trim($phone);
    $p = preg_replace('/\s+/', '', $p);
    // Keep leading + if present, strip other non-digits.
    $p = preg_replace('/(?!^\+)[^\d]/', '', $p);
    return $p ?? '';
}

function sms_detect_lang(string $text): string {
    // Farmer can explicitly pass LANG:am/om/ti/en. Otherwise guess.
    if (preg_match('/\bLANG\s*[:=]\s*(en|am|om|ti)\b/i', $text, $m)) {
        return strtolower($m[1]);
    }
    // Ethiopic block: 1200–137F / 1380–139F / 2D80–2DDF
    if (preg_match('/[\x{1200}-\x{137F}\x{1380}-\x{139F}\x{2D80}-\x{2DDF}]/u', $text)) {
        return 'am';
    }
    return 'en';
}

function sms_key_aliases(): array {
    // Keep this conservative; farmers can always use English keys.
    return [
        'NAME' => ['NAME', 'FULLNAME', 'FULL_NAME', 'NM', 'ስም', 'ሙሉስም', 'ሙሉ ስም', 'MAQAA', 'MAQA', 'SM', 'ስም፡', 'ስም:'],
        'LOCATION' => ['LOCATION', 'LOC', 'PLACE', 'AREA', 'አካባቢ', 'አድራሻ', 'አካባቢ ስም', 'BAKKAA', 'IDDOO', 'TEESSOO', 'ከተማ'],
        'PRODUCT' => ['PRODUCT', 'PROD', 'ITEM', 'CROP', 'ምርት', 'ዕቃ', 'MEESHAA', 'MIDHAAN', 'OMISHAA', 'ምርት፡', 'ምርት:'],
        'QUANTITY' => ['QUANTITY', 'QTY', 'AMOUNT', 'ምንዛሬ', 'ብዛት', 'መጠን', 'HAMMA', 'BAAY\'INA', 'ዝቕተኛ'],
        'UNIT' => ['UNIT', 'U', 'UN', 'MEASURE', 'መለኪያ', 'kg', 'KG', 'quintal', 'QUINTAL', 'ኪ.ግ', 'ቄንጣል'],
        'PRICE' => ['PRICE', 'PR', 'COST', 'BIRR', 'ETB', 'ዋጋ', 'GATTI', 'GATII', 'QIYAA', 'ዋጋ፡', 'ዋጋ:'],
        'CURRENCY' => ['CURRENCY', 'CUR', 'ETB', 'BIRR', 'USD'],
    ];
}

function sms_alias_to_key(string $k): string {
    $k = strtoupper(trim($k));
    foreach (sms_key_aliases() as $canon => $aliases) {
        foreach ($aliases as $a) {
            if ($k === strtoupper(trim($a))) return $canon;
        }
    }
    return $k;
}

function sms_parse_structured(string $text): array {
    // Accept key:value pairs separated by comma/semicolon/newline.
    $parts = preg_split('/[,\n;]+/u', $text);
    $kv = [];
    foreach ($parts as $p) {
        $p = trim($p);
        if ($p === '') continue;
        if (!preg_match('/^([^:=]{2,40})\s*[:=]\s*(.+)$/u', $p, $m)) continue;
        $k = sms_alias_to_key($m[1]);
        $v = trim($m[2]);
        if ($v === '') continue;
        $kv[$k] = $v;
    }

    // Also support compact form: NAME John LOCATION Addis PRODUCT Maize QUANTITY 10 PRICE 1200
    if (count($kv) < 3) {
        $canonKeys = ['NAME','LOCATION','PRODUCT','QUANTITY','PRICE','UNIT','CURRENCY','LANG'];
        $pattern = '/\b(' . implode('|', $canonKeys) . ')\b\s*[:=]?\s*/i';
        $chunks = preg_split($pattern, $text, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        for ($i = 0; $i + 1 < count($chunks); $i += 2) {
            $k = strtoupper(trim($chunks[$i]));
            $v = trim($chunks[$i + 1] ?? '');
            if ($v !== '') $kv[$k] = $v;
        }
    }

    $out = [
        'name' => $kv['NAME'] ?? null,
        'location_text' => $kv['LOCATION'] ?? null,
        'product' => $kv['PRODUCT'] ?? null,
        'quantity_raw' => $kv['QUANTITY'] ?? null,
        'unit' => $kv['UNIT'] ?? null,
        'price_raw' => $kv['PRICE'] ?? null,
        'currency' => $kv['CURRENCY'] ?? null,
        'lang' => isset($kv['LANG']) ? strtolower(trim($kv['LANG'])) : null,
        '_kv' => $kv,
    ];

    return $out;
}

function sms_parse_decimal(?string $s): ?float {
    if ($s === null) return null;
    $t = trim($s);
    if ($t === '') return null;
    // Keep digits and dot/comma, then normalize comma decimals.
    $t = preg_replace('/[^\d\.,\-]/', '', $t);
    if ($t === null || $t === '' || $t === '-' || $t === '.' || $t === ',') return null;
    // If both separators, assume comma thousands: remove commas.
    if (str_contains($t, '.') && str_contains($t, ',')) {
        $t = str_replace(',', '', $t);
    } else {
        // If only comma, treat as decimal separator.
        if (!str_contains($t, '.') && str_contains($t, ',')) {
            $t = str_replace(',', '.', $t);
        }
    }
    $v = (float) $t;
    if (!is_finite($v)) return null;
    return $v;
}

function sms_messages(): array {
    return [
        'en' => [
            'ok' => 'Thanks! Your submission was received: {PRODUCT} {QTY}{UNIT} at {PRICE} {CUR}.',
            'bad_format' => "Invalid format. Send like:\nNAME: Abebe, LOCATION: Oromia/Adama, PRODUCT: Maize, QUANTITY: 10, PRICE: 1200",
            'missing' => "Missing fields: {FIELDS}. Example:\nNAME: Abebe, LOCATION: Oromia/Adama, PRODUCT: Maize, QUANTITY: 10, PRICE: 1200",
        ],
        'am' => [
            'ok' => 'አመሰግናለሁ! መረጃዎ ተቀብሏል፡ {PRODUCT} {QTY}{UNIT} በ {PRICE} {CUR}።',
            'bad_format' => "ቅርጸ-መልእክት ትክክል አይደለም። እንዲህ ላኩ፦\nNAME: Abebe, LOCATION: Oromia/Adama, PRODUCT: Maize, QUANTITY: 10, PRICE: 1200",
            'missing' => "የጎደሉ መረጃዎች፦ {FIELDS}። ምሳሌ፦\nNAME: Abebe, LOCATION: Oromia/Adama, PRODUCT: Maize, QUANTITY: 10, PRICE: 1200",
        ],
        'om' => [
            'ok' => 'Galatoomi! Odeeffannoon kee fudhatameera: {PRODUCT} {QTY}{UNIT} gatii {PRICE} {CUR}.',
            'bad_format' => "Sirni ergaa dogoggora. Akkanaatti ergi:\nNAME: Abebe, LOCATION: Oromia/Adama, PRODUCT: Maize, QUANTITY: 10, PRICE: 1200",
            'missing' => "Waan dhabame: {FIELDS}. Fakkeenya:\nNAME: Abebe, LOCATION: Oromia/Adama, PRODUCT: Maize, QUANTITY: 10, PRICE: 1200",
        ],
        'ti' => [
            'ok' => 'የቐንየለይ! ሓበሬታኻ ተቐቢልናዮ ኣለና፡ {PRODUCT} {QTY}{UNIT} ብ {PRICE} {CUR}።',
            'bad_format' => "ቅርጺ ኤስኤምኤስ ትኽክል ኣይኮነን። እንዲህ ላክ:\nNAME: Abebe, LOCATION: Oromia/Adama, PRODUCT: Maize, QUANTITY: 10, PRICE: 1200",
            'missing' => "ዝጎደለ: {FIELDS}. ኣብ ምሳሌ:\nNAME: Abebe, LOCATION: Oromia/Adama, PRODUCT: Maize, QUANTITY: 10, PRICE: 1200",
        ],
    ];
}

function sms_pick_lang(?string $explicit, ?string $stored, string $fallbackDetected): string {
    $candidates = [];
    if ($explicit) $candidates[] = strtolower($explicit);
    if ($stored) $candidates[] = strtolower($stored);
    $candidates[] = strtolower($fallbackDetected);
    foreach ($candidates as $c) {
        if (in_array($c, ['en','am','om','ti'], true)) return $c;
    }
    return 'en';
}

function sms_template(string $lang, string $key, array $vars = []): string {
    $all = sms_messages();
    $t = $all[$lang][$key] ?? $all['en'][$key] ?? '';
    foreach ($vars as $k => $v) {
        $t = str_replace('{' . strtoupper($k) . '}', (string) $v, $t);
    }
    return $t;
}

function sms_db(): PDO {
    $db = new Database();
    return $db->getConnection();
}

function sms_queue_outbound(PDO $conn, string $phone, string $lang, string $message, ?string $provider = null, ?string $providerResponse = null, string $status = 'queued'): void {
    $st = $conn->prepare('INSERT INTO sms_outbox (phone, lang, message, status, provider, provider_response) VALUES (?, ?, ?, ?, ?, ?)');
    $st->execute([$phone, $lang, $message, $status, $provider, $providerResponse]);
}

function sms_find_farmer_user_id_by_phone(PDO $conn, string $phone): ?int {
    try {
        $st = $conn->prepare("SELECT id FROM users WHERE phone = ? AND user_type = 'farmer' AND is_active = 1 LIMIT 1");
        $st->execute([$phone]);
        $id = $st->fetchColumn();
        return $id ? (int) $id : null;
    } catch (Throwable $e) {
        return null;
    }
}

/**
 * Publish an accepted SMS submission as a normal marketplace product, so it appears in `buyer.php`.
 * Returns inserted product id, or null if not published.
 */
function sms_publish_product(PDO $conn, int $farmerUserId, array $parsed, ?float $qty, ?float $price): ?int {
    $productName = trim((string) ($parsed['product'] ?? ''));
    $location = trim((string) ($parsed['location_text'] ?? ''));
    if ($productName === '' || !$qty || !$price) return null;

    try {
        $name = $productName;
        $crop = $productName;
        $variety = 'Standard';
        $weight = (float) $qty;
        $p = (float) $price;
        $harvest = date('Y-m-d');
        $storage = $location !== '' ? $location : 'Unknown';

        $ins = $conn->prepare(
            "INSERT INTO products (farmer_id, name, crop, variety, weight, price, harvest_date, storage_location, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'available')"
        );
        $ins->execute([$farmerUserId, $name, $crop, $variety, $weight, $p, $harvest, $storage]);
        return (int) $conn->lastInsertId();
    } catch (Throwable $e) {
        return null;
    }
}

