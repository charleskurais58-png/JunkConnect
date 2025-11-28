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

$requestId = (int)($input['request_id'] ?? 0);
$action = trim($input['action'] ?? ''); // 'accept', 'reject', 'cancel'

if (!$requestId || !in_array($action, ['accept', 'reject', 'cancel'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid input']);
    exit;
}

// Get request details
$stmt = $pdo->prepare("SELECT * FROM purchase_requests WHERE id = :id");
$stmt->execute(['id' => $requestId]);
$request = $stmt->fetch();

if (!$request) {
    http_response_code(404);
    echo json_encode(['error' => 'Request not found']);
    exit;
}

$userId = current_user_id();

// Verify user has permission (must be seller for accept/reject, buyer for cancel)
if ($action === 'cancel' && $request['buyer_id'] != $userId) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

if (in_array($action, ['accept', 'reject']) && $request['seller_id'] != $userId) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// Update request status
$newStatus = $action === 'accept' ? 'accepted' : ($action === 'reject' ? 'rejected' : 'cancelled');

$stmt = $pdo->prepare("UPDATE purchase_requests SET status = :status, updated_at = NOW() WHERE id = :id");
$stmt->execute(['status' => $newStatus, 'id' => $requestId]);

// If accepted, create transaction
if ($action === 'accept') {
    // Get post details
    $stmt = $pdo->prepare("SELECT * FROM posts WHERE id = :id");
    $stmt->execute(['id' => $request['post_id']]);
    $post = $stmt->fetch();

    // Create transaction
    $stmt = $pdo->prepare("
        INSERT INTO transactions (item_id, buyer_id, seller_id, amount, status)
        VALUES (:item_id, :buyer_id, :seller_id, :amount, 'accepted')
    ");
    $stmt->execute([
        'item_id' => $request['post_id'],
        'buyer_id' => $request['buyer_id'],
        'seller_id' => $request['seller_id'],
        'amount' => $request['proposed_price']
    ]);

    $transactionId = $pdo->lastInsertId();

    // Create notification for buyer
    $stmt = $pdo->prepare("
        INSERT INTO notifications (user_id, type, title, message, link)
        VALUES (:user_id, 'transaction', 'Purchase Accepted', :message, :link)
    ");
    $stmt->execute([
        'user_id' => $request['buyer_id'],
        'message' => "Your purchase request has been accepted",
        'link' => "/pages/homeowners/transactions.php?transaction_id={$transactionId}"
    ]);
}

// Create notification for the other party
$notifyUserId = $action === 'cancel' ? $request['seller_id'] : $request['buyer_id'];
$notifyMessage = $action === 'accept' ? 'accepted' : ($action === 'reject' ? 'rejected' : 'cancelled');

$stmt = $pdo->prepare("
    INSERT INTO notifications (user_id, type, title, message, link)
    VALUES (:user_id, 'purchase_request', 'Purchase Request Updated', :message, :link)
");
$stmt->execute([
    'user_id' => $notifyUserId,
    'message' => "Your purchase request has been {$notifyMessage}",
    'link' => "/pages/homeowners/transactions.php?request_id={$requestId}"
]);

echo json_encode(['ok' => true, 'status' => $newStatus]);

