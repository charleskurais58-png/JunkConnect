<?php
require_once __DIR__ . '/../includes/db_connect.php';
header('Content-Type: application/json');

$ownerId = isset($_GET['owner_id']) ? (int)$_GET['owner_id'] : null;

$sql = "SELECT * FROM pricing WHERE 1=1";
$params = [];

if ($ownerId) {
    $sql .= " AND owner_id = :owner_id";
    $params['owner_id'] = $ownerId;
}

$sql .= " ORDER BY updated_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
echo json_encode($stmt->fetchAll());

