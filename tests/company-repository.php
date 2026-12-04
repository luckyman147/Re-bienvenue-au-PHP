<?php

declare(strict_types=1);

require_once __DIR__ . '/TestRunner.php';
require_once __DIR__ . '/TestDatabase.php';

use App\Models\CompanyRepository;
use App\Models\ContactRepository;
use App\Models\InteractionRepository;

$pdo = test_pdo();
reset_test_db();

$companies = new CompanyRepository($pdo);
$contacts = new ContactRepository($pdo);
$interactions = new InteractionRepository($pdo);

$silent = $companies->findSilent();
$silentNames = array_column($silent, 'name');
assert_true(in_array('Sodimat 93', $silentNames, true), 'Sodimat 93 is silent');
assert_true(in_array('Logipack', $silentNames, true), 'Logipack is silent');
assert_true(!in_array('Duval Mécanique', $silentNames, true), 'Duval Mécanique is not silent');
assert_true(!in_array('Réseaux Aubervilliers', $silentNames, true), 'Réseaux Aubervilliers is not silent');

$searchDugny = $companies->search('Dugny');
assert_same(1, count($searchDugny), 'Search by city finds Duval Mécanique');
assert_same('Duval Mécanique', $searchDugny[0]['name'], 'Correct company matched by city');

$newId = $companies->create([
    'name' => 'Atelier Bobigny',
    'sector' => 'Mécanique',
    'city' => 'Bobigny',
    'postal_code' => '93000',
    'programs' => 'BTS CPRP',
    'notes' => 'Test',
]);
assert_true($newId > 0, 'Created company returns ID');

$contacts->create($newId, [
    'full_name' => 'Jean Test',
    'role_title' => 'RH',
    'email' => 'j.test@atelier.example',
    'phone' => '0102030405',
    'is_primary' => true,
]);
assert_same(1, count($contacts->forCompany($newId)), 'Contact persisted for company');

$interactions->create(1, null, [
    'kind' => 'call',
    'occurred_on' => date('Y-m-d'),
    'summary' => 'Appel de relance effectué.',
    'next_action' => '',
    'next_due_on' => null,
]);
$silentAfter = array_column($companies->findSilent(), 'name');
assert_true(!in_array('Sodimat 93', $silentAfter, true), 'Sodimat 93 is no longer silent after call');

echo "OK: company-repository\n";
