<?php

declare(strict_types=1);

require_once __DIR__ . '/TestRunner.php';
require_once __DIR__ . '/TestDatabase.php';

use App\Controllers\ExportController;
use App\Http\Request;
use App\Models\CompanyRepository;

$pdo = test_pdo();
reset_test_db();

$ctrl = new ExportController(new CompanyRepository($pdo));
$res = $ctrl->companiesCsv(new Request('GET', '/export/companies.csv', [], [], []));

assert_same(200, $res->status, 'CSV export returns 200');
assert_true(str_starts_with($res->body, "\xEF\xBB\xBF"), 'CSV starts with UTF-8 BOM');
assert_true(str_contains($res->body, 'Sodimat 93'), 'CSV contains Sodimat 93');
assert_true(str_contains($res->body, 'Duval Mécanique'), 'CSV contains Duval Mécanique');

echo "OK: export\n";
