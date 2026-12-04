<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Request;
use App\Http\Response;
use App\Models\OfferRepository;
use App\Models\StudentRepository;
use App\Security\Csrf;
use App\Views\View;

final readonly class OfferController
{
    public function __construct(
        private OfferRepository $offers,
        private StudentRepository $students,
    ) {
    }

    public function index(Request $request): Response
    {
        return Response::html(View::render('offers/index', [
            'title' => 'Élèves et offres – Partenaires Schuman',
            'activeNav' => 'offers',
            'offers' => $this->offers->findAllOpen(),
            'seekingCount' => $this->students->countSeeking(),
        ]));
    }

    public function show(Request $request, int $id): Response
    {
        $offer = $this->offers->findById($id);
        if ($offer === null) {
            return Response::html(View::render('errors/404', [], null), 404);
        }

        return Response::html(View::render('offers/show', [
            'title' => $offer['title'] . ' – Partenaires Schuman',
            'activeNav' => 'offers',
            'offer' => $offer,
            'students' => $this->students->seekingForOffer($id, (string) $offer['program']),
            'proposals' => $this->offers->proposalsForOffer($id),
        ]));
    }

    public function propose(Request $request, int $id): Response
    {
        if (!Csrf::verify($request->input('_csrf'))) {
            return Response::html(View::render('errors/403', [], null), 403);
        }
        if ($this->offers->findById($id) === null) {
            return Response::html(View::render('errors/404', [], null), 404);
        }

        $studentId = (int) $request->input('student_id', '0');
        if ($studentId <= 0) {
            flash('error', 'Sélectionnez un élève.');
            return Response::redirect("/offers/{$id}");
        }

        $ok = $this->offers->proposeStudent($id, $studentId);
        flash($ok ? 'success' : 'error', $ok ? 'Élève proposé sur cette offre.' : 'Cet élève a déjà été proposé sur cette offre.');
        return Response::redirect("/offers/{$id}");
    }
}
