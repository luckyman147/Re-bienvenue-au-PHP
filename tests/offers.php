<?php

declare(strict_types=1);

require_once __DIR__ . '/TestRunner.php';
require_once __DIR__ . '/TestDatabase.php';

use App\Controllers\OfferController;
use App\Controllers\PublicOfferController;
use App\Http\Request;
use App\Models\OfferRepository;
use App\Models\StudentRepository;
use App\Security\Csrf;
use App\Security\RateLimiter;

$pdo = test_pdo();
reset_test_db();

$offers = new OfferRepository($pdo);
$students = new StudentRepository($pdo);
$limiter = new RateLimiter($pdo);

$pub = new PublicOfferController($offers, $limiter);
$ctrl = new OfferController($offers, $students);

$_SESSION = [];
$token = Csrf::token();
$ip = '198.51.100.10';

$badReq = new Request('POST', '/offer', [], [
    '_csrf' => $token,
    'company_name' => '',
    'contact_name' => 'A',
    'contact_email' => 'not-an-email',
    'title' => 'Dev',
    'program' => 'BTS SIO SLAM',
], ['REMOTE_ADDR' => $ip]);
assert_same(422, $pub->submit($badReq)->status, 'Invalid public offer returns 422');

$honeypotReq = new Request('POST', '/offer', [], [
    '_csrf' => $token,
    'website' => 'http://spam.example',
    'company_name' => 'SpamCo',
], ['REMOTE_ADDR' => $ip]);
assert_same(303, $pub->submit($honeypotReq)->status, 'Honeypot silently redirects without saving');

$goodPayload = [
    '_csrf' => $token,
    'company_name' => 'Tech Dugny',
    'contact_name' => 'Paul Durand',
    'contact_email' => 'p.durand@techdugny.example',
    'title' => 'Alternant développeur PHP',
    'program' => 'BTS SIO SLAM',
    'contract_type' => 'apprenticeship',
    'description' => 'PHP 8.4 et PostgreSQL.',
];
for ($i = 0; $i < 5; $i++) {
    $r = $pub->submit(new Request('POST', '/offer', [], $goodPayload, ['REMOTE_ADDR' => $ip]));
    assert_same(303, $r->status, 'Valid public offer redirects to thanks');
}
$r6 = $pub->submit(new Request('POST', '/offer', [], $goodPayload, ['REMOTE_ADDR' => $ip]));
assert_same(429, $r6->status, '6th public offer in 1h from same IP is rate-limited');

$allOpen = $offers->findAllOpen();
$titles = array_column($allOpen, 'title');
assert_true(in_array('Alternant développeur PHP', $titles, true), 'Public offer appears in open offers');

assert_true($offers->proposeStudent(1, 1), 'First proposal of student 1 to offer 1 succeeds');
assert_true(!$offers->proposeStudent(1, 1), 'Duplicate proposal of same student to same offer is refused');

$showRes = $ctrl->show(new Request('GET', '/offers/1', [], [], []), 1);
assert_same(200, $showRes->status, 'Offer detail page renders 200');
assert_true(str_contains($showRes->body, 'Déjà proposé'), 'Already proposed student is marked');

echo "OK: offers\n";
