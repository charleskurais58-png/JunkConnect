<?php
// includes/security.php

function ensureCsrfToken(): string {
	if (empty($_SESSION['csrf_token'])) {
		$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
	}
	return $_SESSION['csrf_token'];
}

function verifyCsrfToken(?string $token): bool {
	if (empty($_SESSION['csrf_token']) || empty($token)) return false;
	return hash_equals($_SESSION['csrf_token'], $token);
}

function throttle(string $key, int $maxAttempts = 5, int $perSeconds = 300): bool {
	// returns true if allowed, false if rate-limited
	$now = time();
	if (!isset($_SESSION['rate'])) $_SESSION['rate'] = [];
	if (!isset($_SESSION['rate'][$key])) {
		$_SESSION['rate'][$key] = ['count' => 0, 'reset' => $now + $perSeconds];
	}
	$entry = &$_SESSION['rate'][$key];
	if ($now > $entry['reset']) {
		$entry = ['count' => 0, 'reset' => $now + $perSeconds];
	}
	if ($entry['count'] >= $maxAttempts) {
		return false;
	}
	$entry['count']++;
	return true;
}

function isValidEmail(string $email): bool {
	return (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
}

function isStrongPassword(string $password): bool {
	// at least 8 chars, at least one number; can expand rules as needed
	return (bool) (strlen($password) >= 8 && preg_match('/\d/', $password));
}


