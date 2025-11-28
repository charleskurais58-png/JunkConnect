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

$lat = isset($input['lat']) ? (float)$input['lat'] : null;
$lng = isset($input['lng']) ? (float)$input['lng'] : null;
$userId = current_user_id();

if ($lat === null || $lng === null) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid coordinates']);
    exit;
}

// Check if location exists
$stmt = $pdo->prepare("SELECT id FROM user_locations WHERE user_id = :user_id");
$stmt->execute(['user_id' => $userId]);
$exists = $stmt->fetch();

if ($exists) {
    // Update existing
    $stmt = $pdo->prepare("
        UPDATE user_locations 
        SET lat = :lat, lng = :lng, updated_at = NOW() 
        WHERE user_id = :user_id
    ");
    $stmt->execute(['lat' => $lat, 'lng' => $lng, 'user_id' => $userId]);
} else {
    // Insert new
    $stmt = $pdo->prepare("
        INSERT INTO user_locations (user_id, lat, lng, updated_at) 
        VALUES (:user_id, :lat, :lng, NOW())
    ");
    $stmt->execute(['user_id' => $userId, 'lat' => $lat, 'lng' => $lng]);
}

echo json_encode(['ok' => true, 'lat' => $lat, 'lng' => $lng]);

