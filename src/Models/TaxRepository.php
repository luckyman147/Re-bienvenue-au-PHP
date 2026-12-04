<?php

declare(strict_types=1);

namespace App\Models;

use App\Config;
use PDO;

final readonly class TaxRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /** @return list<array<string, mixed>> */
    public function forCompany(int $companyId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT year, amount_eur, paid_on, notes FROM tax_payments WHERE company_id = :id ORDER BY year DESC'
        );
        $stmt->execute([':id' => $companyId]);
        return $stmt->fetchAll();
    }

    /** @return list<array<string, mixed>> */
    public function findMissingForCurrentYear(): array
    {
        $year = (int) date('Y');
        $sql = "SELECT DISTINCT c.id, c.name, c.city
                FROM companies c
                INNER JOIN hosted_students hs ON hs.company_id = c.id
                WHERE EXTRACT(YEAR FROM hs.started_on) >= :since_year
                  AND NOT EXISTS (
                      SELECT 1 FROM tax_payments tp WHERE tp.company_id = c.id AND tp.year = :year
                  )
                ORDER BY c.name ASC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':since_year' => Config::TAX_HOSTED_SINCE_YEAR, ':year' => $year]);
        return $stmt->fetchAll();
    }

    /** @return list<array<string, mixed>> */
    public function allCampaigns(): array
    {
        $sql = "SELECT tc.id, tc.year, tc.scheduled_on, tc.impact_text, tc.approved_by,
                       u.full_name AS approver_name,
                       (SELECT COUNT(*) FROM tax_campaign_recipients r WHERE r.campaign_id = tc.id) AS recipient_count
                FROM tax_campaigns tc
                LEFT JOIN users u ON u.id = tc.approved_by
                ORDER BY tc.year DESC, tc.id DESC";
        return $this->pdo->query($sql)->fetchAll();
    }

    /** @return ?array<string, mixed> */
    public function findCampaign(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT tc.*, u.full_name AS approver_name
             FROM tax_campaigns tc
             LEFT JOIN users u ON u.id = tc.approved_by
             WHERE tc.id = :id'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function createCampaign(int $year, string $scheduledOn, string $impactText): int
    {
        $this->pdo->beginTransaction();
        $stmt = $this->pdo->prepare(
            'INSERT INTO tax_campaigns (year, scheduled_on, impact_text) VALUES (:year, :sched, :impact) RETURNING id'
        );
        $stmt->execute([':year' => $year, ':sched' => $scheduledOn, ':impact' => $impactText]);
        $campaignId = (int) $stmt->fetchColumn();

        $ins = $this->pdo->prepare(
            'INSERT INTO tax_campaign_recipients (campaign_id, company_id)
             SELECT DISTINCT CAST(:cid AS bigint), hs.company_id
             FROM hosted_students hs
             WHERE EXTRACT(YEAR FROM hs.started_on) >= :since_year'
        );
        $ins->execute([':cid' => $campaignId, ':since_year' => Config::TAX_HOSTED_SINCE_YEAR]);
        $this->pdo->commit();
        return $campaignId;
    }

    public function approveCampaign(int $campaignId, int $userId): bool
    {
        $campaign = $this->findCampaign($campaignId);
        if ($campaign === null || trim((string) $campaign['impact_text']) === '') {
            return false;
        }
        $stmt = $this->pdo->prepare('UPDATE tax_campaigns SET approved_by = :uid WHERE id = :id');
        $stmt->execute([':uid' => $userId, ':id' => $campaignId]);
        return true;
    }

    /** @return list<array<string, mixed>> */
    public function recipientsFor(int $campaignId): array
    {
        $sql = "SELECT c.id AS company_id, c.name, c.city, r.sent_on,
                       ct.full_name AS contact_name, ct.email AS contact_email
                FROM tax_campaign_recipients r
                INNER JOIN companies c ON c.id = r.company_id
                LEFT JOIN LATERAL (
                    SELECT full_name, email FROM contacts WHERE company_id = c.id ORDER BY is_primary DESC, id ASC LIMIT 1
                ) ct ON true
                WHERE r.campaign_id = :cid
                ORDER BY c.name ASC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':cid' => $campaignId]);
        return $stmt->fetchAll();
    }

    public function markSent(int $campaignId, int $companyId): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE tax_campaign_recipients SET sent_on = CURRENT_DATE WHERE campaign_id = :cid AND company_id = :comp'
        );
        $stmt->execute([':cid' => $campaignId, ':comp' => $companyId]);
    }
}
