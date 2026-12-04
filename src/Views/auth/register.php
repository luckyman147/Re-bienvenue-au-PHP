<?php

declare(strict_types=1);

use App\I18n;
use App\Security\Csrf;

/** @var array<string, string> $errors */
/** @var array<string, string> $values */
?>
<!doctype html>
<html lang="<?= e(I18n::current()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(t('Créer un compte – Partenaires Schuman', 'Sign up – Partenaires Schuman')) ?></title>
    <link rel="stylesheet" href="/assets/app.css">
</head>
<body class="auth-page">
<?php require dirname(__DIR__) . '/partials/public-header.php'; ?>

<main class="auth-wrap">
    <div class="auth-shell">
        <?php require dirname(__DIR__) . '/partials/auth-visual.php'; ?>

        <section class="auth-form-pane">
            <div class="auth-tabs" role="tablist">
                <a href="/login"><?= e(t('Se connecter', 'Log in')) ?></a>
                <a href="/register" class="on"><?= e(t('Créer un compte', 'Sign up')) ?></a>
            </div>

            <h1><?= e(t('Créer un compte', 'Sign up')) ?></h1>
            <p class="mute"><?= e(t("Votre rôle sera attribué par un administrateur après l'inscription.", 'Your role will be assigned by an administrator after sign up.')) ?></p>

            <?php if (isset($errors['global'])): ?>
                <p class="alert alert-error" role="alert"><?= e($errors['global']) ?></p>
            <?php endif; ?>

            <form method="post" action="/register">
                <?= Csrf::field() ?>

                <label for="full_name"><?= e(t('Nom complet', 'Full name')) ?></label>
                <input id="full_name" name="full_name" type="text" required maxlength="100" value="<?= e($values['full_name']) ?>">
                <?php if (isset($errors['full_name'])): ?><p class="field-error"><?= e($errors['full_name']) ?></p><?php endif; ?>

                <label for="email"><?= e(t('Adresse e-mail', 'Email address')) ?></label>
                <input id="email" name="email" type="email" required autocomplete="email" value="<?= e($values['email']) ?>">
                <?php if (isset($errors['email'])): ?><p class="field-error"><?= e($errors['email']) ?></p><?php endif; ?>

                <div class="two">
                    <div>
                        <label for="password"><?= e(t('Mot de passe (8+ car.)', 'Password (8+ chars)')) ?></label>
                        <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password">
                        <?php if (isset($errors['password'])): ?><p class="field-error"><?= e($errors['password']) ?></p><?php endif; ?>
                    </div>
                    <div>
                        <label for="password_confirm"><?= e(t('Confirmer', 'Confirm')) ?></label>
                        <input id="password_confirm" name="password_confirm" type="password" required minlength="8" autocomplete="new-password">
                        <?php if (isset($errors['password_confirm'])): ?><p class="field-error"><?= e($errors['password_confirm']) ?></p><?php endif; ?>
                    </div>
                </div>

                <div class="row">
                    <button type="submit"><?= e(t('Créer le compte', 'Create account')) ?></button>
                </div>
            </form>
        </section>
    </div>
</main>
</body>
</html>
