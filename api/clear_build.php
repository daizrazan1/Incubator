<?php
header('Content-Type: application/json');
require_once '../db_config.php';

unset($_SESSION['temp_build_parts']);

if (!empty($_POST['build_id'])) {
    $buildId = (int) $_POST['build_id'];
    execute("DELETE FROM build_parts WHERE build_id = ?", [$buildId]);
}

echo json_encode(['success' => true]);
?>