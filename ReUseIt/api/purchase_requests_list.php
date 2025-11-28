<?php
require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');

require_login();
$userId = current_user_id();
$type = $_GET['type'] ?? 'all'; // 'sent', 'received', 'all'

$sql = "
    SELECT pr.*, 
           p.title as item_title, p.material, p.qty as item_qty, p.unit,
           buyer.name as buyer_name, seller.name as seller_name
    FROM purchase_requests pr
    LEFT JOIN posts p ON p.id = pr.post_id
    LEFT JOIN users buyer ON buyer.id = pr.buyer_id
    LEFT JOIN users seller ON seller.id = pr.seller_id
    WHERE 1=1
";

$params = [];

if ($type === 'sent') {
    $sql .= " AND pr.buyer_id = :user_id";
    $params['user_id'] = $userId;
} elseif ($type === 'received') {
    $sql .= " AND pr.seller_id = :user_id";
    $params['user_id'] = $userId;
} else {
    $sql .= " AND (pr.buyer_id = :user_id OR pr.seller_id = :user_id)";
    $params['user_id'] = $userId;
}

$sql .= " ORDER BY pr.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
echo json_encode($stmt->fetchAll());

