<?php

declare(strict_types=1);

namespace App;

use Throwable;

final class HealthCheck
{
    public static function isReady(): bool
    {
        try {
            Database::connect()->query('SELECT 1');
            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
