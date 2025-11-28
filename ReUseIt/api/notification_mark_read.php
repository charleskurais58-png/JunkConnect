<?php
require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

require_login();

$input = $_POST;
if (empty($input)) {
    $raw = file_get_contents('php://input');
    $input = json_decode($raw, true) ?? [];
}

$notificationId = isset($input['notification_id']) ? (int)$input['notification_id'] : null;
$markAll = isset($input['mark_all']) && $input['mark_all'] === true;

$userId = current_user_id();

if ($markAll) {
    $stmt = $pdo->prepare("UPDATE notifications SET read_status = 1 WHERE user_id = :user_id");
    $stmt->execute(['user_id' => $userId]);
} elseif ($notificationId) {
    $stmt = $pdo->prepare("UPDATE notifications SET read_status = 1 WHERE id = :id AND user_id = :user_id");
    $stmt->execute(['id' => $notificationId, 'user_id' => $userId]);
} else {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid input']);
    exit;
}

echo json_encode(['ok' => true]);

