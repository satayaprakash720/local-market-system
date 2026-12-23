<?php
/**
 * Router for PHP's built-in development server (not used by Apache/Nginx).
 *
 * Usage:
 *   php -S 127.0.0.1:8000 -t public public/router.php
 *
 * Apache/Nginx users do not need this file; public/.htaccess already handles
 * the routing for /marketplace and for the front controller (index.php).
 */

if (PHP_SAPI !== 'cli-server') {
    http_response_code(404);
    exit;
}

$uri  = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path = '/' . ltrim(rawurldecode($uri), '/');

// The public storefront lives at / and /marketplace.
if ($path === '/' || $path === '/marketplace' || $path === '/marketplace/') {
    require __DIR__ . '/marketplace.php';
    return true;
}

// Never expose the router itself.
if ($path === '/router.php') {
    http_response_code(404);
    return true;
}

// Serve existing static files (CSS, JS, images, uploads) as-is.
$file = realpath(__DIR__ . $path);
if ($file !== false && str_starts_with($file, realpath(__DIR__)) && is_file($file)) {
    return false;
}

// Everything else is routed through the front controller.
$_GET['url'] = ltrim($path, '/');
$_SERVER['SCRIPT_NAME'] = '/index.php';
require __DIR__ . '/index.php';
return true;
