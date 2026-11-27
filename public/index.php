<?php

declare(strict_types=1);

use App\Core\Database;

define('APP_ROOT', dirname(__DIR__));
date_default_timezone_set('Asia/Manila');

// Let PHP's built-in server serve public assets directly when this file is used
// as its router. Apache's rewrite rules already skip existing files.
if (PHP_SAPI === 'cli-server') {
    $requestPath = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
    $candidatePath = realpath(__DIR__ . DIRECTORY_SEPARATOR . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $requestPath), DIRECTORY_SEPARATOR));
    $publicRoot = realpath(__DIR__);
    $indexPath = realpath(__FILE__);

    if ($candidatePath !== false
        && $publicRoot !== false
        && is_file($candidatePath)
        && $candidatePath !== $indexPath
        && !str_starts_with(basename($candidatePath), '.')
        && str_starts_with(strtolower($candidatePath), strtolower($publicRoot . DIRECTORY_SEPARATOR))) {
        return false;
    }
}

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $path = APP_ROOT . '/app/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($path)) {
        require $path;
    }
});

require APP_ROOT . '/app/helpers.php';

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => rtrim(str_replace('index.php', '', $_SERVER['SCRIPT_NAME'] ?? '/'), '/') . '/',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$scriptDirectory = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
if ($scriptDirectory !== '' && str_starts_with($requestPath, $scriptDirectory)) {
    $requestPath = substr($requestPath, strlen($scriptDirectory)) ?: '/';
}
$path = '/' . trim($requestPath, '/');
if ($path !== '/') {
    $path = rtrim($path, '/');
}

$routes = require APP_ROOT . '/routes/web.php';
$handler = $routes[$method][$path] ?? null;
if ($handler === null) {
    http_response_code(404);
    echo 'Page not found.';
    exit;
}

try {
    [$controllerClass, $action] = $handler;
    (new $controllerClass())->$action();
} catch (Throwable $exception) {
    error_log(sprintf("MoniTrack error: %s in %s:%d", $exception->getMessage(), $exception->getFile(), $exception->getLine()));
    http_response_code(500);
    \App\Core\View::render('errors/server_error');
}
