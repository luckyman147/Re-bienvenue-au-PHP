<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

final readonly class StudentRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /** @return list<array<string, mixed>> */
    public function hostedForCompany(int $companyId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, student_initials, program, contract_type, started_on, ended_on
             FROM hosted_students WHERE company_id = :id ORDER BY started_on DESC'
        );
        $stmt->execute([':id' => $companyId]);
        return $stmt->fetchAll();
    }

    public function countSeeking(): int
    {
        return (int) $this->pdo->query("SELECT COUNT(*) FROM seeking_students WHERE status = 'seeking'")->fetchColumn();
    }

    /** @return list<array<string, mixed>> */
    public function seekingForOffer(int $offerId, string $program): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT s.id, s.initials, s.program, s.commute_note, s.status,
                    EXISTS(SELECT 1 FROM offer_proposals op WHERE op.offer_id = :oid AND op.student_id = s.id) AS already_proposed,
                    (SELECT COUNT(*) FROM offer_proposals op2 WHERE op2.student_id = s.id) AS past_proposals
             FROM seeking_students s
             WHERE s.status IN ('seeking', 'interview') AND s.program = :program
             ORDER BY s.initials ASC"
        );
        $stmt->execute([':oid' => $offerId, ':program' => $program]);
        return $stmt->fetchAll();
    }
}
