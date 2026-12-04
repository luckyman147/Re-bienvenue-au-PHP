<?php

declare(strict_types=1);

use App\I18n;
use App\Security\Csrf;

/** @var ?string $error */
/** @var string $email */
?>
<!doctype html>
<html lang="<?= e(I18n::current()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(t('Connexion – Partenaires Schuman', 'Log in – Partenaires Schuman')) ?></title>
    <link rel="stylesheet" href="/assets/app.css">
</head>
<body class="auth-page">
<?php require dirname(__DIR__) . '/partials/public-header.php'; ?>

<main class="auth-wrap">
    <div class="auth-shell">
        <?php require dirname(__DIR__) . '/partials/auth-visual.php'; ?>

        <section class="auth-form-pane">
            <div class="auth-tabs" role="tablist">
                <a href="/login" class="on"><?= e(t('Se connecter', 'Log in')) ?></a>
                <a href="/register"><?= e(t('Créer un compte', 'Sign up')) ?></a>
            </div>

            <h1><?= e(t('Connexion', 'Log in')) ?></h1>
            <p class="mute"><?= e(t('Accès équipe — relations, professeurs, direction.', 'Team access — relations, teachers, leadership.')) ?></p>

            <?php if ($error !== null): ?>
                <p class="alert alert-error" role="alert"><?= e($error) ?></p>
            <?php endif; ?>

            <form method="post" action="/login">
                <?= Csrf::field() ?>
                <label for="email"><?= e(t('Adresse e-mail', 'Email address')) ?></label>
                <input id="email" name="email" type="email" required autocomplete="email" value="<?= e($email) ?>">

                <label for="password"><?= e(t('Mot de passe', 'Password')) ?></label>
                <input id="password" name="password" type="password" required autocomplete="current-password">

                <div class="row">
                    <button type="submit"><?= e(t('Se connecter', 'Log in')) ?></button>
                </div>
            </form>
        </section>
    </div>
</main>
</body>
</html>
