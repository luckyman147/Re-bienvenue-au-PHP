<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Models\CompanyRepository;
use App\Models\StudentRepository;
use App\Models\TaxRepository;
use App\Security\Auth;
use App\Security\Csrf;
use App\Views\View;

final readonly class TaxController
{
    public function __construct(
        private TaxRepository $taxes,
        private CompanyRepository $companies,
        private StudentRepository $students,
    ) {
    }

    public function index(Request $request): Response
    {
        $campaigns = $this->taxes->allCampaigns();
        $selectedId = (int) $request->queryParam('campaign', '0');
        $active = $selectedId > 0 ? $this->taxes->findCampaign($selectedId) : ($campaigns[0] ?? null);
        $recipients = $active !== null ? $this->taxes->recipientsFor((int) $active['id']) : [];

        return Response::html(View::render('tax/index', [
            'title' => "Taxe d'apprentissage – Partenaires Schuman",
            'activeNav' => 'tax',
            'campaigns' => $campaigns,
            'activeCampaign' => $active,
            'recipients' => $recipients,
        ]));
    }

    public function createCampaign(Request $request): Response
    {
        if (!Csrf::verify($request->input('_csrf'))) {
            return Response::html(View::render('errors/403', [], null), 403);
        }

        $year = (int) $request->input('year', date('Y'));
        $scheduledOn = $request->input('scheduled_on', date('Y-m-d'));
        $impactText = $request->input('impact_text');

        $id = $this->taxes->createCampaign($year, $scheduledOn !== '' ? $scheduledOn : date('Y-m-d'), $impactText);
        flash('success', 'Campagne créée.');
        return Response::redirect("/tax?campaign={$id}");
    }

    public function approve(Request $request, int $id): Response
    {
        if (!Csrf::verify($request->input('_csrf'))) {
            return Response::html(View::render('errors/403', [], null), 403);
        }

        $user = Auth::user();
        if ($user === null || !$this->taxes->approveCampaign($id, $user['id'])) {
            flash('error', "Impossible d'approuver : le texte d'impact est vide.");
            return Response::redirect("/tax?campaign={$id}");
        }

        flash('success', 'Campagne approuvée par la direction.');
        return Response::redirect("/tax?campaign={$id}");
    }

    public function markSent(Request $request, int $id, int $companyId): Response
    {
        if (!Csrf::verify($request->input('_csrf'))) {
            return Response::html(View::render('errors/403', [], null), 403);
        }
        $this->taxes->markSent($id, $companyId);
        flash('success', 'Envoi marqué comme effectué.');
        return Response::redirect("/tax?campaign={$id}");
    }

    public function letter(Request $request, int $id, int $companyId): Response
    {
        $campaign = $this->taxes->findCampaign($id);
        $company = $this->companies->findById($companyId);
        if ($campaign === null || $company === null) {
            return Response::html(View::render('errors/404', [], null), 404);
        }

        return Response::html(View::render('tax/letter', [
            'title' => 'Courrier taxe – ' . $company['name'],
            'activeNav' => 'tax',
            'campaign' => $campaign,
            'company' => $company,
            'hosted' => $this->students->hostedForCompany($companyId),
            'payments' => $this->taxes->forCompany($companyId),
        ]));
    }
}
