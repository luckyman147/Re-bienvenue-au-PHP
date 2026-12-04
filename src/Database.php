<?php

declare(strict_types=1);

namespace App;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    public static function connect(?string $databaseOverride = null): PDO
    {
        $settings = DatabaseSettings::fromEnvironment($databaseOverride);

        $dsn = sprintf(
            'pgsql:host=%s;port=%s;dbname=%s;sslmode=%s',
            $settings->host,
            $settings->port,
            $settings->name,
            $settings->sslMode
        );

        try {
            return new PDO($dsn, $settings->user, $settings->pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $e) {
            error_log('Database connection failed with SQLSTATE code: ' . (string) $e->getCode());
            throw new RuntimeException('Connexion à la base de données impossible.');
        }
    }
}
