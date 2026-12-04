<?php

declare(strict_types=1);

use App\I18n;
?>
<!doctype html>
<html lang="<?= e(I18n::current()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(t('Offre reçue – Lycée et UFA Robert Schuman', 'Offer received – Lycée & UFA Robert Schuman')) ?></title>
    <link rel="stylesheet" href="/assets/app.css">
</head>
<body class="pub-page">
<?php require dirname(__DIR__) . '/partials/public-header.php'; ?>
<main class="pub-full">
    <h1><?= e(t('Merci pour votre offre', 'Thank you for your offer')) ?></h1>
    <p class="lede"><?= e(t(
        "Votre proposition a bien été enregistrée. L'équipe relations entreprises du lycée Robert Schuman vous recontactera rapidement.",
        'Your offer has been recorded. The company relations team at Lycée Robert Schuman will contact you shortly.'
    )) ?></p>
    <div class="cut"></div>
    <div class="row">
        <a href="/offer" class="btn q"><?= e(t('Déposer une autre offre', 'Submit another offer')) ?></a>
        <a href="/" class="btn"><?= e(t("Retour à l'accueil", 'Back to home')) ?></a>
    </div>
</main>
</body>
</html>
