<?php
// includes/db_connect.php
static $config = null;
if ($config === null) {
    $config = require __DIR__ . '/../config/config.php';
}
try {
    $dsn = "mysql:host={$config['db_host']};dbname={$config['db_name']};charset=utf8mb4";
    $pdo = new PDO($dsn, $config['db_user'], $config['db_pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    // helpful message for local development
    die("Database connection failed: " . $e->getMessage() . "<br>
        Make sure you imported reuseit.sql into MySQL and edited config/config.php");
}
// Harden session cookies
$secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_name('reuseit_sess');
session_set_cookie_params([
	'lifetime' => 0,
	'path' => '/',
	'domain' => '',
	'secure' => $secure,
	'httponly' => true,
	'samesite' => 'Lax'
]);
session_start();
