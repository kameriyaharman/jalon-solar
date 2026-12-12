<?php
/**
 * Jalon Solar Energy — single front controller.
 *   /api/*    REST API for the Android app (and website AJAX)
 *   /admin/*  Admin panel + Warranty CRM (also served at /crm)
 *   /*        Public website (EN / हिंदी)
 */
require dirname(__DIR__) . '/app/bootstrap.php';

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Built-in PHP server: let it serve real static files.
if (PHP_SAPI === 'cli-server' && $path !== '/' && is_file(__DIR__ . $path)) {
    return false;
}

// Subdomain crm.* → admin panel
$host = $_SERVER['HTTP_HOST'] ?? '';
if (str_starts_with($host, 'crm.') && !str_starts_with($path, '/admin') && !str_starts_with($path, '/api') && !str_starts_with($path, '/media') && !str_starts_with($path, '/assets')) {
    $path = '/admin' . ($path === '/' ? '' : $path);
}
if ($path === '/crm' || str_starts_with($path, '/crm/')) {
    $path = '/admin' . substr($path, 4);
}

$router = new Router();

if (str_starts_with($path, '/api/')) {
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Headers: Authorization, Content-Type, X-Lang');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    if ($method === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
    if (!empty($_SERVER['HTTP_X_LANG'])) {
        I18n::set($_SERVER['HTTP_X_LANG']);
    }
    require APP_ROOT . '/app/routes/api.php';
    try {
        if (!$router->dispatch($method, $path)) {
            api_error('Not found', 404);
        }
    } catch (InvalidArgumentException | RuntimeException $e) {
        api_error($e->getMessage(), 422);
    }
    exit;
}

Auth::startSession();

if (str_starts_with($path, '/admin')) {
    require APP_ROOT . '/app/routes/admin.php';
} else {
    require APP_ROOT . '/app/routes/web.php';
}

if (!$router->dispatch($method, $path)) {
    http_response_code(404);
    if (str_starts_with($path, '/admin')) {
        echo 'Not found';
    } else {
        view('web/404', ['title' => '404'], 'web/layout');
    }
}
