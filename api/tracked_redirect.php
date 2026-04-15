<?php
require_once '../db_config.php';

$partId = (int) ($_GET['part_id'] ?? 0);
$merchantId = (int) ($_GET['merchant_id'] ?? 0);
$url = trim($_GET['url'] ?? '');
$userId = isLoggedIn() ? (int) $_SESSION['user_id'] : null;

if ($partId > 0 && $merchantId > 0 && $url !== '') {
    execute("INSERT INTO click_tracking (user_id, part_id, merchant_id) VALUES (?, ?, ?)", [$userId, $partId, $merchantId]);
}

if ($url !== '') {
    header('Location: ' . $url);
    exit;
}

header('Location: /parts.php');
exit;
