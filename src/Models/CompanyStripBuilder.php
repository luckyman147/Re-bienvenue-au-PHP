<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;

final class CompanyStripBuilder
{
    /**
     * Builds 12 monthly cells for the last 12 full months ending at $refDate's previous month.
     *
     * @param list<array{started_on: string, ended_on: ?string}> $hosted
     * @param list<array{occurred_on: string, kind: string}> $interactions
     * @param list<array{paid_on: string}> $taxPayments
     * @return list<array{month: string, code: string}>
     */
    public static function build(
        array $hosted,
        array $interactions,
        array $taxPayments,
        ?DateTimeImmutable $refDate = null
    ): array {
        $anchor = ($refDate ?? new DateTimeImmutable('today'))->modify('first day of this month');
        $cells = [];

        for ($offset = 12; $offset >= 1; $offset--) {
            $monthStart = $anchor->modify("-{$offset} months");
            $monthEnd = $monthStart->modify('last day of this month');
            $ym = $monthStart->format('Y-m');
            $startStr = $monthStart->format('Y-m-d');
            $endStr = $monthEnd->format('Y-m-d');

            $cells[] = [
                'month' => $ym,
                'code' => self::cellCode($hosted, $interactions, $taxPayments, $ym, $startStr, $endStr),
            ];
        }

        return $cells;
    }

    /**
     * @param list<array{started_on: string, ended_on: ?string}> $hosted
     * @param list<array{occurred_on: string, kind: string}> $interactions
     * @param list<array{paid_on: string}> $taxPayments
     */
    private static function cellCode(
        array $hosted,
        array $interactions,
        array $taxPayments,
        string $ym,
        string $startStr,
        string $endStr
    ): string {
        foreach ($hosted as $h) {
            if ($h['started_on'] <= $endStr && ($h['ended_on'] === null || $h['ended_on'] >= $startStr)) {
                return 'a';
            }
        }
        foreach ($interactions as $i) {
            if ($i['kind'] !== 'tax' && str_starts_with($i['occurred_on'], $ym)) {
                return 'c';
            }
        }
        foreach ($taxPayments as $t) {
            if (str_starts_with($t['paid_on'], $ym)) {
                return 't';
            }
        }
        return '';
    }
}
