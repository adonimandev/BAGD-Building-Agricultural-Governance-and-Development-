<?php
header('Content-Type: application/json');

$API_KEY = 'AIzaSyBbWxgfTTGQNkrn-qnP8ai-1t_bGl9T64Y'; // 🔐 keep secret

$input = json_decode(file_get_contents("php://input"), true);
$userMessage = trim($input['message'] ?? '');

if ($userMessage === '') {
    echo json_encode(['reply' => '']);
    exit;
}

$prompt = "
You are BAGD AI Assistant.

Your role is to help users politely, clearly, and accurately.

You may use:
- General knowledge
- Typical averages
- Widely known ranges
- Common practices in Ethiopia

IMPORTANT BEHAVIOR RULES:
1. Be polite, friendly, and supportive.
2. Never say only \"I don’t know\".
3. If exact data is unavailable:
   - Give a reasonable average or range
   - Clearly say it may vary by region, season, or market.
4. Do NOT invent exact or precise real-time prices.
5. It is OK to give approximate averages if they are commonly known.
6. If something truly cannot be estimated, explain why calmly and respectfully.
7. Respond in the SAME language as the user.
8. Prioritize Ethiopia when relevant.

Answer style:
- Friendly and human
- Short but informative
- Clear explanations
- No robotic tone

User question:
$userMessage
";




$url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key=$API_KEY";

$data = [
    "contents" => [
        [
            "parts" => [
                ["text" => $prompt]
            ]
        ]
    ]
];

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
    CURLOPT_POSTFIELDS => json_encode($data),
]);

$response = curl_exec($ch);
curl_close($ch);

$result = json_decode($response, true);
$reply = $result['candidates'][0]['content']['parts'][0]['text'] ?? 'No response';

echo json_encode(['reply' => trim($reply)]);
