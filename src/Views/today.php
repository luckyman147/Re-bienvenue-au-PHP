<?php

declare(strict_types=1);

/** @var int $daysLeft */
/** @var int $seekingCount */
/** @var int $pendingUsers */
/** @var int $pendingUsers */
/** @var list<array<string, mixed>> $waitingOffers */
/** @var list<array<string, mixed>> $silentCompanies */
/** @var list<array<string, mixed>> $missingTaxes */

$hasItems = $waitingOffers !== [] || $silentCompanies !== [] || $missingTaxes !== [];
?>
<h1><?= e(t("Aujourd'hui", 'Today')) ?></h1>
<p class="lede"><?= e(t('Actions prioritaires pour les relations entreprises.', 'Priority actions for company relations.')) ?></p>
<?php if ($pendingUsers > 0): ?>
<p class="band"><?= e(t($pendingUsers . ' compte(s) en attente de rôle.', $pendingUsers . ' account(s) waiting for a role.')) ?> <a href="/settings"><?= e(t('Attribuer un rôle', 'Assign a role')) ?></a></p>
<?php endif; ?>

<div class="band deadline">
    <span class="big"><?= e($daysLeft) ?></span>
    <span><?= e(t('jours avant le 31 décembre —', 'days left before December 31 —')) ?> <strong><?= e($seekingCount) ?></strong> <?= e(t("élève(s) en recherche d'entreprise.", 'student(s) seeking a company.')) ?></span>
</div>

<?php if (!$hasItems): ?>
    <p class="band"><?= e(t("Rien à faire pour l'instant.", 'Nothing to do right now.')) ?></p>
<?php else: ?>
    <ul class="todo">
        <?php foreach ($waitingOffers as $o): ?>
            <li>
                <i class="mk s" aria-hidden="true"></i>
                <div>
                    <b><?= e(t('Offre sans réponse :', 'Unanswered offer:')) ?> <?= e((string) $o['title']) ?></b>
                    <small><?= e((string) $o['company_name']) ?> — <?= e((string) $o['program']) ?> — <?= e(t('reçue il y a', 'received')) ?> <?= e((string) $o['days_waiting']) ?> <?= e(t('jour(s)', 'day(s) ago')) ?></small>
                </div>
                <a href="/offers/<?= (int) $o['id'] ?>" class="btn"><?= e(t('Proposer un élève', 'Propose a student')) ?></a>
            </li>
        <?php endforeach; ?>

        <?php foreach ($silentCompanies as $c): ?>
            <li>
                <i class="mk a" aria-hidden="true"></i>
                <div>
                    <b><?= e(t('Entreprise silencieuse :', 'Silent company:')) ?> <?= e((string) $c['name']) ?></b>
                    <small><?= e((string) $c['city']) ?> — <?= e((string) $c['days_silent']) ?> <?= e(t('jour(s) sans échange', 'day(s) without contact')) ?></small>
                </div>
                <a href="/companies/<?= (int) $c['id'] ?>" class="btn"><?= e(t("Noter l'appel", 'Log call')) ?></a>
            </li>
        <?php endforeach; ?>

        <?php foreach ($missingTaxes as $t): ?>
            <li>
                <i class="mk" aria-hidden="true"></i>
                <div>
                    <b><?= e(t("Taxe d'apprentissage non enregistrée :", 'Missing apprenticeship tax:')) ?> <?= e((string) $t['name']) ?></b>
                    <small><?= e((string) $t['city']) ?> — <?= e(t('a accueilli un élève depuis 2024', 'hosted a student since 2024')) ?></small>
                </div>
                <a href="/tax" class="btn q"><?= e(t('Préparer la campagne', 'Prepare campaign')) ?></a>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
