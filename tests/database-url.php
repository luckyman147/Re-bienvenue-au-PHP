<?php

declare(strict_types=1);

require_once __DIR__ . '/TestRunner.php';

use App\DatabaseSettings;
use App\Env;

$key = 'DATABASE_URL';

Env::reset();
putenv($key . '=postgresql://schuman_app.abcdefgh:p%40ss%3Aword@aws-0-eu-west-3.pooler.supabase.com:5432/postgres?sslmode=require');

$settings = DatabaseSettings::fromEnvironment();
assert_same('aws-0-eu-west-3.pooler.supabase.com', $settings->host, 'Host is parsed');
assert_same('5432', $settings->port, 'Port is parsed');
assert_same('postgres', $settings->name, 'Database name is parsed');
assert_same('schuman_app.abcdefgh', $settings->user, 'User is parsed');
assert_same('p@ss:word', $settings->pass, 'Password is percent-decoded');
assert_same('require', $settings->sslMode, 'SSL mode is parsed');

putenv($key . '=not-a-database-url');
try {
    DatabaseSettings::fromEnvironment();
    assert_true(false, 'Invalid URL must throw');
} catch (RuntimeException $e) {
    assert_true(!str_contains($e->getMessage(), 'not-a-database-url'), 'Invalid URL must not leak the value');
}

putenv($key);
Env::reset();

echo "OK: database-url\n";
