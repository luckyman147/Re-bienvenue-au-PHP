<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Models\CompanyRepository;

final readonly class ExportController
{
    public function __construct(private CompanyRepository $companies)
    {
    }

    public function companiesCsv(Request $request): Response
    {
        $rows = $this->companies->search();
        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            return Response::html('Erreur export.', 500);
        }

        fwrite($stream, "\xEF\xBB\xBF");
        fputcsv($stream, ['ID', 'Entreprise', 'Secteur', 'Ville', 'Filières', 'Dernier échange'], ';', '"', '');
        foreach ($rows as $r) {
            fputcsv($stream, [
                (string) $r['id'],
                (string) $r['name'],
                (string) $r['sector'],
                (string) $r['city'],
                (string) $r['programs'],
                (string) ($r['last_contact'] ?? ''),
            ], ';', '"', '');
        }

        rewind($stream);
        $csv = (string) stream_get_contents($stream);
        fclose($stream);

        return Response::csv('entreprises-schuman.csv', $csv);
    }
}
