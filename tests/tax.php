<?php

declare(strict_types=1);

require_once __DIR__ . '/TestRunner.php';
require_once __DIR__ . '/TestDatabase.php';

use App\Controllers\TaxController;
use App\Http\Request;
use App\Models\CompanyRepository;
use App\Models\StudentRepository;
use App\Models\TaxRepository;
use App\Models\UserRepository;
use App\Security\Auth;
use App\Security\Csrf;
use App\Security\Password;

$pdo = test_pdo();
reset_test_db();

$users = new UserRepository($pdo);
$dirId = $users->create('dir@schuman.example', 'Mme Direction', 'direction', Password::hash('Secret1234!'));

$taxes = new TaxRepository($pdo);
$ctrl = new TaxController($taxes, new CompanyRepository($pdo), new StudentRepository($pdo));

$_SESSION = [];
$token = Csrf::token();
Auth::login(['id' => $dirId, 'role' => 'direction', 'full_name' => 'Mme Direction'], false);

$emptyCampId = $taxes->createCampaign(2026, '2026-12-03', '');
$resRefuse = $ctrl->approve(new Request('POST', "/tax/campaigns/{$emptyCampId}/approve", [], ['_csrf' => $token], []), $emptyCampId);
assert_same(303, $resRefuse->status, 'Approve redirects back');
assert_same(null, $taxes->findCampaign($emptyCampId)['approved_by'], 'Campaign with empty impact_text cannot be approved');

$validCampId = $taxes->createCampaign(2026, '2026-12-03', "Achat d'un serveur pour le BTS SIO.");
$ctrl->approve(new Request('POST', "/tax/campaigns/{$validCampId}/approve", [], ['_csrf' => $token], []), $validCampId);
assert_same($dirId, (int) $taxes->findCampaign($validCampId)['approved_by'], 'Direction can approve campaign with impact text');

$letterRes = $ctrl->letter(new Request('GET', "/tax/campaigns/{$validCampId}/letter/3", [], [], []), $validCampId, 3);
assert_same(200, $letterRes->status, 'Letter renders 200');
assert_true(str_contains($letterRes->body, 'Duval Mécanique'), 'Letter includes company name');
assert_true(str_contains($letterRes->body, '1 850,00 €'), 'Letter includes real tax paid amount');

$taxes->markSent($validCampId, 3);
$recipients = $taxes->recipientsFor($validCampId);
$duval = array_values(array_filter($recipients, static fn (array $r): bool => (int) $r['company_id'] === 3));
assert_true($duval[0]['sent_on'] !== null, 'markSent sets sent_on date');

echo "OK: tax\n";
