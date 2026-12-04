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
        $host = Env::get('DB_HOST', '127.0.0.1');
        $port = Env::get('DB_PORT', '5432');
        $name = $databaseOverride ?? Env::get('DB_NAME', 'schuman');
        $user = Env::get('DB_USER');
        $pass = Env::get('DB_PASS');
        $sslMode = Env::get('DB_SSLMODE', 'disable');

        $dsn = sprintf(
            'pgsql:host=%s;port=%s;dbname=%s;sslmode=%s',
            $host,
            $port,
            $name,
            $sslMode
        );

        try {
            return new PDO($dsn, $user, $pass, [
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
