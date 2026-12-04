<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

final readonly class UserRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /** @return ?array{id: int, email: string, full_name: string, role: string, password_hash: string} */
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, email, full_name, role, password_hash FROM users WHERE lower(email) = lower(:email) LIMIT 1'
        );
        $stmt->execute([':email' => $email]);
        $row = $stmt->fetch();
        if ($row === false) {
            return null;
        }
        return [
            'id' => (int) $row['id'],
            'email' => (string) $row['email'],
            'full_name' => (string) $row['full_name'],
            'role' => (string) $row['role'],
            'password_hash' => (string) $row['password_hash'],
        ];
    }

    public function create(string $email, string $fullName, string $role, string $passwordHash): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO users (email, full_name, role, password_hash) VALUES (:email, :full_name, :role, :hash) RETURNING id'
        );
        $stmt->execute([
            ':email' => $email,
            ':full_name' => $fullName,
            ':role' => $role,
            ':hash' => $passwordHash,
        ]);
        return (int) $stmt->fetchColumn();
    }

    public function updateHash(int $id, string $passwordHash): void
    {
        $stmt = $this->pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
        $stmt->execute([':hash' => $passwordHash, ':id' => $id]);
    }

    /** @return list<array{id: int, email: string, full_name: string, role: string, created_at: string}> */
    public function allUsers(): array
    {
        $rows = $this->pdo->query('SELECT id, email, full_name, role, created_at::date AS created_at FROM users ORDER BY id ASC')->fetchAll();
        return array_map(static fn (array $r): array => [
            'id' => (int) $r['id'],
            'email' => (string) $r['email'],
            'full_name' => (string) $r['full_name'],
            'role' => (string) $r['role'],
            'created_at' => (string) $r['created_at'],
        ], $rows);
    }

    /**
     * Creates the user as admin only if the table is empty (decided atomically in SQL), else pending.
     *
     * @return array{id: int, role: string}
     */
    public function createFirstAdminOrPending(string $email, string $fullName, string $passwordHash): array
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO users (email, full_name, role, password_hash)
             SELECT :email, :full_name, CASE WHEN EXISTS (SELECT 1 FROM users) THEN 'pending' ELSE 'admin' END, :hash
             RETURNING id, role"
        );
        $stmt->execute([':email' => $email, ':full_name' => $fullName, ':hash' => $passwordHash]);
        $row = $stmt->fetch();
        return ['id' => (int) $row['id'], 'role' => (string) $row['role']];
    }

    /** @return list<array{full_name: string, email: string}> */
    public function admins(): array
    {
        $rows = $this->pdo->query("SELECT full_name, email FROM users WHERE role = 'admin' ORDER BY id ASC")->fetchAll();
        return array_map(static fn (array $r): array => ['full_name' => (string) $r['full_name'], 'email' => (string) $r['email']], $rows);
    }

    public function countPending(): int
    {
        return (int) $this->pdo->query("SELECT COUNT(*) FROM users WHERE role = 'pending'")->fetchColumn();
    }

    public function updateRole(int $id, string $role): bool
    {
        if (!in_array($role, ['pending', 'teacher', 'relations', 'direction', 'admin'], true)) {
            return false;
        }
        $stmt = $this->pdo->prepare('UPDATE users SET role = :role WHERE id = :id');
        $stmt->execute([':role' => $role, ':id' => $id]);
        return $stmt->rowCount() > 0;
    }
}
