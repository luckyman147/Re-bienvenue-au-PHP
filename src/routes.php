<?php

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\CompanyController;
use App\Controllers\ExportController;
use App\Controllers\LandingController;
use App\Controllers\OfferController;
use App\Controllers\PublicOfferController;
use App\Controllers\SettingsController;
use App\Controllers\TaxController;
use App\Controllers\TodayController;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;
use App\I18n;
use App\Models\CompanyRepository;
use App\Models\ContactRepository;
use App\Models\InteractionRepository;
use App\Models\OfferRepository;
use App\Models\StudentRepository;
use App\Models\TaxRepository;
use App\Models\UserRepository;
use App\Security\Auth;
use App\Security\RateLimiter;

function register_routes(Router $router, PDO $pdo): void
{
    $companiesRepo = new CompanyRepository($pdo);
    $contactsRepo = new ContactRepository($pdo);
    $interactionsRepo = new InteractionRepository($pdo);
    $offersRepo = new OfferRepository($pdo);
    $studentsRepo = new StudentRepository($pdo);
    $taxesRepo = new TaxRepository($pdo);
    $usersRepo = new UserRepository($pdo);
    $limiter = new RateLimiter($pdo);

    $authCtrl = new AuthController($usersRepo, $limiter);
    $landingCtrl = new LandingController();
    $todayCtrl = new TodayController($companiesRepo, $offersRepo, $studentsRepo, $taxesRepo, $usersRepo);
    $companyCtrl = new CompanyController($companiesRepo, $contactsRepo, $interactionsRepo, $studentsRepo, $taxesRepo);
    $offerCtrl = new OfferController($offersRepo, $studentsRepo);
    $pubOfferCtrl = new PublicOfferController($offersRepo, $limiter);
    $taxCtrl = new TaxController($taxesRepo, $companiesRepo, $studentsRepo);
    $exportCtrl = new ExportController($companiesRepo);
    $settingsCtrl = new SettingsController($usersRepo);

    $router->add('GET', '/lang', static function (Request $req): Response {
        I18n::set($req->queryParam('to', 'fr'));
        $back = $req->queryParam('back', '/');
        if (!str_starts_with($back, '/') || str_starts_with($back, '//')) {
            $back = '/';
        }
        return Response::redirect($back);
    }, null);
    $router->add('GET', '/accueil', [$landingCtrl, 'show'], null);
    $router->add('GET', '/faq', [$landingCtrl, 'show'], null);
    $router->add('GET', '/login', [$authCtrl, 'showLogin'], null);
    $router->add('POST', '/login', [$authCtrl, 'login'], null);
    $router->add('GET', '/register', [$authCtrl, 'showRegister'], null);
    $router->add('POST', '/register', [$authCtrl, 'register'], null);
    $router->add('POST', '/logout', [$authCtrl, 'logout'], []);
    $router->add('GET', '/offer', [$pubOfferCtrl, 'showForm'], null);
    $router->add('POST', '/offer', [$pubOfferCtrl, 'submit'], null);
    $router->add('GET', '/offer/merci', [$pubOfferCtrl, 'thanks'], null);

    $router->add('GET', '/', static function (Request $req) use ($landingCtrl, $todayCtrl): Response {
        return Auth::user() === null ? $landingCtrl->show($req) : $todayCtrl->index($req);
    }, null);

    $staff = ['relations', 'teacher', 'direction', 'admin'];
    $router->add('GET', '/companies', [$companyCtrl, 'index'], $staff);
    $router->add('GET', '/companies/new', [$companyCtrl, 'createForm'], ['relations', 'admin']);
    $router->add('POST', '/companies', [$companyCtrl, 'store'], ['relations', 'admin']);
    $router->add('GET', '/companies/(\d+)', [$companyCtrl, 'show'], $staff);
    $router->add('POST', '/companies/(\d+)/interactions', [$companyCtrl, 'addInteraction'], ['relations', 'teacher', 'admin']);
    $router->add('POST', '/companies/(\d+)/contacts', [$companyCtrl, 'addContact'], ['relations', 'admin']);

    $router->add('GET', '/offers', [$offerCtrl, 'index'], ['relations', 'teacher', 'admin']);
    $router->add('GET', '/offers/(\d+)', [$offerCtrl, 'show'], ['relations', 'teacher', 'admin']);
    $router->add('POST', '/offers/(\d+)/proposals', [$offerCtrl, 'propose'], ['relations', 'teacher', 'admin']);

    $router->add('GET', '/tax', [$taxCtrl, 'index'], ['relations', 'direction', 'admin']);
    $router->add('POST', '/tax/campaigns', [$taxCtrl, 'createCampaign'], ['relations', 'admin']);
    $router->add('POST', '/tax/campaigns/(\d+)/approve', [$taxCtrl, 'approve'], ['direction', 'admin']);
    $router->add('POST', '/tax/campaigns/(\d+)/sent/(\d+)', [$taxCtrl, 'markSent'], ['relations', 'admin']);
    $router->add('GET', '/tax/campaigns/(\d+)/letter/(\d+)', [$taxCtrl, 'letter'], ['relations', 'direction', 'admin']);

    $router->add('GET', '/export/companies.csv', [$exportCtrl, 'companiesCsv'], ['relations', 'admin']);

    $router->add('GET', '/settings', [$settingsCtrl, 'index'], []);
    $router->add('POST', '/settings/users/(\d+)/role', [$settingsCtrl, 'updateRole'], ['admin']);
}
