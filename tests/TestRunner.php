<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

function assert_true(bool $condition, string $label): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$label}\n");
        exit(1);
    }
}

function assert_same(mixed $expected, mixed $actual, string $label): void
{
    if ($expected !== $actual) {
        fwrite(
            STDERR,
            sprintf("FAIL: %s (expected %s, got %s)\n", $label, var_export($expected, true), var_export($actual, true))
        );
        exit(1);
    }
}
