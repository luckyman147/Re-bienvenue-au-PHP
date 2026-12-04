<?php

declare(strict_types=1);

require_once __DIR__ . '/TestRunner.php';

use App\Database;
use App\Env;

Env::reset();
foreach (['DATABASE_URL', 'DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASS', 'DB_SSLMODE'] as $key) {
    putenv($key);
    unset($_ENV[$key]);
}
$tmpEnv = sys_get_temp_dir() . '/schuman_leak_test_' . bin2hex(random_bytes(4)) . '.env';
$secretPass = 'UltraSecretPass_' . bin2hex(random_bytes(8));
$secretUser = 'secret_user_probe';
file_put_contents($tmpEnv, "DB_HOST=127.0.0.1\nDB_PORT=59999\nDB_NAME=nope\nDB_USER={$secretUser}\nDB_PASS={$secretPass}\nDB_SSLMODE=disable\n");

try {
    Env::load($tmpEnv);
    Database::connect();
    assert_true(false, 'Expected connection failure');
} catch (RuntimeException $e) {
    $msg = $e->getMessage() . ' ' . $e->getTraceAsString();
    assert_true(!str_contains($msg, $secretPass), 'Password must not appear in exception');
    assert_true(!str_contains($msg, $secretUser), 'User must not appear in exception');
    assert_true($e->getPrevious() === null, 'Original PDOException must not be chained');
} finally {
    @unlink($tmpEnv);
    Env::reset();
}

echo "OK: credentials-not-leaked\n";
