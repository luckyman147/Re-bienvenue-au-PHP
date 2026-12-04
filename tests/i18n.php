<?php

declare(strict_types=1);

require_once __DIR__ . '/TestRunner.php';

use App\Controllers\LandingController;
use App\Http\Request;
use App\I18n;
use App\Views\View;

$_SESSION = [];
assert_same('fr', I18n::current(), 'Default language is French');
assert_same('Bonjour', t('Bonjour', 'Hello'), 't() returns French by default');

$landing = new LandingController();
$frHtml = $landing->show(new Request('GET', '/', [], [], []))->body;
assert_true(str_contains($frHtml, 'Ce que vous pouvez faire'), 'French landing page shows module cards');
assert_true(str_contains($frHtml, 'Questions fréquentes'), 'French landing page shows FAQ');

I18n::set('en');
assert_same('en', I18n::current(), 'Language switches to English');
assert_same('Hello', t('Bonjour', 'Hello'), 't() returns English when switched');

$enHtml = $landing->show(new Request('GET', '/', [], [], []))->body;
assert_true(str_contains($enHtml, 'What you can do'), 'English landing page shows module cards');
assert_true(str_contains($enHtml, 'Frequently asked questions'), 'English landing page shows FAQ');

$notFoundEn = View::render('errors/404', [], null);
assert_true(str_contains($notFoundEn, 'Page not found'), '404 page renders in English');

$newCompEn = View::render('companies/new', ['errors' => [], 'values' => ['name' => '', 'sector' => '', 'city' => '', 'postal_code' => '', 'programs' => '', 'notes' => '']], null);
assert_true(str_contains($newCompEn, 'Save company'), 'New company form renders in English');

$_SESSION['_auth_user'] = ['id' => 1, 'role' => 'admin', 'full_name' => 'Admin'];
$_SESSION['_auth_last_active'] = time();
$taxEn = View::render('tax/index', ['campaigns' => [], 'activeCampaign' => null, 'recipients' => []], null);
assert_true(str_contains($taxEn, 'Create campaign'), 'Tax campaign form renders in English');

I18n::set('invalid');
assert_same('fr', I18n::current(), 'Invalid language falls back to French');

echo "OK: i18n\n";
