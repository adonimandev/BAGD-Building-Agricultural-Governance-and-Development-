<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit('Invalid request');
}

$username = "sandbox"; // testing
$apiKey   = "atsk_beadb96b3dead4acf966954466b84646b3f8d0ed0943675027dd7ba8e584b137532d41de";

$phone   = trim($_POST['phone']);
$message = trim($_POST['message']);

if (empty($phone) || empty($message)) {
    exit("Phone or message is empty");
}

$url = "https://api.africastalking.com/version1/messaging";

$data = [
    "username" => $username,
    "to" => $phone,
    "message" => $message
];

$headers = [
    "Accept: application/json",
    "Content-Type: application/x-www-form-urlencoded",
    "apiKey: $apiKey"
];

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$response = curl_exec($ch);

if ($response === false) {
    echo "cURL Error: " . curl_error($ch);
} else {
    echo "SMS request sent successfully";
}

curl_close($ch);
