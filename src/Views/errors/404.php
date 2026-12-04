<?php

declare(strict_types=1);

use App\I18n;
?>
<!doctype html>
<html lang="<?= e(I18n::current()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(t('404 – Page introuvable – Partenaires Schuman', '404 – Page not found – Partenaires Schuman')) ?></title>
    <link rel="stylesheet" href="/assets/app.css">
</head>
<body class="pub-page">
<?php require dirname(__DIR__) . '/partials/public-header.php'; ?>
<main class="err-full">
    <p class="err-code">404</p>
    <h1><?= e(t('Page introuvable', 'Page not found')) ?></h1>
    <p class="lede"><?= e(t(
        "La page demandée n'existe pas, a été déplacée ou l'adresse contient une erreur.",
        'The requested page does not exist, was moved, or the URL has a typo.'
    )) ?></p>
    <div class="cut"></div>
    <div class="row">
        <a href="/" class="btn"><?= e(t("Retour à l'accueil", 'Back to home')) ?></a>
        <a href="/companies" class="btn q"><?= e(t('Entreprises', 'Companies')) ?></a>
        <a href="/offer" class="btn q"><?= e(t('Déposer une offre', 'Submit an offer')) ?></a>
    </div>
</main>
</body>
</html>
