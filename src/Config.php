<?php

declare(strict_types=1);

namespace App;

final class Config
{
    public const int SILENT_DAYS = 180;
    public const int OFFER_WAIT_DAYS = 3;
    public const string CONTRACT_DEADLINE = '12-31';
    public const int SESSION_IDLE_SECONDS = 7200;
    public const int LOGIN_MAX_ATTEMPTS = 5;
    public const int LOGIN_WINDOW_SECONDS = 600;
    public const int PUBLIC_OFFER_MAX_PER_HOUR = 5;
    public const int TAX_HOSTED_SINCE_YEAR = 2024;
}
