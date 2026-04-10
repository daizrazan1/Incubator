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

$existingUser = fetchOne("SELECT user_id, username FROM users WHERE user_id = ?", [$userId]);
if (!$existingUser) {
    header('Location: /account_settings.php?error=1');
    exit;
}

$profileImage = null;
if ($imageUrl !== '') {
    $profileImage = filter_var($imageUrl, FILTER_VALIDATE_URL) ? $imageUrl : null;
}

if (!empty($_FILES['profile_image']['name'])) {
    $uploadDir = __DIR__ . '/uploads/avatars';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $ext = strtolower(pathinfo($_FILES['profile_image']['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    if (in_array($ext, $allowed, true)) {
        $fileName = 'user_' . $userId . '_' . time() . '.' . $ext;
        $target = $uploadDir . '/' . $fileName;
        if (move_uploaded_file($_FILES['profile_image']['tmp_name'], $target)) {
            $profileImage = '/uploads/avatars/' . $fileName;
        }
    }
}

execute("UPDATE users SET username = ? WHERE user_id = ?", [$username, $userId]);
if ($profileImage !== null) {
    $_SESSION['profile_image_url'] = $profileImage;
    file_put_contents(__DIR__ . '/.profile_image_' . $userId, $profileImage);
} else {
    unset($_SESSION['profile_image_url']);
}
$_SESSION['username'] = $username;

header('Location: /profile.php?updated=1');
exit;