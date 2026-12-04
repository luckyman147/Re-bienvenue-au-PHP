<?php

declare(strict_types=1);

require_once __DIR__ . '/TestRunner.php';

use App\Security\Csrf;

$_SESSION = [];
$token = Csrf::token();
assert_true(strlen($token) === 64, 'CSRF token is 64 hex chars');
assert_true(Csrf::verify($token), 'Valid CSRF token passes');
assert_true(!Csrf::verify('invalid-token'), 'Wrong CSRF token fails');
assert_true(!Csrf::verify(''), 'Empty CSRF token fails');
assert_true(!Csrf::verify(null), 'Null CSRF token fails');
assert_true(str_contains(Csrf::field(), $token), 'CSRF hidden field contains token');

echo "OK: csrf\n";
