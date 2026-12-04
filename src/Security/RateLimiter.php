<?php

declare(strict_types=1);

namespace App\Security;

use PDO;

final readonly class RateLimiter
{
    public function __construct(private PDO $pdo)
    {
    }

    public function isBlocked(string $ip, string $scope, int $maxAttempts, int $windowSeconds): bool
    {
        $sql = "SELECT COUNT(*) FROM login_attempts
                WHERE ip = CAST(:ip AS inet)
                  AND scope = :scope
                  AND attempted_at >= now() - (CAST(:win AS integer) * INTERVAL '1 second')";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':ip' => $ip,
            ':scope' => $scope,
            ':win' => $windowSeconds,
        ]);

        return (int) $stmt->fetchColumn() >= $maxAttempts;
    }

    public function record(string $ip, string $scope): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO login_attempts (ip, scope) VALUES (CAST(:ip AS inet), :scope)'
        );
        $stmt->execute([':ip' => $ip, ':scope' => $scope]);
    }

    public function clear(string $ip, string $scope): void
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM login_attempts WHERE ip = CAST(:ip AS inet) AND scope = :scope'
        );
        $stmt->execute([':ip' => $ip, ':scope' => $scope]);
    }
}
