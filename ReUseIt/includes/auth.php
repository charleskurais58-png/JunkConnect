<?php
// includes/auth.php

function current_user(): ?array {
	return $_SESSION['user'] ?? null;
}

function current_user_id(): ?int {
	return isset($_SESSION['user']['id']) ? (int)$_SESSION['user']['id'] : null;
}

function require_login(): void {
	if (empty($_SESSION['user'])) {
		http_response_code(401);
		echo json_encode(['error'=>'Unauthorized']);
		exit;
	}
}


