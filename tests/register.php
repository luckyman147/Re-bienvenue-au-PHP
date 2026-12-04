<?php

declare(strict_types=1);

require_once __DIR__ . '/TestRunner.php';
require_once __DIR__ . '/TestDatabase.php';

use App\Controllers\AuthController;
use App\Controllers\LandingController;
use App\Http\Request;
use App\Models\UserRepository;
use App\Security\Auth;
use App\Security\Csrf;
use App\Security\RateLimiter;

putenv('SIGNUP_ROLE=pending');
$pdo = test_pdo();
reset_test_db();

$landing = new LandingController();
$landRes = $landing->show(new Request('GET', '/', [], [], []));
assert_same(200, $landRes->status, 'Landing page returns 200');
assert_true(str_contains($landRes->body, 'Partenaires Schuman'), 'Landing page renders headline');
assert_true(str_contains($landRes->body, '/register'), 'Landing page links to sign up');

$auth = new AuthController(new UserRepository($pdo), new RateLimiter($pdo));
$_SESSION = [];
$token = Csrf::token();
$ip = '192.0.2.99';

$badPass = $auth->register(new Request('POST', '/register', [], [
    '_csrf' => $token,
    'full_name' => 'Jean Test',
    'email' => 'jean@schuman.example',
    'role' => 'teacher',
    'password' => 'short',
    'password_confirm' => 'short',
], ['REMOTE_ADDR' => $ip]));
assert_same(422, $badPass->status, 'Short password rejected with 422');

$mismatch = $auth->register(new Request('POST', '/register', [], [
    '_csrf' => $token,
    'full_name' => 'Jean Test',
    'email' => 'jean@schuman.example',
    'role' => 'teacher',
    'password' => 'ValidPass123!',
    'password_confirm' => 'Different123!',
], ['REMOTE_ADDR' => $ip]));
assert_same(422, $mismatch->status, 'Password mismatch rejected with 422');

$ok = $auth->register(new Request('POST', '/register', [], [
    '_csrf' => $token,
    'full_name' => 'Jean Test',
    'email' => 'jean@schuman.example',
    'role' => 'admin',
    'password' => 'ValidPass123!',
    'password_confirm' => 'ValidPass123!',
], ['REMOTE_ADDR' => $ip]));
assert_same(303, $ok->status, 'Valid registration redirects');
assert_same('pending', Auth::user()['role'] ?? null, 'Registered user always defaults to pending even if role tampered');

Auth::logout();
$_SESSION = [];
$token2 = Csrf::token();
$dup = $auth->register(new Request('POST', '/register', [], [
    '_csrf' => $token2,
    'full_name' => 'Jean Dup',
    'email' => 'jean@schuman.example',
    'role' => 'relations',
    'password' => 'ValidPass123!',
    'password_confirm' => 'ValidPass123!',
], ['REMOTE_ADDR' => $ip]));
assert_same(422, $dup->status, 'Duplicate email rejected with 422');

echo "OK: register\n";
