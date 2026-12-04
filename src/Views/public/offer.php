<?php

declare(strict_types=1);

use App\I18n;
use App\Security\Csrf;

/** @var array<string, string> $errors */
/** @var array<string, mixed> $values */
?>
<!doctype html>
<html lang="<?= e(I18n::current()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(t('Déposer une offre – Lycée et UFA Robert Schuman', 'Submit an offer – Lycée & UFA Robert Schuman')) ?></title>
    <link rel="stylesheet" href="/assets/app.css">
</head>
<body class="pub-page">
<?php require dirname(__DIR__) . '/partials/public-header.php'; ?>

<main class="pub-full">
    <h1><?= e(t("Déposer une offre de stage ou d'alternance", 'Submit an internship or apprenticeship offer')) ?></h1>
    <p class="lede"><?= e(t(
        'Lycée et UFA Robert Schuman (Dugny). Votre offre est transmise directement aux équipes pédagogiques.',
        'Lycée et UFA Robert Schuman (Dugny). Your offer goes directly to our teaching teams.'
    )) ?></p>
    <div class="cut"></div>

    <?php if (isset($errors['global'])): ?>
        <p class="alert alert-error" role="alert"><?= e($errors['global']) ?></p>
    <?php endif; ?>

    <div class="pub-grid">
        <form method="post" action="/offer">
            <?= Csrf::field() ?>
            <div class="hp" aria-hidden="true">
                <label for="website">Website</label>
                <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
            </div>

            <div class="two">
                <div>
                    <label for="company_name"><?= e(t("Nom de l'entreprise", 'Company name')) ?></label>
                    <input id="company_name" name="company_name" type="text" required maxlength="120" value="<?= e((string) ($values['company_name'] ?? '')) ?>">
                    <?php if (isset($errors['company_name'])): ?><p class="field-error"><?= e($errors['company_name']) ?></p><?php endif; ?>
                </div>
                <div>
                    <label for="contact_name"><?= e(t('Votre nom', 'Your name')) ?></label>
                    <input id="contact_name" name="contact_name" type="text" required maxlength="100" value="<?= e((string) ($values['contact_name'] ?? '')) ?>">
                    <?php if (isset($errors['contact_name'])): ?><p class="field-error"><?= e($errors['contact_name']) ?></p><?php endif; ?>
                </div>
            </div>

            <div class="two">
                <div>
                    <label for="contact_email"><?= e(t('Votre e-mail', 'Your email')) ?></label>
                    <input id="contact_email" name="contact_email" type="email" required value="<?= e((string) ($values['contact_email'] ?? '')) ?>">
                    <?php if (isset($errors['contact_email'])): ?><p class="field-error"><?= e($errors['contact_email']) ?></p><?php endif; ?>
                </div>
                <div>
                    <label for="title"><?= e(t('Intitulé du poste', 'Job title')) ?></label>
                    <input id="title" name="title" type="text" required maxlength="140" value="<?= e((string) ($values['title'] ?? '')) ?>">
                    <?php if (isset($errors['title'])): ?><p class="field-error"><?= e($errors['title']) ?></p><?php endif; ?>
                </div>
            </div>

            <div class="two">
                <div>
                    <label for="program"><?= e(t('Filière', 'Program')) ?></label>
                    <select id="program" name="program">
                        <?php foreach (['BTS SIO SISR', 'BTS SIO SLAM', 'BTS CPRP', 'BTS Maintenance des systèmes', 'Bac Pro TRPM'] as $prog): ?>
                            <option value="<?= e($prog) ?>" <?= ($values['program'] ?? '') === $prog ? 'selected' : '' ?>><?= e($prog) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="contract_type"><?= e(t('Type de contrat', 'Contract type')) ?></label>
                    <select id="contract_type" name="contract_type">
                        <option value="apprenticeship" <?= ($values['contract_type'] ?? '') === 'apprenticeship' ? 'selected' : '' ?>><?= e(t('Apprentissage', 'Apprenticeship')) ?></option>
                        <option value="internship" <?= ($values['contract_type'] ?? '') === 'internship' ? 'selected' : '' ?>><?= e(t('Stage', 'Internship')) ?></option>
                    </select>
                </div>
            </div>

            <label for="description"><?= e(t('Description des missions', 'Role description')) ?></label>
            <textarea id="description" name="description" rows="4"><?= e((string) ($values['description'] ?? '')) ?></textarea>

            <div class="row">
                <button type="submit"><?= e(t("Envoyer l'offre", 'Submit offer')) ?></button>
            </div>
        </form>

        <div class="band pub-aside">
            <h2><?= e(t('Comment ça fonctionne ?', 'How does it work?')) ?></h2>
            <ul class="auth-points">
                <li><strong><?= e(t('1. Réception immédiate', '1. Instant delivery')) ?></strong> — <?= e(t('votre offre arrive dans l’espace des professeurs référents de la filière.', 'your offer reaches the referent teachers for that program right away.')) ?></li>
                <li><strong><?= e(t('2. Présélection ciblée', '2. Targeted matching')) ?></strong> — <?= e(t('seuls les élèves en recherche sur la filière concernée sont proposés.', 'only students actively seeking in that program are proposed.')) ?></li>
                <li><strong><?= e(t('3. Aucun compte requis', '3. No account needed')) ?></strong> — <?= e(t('nous vous répondons directement à l’adresse indiquée.', 'we reply directly to the email address you provide.')) ?></li>
            </ul>
        </div>
    </div>
</main>
</body>
</html>
