<?php

declare(strict_types=1);

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/';
    if (str_starts_with($class, $prefix)) {
        $relativeClass = substr($class, strlen($prefix));
        $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
        if (is_file($file)) {
            require_once $file;
        }
    }
});

date_default_timezone_set(getenv('APP_TIMEZONE') ?: 'Africa/Cairo');

header('Content-Type: application/json');
$configuredCorsOrigin = trim((string)(getenv('CORS_ORIGIN') ?: ''));
$requestOrigin = trim((string)($_SERVER['HTTP_ORIGIN'] ?? ''));
if ($configuredCorsOrigin !== '' && ($requestOrigin === '' || $requestOrigin === $configuredCorsOrigin)) {
    header('Access-Control-Allow-Origin: ' . $configuredCorsOrigin);
    header('Vary: Origin');
}
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: GET, POST, PATCH, DELETE, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}
