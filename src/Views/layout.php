<?php

declare(strict_types=1);

use App\I18n;
use App\Security\Auth;
use App\Security\Csrf;

/** @var string $title */
/** @var string $content */
/** @var string $activeNav */

$user = Auth::user();
$role = $user['role'] ?? '';
$flashes = pull_flashes();
$activeNav = $activeNav ?? '';
$lang = I18n::current();
$path = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
?>
<!doctype html>
<html lang="<?= e($lang) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Partenaires Schuman') ?></title>
    <link rel="stylesheet" href="/assets/app.css">
</head>
<body>
<aside>
    <div class="brand">
        <img src="/assets/logo-schuman.png" alt="Logo Robert Schuman">
        <span>Partenaires<br>Schuman</span>
    </div>
    <nav aria-label="<?= e(t('Navigation principale', 'Main navigation')) ?>">
        <a href="/" class="<?= $activeNav === 'today' ? 'on' : '' ?>"><?= e(t("Aujourd'hui", 'Today')) ?></a>
        <?php if (in_array($role, ['relations', 'teacher', 'direction', 'admin'], true)): ?>
            <a href="/companies" class="<?= $activeNav === 'companies' ? 'on' : '' ?>"><?= e(t('Entreprises', 'Companies')) ?></a>
        <?php endif; ?>
        <?php if (in_array($role, ['relations', 'teacher', 'admin'], true)): ?>
            <a href="/offers" class="<?= $activeNav === 'offers' ? 'on' : '' ?>"><?= e(t('Élèves et offres', 'Students & offers')) ?></a>
        <?php endif; ?>
        <?php if (in_array($role, ['relations', 'direction', 'admin'], true)): ?>
            <a href="/tax" class="<?= $activeNav === 'tax' ? 'on' : '' ?>"><?= e(t("Taxe d'apprentissage", 'Apprenticeship tax')) ?></a>
        <?php endif; ?>
        <a href="/settings" class="<?= $activeNav === 'settings' ? 'on' : '' ?>"><?= e(t('Paramètres', 'Settings')) ?></a>
        <hr>
        <a href="/offer" class="<?= $activeNav === 'public' ? 'on' : '' ?>"><?= e(t("Page pour l'entreprise", 'Company offer page')) ?></a>
    </nav>
    <?php if ($user !== null): ?>
        <div class="rail-note">
            <div class="lang-switch" aria-label="<?= e(t('Langue', 'Language')) ?>">
                <a href="/lang?to=fr&amp;back=<?= urlencode($path) ?>" class="<?= $lang === 'fr' ? 'on' : '' ?>">FR</a>
                <a href="/lang?to=en&amp;back=<?= urlencode($path) ?>" class="<?= $lang === 'en' ? 'on' : '' ?>">EN</a>
            </div>
            <div><?= e($user['full_name']) ?> (<?= e($role) ?>)</div>
            <form method="post" action="/logout">
                <?= Csrf::field() ?>
                <button type="submit" class="rail-logout"><?= e(t('Se déconnecter', 'Log out')) ?></button>
            </form>
        </div>
    <?php endif; ?>
</aside>
<main>
    <?php foreach ($flashes as $f): ?>
        <p class="alert alert-<?= e($f['type']) ?>" role="status"><?= e($f['message']) ?></p>
    <?php endforeach; ?>
    <?= $content ?>
</main>
</body>
</html>
