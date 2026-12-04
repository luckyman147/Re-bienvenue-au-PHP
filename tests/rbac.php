<?php

declare(strict_types=1);

require_once __DIR__ . '/TestRunner.php';
require_once __DIR__ . '/TestDatabase.php';
require_once dirname(__DIR__) . '/src/routes.php';

use App\Http\Request;
use App\Http\Response;
use App\Http\Router;
use App\Models\UserRepository;
use App\Security\Auth;
use App\Security\Csrf;
use App\Security\Password;

$pdo = test_pdo();
reset_test_db();

$users = new UserRepository($pdo);
$pendingId = $users->create('pending@schuman.example', 'Nouveau Membre', 'pending', Password::hash('Pass1234!'));
$teacherId = $users->create('prof@schuman.example', 'Professeur', 'teacher', Password::hash('Pass1234!'));
$relId = $users->create('rel@schuman.example', 'Relations', 'relations', Password::hash('Pass1234!'));
$dirId = $users->create('dir@schuman.example', 'Direction', 'direction', Password::hash('Pass1234!'));
$adminId = $users->create('admin@schuman.example', 'Admin', 'admin', Password::hash('Pass1234!'));

$router = new Router();
register_routes($router, $pdo);

$unauth = static fn (): Response => Response::redirect('/login');
$forbid = static fn (): Response => Response::html('403', 403);
$notFound = static fn (): Response => Response::html('404', 404);

$_SESSION = [];
$token = Csrf::token();

// 1. Pending user is blocked from all operational routes
$pendingUser = ['id' => $pendingId, 'role' => 'pending', 'full_name' => 'Nouveau Membre'];
Auth::login($pendingUser, false);
assert_same(200, $router->dispatch(new Request('GET', '/', [], [], []), $pendingUser, $unauth, $forbid, $notFound)->status, 'Pending user can view / pending notice');
assert_same(403, $router->dispatch(new Request('GET', '/companies', [], [], []), $pendingUser, $unauth, $forbid, $notFound)->status, 'Pending user blocked from /companies');
assert_same(403, $router->dispatch(new Request('GET', '/offers', [], [], []), $pendingUser, $unauth, $forbid, $notFound)->status, 'Pending user blocked from /offers');
assert_same(403, $router->dispatch(new Request('GET', '/tax', [], [], []), $pendingUser, $unauth, $forbid, $notFound)->status, 'Pending user blocked from /tax');
assert_same(403, $router->dispatch(new Request('GET', '/export/companies.csv', [], [], []), $pendingUser, $unauth, $forbid, $notFound)->status, 'Pending user blocked from CSV');
assert_same(403, $router->dispatch(new Request('POST', "/settings/users/{$pendingId}/role", [], ['_csrf' => $token, 'role' => 'admin'], []), $pendingUser, $unauth, $forbid, $notFound)->status, 'Pending user cannot self-promote');

// 2. Non-admin staff cannot assign roles
foreach ([
    ['id' => $teacherId, 'role' => 'teacher', 'full_name' => 'Professeur'],
    ['id' => $relId, 'role' => 'relations', 'full_name' => 'Relations'],
    ['id' => $dirId, 'role' => 'direction', 'full_name' => 'Direction'],
] as $staffUser) {
    Auth::login($staffUser, false);
    $resSettings = $router->dispatch(new Request('GET', '/settings', [], [], []), $staffUser, $unauth, $forbid, $notFound);
    assert_same(200, $resSettings->status, 'Staff can view own settings');
    assert_true(!str_contains($resSettings->body, 'Gestion des rôles utilisateurs'), 'Non-admin does not see RBAC admin table');
    $resPost = $router->dispatch(new Request('POST', "/settings/users/{$pendingId}/role", [], ['_csrf' => $token, 'role' => 'relations'], []), $staffUser, $unauth, $forbid, $notFound);
    assert_same(403, $resPost->status, "{$staffUser['role']} cannot assign roles");
}

// 3. Admin assigns role 'relations' to pending user
$adminUser = ['id' => $adminId, 'role' => 'admin', 'full_name' => 'Admin'];
Auth::login($adminUser, false);
$adminSettings = $router->dispatch(new Request('GET', '/settings', [], [], []), $adminUser, $unauth, $forbid, $notFound);
assert_true(str_contains($adminSettings->body, 'Gestion des rôles utilisateurs'), 'Admin sees RBAC user management table');

$promoteRes = $router->dispatch(new Request('POST', "/settings/users/{$pendingId}/role", [], ['_csrf' => $token, 'role' => 'relations'], []), $adminUser, $unauth, $forbid, $notFound);
assert_same(303, $promoteRes->status, 'Admin role update redirects');
assert_same('relations', $users->findByEmail('pending@schuman.example')['role'] ?? null, 'User role updated to relations in DB');

$promotedUser = ['id' => $pendingId, 'role' => 'relations', 'full_name' => 'Nouveau Membre'];
Auth::login($promotedUser, false);
assert_same(200, $router->dispatch(new Request('GET', '/companies', [], [], []), $promotedUser, $unauth, $forbid, $notFound)->status, 'Promoted user can access /companies');

echo "OK: rbac\n";
