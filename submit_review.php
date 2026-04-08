<?php
require_once 'db_config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: /parts.php');
    exit;
}

$part_id = (int) ($_POST['part_id'] ?? 0);
$user_id = (int) ($_POST['user_id'] ?? 0);
$rating = (int) ($_POST['rating'] ?? 0);
$review_text = trim($_POST['review_text'] ?? '');

if (!isLoggedIn()) {
    header('Location: /login.php?redirect=' . urlencode('/details.php?part_id=' . $part_id));
    exit;
}

$user_id = (int) $_SESSION['user_id'];

if ($part_id <= 0 || $user_id <= 0 || $rating < 1 || $rating > 5 || $review_text === '') {
    die('Error: Missing required fields.');
}

execute(
    "INSERT INTO reviews (part_id, user_id, rating, review_text) VALUES (?, ?, ?, ?)",
    [$part_id, $user_id, $rating, $review_text]
);

header('Location: /details.php?part_id=' . $part_id);
exit;