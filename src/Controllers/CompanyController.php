<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Models\CompanyRepository;
use App\Models\ContactRepository;
use App\Models\InteractionRepository;
use App\Models\StudentRepository;
use App\Models\TaxRepository;
use App\Security\Auth;
use App\Security\Csrf;
use App\Views\View;

final readonly class CompanyController
{
    public function __construct(
        private CompanyRepository $companies,
        private ContactRepository $contacts,
        private InteractionRepository $interactions,
        private StudentRepository $students,
        private TaxRepository $taxes,
    ) {
    }

    public function index(Request $request): Response
    {
        $q = $request->queryParam('q');
        $sector = $request->queryParam('sector');
        $program = $request->queryParam('program');

        $rows = $this->companies->search($q, $sector, $program);
        $ids = array_map(static fn (array $r): int => (int) $r['id'], $rows);
        $strips = $this->companies->stripsFor($ids);

        return Response::html(View::render('companies/index', [
            'title' => 'Entreprises – Partenaires Schuman',
            'activeNav' => 'companies',
            'companies' => $rows,
            'strips' => $strips,
            'sectors' => $this->companies->distinctSectors(),
            'q' => $q,
            'sector' => $sector,
            'program' => $program,
        ]));
    }

    public function createForm(Request $request): Response
    {
        return Response::html(View::render('companies/new', [
            'title' => 'Nouvelle entreprise – Partenaires Schuman',
            'activeNav' => 'companies',
            'errors' => [],
            'values' => ['name' => '', 'sector' => '', 'city' => '', 'postal_code' => '', 'programs' => '', 'notes' => ''],
        ]));
    }

    public function store(Request $request): Response
    {
        if (!Csrf::verify($request->input('_csrf'))) {
            return Response::html(View::render('errors/403', [], null), 403);
        }

        $values = [
            'name' => $request->input('name'),
            'sector' => $request->input('sector'),
            'city' => $request->input('city'),
            'postal_code' => $request->input('postal_code'),
            'programs' => $request->input('programs'),
            'notes' => $request->input('notes'),
        ];

        $errors = [];
        if ($values['name'] === '' || mb_strlen($values['name']) > 120) {
            $errors['name'] = 'Indiquez un nom d\'entreprise (120 caractères max).';
        }
        if ($values['city'] === '') {
            $errors['city'] = 'Indiquez la ville.';
        }

        if ($errors !== []) {
            return Response::html(View::render('companies/new', [
                'title' => 'Nouvelle entreprise – Partenaires Schuman',
                'activeNav' => 'companies',
                'errors' => $errors,
                'values' => $values,
            ]), 422);
        }

        $id = $this->companies->create($values);
        flash('success', 'Entreprise ajoutée.');
        return Response::redirect("/companies/{$id}");
    }

    public function show(Request $request, int $id): Response
    {
        $company = $this->companies->findById($id);
        if ($company === null) {
            return Response::html(View::render('errors/404', [], null), 404);
        }

        return Response::html(View::render('companies/show', [
            'title' => $company['name'] . ' – Partenaires Schuman',
            'activeNav' => 'companies',
            'company' => $company,
            'contacts' => $this->contacts->forCompany($id),
            'interactions' => $this->interactions->forCompany($id),
            'hosted' => $this->students->hostedForCompany($id),
            'taxes' => $this->taxes->forCompany($id),
            'strip' => $this->companies->stripsFor([$id])[$id] ?? [],
        ]));
    }

    public function addInteraction(Request $request, int $id): Response
    {
        if (!Csrf::verify($request->input('_csrf'))) {
            return Response::html(View::render('errors/403', [], null), 403);
        }
        if ($this->companies->findById($id) === null) {
            return Response::html(View::render('errors/404', [], null), 404);
        }

        $kind = $request->input('kind', 'call');
        if (!in_array($kind, ['call', 'email', 'visit', 'note', 'tax'], true)) {
            $kind = 'note';
        }
        $summary = $request->input('summary');
        if ($summary === '') {
            flash('error', 'Le résumé de l\'échange est obligatoire.');
            return Response::redirect("/companies/{$id}");
        }

        $occurredOn = $request->input('occurred_on', date('Y-m-d'));
        $nextDue = $request->input('next_due_on');
        $user = Auth::user();

        $this->interactions->create($id, $user['id'] ?? null, [
            'kind' => $kind,
            'occurred_on' => $occurredOn !== '' ? $occurredOn : date('Y-m-d'),
            'summary' => $summary,
            'next_action' => $request->input('next_action'),
            'next_due_on' => $nextDue !== '' ? $nextDue : null,
        ]);

        flash('success', 'Échange enregistré.');
        return Response::redirect("/companies/{$id}");
    }

    public function addContact(Request $request, int $id): Response
    {
        if (!Csrf::verify($request->input('_csrf'))) {
            return Response::html(View::render('errors/403', [], null), 403);
        }
        if ($this->companies->findById($id) === null) {
            return Response::html(View::render('errors/404', [], null), 404);
        }

        $fullName = $request->input('full_name');
        if ($fullName === '') {
            flash('error', 'Le nom du contact est obligatoire.');
            return Response::redirect("/companies/{$id}");
        }

        $this->contacts->create($id, [
            'full_name' => $fullName,
            'role_title' => $request->input('role_title'),
            'email' => $request->input('email'),
            'phone' => $request->input('phone'),
            'is_primary' => $request->input('is_primary') === '1',
        ]);

        flash('success', 'Contact ajouté.');
        return Response::redirect("/companies/{$id}");
    }
}
