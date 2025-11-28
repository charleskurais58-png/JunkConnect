<?php
// includes/url.php
if (!function_exists('compute_base_url')) {
	function compute_base_url(): string {
		// First, try to use config if available
		$configFile = __DIR__ . '/../config/config.php';
		if (file_exists($configFile)) {
			$config = require $configFile;
			if (!empty($config['base_url'])) {
				return rtrim($config['base_url'], '/');
			}
		}
		
		// Auto-detect from server
		$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
		$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
		$script = $_SERVER['SCRIPT_NAME'] ?? '/';
		$dir = rtrim(str_replace('\\','/', dirname($script)), '/'); // e.g., /Reuse_demo/ReUseIt
		$segments = array_values(array_filter(explode('/', $dir), 'strlen'));
		$appIdx = array_search('ReUseIt', $segments, true);
		if ($appIdx !== false) {
			$segments = array_slice($segments, 0, $appIdx + 1);
		}
		$path = '/' . implode('/', $segments);
		return rtrim("{$scheme}://{$host}{$path}", '/');
	}
}
