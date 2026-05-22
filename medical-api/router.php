<?php

/**
 * router.php — required for PHP built-in server
 * Usage: php -S localhost:8000 router.php
 */

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// ── Serve static files directly ───────────────────────────────────────────────
$staticExtensions = ['html', 'css', 'js', 'json', 'png', 'jpg', 'ico', 'svg', 'woff', 'woff2'];
$ext = strtolower(pathinfo($uri, PATHINFO_EXTENSION));

if (in_array($ext, $staticExtensions) && file_exists(__DIR__ . $uri)) {
    return false; // let PHP built-in server handle it
}

// ── Route everything else to index.php ────────────────────────────────────────
require __DIR__ . '/index.php';