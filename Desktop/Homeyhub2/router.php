<?php
/**
 * Router for PHP Built-in Server
 * Handles URL rewriting since .htaccess doesn't work with built-in server
 */

$requestUri = $_SERVER['REQUEST_URI'];
$parsedUrl = parse_url($requestUri);
$path = $parsedUrl['path'];

// Remove leading slash
$path = ltrim($path, '/');

// Route mappings
$routes = [
    'listings' => 'properties.php',
    'properties' => 'properties.php',
    'property' => 'property.php',
    'my-properties' => 'my-properties.php',
    'my-listings' => 'my-properties.php',
    'add-property' => 'add-property.php',
    'edit-property' => 'edit-property.php',
    'login' => 'login.php',
    'register' => 'register.php',
    'logout' => 'logout.php',
    'messages' => 'messages.php',
    '' => 'index.php',
    '/' => 'index.php',
];

// Check if it's a direct file request (CSS, JS, images, etc.)
// Handle public assets (CSS, JS, images)
if (strpos($parsedUrl['path'], '/public/') === 0) {
    $filePath = __DIR__ . $parsedUrl['path'];
    if (file_exists($filePath) && !is_dir($filePath)) {
        return false; // Serve the file directly
    }
}

// Check for other static files in root
if (file_exists(__DIR__ . $parsedUrl['path']) && !is_dir(__DIR__ . $parsedUrl['path'])) {
    return false; // Serve the file directly
}

// Check if path matches a route
if (isset($routes[$path])) {
    $_SERVER['SCRIPT_NAME'] = '/' . $routes[$path];
    require __DIR__ . '/' . $routes[$path];
    return true;
}

// Check if it's an API route
if (strpos($path, 'api/') === 0) {
    $apiFile = str_replace('api/', 'api/', $path);
    if (file_exists(__DIR__ . '/' . $apiFile)) {
        require __DIR__ . '/' . $apiFile;
        return true;
    }
}

// Default: try to serve the file if it exists
if (file_exists(__DIR__ . '/' . $path)) {
    require __DIR__ . '/' . $path;
    return true;
}

// 404 - File not found
http_response_code(404);
echo "404 - Page not found";
return true;

