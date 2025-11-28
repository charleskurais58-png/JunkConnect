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

$transactionId = (int)($input['transaction_id'] ?? 0);
$newStatus = trim($input['status'] ?? '');

$validStatuses = ['pending', 'accepted', 'collected', 'completed', 'cancelled'];
if (!$transactionId || !in_array($newStatus, $validStatuses)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid input']);
    exit;
}

// Get transaction details
$stmt = $pdo->prepare("SELECT * FROM transactions WHERE id = :id");
$stmt->execute(['id' => $transactionId]);
$transaction = $stmt->fetch();

if (!$transaction) {
    http_response_code(404);
    echo json_encode(['error' => 'Transaction not found']);
    exit;
}

$userId = current_user_id();

// Verify user has permission (must be buyer or seller)
if ($transaction['buyer_id'] != $userId && $transaction['seller_id'] != $userId) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

// Update transaction status
$stmt = $pdo->prepare("UPDATE transactions SET status = :status, updated_at = NOW() WHERE id = :id");
$stmt->execute(['status' => $newStatus, 'id' => $transactionId]);

// Create notification for the other party
$notifyUserId = $transaction['buyer_id'] == $userId ? $transaction['seller_id'] : $transaction['buyer_id'];

$stmt = $pdo->prepare("
    INSERT INTO notifications (user_id, type, title, message, link)
    VALUES (:user_id, 'transaction', 'Transaction Updated', :message, :link)
");
$stmt->execute([
    'user_id' => $notifyUserId,
    'message' => "Transaction status updated to: {$newStatus}",
    'link' => "/pages/homeowners/transactions.php?transaction_id={$transactionId}"
]);

echo json_encode(['ok' => true, 'status' => $newStatus]);

