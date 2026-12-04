<?php

declare(strict_types=1);

use App\I18n;
?>
<!doctype html>
<html lang="<?= e(I18n::current()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(t('403 – Accès refusé – Partenaires Schuman', '403 – Access denied – Partenaires Schuman')) ?></title>
    <link rel="stylesheet" href="/assets/app.css">
</head>
<body class="pub-page">
<?php require dirname(__DIR__) . '/partials/public-header.php'; ?>
<main class="err-full">
    <p class="err-code">403</p>
    <h1><?= e(t('Accès refusé', 'Access denied')) ?></h1>
    <p class="lede"><?= e(t(
        "Votre rôle ne permet pas d'accéder à cette page ou le jeton de sécurité a expiré.",
        'Your role does not allow access to this page or the security token expired.'
    )) ?></p>
    <div class="cut"></div>
    <div class="row">
        <a href="/" class="btn"><?= e(t("Retour à l'accueil", 'Back to home')) ?></a>
    </div>
</main>
</body>
</html>
