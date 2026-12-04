<?php

declare(strict_types=1);

use App\I18n;
use App\Security\Auth;
use App\Security\Csrf;

$lang = I18n::current();
$path = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
$user = Auth::user();
?>
<header class="top-bar">
    <a href="/" class="brand-inline">
        <img src="/assets/logo-schuman.png" alt="Logo Lycée et UFA Robert Schuman">
        <strong>Partenaires Schuman</strong>
    </a>
    <nav class="top-bar-nav" aria-label="<?= e(t('Navigation publique', 'Public navigation')) ?>">
        <a href="/#features"><?= e(t('Fonctionnalités', 'Features')) ?></a>
        <a href="/#actors"><?= e(t('Acteurs', 'Actors')) ?></a>
        <a href="/#faq"><?= e(t('FAQ', 'FAQ')) ?></a>
        <a href="/offer"><?= e(t('Déposer une offre', 'Submit an offer')) ?></a>
    </nav>
    <div class="top-bar-actions">
        <?php if ($user !== null): ?>
            <a href="/settings" class="top-bar-profile" title="<?= e(t('Mon profil et paramètres', 'My profile & settings')) ?>">
                <strong><?= e($user['full_name']) ?></strong>
                <span class="mute">(<?= e($user['role']) ?>)</span>
            </a>
            <a href="/" class="btn"><?= e(t('Mon espace', 'Dashboard')) ?></a>
            <form method="post" action="/logout" class="inline-form">
                <?= Csrf::field() ?>
                <button type="submit" class="btn q"><?= e(t('Déconnexion', 'Log out')) ?></button>
            </form>
        <?php else: ?>
            <a href="/login" class="btn q"><?= e(t('Se connecter', 'Log in')) ?></a>
            <a href="/register" class="btn"><?= e(t('Créer un compte', 'Sign up')) ?></a>
        <?php endif; ?>
        <span class="lang-switch" aria-label="<?= e(t('Langue', 'Language')) ?>">
            <a href="/lang?to=fr&amp;back=<?= urlencode($path) ?>" class="<?= $lang === 'fr' ? 'on' : '' ?>">FR</a>
            <a href="/lang?to=en&amp;back=<?= urlencode($path) ?>" class="<?= $lang === 'en' ? 'on' : '' ?>">EN</a>
        </span>
    </div>
</header>
