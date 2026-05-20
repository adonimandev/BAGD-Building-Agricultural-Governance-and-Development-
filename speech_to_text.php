<?php
header('Content-Type: application/json');

putenv('GOOGLE_APPLICATION_CREDENTIALS=/var/www/secure/gcp-key.json');

$audio = file_get_contents("php://input");

if (!$audio) {
    echo json_encode(['error' => 'No audio received']);
    exit;
}

$audioBase64 = base64_encode($audio);

$payload = [
    "config" => [
        "encoding" => "WEBM_OPUS",
        "sampleRateHertz" => 48000,
        "languageCode" => "am-ET", // Amharic (change dynamically later)
        "enableAutomaticPunctuation" => true
    ],
    "audio" => [
        "content" => $audioBase64
    ]
];

$url = "https://speech.googleapis.com/v1/speech:recognize";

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

$text = $data['results'][0]['alternatives'][0]['transcript'] ?? '';

echo json_encode([
    'text' => $text
]);
