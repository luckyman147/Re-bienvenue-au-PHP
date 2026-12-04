<?php

declare(strict_types=1);

use App\I18n;
?>
<!doctype html>
<html lang="<?= e(I18n::current()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(t('500 – Erreur interne – Partenaires Schuman', '500 – Internal error – Partenaires Schuman')) ?></title>
    <link rel="stylesheet" href="/assets/app.css">
</head>
<body class="pub-page">
<?php require dirname(__DIR__) . '/partials/public-header.php'; ?>
<main class="err-full">
    <p class="err-code">500</p>
    <h1><?= e(t('Une erreur est survenue', 'Something went wrong')) ?></h1>
    <p class="lede"><?= e(t(
        'Le service est momentanément indisponible. Réessayez dans un instant.',
        'The service is temporarily unavailable. Please try again in a moment.'
    )) ?></p>
    <div class="cut"></div>
    <div class="row">
        <a href="/" class="btn"><?= e(t("Retour à l'accueil", 'Back to home')) ?></a>
    </div>
</main>
</body>
</html>
