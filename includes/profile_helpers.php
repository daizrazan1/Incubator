<?php
require_once __DIR__ . '/../db_config.php';

function getProfileImageUrl($user) {
    $path = $user['profile_image_url'] ?? ($_SESSION['profile_image_url'] ?? '');
    if (!$path) {
        return '/assets/images/logo.png';
    }
    return $path;
}
?>