<?php

declare(strict_types=1);

use App\Database;
use App\Env;

function test_pdo(): PDO
{
    return Database::connect(Env::get('DB_TEST_NAME', 'schuman_test'));
}

function reset_test_db(): void
{
    $dsn = sprintf(
        'pgsql:host=%s;port=%s;dbname=%s;sslmode=%s',
        Env::get('DB_HOST', '127.0.0.1'),
        Env::get('DB_PORT', '5432'),
        Env::get('DB_TEST_NAME', 'schuman_test'),
        Env::get('DB_SSLMODE', 'disable')
    );
    $adminPdo = new PDO($dsn, Env::get('DB_ADMIN_USER'), Env::get('DB_ADMIN_PASS'), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $adminPdo->exec('TRUNCATE offer_proposals, offers, seeking_students, tax_campaign_recipients, tax_campaigns, tax_payments, hosted_students, interactions, contacts, companies, login_attempts, users RESTART IDENTITY CASCADE');

    $seedSql = file_get_contents(dirname(__DIR__) . '/database/seed.sql');
    if ($seedSql === false) {
        throw new RuntimeException('Cannot read database/seed.sql');
    }
    $adminPdo->exec($seedSql);
}
