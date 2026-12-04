<?php

declare(strict_types=1);

$tests = [
    'credentials-not-leaked.php',
    'env-process-fallback.php',
    'database-url.php',
    'request-ip.php',
    'router.php',
    'csrf.php',
    'i18n.php',
    'health.php',
    'auth.php',
    'register.php',
    'rbac.php',
    'company-strip.php',
    'company-repository.php',
    'today.php',
    'offers.php',
    'tax.php',
    'export.php',
    'e2e-all-features.php',
];

$failed = 0;
foreach ($tests as $test) {
    $path = __DIR__ . DIRECTORY_SEPARATOR . $test;
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($path);
    passthru($cmd, $code);
    if ($code !== 0) {
        $failed++;
    }
}

if ($failed > 0) {
    fwrite(STDERR, "{$failed} test file(s) failed.\n");
    exit(1);
}

echo "ALL TESTS PASSED (" . count($tests) . " suites).\n";
