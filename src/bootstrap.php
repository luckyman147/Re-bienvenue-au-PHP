<?php

declare(strict_types=1);

use App\Env;
use App\I18n;

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = __DIR__ . '/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

ini_set('display_errors', '0');
ini_set('zend.exception_ignore_args', '1');

$envPath = dirname(__DIR__) . '/.env';
if (is_file($envPath)) {
    Env::load($envPath);
}

function e(string|int|float|null $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function t(string $fr, string $en): string
{
    return I18n::translate($fr, $en);
}

function flash(string $type, string $message): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
    }
}

/** @return list<array{type: string, message: string}> */
function pull_flashes(): array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return [];
    }
    $items = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return is_array($items) ? $items : [];
}
