<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/routes.php';

use App\Database;
use App\HealthCheck;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;
use App\Security\Auth;
use App\Views\View;

$forwardedProto = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
$isHttps = $forwardedProto === 'https'
    || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => $isHttps,
]);
session_start();

$path = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');

if ($path === '/health') {
    $isReady = HealthCheck::isReady();
    if ($isReady) {
        $_SESSION['_booted'] = true;
    }
    (new Response(
        $isReady ? 200 : 503,
        json_encode(['status' => $isReady ? 'ok' : 'down'], JSON_THROW_ON_ERROR),
        ['Content-Type' => 'application/json', 'Cache-Control' => 'no-store']
    ))->emit();
    return;
}

if ($path === '/' && empty($_SESSION['_booted']) && Auth::user() === null) {
    Response::redirect('/start.html')->emit();
    return;
}

try {
    $pdo = Database::connect();
    $router = new Router();
    register_routes($router, $pdo);

    $response = $router->dispatch(
        Request::fromGlobals(),
        Auth::user(),
        static fn (): Response => Response::redirect('/login'),
        static fn (): Response => Response::html(View::render('errors/403', [], null), 403),
        static fn (): Response => Response::html(View::render('errors/404', [], null), 404)
    );
    $response->emit();
} catch (Throwable $e) {
    error_log('Unhandled error: ' . $e->getMessage());
    Response::html(View::render('errors/500', [], null), 500)->emit();
}
