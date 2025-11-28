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

// Accept either JSON or form-encoded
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

$title = trim($input['title'] ?? '');
$material = trim($input['material'] ?? '');
$qty = (float) ($input['qty'] ?? 0);
$unit = trim($input['unit'] ?? 'kg');
$price = (float) ($input['price'] ?? 0);
$condition = trim($input['condition_label'] ?? '');
$lat = isset($input['lat']) ? (float)$input['lat'] : 0;
$lng = isset($input['lng']) ? (float)$input['lng'] : 0;

if (!$title || $qty < 0 || $price < 0) {
	http_response_code(400);
	echo json_encode(['error' => 'Invalid input']);
	exit;
}

$ownerId = current_user_id();
$stmt = $pdo->prepare("
	INSERT INTO posts (title, material, qty, unit, price, condition_label, owner_id, lat, lng)
	VALUES (:title,:material,:qty,:unit,:price,:condition,:owner,:lat,:lng)
");
$stmt->execute([
	'title'=>$title,
	'material'=>$material,
	'qty'=>$qty,
	'unit'=>$unit,
	'price'=>$price,
	'condition'=>$condition,
	'owner'=>$ownerId,
	'lat'=>$lat,
	'lng'=>$lng
]);

echo json_encode(['ok'=>true,'id'=>$pdo->lastInsertId()]);


