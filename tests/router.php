<?php

declare(strict_types=1);

require_once __DIR__ . '/TestRunner.php';

use App\Http\Request;
use App\Http\Response;
use App\Http\Router;

$router = new Router();
$router->add('GET', '/offer', fn (): Response => Response::html('public'), null);
$router->add('GET', '/companies/(\d+)', fn (Request $r, int $id): Response => Response::html("company:{$id}"), []);
$router->add('POST', '/tax/campaigns/(\d+)/approve', fn (Request $r, int $id): Response => Response::html("approved:{$id}"), ['direction']);

$unauth = fn (): Response => Response::redirect('/login');
$forbid = fn (): Response => Response::html('403', 403);
$notFound = fn (): Response => Response::html('404', 404);

$reqPublic = new Request('GET', '/offer', [], [], []);
assert_same('public', $router->dispatch($reqPublic, null, $unauth, $forbid, $notFound)->body, 'Public route works without user');

$reqCompany = new Request('GET', '/companies/42', [], [], []);
assert_same(303, $router->dispatch($reqCompany, null, $unauth, $forbid, $notFound)->status, 'Protected route redirects when logged out');

$teacher = ['id' => 1, 'role' => 'teacher', 'full_name' => 'Prof'];
$resCompany = $router->dispatch($reqCompany, $teacher, $unauth, $forbid, $notFound);
assert_same('company:42', $resCompany->body, 'Typed int param passed to handler');

$reqApprove = new Request('POST', '/tax/campaigns/7/approve', [], [], []);
assert_same(403, $router->dispatch($reqApprove, $teacher, $unauth, $forbid, $notFound)->status, 'Wrong role returns 403');

$director = ['id' => 2, 'role' => 'direction', 'full_name' => 'Dir'];
assert_same('approved:7', $router->dispatch($reqApprove, $director, $unauth, $forbid, $notFound)->body, 'Allowed role succeeds');

$reqMissing = new Request('GET', '/does-not-exist', [], [], []);
assert_same(404, $router->dispatch($reqMissing, $director, $unauth, $forbid, $notFound)->status, 'Unknown route returns 404');

echo "OK: router\n";
