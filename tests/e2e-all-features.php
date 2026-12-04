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

putenv('SIGNUP_ROLE=pending');
$pdo = test_pdo();
reset_test_db();

$users = new UserRepository($pdo);
$adminId = $users->create('admin@schuman.example', 'Admin', 'admin', Password::hash('AdminPass123!'));
$dirId = $users->create('dir@schuman.example', 'Direction', 'direction', Password::hash('DirPass123!'));

$router = new Router();
register_routes($router, $pdo);

$unauth = static fn (): Response => Response::redirect('/login');
$forbid = static fn (): Response => Response::html('403', 403);
$notFound = static fn (): Response => Response::html('404', 404);

$dispatch = static function (string $method, string $path, array $post = [], array $query = []) use ($router, $unauth, $forbid, $notFound): Response {
    return $router->dispatch(new Request($method, $path, $query, $post, ['REMOTE_ADDR' => '192.0.2.77']), Auth::user(), $unauth, $forbid, $notFound);
};

$_SESSION = [];
$token = Csrf::token();

// 1. Public pages, i18n, and 404
assert_same(200, $dispatch('GET', '/')->status, 'Guest sees landing page on /');
assert_same(200, $dispatch('GET', '/faq')->status, 'Guest can open /faq');
assert_same(404, $dispatch('GET', '/non-existent-route')->status, 'Unknown route returns 404');
assert_same(303, $dispatch('GET', '/lang', [], ['to' => 'en', 'back' => '/'])->status, 'Language switches to EN');
assert_true(str_contains($dispatch('GET', '/')->body, 'What you can do'), 'Landing page renders in EN');
$dispatch('GET', '/lang', [], ['to' => 'fr', 'back' => '/']);

// 2. Sign up creates pending user, admin promotes to relations
$regRes = $dispatch('POST', '/register', [
    '_csrf' => $token,
    'full_name' => 'Marie E2E',
    'email' => 'marie.e2e@schuman.example',
    'password' => 'StrongPass123!',
    'password_confirm' => 'StrongPass123!',
]);
assert_same(303, $regRes->status, 'Sign up succeeds');
assert_same('pending', Auth::user()['role'] ?? null, 'New signup is pending');
$newUserId = (int) (Auth::user()['id'] ?? 0);
Auth::logout();
$_SESSION = [];
$token = Csrf::token();

// 3. Admin logs in and assigns 'relations' role
assert_same(303, $dispatch('POST', '/login', ['_csrf' => $token, 'email' => 'admin@schuman.example', 'password' => 'AdminPass123!'])->status, 'Admin login succeeds');
assert_same(303, $dispatch('POST', "/settings/users/{$newUserId}/role", ['_csrf' => $token, 'role' => 'relations'])->status, 'Admin assigns relations role');
Auth::logout();
$_SESSION = [];
$token = Csrf::token();

// 4. Promoted user logs in and exercises Today, Companies, Offers, Tax, CSV
assert_same(303, $dispatch('POST', '/login', ['_csrf' => $token, 'email' => 'marie.e2e@schuman.example', 'password' => 'StrongPass123!'])->status, 'Promoted user login succeeds');
assert_same(200, $dispatch('GET', '/')->status, 'Today page loads');
$accueilLoggedIn = $dispatch('GET', '/accueil');
assert_same(200, $accueilLoggedIn->status, 'Logged-in user can view /accueil');
assert_true(str_contains($accueilLoggedIn->body, 'Marie E2E'), 'Landing navbar shows logged-in user profile');
assert_true(str_contains($accueilLoggedIn->body, 'Mon espace'), 'Landing navbar shows Dashboard link when authenticated');
assert_true(str_contains($accueilLoggedIn->body, 'Déconnexion'), 'Landing navbar shows Log out when authenticated');
assert_same(200, $dispatch('GET', '/companies')->status, 'Companies list loads');

$createComp = $dispatch('POST', '/companies', [
    '_csrf' => $token,
    'name' => 'E2E Industries',
    'sector' => 'Robotique',
    'city' => 'Dugny',
    'postal_code' => '93440',
    'programs' => 'BTS CPRP',
    'notes' => 'Test E2E',
]);
assert_same(303, $createComp->status, 'Company created');
$compLoc = $createComp->headers['Location'] ?? '';
assert_true(str_starts_with($compLoc, '/companies/'), 'Redirects to new company');
assert_same(200, $dispatch('GET', $compLoc)->status, 'Company detail loads');
assert_same(303, $dispatch('POST', "{$compLoc}/contacts", ['_csrf' => $token, 'full_name' => 'Luc Contact', 'email' => 'luc@e2e.example'])->status, 'Contact added');
assert_same(303, $dispatch('POST', "{$compLoc}/interactions", ['_csrf' => $token, 'kind' => 'call', 'summary' => 'Premier appel E2E'])->status, 'Interaction added');

// 5. Public offer -> open offers -> propose student
assert_same(303, $dispatch('POST', '/offer', [
    '_csrf' => $token,
    'company_name' => 'E2E Industries',
    'contact_name' => 'Luc Contact',
    'contact_email' => 'luc@e2e.example',
    'title' => 'Technicien E2E',
    'program' => 'BTS CPRP',
    'contract_type' => 'apprenticeship',
    'description' => 'Mission test',
])->status, 'Public offer submitted');
assert_same(200, $dispatch('GET', '/offer/merci')->status, 'Public offer thanks loads');
assert_true(str_contains($dispatch('GET', '/offers')->body, 'Technicien E2E'), 'New offer visible in /offers');
assert_same(303, $dispatch('POST', '/offers/1/proposals', ['_csrf' => $token, 'student_id' => '1'])->status, 'Student proposed on offer');

// 6. Tax campaign -> direction approve -> letter -> mark sent -> CSV -> logout
$campRes = $dispatch('POST', '/tax/campaigns', ['_csrf' => $token, 'year' => '2026', 'scheduled_on' => '2026-12-04', 'impact_text' => 'Banc de test BTS.']);
assert_same(303, $campRes->status, 'Tax campaign created');
assert_same(200, $dispatch('GET', '/tax')->status, 'Tax page loads');
assert_same(200, $dispatch('GET', '/tax/campaigns/1/letter/3')->status, 'Printable tax letter loads');
assert_same(303, $dispatch('POST', '/tax/campaigns/1/sent/3', ['_csrf' => $token])->status, 'Tax letter marked sent');

$csv = $dispatch('GET', '/export/companies.csv');
assert_same(200, $csv->status, 'CSV export succeeds');
assert_true(str_contains($csv->body, 'E2E Industries'), 'CSV contains newly created company');

Auth::login(['id' => $dirId, 'role' => 'direction', 'full_name' => 'Direction'], false);
assert_same(303, $dispatch('POST', '/tax/campaigns/1/approve', ['_csrf' => $token])->status, 'Direction approves tax campaign');

assert_same(303, $dispatch('POST', '/logout', ['_csrf' => $token])->status, 'Logout succeeds');
assert_same(null, Auth::user(), 'Session cleared after logout');

echo "OK: e2e-all-features\n";
