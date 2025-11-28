<?php
require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');

require_login();
$userId = current_user_id();
$userParam = isset($_GET['user_id']) ? (int)$_GET['user_id'] : $userId;

$sql = "
    SELECT ps.*, 
           t.amount,
           seller.name as seller_name, buyer.name as buyer_name
    FROM pickup_schedules ps
    LEFT JOIN transactions t ON t.id = ps.transaction_id
    LEFT JOIN users seller ON seller.id = ps.seller_id
    LEFT JOIN users buyer ON buyer.id = ps.buyer_id
    WHERE ps.seller_id = :user_id OR ps.buyer_id = :user_id
    ORDER BY ps.scheduled_date ASC
";

$stmt = $pdo->prepare($sql);
$stmt->execute(['user_id' => $userParam]);
echo json_encode($stmt->fetchAll());

