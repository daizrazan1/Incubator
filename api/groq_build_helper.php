<?php
header('Content-Type: application/json');
require_once '../db_config.php';

$apiKey = getenv('GROQ_API_KEY');
if (!$apiKey) {
    echo json_encode(['success' => false, 'error' => 'Groq API key is not configured. Set GROQ_API_KEY in Secrets.']);
    exit;
}

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Please log in first.']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$prompt = trim($data['prompt'] ?? '');

if ($prompt === '') {
    echo json_encode(['success' => false, 'error' => 'Please enter what you want to build.']);
    exit;
}

$parts = fetchAll("SELECT part_id, part_name, category, brand, model, price FROM parts ORDER BY category, part_name LIMIT 200");
$inventory = [];
foreach ($parts as $part) {
    $inventory[] = [
        'part_id' => (int) $part['part_id'],
        'part_name' => $part['part_name'],
        'category' => $part['category'],
        'brand' => $part['brand'],
        'model' => $part['model'],
        'price' => (float) ($part['price'] ?? 0)
    ];
}

$system = "You are a PC build planner. Choose the best part_id for each category from the provided inventory. Return ONLY valid JSON with this schema: {\"build_name\": string, \"description\": string, \"parts\": {\"CPU\": 1, \"GPU\": 2, \"Motherboard\": 3, \"RAM\": 4, \"Storage\": 5, \"PSU\": 6, \"Case\": 7, \"Cooling\": 8}, \"summary\": string}. Use null for any category you cannot fill. Do not include markdown.";
$userPrompt = json_encode([
    'request' => $prompt,
    'inventory' => $inventory
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

$payload = [
    'model' => 'llama-3.3-70b-versatile',
    'messages' => [
        ['role' => 'system', 'content' => $system],
        ['role' => 'user', 'content' => $userPrompt],
    ],
    'temperature' => 0.2,
    'max_tokens' => 900,
    'response_format' => ['type' => 'json_object']
];

$ch = curl_init('https://api.groq.com/openai/v1/chat/completions');
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $apiKey,
    ],
    CURLOPT_POSTFIELDS => json_encode($payload),
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

if ($response === false || $error) {
    echo json_encode(['success' => false, 'error' => 'AI request failed.']);
    exit;
}

$result = json_decode($response, true);
$content = $result['choices'][0]['message']['content'] ?? '';
$parsed = json_decode($content, true);

if ($httpCode >= 200 && $httpCode < 300 && is_array($parsed)) {
    echo json_encode(['success' => true, 'plan' => $parsed]);
    exit;
}

echo json_encode(['success' => false, 'error' => 'AI request failed.']);
