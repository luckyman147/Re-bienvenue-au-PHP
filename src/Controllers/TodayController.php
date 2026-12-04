<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Config;
use App\Env;
use App\Http\Request;
use App\Http\Response;
use App\Models\CompanyRepository;
use App\Models\OfferRepository;
use App\Models\StudentRepository;
use App\Models\TaxRepository;
use App\Models\UserRepository;
use App\Security\Auth;
use App\Views\View;
use DateTimeImmutable;

final readonly class TodayController
{
    public function __construct(
        private CompanyRepository $companies,
        private OfferRepository $offers,
        private StudentRepository $students,
        private TaxRepository $taxes,
        private UserRepository $users,
    ) {
    }

    public function index(Request $request): Response
    {
        if ((Auth::user()['role'] ?? '') === 'pending') {
            return Response::html(View::render('pending', [
                'title' => t('Compte en attente – Partenaires Schuman', 'Account pending – Partenaires Schuman'),
                'activeNav' => 'today',
                'contactEmail' => Env::get('ADMIN_CONTACT_EMAIL', ''),
            ]));
        }

        $today = new DateTimeImmutable('today');
        $deadline = new DateTimeImmutable($today->format('Y') . '-' . Config::CONTRACT_DEADLINE);
        $daysLeft = max(0, (int) $today->diff($deadline)->format('%r%a'));

        return Response::html(View::render('today', [
            'title' => "Aujourd'hui – Partenaires Schuman",
            'activeNav' => 'today',
            'daysLeft' => $daysLeft,
            'seekingCount' => $this->students->countSeeking(),
            'waitingOffers' => $this->offers->findWaiting(),
            'silentCompanies' => $this->companies->findSilent(),
            'missingTaxes' => $this->taxes->findMissingForCurrentYear(),
            'pendingUsers' => (Auth::user()['role'] ?? '') === 'admin' ? $this->users->countPending() : 0,
        ]));
    }
}
