<?php

declare(strict_types=1);

namespace App\Security;

use App\Config;

final class Auth
{
    private const string USER_KEY = '_auth_user';
    private const string LAST_ACTIVE_KEY = '_auth_last_active';

    /** @return ?array{id: int, role: string, full_name: string} */
    public static function user(): ?array
    {
        self::checkIdleTimeout();
        $user = $_SESSION[self::USER_KEY] ?? null;
        if (!is_array($user) || !isset($user['id'], $user['role'], $user['full_name'])) {
            return null;
        }
        $_SESSION[self::LAST_ACTIVE_KEY] = time();
        return [
            'id' => (int) $user['id'],
            'role' => (string) $user['role'],
            'full_name' => (string) $user['full_name'],
        ];
    }

    /** @param array{id: int, role: string, full_name: string} $user */
    public static function login(array $user, bool $regenerateSession = true): void
    {
        if ($regenerateSession && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION[self::USER_KEY] = [
            'id' => (int) $user['id'],
            'role' => (string) $user['role'],
            'full_name' => (string) $user['full_name'],
        ];
        $_SESSION[self::LAST_ACTIVE_KEY] = time();
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    public static function checkIdleTimeout(?int $now = null): void
    {
        $last = $_SESSION[self::LAST_ACTIVE_KEY] ?? null;
        if (!is_int($last)) {
            return;
        }
        $current = $now ?? time();
        if (($current - $last) > Config::SESSION_IDLE_SECONDS) {
            unset($_SESSION[self::USER_KEY], $_SESSION[self::LAST_ACTIVE_KEY]);
        }
    }
}
