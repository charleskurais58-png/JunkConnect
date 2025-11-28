<?php
// api/demo_posts.php
header('Content-Type: application/json');

// Basic demo data for the marketplace; in a real app this would come from DB
$demo = [
	[
		'id' => 1,
		'title' => 'Clear PET bottles - 10kg',
		'price' => 150.00,
		'unit' => '₱/lot',
		'category' => 'Plastic (PET)',
		'location' => 'Mamburao',
		'image' => '/assets/images/default-profile.jpg',
		'seller' => 'Maria D.'
	],
	[
		'id' => 2,
		'title' => 'Aluminum cans - 5kg',
		'price' => 400.00,
		'unit' => '₱/lot',
		'category' => 'Aluminum',
		'location' => 'Mamburao',
		'image' => '/assets/images/default-profile.jpg',
		'seller' => 'Jose P.'
	],
	[
		'id' => 3,
		'title' => 'Mixed cardboard - 20kg',
		'price' => 160.00,
		'unit' => '₱/lot',
		'category' => 'Paper',
		'location' => 'San Jose',
		'image' => '/assets/images/default-profile.jpg',
		'seller' => 'Ana S.'
	]
];

echo json_encode($demo);


