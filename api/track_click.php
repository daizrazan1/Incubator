<?php
header('Content-Type: application/json');
require_once '../db_config.php';

$data = json_decode(file_get_contents('php://input'), true);
$partId = (int) ($data['part_id'] ?? 0);
$merchantId = (int) ($data['merchant_id'] ?? 0);
$url = trim($data['url'] ?? '');
$userId = isLoggedIn() ? (int) $_SESSION['user_id'] : null;

if ($partId > 0 && $merchantId > 0 && $url !== '') {
    execute("INSERT INTO click_tracking (user_id, part_id, merchant_id) VALUES (?, ?, ?)", [$userId, $partId, $merchantId]);
    echo json_encode(['success' => true, 'url' => $url]);
    exit;
}

echo json_encode(['success' => false]);
