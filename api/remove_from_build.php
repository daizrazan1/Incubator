<?php
header('Content-Type: application/json');
require_once '../db_config.php';

$data = json_decode(file_get_contents('php://input'), true);
$buildPartId = $data['build_part_id'] ?? null;
$category = $data['category'] ?? null;
$buildId = $data['build_id'] ?? null;

if ($buildPartId && (int) $buildPartId > 0) {
    execute("DELETE FROM build_parts WHERE build_part_id = ?", [(int) $buildPartId]);
    echo json_encode(['success' => true]);
    exit;
}

if ($category && isset($_SESSION['temp_build_parts'][$category])) {
    unset($_SESSION['temp_build_parts'][$category]);
    echo json_encode(['success' => true]);
    exit;
}

if ($buildId && $category) {
    $row = fetchOne("SELECT build_part_id FROM build_parts WHERE build_id = ? AND category = ?", [$buildId, $category]);
    if ($row && isset($row['build_part_id'])) {
        execute("DELETE FROM build_parts WHERE build_part_id = ?", [$row['build_part_id']]);
        echo json_encode(['success' => true]);
        exit;
    }
}

echo json_encode(['success' => false, 'message' => 'Build part ID required']);
?>