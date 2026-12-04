<?php

declare(strict_types=1);

namespace App;

use RuntimeException;

final readonly class DatabaseSettings
{
    public function __construct(
        public string $host,
        public string $port,
        public string $name,
        public string $user,
        public string $pass,
        public string $sslMode,
    ) {
    }

    public static function fromEnvironment(?string $databaseOverride = null): self
    {
        $url = Env::get('DATABASE_URL', '');
        if ($databaseOverride === null && $url !== '') {
            return self::fromUrl($url);
        }

        return new self(
            Env::get('DB_HOST', '127.0.0.1'),
            Env::get('DB_PORT', '5432'),
            $databaseOverride ?? Env::get('DB_NAME', 'schuman'),
            Env::get('DB_USER'),
            Env::get('DB_PASS'),
            Env::get('DB_SSLMODE', 'disable'),
        );
    }

    private static function fromUrl(string $url): self
    {
        $parts = parse_url($url);
        if (
            $parts === false
            || !isset($parts['host'], $parts['user'])
            || $parts['host'] === ''
            || $parts['user'] === ''
        ) {
            throw new RuntimeException('Invalid DATABASE_URL.');
        }

        parse_str($parts['query'] ?? '', $query);
        $name = rawurldecode(ltrim((string) ($parts['path'] ?? ''), '/'));

        return new self(
            (string) $parts['host'],
            (string) ($parts['port'] ?? '5432'),
            $name !== '' ? $name : 'postgres',
            rawurldecode((string) $parts['user']),
            rawurldecode((string) ($parts['pass'] ?? '')),
            (string) ($query['sslmode'] ?? Env::get('DB_SSLMODE', 'require')),
        );
    }
}
