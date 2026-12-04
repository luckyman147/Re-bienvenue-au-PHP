<?php

declare(strict_types=1);

require_once __DIR__ . '/TestRunner.php';

use App\Models\CompanyStripBuilder;

$ref = new DateTimeImmutable('2026-12-03');

$empty = CompanyStripBuilder::build([], [], [], $ref);
assert_same(12, count($empty), 'Strip always has 12 cells');
assert_same('2025-12', $empty[0]['month'], 'First month is 12 months before ref');
assert_same('2026-11', $empty[11]['month'], 'Last month is previous full month');
foreach ($empty as $c) {
    assert_same('', $c['code'], 'Empty data produces empty code');
}

$hostedOpen = [['started_on' => '2026-09-15', 'ended_on' => null]];
$stripOpen = CompanyStripBuilder::build($hostedOpen, [], [], $ref);
assert_same('', $stripOpen[8]['code'], 'August 2026 before mid-September start is empty');
assert_same('a', $stripOpen[9]['code'], 'September 2026 mid-month start shows hosted');
assert_same('a', $stripOpen[11]['code'], 'November 2026 with null ended_on shows hosted');

$hostedBounded = [['started_on' => '2026-02-10', 'ended_on' => '2026-04-05']];
$interactions = [
    ['occurred_on' => '2026-03-12', 'kind' => 'call'],
    ['occurred_on' => '2026-05-20', 'kind' => 'email'],
    ['occurred_on' => '2026-06-10', 'kind' => 'tax'],
];
$taxes = [['paid_on' => '2026-07-01']];
$stripMixed = CompanyStripBuilder::build($hostedBounded, $interactions, $taxes, $ref);
assert_same('a', $stripMixed[2]['code'], 'Feb 2026 hosted');
assert_same('a', $stripMixed[3]['code'], 'Mar 2026 hosted overrides call');
assert_same('a', $stripMixed[4]['code'], 'Apr 2026 hosted');
assert_same('c', $stripMixed[5]['code'], 'May 2026 email interaction');
assert_same('', $stripMixed[6]['code'], 'Jun 2026 tax-kind interaction ignored');
assert_same('t', $stripMixed[7]['code'], 'Jul 2026 tax payment');

echo "OK: company-strip\n";
