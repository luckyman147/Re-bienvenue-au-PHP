<?php

declare(strict_types=1);

namespace App\Models;

use App\Config;
use PDO;

final readonly class CompanyRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /** @return list<array<string, mixed>> */
    public function findSilent(int $minDays = Config::SILENT_DAYS): array
    {
        $sql = "SELECT c.id, c.name, c.city, c.programs,
                       MAX(i.occurred_on) AS last_contact,
                       (CURRENT_DATE - COALESCE(MAX(i.occurred_on), c.created_at::date))::integer AS days_silent
                FROM companies c
                INNER JOIN hosted_students hs ON hs.company_id = c.id
                LEFT JOIN interactions i ON i.company_id = c.id AND i.kind <> 'tax'
                GROUP BY c.id
                HAVING MAX(i.occurred_on) IS NULL
                    OR MAX(i.occurred_on) < CURRENT_DATE - CAST(:min_days AS integer)
                ORDER BY days_silent DESC, c.name ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':min_days' => $minDays]);
        return $stmt->fetchAll();
    }

    /** @return list<array<string, mixed>> */
    public function search(string $query = '', string $sector = '', string $program = ''): array
    {
        $sql = "SELECT c.id, c.name, c.sector, c.city, c.programs,
                       MAX(i.occurred_on) AS last_contact,
                       EXISTS(SELECT 1 FROM hosted_students hs WHERE hs.company_id = c.id) AS has_hosted
                FROM companies c
                LEFT JOIN interactions i ON i.company_id = c.id AND i.kind <> 'tax'
                WHERE (:q = '' OR c.name ILIKE :q_like OR c.city ILIKE :q_like)
                  AND (:sector = '' OR c.sector = :sector)
                  AND (:program = '' OR c.programs ILIKE :prog_like)
                GROUP BY c.id
                ORDER BY (EXISTS(SELECT 1 FROM hosted_students hs WHERE hs.company_id = c.id)
                          AND (MAX(i.occurred_on) IS NULL OR MAX(i.occurred_on) < CURRENT_DATE - CAST(:silent_days AS integer))) DESC,
                         c.name ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':q' => $query,
            ':q_like' => '%' . $query . '%',
            ':sector' => $sector,
            ':program' => $program,
            ':prog_like' => '%' . $program . '%',
            ':silent_days' => Config::SILENT_DAYS,
        ]);
        return $stmt->fetchAll();
    }

    /** @return ?array<string, mixed> */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM companies WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /** @param array{name: string, sector: string, city: string, postal_code: string, programs: string, notes: string} $data */
    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO companies (name, sector, city, postal_code, programs, notes)
             VALUES (:name, :sector, :city, :postal_code, :programs, :notes)
             RETURNING id'
        );
        $stmt->execute([
            ':name' => $data['name'],
            ':sector' => $data['sector'],
            ':city' => $data['city'],
            ':postal_code' => $data['postal_code'],
            ':programs' => $data['programs'],
            ':notes' => $data['notes'],
        ]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * @param list<int> $companyIds
     * @return array<int, list<array{month: string, code: string}>>
     */
    public function stripsFor(array $companyIds): array
    {
        if ($companyIds === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($companyIds), '?'));
        $hosted = $this->groupByCompany("SELECT company_id, started_on::text, ended_on::text FROM hosted_students WHERE company_id IN ({$placeholders})", $companyIds);
        $interactions = $this->groupByCompany("SELECT company_id, occurred_on::text, kind FROM interactions WHERE company_id IN ({$placeholders})", $companyIds);
        $taxes = $this->groupByCompany("SELECT company_id, paid_on::text FROM tax_payments WHERE company_id IN ({$placeholders})", $companyIds);

        $result = [];
        foreach ($companyIds as $id) {
            $result[$id] = CompanyStripBuilder::build($hosted[$id] ?? [], $interactions[$id] ?? [], $taxes[$id] ?? []);
        }
        return $result;
    }

    /** @return list<string> */
    public function distinctSectors(): array
    {
        return $this->pdo->query("SELECT DISTINCT sector FROM companies WHERE sector <> '' ORDER BY sector")->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * @param list<int> $ids
     * @return array<int, list<array<string, mixed>>>
     */
    private function groupByCompany(string $sql, array $ids): array
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($ids);
        $grouped = [];
        foreach ($stmt->fetchAll() as $row) {
            $grouped[(int) $row['company_id']][] = $row;
        }
        return $grouped;
    }
}
