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
$quantity = (float)($input['quantity'] ?? 0);
$proposedPrice = isset($input['proposed_price']) ? (float)$input['proposed_price'] : null;
$message = trim($input['message'] ?? '');

if (!$postId || $quantity <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid input']);
    exit;
}

// Get post details
$stmt = $pdo->prepare("SELECT owner_id, price, qty FROM posts WHERE id = :id");
$stmt->execute(['id' => $postId]);
$post = $stmt->fetch();

if (!$post) {
    http_response_code(404);
    echo json_encode(['error' => 'Post not found']);
    exit;
}

$buyerId = current_user_id();
$sellerId = $post['owner_id'];

if ($buyerId == $sellerId) {
    http_response_code(400);
    echo json_encode(['error' => 'Cannot purchase your own item']);
    exit;
}

// Use proposed price or default to post price
$finalPrice = $proposedPrice !== null ? $proposedPrice : ($post['price'] * $quantity);

// Create purchase request
$stmt = $pdo->prepare("
    INSERT INTO purchase_requests (post_id, buyer_id, seller_id, quantity, proposed_price, message, status)
    VALUES (:post_id, :buyer_id, :seller_id, :quantity, :proposed_price, :message, 'pending')
");
$stmt->execute([
    'post_id' => $postId,
    'buyer_id' => $buyerId,
    'seller_id' => $sellerId,
    'quantity' => $quantity,
    'proposed_price' => $finalPrice,
    'message' => $message
]);

$requestId = $pdo->lastInsertId();

// Create notification for seller
$stmt = $pdo->prepare("
    INSERT INTO notifications (user_id, type, title, message, link)
    VALUES (:user_id, 'purchase_request', 'New Purchase Request', :message, :link)
");
$stmt->execute([
    'user_id' => $sellerId,
    'message' => "You have a new purchase request for your item",
    'link' => "/pages/homeowners/transactions.php?request_id={$requestId}"
]);

echo json_encode(['ok' => true, 'id' => $requestId]);

