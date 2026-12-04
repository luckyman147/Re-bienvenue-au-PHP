<?php

declare(strict_types=1);

require_once __DIR__ . '/TestRunner.php';

use App\Env;
use App\Http\Request;

$server = [
    'REMOTE_ADDR' => '10.0.0.1',
    'HTTP_TRUE_CLIENT_IP' => '203.0.113.9',
];

Env::reset();
putenv('TRUST_PROXY_HEADERS=1');
assert_same('203.0.113.9', (new Request('GET', '/', [], [], $server))->ip(), 'Trusted proxy headers are used');

putenv('TRUST_PROXY_HEADERS');
Env::reset();
assert_same('10.0.0.1', (new Request('GET', '/', [], [], $server))->ip(), 'Proxy headers are ignored by default');

echo "OK: request-ip\n";
