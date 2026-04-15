<?php
header('Content-Type: application/json');
require_once '../db_config.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Please log in first.']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$plan = $data['plan'] ?? null;
$buildId = (int) ($data['build_id'] ?? 0);

if (!is_array($plan)) {
    echo json_encode(['success' => false, 'error' => 'Invalid build plan.']);
    exit;
}

$currentUserId = (int) $_SESSION['user_id'];

if ($buildId > 0) {
    $existing = fetchOne("SELECT build_id FROM builds WHERE build_id = ? AND user_id = ?", [$buildId, $currentUserId]);
    if (!$existing) {
        $buildId = 0;
    }
}

if ($buildId <= 0) {
    execute("INSERT INTO builds (user_id, build_name, description, is_public) VALUES (?, ?, ?, ?)", [$currentUserId, 'AI Build', '', 0]);
    $buildId = lastInsertId();
}

if ($buildId <= 0) {
    echo json_encode(['success' => false, 'error' => 'Could not create build.']);
    exit;
}

$allowedCategories = ['CPU', 'GPU', 'Motherboard', 'RAM', 'Storage', 'PSU', 'Case', 'Cooling'];
execute("DELETE FROM build_parts WHERE build_id = ?", [$buildId]);

foreach ($allowedCategories as $category) {
    $partId = (int) ($plan['parts'][$category] ?? 0);
    if ($partId > 0) {
        $part = fetchOne("SELECT part_id, category FROM parts WHERE part_id = ?", [$partId]);
        if ($part && $part['category'] === $category) {
            execute("INSERT INTO build_parts (build_id, part_id, category) VALUES (?, ?, ?)", [$buildId, $partId, $category]);
        }
    }
}

$buildName = trim($plan['build_name'] ?? 'AI Build');
$description = trim($plan['description'] ?? '');
execute("UPDATE builds SET build_name = ?, description = ? WHERE build_id = ?", [$buildName, $description, $buildId]);

echo json_encode(['success' => true, 'build_id' => $buildId]);
