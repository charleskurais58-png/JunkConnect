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

if (!verifyCsrfToken($input['csrf'] ?? null)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid CSRF token']);
    exit;
}

$postId = (int)($input['post_id'] ?? 0);
$imagePath = trim($input['image_path'] ?? '');

if (!$postId || !$imagePath) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid input']);
    exit;
}

// Verify post belongs to user
$stmt = $pdo->prepare("SELECT owner_id FROM posts WHERE id = :id");
$stmt->execute(['id' => $postId]);
$post = $stmt->fetch();

if (!$post || $post['owner_id'] != current_user_id()) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// Insert image record
$stmt = $pdo->prepare("INSERT INTO item_images (post_id, image_path) VALUES (:post_id, :image_path)");
$stmt->execute(['post_id' => $postId, 'image_path' => $imagePath]);

echo json_encode(['ok' => true, 'id' => $pdo->lastInsertId()]);

