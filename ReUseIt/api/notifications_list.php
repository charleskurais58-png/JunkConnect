<?php
require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');

require_login();
$userId = current_user_id();
$unreadOnly = isset($_GET['unread_only']) && $_GET['unread_only'] === '1';

$sql = "SELECT * FROM notifications WHERE user_id = :user_id";
$params = ['user_id' => $userId];

if ($unreadOnly) {
    $sql .= " AND read_status = 0";
}

$sql .= " ORDER BY created_at DESC LIMIT 50";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
echo json_encode($stmt->fetchAll());

