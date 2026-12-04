<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

final readonly class ContactRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /** @return list<array<string, mixed>> */
    public function forCompany(int $companyId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, full_name, role_title, email, phone, is_primary
             FROM contacts WHERE company_id = :id ORDER BY is_primary DESC, full_name ASC'
        );
        $stmt->execute([':id' => $companyId]);
        return $stmt->fetchAll();
    }

    /** @param array{full_name: string, role_title: string, email: string, phone: string, is_primary: bool} $data */
    public function create(int $companyId, array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO contacts (company_id, full_name, role_title, email, phone, is_primary)
             VALUES (:cid, :name, :role, :email, :phone, :primary) RETURNING id'
        );
        $stmt->execute([
            ':cid' => $companyId,
            ':name' => $data['full_name'],
            ':role' => $data['role_title'],
            ':email' => $data['email'],
            ':phone' => $data['phone'],
            ':primary' => $data['is_primary'] ? 'true' : 'false',
        ]);
        return (int) $stmt->fetchColumn();
    }
}
