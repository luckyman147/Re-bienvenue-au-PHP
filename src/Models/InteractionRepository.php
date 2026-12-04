<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

final readonly class InteractionRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /** @return list<array<string, mixed>> */
    public function forCompany(int $companyId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT i.id, i.kind, i.occurred_on, i.summary, i.next_action, i.next_due_on, u.full_name AS author_name
             FROM interactions i
             LEFT JOIN users u ON u.id = i.user_id
             WHERE i.company_id = :id
             ORDER BY i.occurred_on DESC, i.id DESC'
        );
        $stmt->execute([':id' => $companyId]);
        return $stmt->fetchAll();
    }

    /** @param array{kind: string, occurred_on: string, summary: string, next_action: string, next_due_on: ?string} $data */
    public function create(int $companyId, ?int $userId, array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO interactions (company_id, user_id, kind, occurred_on, summary, next_action, next_due_on)
             VALUES (:cid, :uid, :kind, :occurred_on, :summary, :next_action, :next_due_on)
             RETURNING id'
        );
        $stmt->execute([
            ':cid' => $companyId,
            ':uid' => $userId,
            ':kind' => $data['kind'],
            ':occurred_on' => $data['occurred_on'],
            ':summary' => $data['summary'],
            ':next_action' => $data['next_action'],
            ':next_due_on' => $data['next_due_on'],
        ]);
        return (int) $stmt->fetchColumn();
    }
}
