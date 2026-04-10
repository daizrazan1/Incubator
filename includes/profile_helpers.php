<?php
require_once __DIR__ . '/../db_config.php';

function getProfileImageUrl($user) {
    $path = $user['profile_image_url'] ?? ($_SESSION['profile_image_url'] ?? '');
    if (!$path && !empty($user['user_id'])) {
        $file = __DIR__ . '/../.profile_image_' . $user['user_id'];
        if (is_file($file)) {
            $path = trim((string) file_get_contents($file));
        }
    }
    if (!$path) {
        return '/assets/images/logo.png';
    }
    return $path;
}
?>