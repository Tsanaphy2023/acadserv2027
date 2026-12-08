<?php
declare(strict_types=1);

// Built-in PHP dev server router: php -S 127.0.0.1:8080 -t public public/router.php
$uriPath = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$publicDir = __DIR__;
$fullPath = $publicDir . $uriPath;

// Route /api/v1/* directly to public/api/index.php
if (str_starts_with($uriPath, '/api/v1/')) {
    $_GET['route'] = substr($uriPath, 4);
    require $publicDir . '/api/index.php';
    return true;
}

if ($uriPath === '/api/index.php') {
    require $publicDir . '/api/index.php';
    return true;
}

if ($uriPath !== '/' && is_file($fullPath)) {
    return false; // Serve static file directly
}

if ($uriPath === '/' && is_file($publicDir . '/index.html')) {
    header('Content-Type: text/html; charset=utf-8');
    readfile($publicDir . '/index.html');
    return true;
}

return false;
