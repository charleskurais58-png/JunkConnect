<?php
require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');

$material = $_GET['material'] ?? null;
$maxPrice = isset($_GET['maxPrice']) ? (float)$_GET['maxPrice'] : null;
$ownerOnly = isset($_GET['owner_only']) && $_GET['owner_only'] === '1';
$userId = null;
if (!empty($_SESSION['user'])) {
    $userId = current_user_id();
}

$sql = "
	SELECT p.id, p.title, p.material, p.qty, p.unit, p.price, p.condition_label, p.lat, p.lng, p.created_at,
	       u.name AS seller, u.id AS seller_id
	FROM posts p
	LEFT JOIN users u ON u.id = p.owner_id
	WHERE 1=1
";

$params = [];

if ($ownerOnly && $userId) {
    $sql .= " AND p.owner_id = :user_id";
    $params['user_id'] = $userId;
} elseif ($ownerOnly) {
    echo json_encode([]);
    exit;
}

if ($material) {
    $sql .= " AND p.material LIKE :material";
    $params['material'] = '%' . $material . '%';
}

if ($maxPrice) {
    $sql .= " AND p.price <= :maxPrice";
    $params['maxPrice'] = $maxPrice;
}

$sql .= " ORDER BY p.created_at DESC LIMIT 100";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// Add image paths if they exist
foreach ($rows as &$row) {
    $imgStmt = $pdo->prepare("SELECT image_path FROM item_images WHERE post_id = :post_id LIMIT 1");
    $imgStmt->execute(['post_id' => $row['id']]);
    $img = $imgStmt->fetch();
    $row['image'] = $img ? $img['image_path'] : null;
}

echo json_encode($rows);


