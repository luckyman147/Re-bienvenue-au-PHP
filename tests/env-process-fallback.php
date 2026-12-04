<?php

declare(strict_types=1);

require_once __DIR__ . '/TestRunner.php';

use App\Env;

$key = 'SCHUMAN_TEST_PROCESS_KEY';

Env::reset();
putenv($key . '=from_process');
assert_same('from_process', Env::get($key), 'Env::get reads the process environment');

$tmpEnv = sys_get_temp_dir() . '/schuman_env_test_' . bin2hex(random_bytes(4)) . '.env';
file_put_contents($tmpEnv, $key . '=from_file');
Env::reset();
Env::load($tmpEnv);
assert_same('from_process', Env::get($key), 'Process environment overrides .env');
@unlink($tmpEnv);

Env::reset();
putenv($key);
assert_same('fallback', Env::get($key, 'fallback'), 'Env::get falls back to the default');

echo "OK: env-process-fallback\n";
