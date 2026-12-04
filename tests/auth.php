<?php

declare(strict_types=1);

require_once __DIR__ . '/TestRunner.php';
require_once __DIR__ . '/TestDatabase.php';

use App\Controllers\AuthController;
use App\Http\Request;
use App\Models\UserRepository;
use App\Security\Auth;
use App\Security\Csrf;
use App\Security\Password;
use App\Security\RateLimiter;

$pdo = test_pdo();
reset_test_db();

$users = new UserRepository($pdo);
$limiter = new RateLimiter($pdo);
$controller = new AuthController($users, $limiter);

$users->create('relations@schuman.example', 'Marie Martin', 'relations', Password::hash('Secret1234!'));

$_SESSION = [];
$token = Csrf::token();
$ip = '192.0.2.50';

$wrongUserReq = new Request('POST', '/login', [], ['_csrf' => $token, 'email' => 'nobody@schuman.example', 'password' => 'x'], ['REMOTE_ADDR' => $ip]);
$resUnknown = $controller->login($wrongUserReq);
assert_same(401, $resUnknown->status, 'Unknown user returns 401');

$wrongPassReq = new Request('POST', '/login', [], ['_csrf' => $token, 'email' => 'relations@schuman.example', 'password' => 'wrong'], ['REMOTE_ADDR' => $ip]);
$resWrongPass = $controller->login($wrongPassReq);
assert_same(401, $resWrongPass->status, 'Wrong password returns 401');
assert_true(str_contains($resUnknown->body, 'Identifiants incorrects.'), 'Generic message for unknown user');
assert_true(str_contains($resWrongPass->body, 'Identifiants incorrects.'), 'Same generic message for wrong password');

for ($i = 0; $i < 3; $i++) {
    $controller->login($wrongPassReq);
}
$resLocked = $controller->login($wrongPassReq);
assert_same(429, $resLocked->status, '6th attempt from same IP is locked out');

$okReq = new Request('POST', '/login', [], ['_csrf' => $token, 'email' => 'relations@schuman.example', 'password' => 'Secret1234!'], ['REMOTE_ADDR' => '192.0.2.51']);
$resOk = $controller->login($okReq);
assert_same(303, $resOk->status, 'Valid login redirects');
assert_same('relations', Auth::user()['role'] ?? null, 'Session stores user role');

Auth::checkIdleTimeout(time() + 7201);
assert_same(null, Auth::user(), 'Idle timeout clears session after 2 hours');

echo "OK: auth\n";
