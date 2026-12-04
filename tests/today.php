<?php

declare(strict_types=1);

require_once __DIR__ . '/TestRunner.php';
require_once __DIR__ . '/TestDatabase.php';

use App\Controllers\TodayController;
use App\Http\Request;
use App\Models\CompanyRepository;
use App\Models\OfferRepository;
use App\Models\StudentRepository;
use App\Models\TaxRepository;
use App\Models\UserRepository;

$pdo = test_pdo();
reset_test_db();

$controller = new TodayController(
    new CompanyRepository($pdo),
    new OfferRepository($pdo),
    new StudentRepository($pdo),
    new TaxRepository($pdo),
    new UserRepository($pdo)
);

$_SESSION = [];
$res = $controller->index(new Request('GET', '/', [], [], []));
assert_same(200, $res->status, 'Today page renders 200');
assert_true(str_contains($res->body, 'Sodimat 93'), 'Shows silent company Sodimat 93');
assert_true(str_contains($res->body, 'Logipack'), 'Shows silent company Logipack');
assert_true(str_contains($res->body, 'Apprenti usinage commande numérique'), 'Shows waiting offer older than 3 days');
assert_true(!str_contains($res->body, 'Technicien support et réseau'), 'Recent offer (1 day) not flagged as waiting');
assert_true(str_contains($res->body, '4</strong> élève(s)'), 'Shows 4 seeking students');

echo "OK: today\n";
