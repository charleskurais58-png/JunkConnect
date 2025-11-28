<?php
require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');

$material = $_GET['material'] ?? null;
$maxDistance = isset($_GET['maxDistance']) ? (float)$_GET['maxDistance'] : null;
$lat = isset($_GET['lat']) ? (float)$_GET['lat'] : null;
$lng = isset($_GET['lng']) ? (float)$_GET['lng'] : null;

$sql = "
    SELECT u.id as user_id, u.name, u.email, u.phone, u.address,
           ul.lat, ul.lng, ul.address as location_address, ul.contact_phone, ul.contact_email,
           ul.business_hours, ul.materials_accepted
    FROM users u
    LEFT JOIN user_locations ul ON ul.user_id = u.id
    WHERE u.role IN ('junkshop', 'vendor')
";

$params = [];

if ($material) {
    $sql .= " AND (ul.materials_accepted LIKE :material OR ul.materials_accepted IS NULL)";
    $params['material'] = '%' . $material . '%';
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$shops = $stmt->fetchAll();

// Filter by distance if coordinates provided
if ($lat && $lng && $maxDistance) {
    $filtered = [];
    foreach ($shops as $shop) {
        if ($shop['lat'] && $shop['lng']) {
            $distance = calculateDistance($lat, $lng, (float)$shop['lat'], (float)$shop['lng']);
            if ($distance <= $maxDistance) {
                $shop['distance'] = $distance;
                $filtered[] = $shop;
            }
        }
    }
    // Sort by distance
    usort($filtered, function($a, $b) {
        return ($a['distance'] ?? 999) <=> ($b['distance'] ?? 999);
    });
    $shops = $filtered;
}

// Parse JSON fields
foreach ($shops as &$shop) {
    if ($shop['materials_accepted']) {
        $shop['materials_accepted'] = json_decode($shop['materials_accepted'], true) ?? [];
    }
    if ($shop['business_hours']) {
        $shop['business_hours'] = json_decode($shop['business_hours'], true) ?? [];
    }
}

echo json_encode($shops);

function calculateDistance($lat1, $lon1, $lat2, $lon2) {
    $R = 6371; // Earth's radius in km
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat/2) * sin($dLat/2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon/2) * sin($dLon/2);
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    return $R * $c;
}

