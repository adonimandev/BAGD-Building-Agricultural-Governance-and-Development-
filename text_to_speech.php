<?php
header('Content-Type: audio/mpeg');

putenv('GOOGLE_APPLICATION_CREDENTIALS=/var/www/secure/gcp-key.json');

$input = json_decode(file_get_contents("php://input"), true);
$text = trim($input['text'] ?? '');

if ($text === '') {
    http_response_code(400);
    exit;
}

$payload = [
    "input" => [
        "text" => $text
    ],
    "voice" => [
        "languageCode" => "am-ET",
        "name" => "am-ET-Wavenet-A"
    ],
    "audioConfig" => [
        "audioEncoding" => "MP3"
    ]
];

$url = "https://texttospeech.googleapis.com/v1/text:synthesize";

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
        "Content-Type: application/json"
    ],
    CURLOPT_POSTFIELDS => json_encode($payload)
]);

$response = curl_exec($ch);
curl_close($ch);

$data = json_decode($response, true);

if (!isset($data['audioContent'])) {
    http_response_code(500);
    exit;
}

echo base64_decode($data['audioContent']);
