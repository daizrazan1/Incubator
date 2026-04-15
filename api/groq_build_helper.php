<?php
header('Content-Type: application/json');
require_once '../db_config.php';

$apiKey = getenv('GROQ_API_KEY');
if (!$apiKey) {
    echo json_encode(['success' => false, 'error' => 'Groq API key is not configured.']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$prompt = trim($data['prompt'] ?? '');

if ($prompt === '') {
    echo json_encode(['success' => false, 'error' => 'Please enter what you want to build.']);
    exit;
}

$parts = fetchAll("SELECT part_name, category, brand, model, price FROM parts ORDER BY category, part_name LIMIT 60");
$inventory = [];
foreach ($parts as $part) {
    $inventory[] = ($part['category'] ?? '') . ': ' . trim(($part['brand'] ?? '') . ' ' . ($part['part_name'] ?? '')) . ' - $' . number_format((float) ($part['price'] ?? 0), 2);
}

$system = "You are a helpful PC building assistant. Recommend a PC build using the available parts list. Keep it concise and practical. Return plain text with sections: Suggested build, Why it fits, and Budget note.";
$userPrompt = "User request: {$prompt}\n\nAvailable parts:\n" . implode("\n", $inventory);

$payload = [
    'model' => 'llama-3.3-70b-versatile',
    'messages' => [
        ['role' => 'system', 'content' => $system],
        ['role' => 'user', 'content' => $userPrompt],
    ],
    'temperature' => 0.4,
    'max_tokens' => 700,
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
$text = $result['choices'][0]['message']['content'] ?? '';

if ($httpCode >= 200 && $httpCode < 300 && $text !== '') {
    echo json_encode(['success' => true, 'response' => $text]);
    exit;
}

echo json_encode(['success' => false, 'error' => 'AI request failed.']);
