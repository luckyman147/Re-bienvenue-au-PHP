<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Config;
use App\Http\Request;
use App\Http\Response;
use App\Models\OfferRepository;
use App\Security\Csrf;
use App\Security\RateLimiter;
use App\Views\View;

final readonly class PublicOfferController
{
    public function __construct(
        private OfferRepository $offers,
        private RateLimiter $limiter,
    ) {
    }

    public function showForm(Request $request): Response
    {
        return Response::html(View::render('public/offer', [
            'errors' => [],
            'values' => ['company_name' => '', 'contact_name' => '', 'contact_email' => '', 'title' => '', 'program' => 'BTS SIO SISR', 'contract_type' => 'apprenticeship', 'description' => ''],
        ], null));
    }

    public function submit(Request $request): Response
    {
        if (!Csrf::verify($request->input('_csrf'))) {
            return Response::html(View::render('errors/403', [], null), 403);
        }
        if ($request->input('website') !== '') {
            return Response::redirect('/offer/merci');
        }

        $ip = $request->ip();
        if ($this->limiter->isBlocked($ip, 'public_offer', Config::PUBLIC_OFFER_MAX_PER_HOUR, 3600)) {
            return Response::html(View::render('public/offer', [
                'errors' => ['global' => "Trop d'envois depuis cette adresse. Réessayez plus tard."],
                'values' => $request->post,
            ], null), 429);
        }

        $values = [
            'company_name' => $request->input('company_name'),
            'contact_name' => $request->input('contact_name'),
            'contact_email' => $request->input('contact_email'),
            'title' => $request->input('title'),
            'program' => $request->input('program'),
            'contract_type' => in_array($request->input('contract_type'), ['apprenticeship', 'internship'], true) ? $request->input('contract_type') : 'apprenticeship',
            'description' => $request->input('description'),
        ];

        $errors = $this->validate($values);
        if ($errors !== []) {
            return Response::html(View::render('public/offer', ['errors' => $errors, 'values' => $values], null), 422);
        }

        $this->limiter->record($ip, 'public_offer');
        $this->offers->createPublicOffer($values);
        return Response::redirect('/offer/merci');
    }

    public function thanks(Request $request): Response
    {
        return Response::html(View::render('public/thanks', [], null));
    }

    /**
     * @param array<string, string> $v
     * @return array<string, string>
     */
    private function validate(array $v): array
    {
        $errors = [];
        if ($v['company_name'] === '' || mb_strlen($v['company_name']) > 120) {
            $errors['company_name'] = "Indiquez le nom de l'entreprise.";
        }
        if ($v['contact_name'] === '' || mb_strlen($v['contact_name']) > 100) {
            $errors['contact_name'] = 'Indiquez votre nom.';
        }
        if ($v['contact_email'] === '' || filter_var($v['contact_email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['contact_email'] = 'Indiquez une adresse e-mail valide.';
        }
        if ($v['title'] === '' || mb_strlen($v['title']) > 140) {
            $errors['title'] = "Indiquez l'intitulé du poste.";
        }
        if ($v['program'] === '') {
            $errors['program'] = 'Choisissez une filière.';
        }
        return $errors;
    }
}
