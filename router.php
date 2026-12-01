<?php
// Every request goes through this file, both on App Engine and locally.
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Local only: let PHP's built-in server serve CSS/JS files directly.
if (php_sapi_name() === 'cli-server'
    && preg_match('/\.(css|js)$/', $path)
    && is_file(__DIR__ . $path)) {
    return false;
}

// The only pages that can be opened.
$routes = [
    '/'           => 'index.php',
    '/index.php'  => 'index.php',
    '/auth.php'   => 'auth.php',
    '/table.php'  => 'table.php',
    '/data.php'   => 'data.php',
    '/logout.php' => 'logout.php',
];

if (!isset($routes[$path])) {
    http_response_code(404);
    echo 'Not found';
    exit;
}

require __DIR__ . '/' . $routes[$path];