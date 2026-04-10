<?php
require_once 'db_config.php';

if (!isLoggedIn()) {
    header('Location: /login.php?redirect=' . urlencode('/profile.php'));
    exit;
}

$userId = (int) $_SESSION['user_id'];
$username = trim($_POST['username'] ?? '');
$imageUrl = trim($_POST['profile_image_url'] ?? '');

if ($username === '') {
    header('Location: /account_settings.php?error=1');
    exit;
}

$existing = fetchOne("SELECT user_id FROM users WHERE username = ? AND user_id != ?", [$username, $userId]);
if ($existing) {
    header('Location: /account_settings.php?error=username');
    exit;
}

if ($imageUrl !== '') {
    $profileImage = filter_var($imageUrl, FILTER_VALIDATE_URL) ? $imageUrl : null;
    execute("UPDATE users SET username = ?, profile_image_url = ? WHERE user_id = ?", [$username, $profileImage, $userId]);
} else {
    execute("UPDATE users SET username = ? WHERE user_id = ?", [$username, $userId]);
}
$_SESSION['username'] = $username;

header('Location: /profile.php?updated=1');
exit;
