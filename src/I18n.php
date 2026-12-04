<?php

declare(strict_types=1);

namespace App;

final class I18n
{
    public static function current(): string
    {
        $lang = $_SESSION['_lang'] ?? 'fr';
        return $lang === 'en' ? 'en' : 'fr';
    }

    public static function set(string $lang): void
    {
        if (session_status() === PHP_SESSION_ACTIVE || isset($_SESSION)) {
            $_SESSION['_lang'] = $lang === 'en' ? 'en' : 'fr';
        }
    }

    public static function translate(string $fr, string $en): string
    {
        return self::current() === 'en' ? $en : $fr;
    }
}
