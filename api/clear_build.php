<?php
header('Content-Type: application/json');
require_once '../db_config.php';

if (isset($_SESSION['temp_build_parts']) && is_array($_SESSION['temp_build_parts'])) {
    unset($_SESSION['temp_build_parts']);
}

if (!empty($_POST['build_id'])) {
    $buildId = (int) $_POST['build_id'];
    execute("DELETE FROM build_parts WHERE build_id = ?", [$buildId]);
}

echo json_encode(['success' => true]);
?>