<?php
require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');

require_login();
$uid = current_user_id();

$stmt = $pdo->prepare("
	SELECT t.id, t.amount, t.status, t.created_at,
	       p.title AS item,
	       b.name AS buyer, s.name AS seller
	FROM transactions t
	LEFT JOIN posts p ON p.id = t.item_id
	LEFT JOIN users b ON b.id = t.buyer_id
	LEFT JOIN users s ON s.id = t.seller_id
	WHERE t.buyer_id = :uid OR t.seller_id = :uid
	ORDER BY t.created_at DESC
	LIMIT 100
");
$stmt->execute(['uid'=>$uid]);
echo json_encode($stmt->fetchAll());


