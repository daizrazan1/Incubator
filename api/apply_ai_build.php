<?php
header('Content-Type: application/json');
require_once '../db_config.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Please log in first.']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$plan = $data['plan'] ?? null;

if (!is_array($plan)) {
    echo json_encode(['success' => false, 'error' => 'Invalid build plan.']);
    exit;
}

$_SESSION['temp_build_parts'] = [];
$currentUserId = (int) $_SESSION['user_id'];
$allowedCategories = ['CPU', 'GPU', 'Motherboard', 'RAM', 'Storage', 'PSU', 'Case', 'Cooling'];

foreach ($allowedCategories as $category) {
    $partId = (int) ($plan['parts'][$category] ?? 0);
    if ($partId > 0) {
        $part = fetchOne("SELECT part_id, category FROM parts WHERE part_id = ?", [$partId]);
        if ($part && $part['category'] === $category) {
            $_SESSION['temp_build_parts'][$category] = $partId;
        }
    }
}

$_SESSION['temp_build_meta'] = [
    'build_name' => trim($plan['build_name'] ?? 'AI Build'),
    'description' => trim($plan['description'] ?? ''),
    'user_id' => $currentUserId
];

echo json_encode(['success' => true, 'build_id' => 'temp']);
?>