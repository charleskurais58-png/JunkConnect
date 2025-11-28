<?php
require_once __DIR__ . '/../../includes/db_connect.php';
require_once __DIR__ . '/../../includes/url.php';
$base = compute_base_url();
session_destroy();
header("Location: {$base}/index.php");
exit;
