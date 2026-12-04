<?php

declare(strict_types=1);

namespace App\Models;

use App\Config;
use PDO;
use PDOException;

final readonly class OfferRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /** @return list<array<string, mixed>> */
    public function findWaiting(int $minDays = Config::OFFER_WAIT_DAYS): array
    {
        $sql = "SELECT o.id, o.title, o.program, o.received_on,
                       COALESCE(c.name, o.company_name_submitted, 'Entreprise externe') AS company_name,
                       (CURRENT_DATE - o.received_on)::integer AS days_waiting
                FROM offers o
                LEFT JOIN companies c ON c.id = o.company_id
                WHERE o.status = 'open'
                  AND o.received_on < CURRENT_DATE - CAST(:min_days AS integer)
                  AND NOT EXISTS (SELECT 1 FROM offer_proposals op WHERE op.offer_id = o.id)
                ORDER BY o.received_on ASC, o.id ASC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':min_days' => $minDays]);
        return $stmt->fetchAll();
    }

    /** @return list<array<string, mixed>> */
    public function findAllOpen(): array
    {
        $sql = "SELECT o.id, o.title, o.program, o.contract_type, o.received_on,
                       COALESCE(c.name, o.company_name_submitted, 'Entreprise externe') AS company_name,
                       (SELECT COUNT(*) FROM offer_proposals op WHERE op.offer_id = o.id) AS proposal_count
                FROM offers o
                LEFT JOIN companies c ON c.id = o.company_id
                WHERE o.status = 'open'
                ORDER BY o.received_on DESC, o.id DESC";
        return $this->pdo->query($sql)->fetchAll();
    }

    /** @return ?array<string, mixed> */
    public function findById(int $id): ?array
    {
        $sql = "SELECT o.*, COALESCE(c.name, o.company_name_submitted, 'Entreprise externe') AS company_name
                FROM offers o
                LEFT JOIN companies c ON c.id = o.company_id
                WHERE o.id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /** @return list<array<string, mixed>> */
    public function proposalsForOffer(int $offerId): array
    {
        $sql = "SELECT op.id, op.proposed_on, op.outcome, s.initials, s.program
                FROM offer_proposals op
                INNER JOIN seeking_students s ON s.id = op.student_id
                WHERE op.offer_id = :oid
                ORDER BY op.proposed_on DESC, op.id DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':oid' => $offerId]);
        return $stmt->fetchAll();
    }

    public function proposeStudent(int $offerId, int $studentId): bool
    {
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO offer_proposals (offer_id, student_id) VALUES (:oid, :sid)'
            );
            $stmt->execute([':oid' => $offerId, ':sid' => $studentId]);
            return true;
        } catch (PDOException $e) {
            if ((string) $e->getCode() === '23505') {
                return false;
            }
            throw $e;
        }
    }

    /** @param array{company_name: string, contact_name: string, contact_email: string, title: string, program: string, contract_type: string, description: string} $data */
    public function createPublicOffer(array $data): int
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO offers (company_id, company_name_submitted, contact_name, contact_email, title, program, contract_type, description, status)
             VALUES (NULL, :company, :cname, :cemail, :title, :program, :ctype, :desc, 'open')
             RETURNING id"
        );
        $stmt->execute([
            ':company' => $data['company_name'],
            ':cname' => $data['contact_name'],
            ':cemail' => $data['contact_email'],
            ':title' => $data['title'],
            ':program' => $data['program'],
            ':ctype' => $data['contract_type'],
            ':desc' => $data['description'],
        ]);
        return (int) $stmt->fetchColumn();
    }
}
