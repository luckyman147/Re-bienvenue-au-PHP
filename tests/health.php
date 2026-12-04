<?php

declare(strict_types=1);

require_once __DIR__ . '/TestRunner.php';

use App\HealthCheck;

putenv('DATABASE_URL=postgres://nobody:none@127.0.0.1:1/none');
$_ENV['DATABASE_URL'] = 'postgres://nobody:none@127.0.0.1:1/none';
assert_same(false, HealthCheck::isReady(), 'Health check reports not ready when the database is unreachable');

echo "OK: health\n";
