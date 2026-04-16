<?php
header('Content-Type: application/json');
require_once '../db_config.php';

$data = json_decode(file_get_contents('php://input'), true);
$buildId = $data['build_id'] ?? null;
$partId = $data['part_id'] ?? null;

if (!$partId) {
    echo json_encode(['success' => false, 'message' => 'Part ID required']);
    exit;
}

if ($buildId === 'new' || !$buildId || $buildId === 0) {
    if (!isset($_SESSION['temp_build_parts'])) {
        $_SESSION['temp_build_parts'] = [];
    }
    $buildId = 'temp';
}

$part = fetchOne("SELECT category FROM parts WHERE part_id = ?", [$partId]);

if (!$part) {
    echo json_encode(['success' => false, 'message' => 'Part not found']);
    exit;
}

if ($buildId === 'temp') {
    $_SESSION['temp_build_parts'][$part['category']] = (int) $partId;
    echo json_encode(['success' => true, 'build_id' => 0]);
    exit;
}

$existing = fetchOne("SELECT build_part_id FROM build_parts WHERE build_id = ? AND category = ?", 
                     [$buildId, $part['category']]);

if ($existing) {
    execute("UPDATE build_parts SET part_id = ? WHERE build_part_id = ?", 
           [$partId, $existing['build_part_id']]);
} else {
    execute("INSERT INTO build_parts (build_id, part_id, category) VALUES (?, ?, ?)",
           [$buildId, $partId, $part['category']]);
}

echo json_encode([
    'success' => true,
    'build_id' => $buildId
]);
?>