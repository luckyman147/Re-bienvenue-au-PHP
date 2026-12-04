<?php

declare(strict_types=1);

/** @var array<string, mixed> $campaign */
/** @var array<string, mixed> $company */
/** @var list<array<string, mixed>> $hosted */
/** @var list<array<string, mixed>> $payments */

$totalPaid = array_reduce($payments, static fn (float $sum, array $p): float => $sum + (float) $p['amount_eur'], 0.0);
$impact = trim((string) ($campaign['impact_text'] ?? ''));
?>
<div class="row no-print">
    <a href="/tax?campaign=<?= (int) $campaign['id'] ?>" class="btn q"><?= e(t('Retour à la campagne', 'Back to campaign')) ?></a>
</div>

<article class="letter">
    <div class="lh">
        <img src="/assets/logo-schuman.png" alt="Lycée et UFA Robert Schuman" width="64" height="52">
        <div>
            <strong>Lycée et UFA Robert Schuman — Dugny</strong><br>
            <span class="mute"><?= e(t("Bilan de partenariat et taxe d'apprentissage", 'Partnership summary & apprenticeship tax')) ?> <?= e((string) $campaign['year']) ?></span>
        </div>
    </div>

    <p><?= e(t("À l'attention de", 'To')) ?> <strong><?= e((string) $company['name']) ?></strong> (<?= e((string) $company['city']) ?>),</p>
    <p><?= e(t('Nous vous remercions pour votre engagement aux côtés de nos formations industrielles et numériques.', 'Thank you for supporting our industrial and IT training programs.')) ?></p>

    <div class="sum">
        <div><span class="mute"><?= e(t('Élèves accueillis', 'Students hosted')) ?></span><b><?= count($hosted) ?></b></div>
        <div><span class="mute"><?= e(t('Taxe versée (historique)', 'Tax paid (history)')) ?></span><b><?= number_format($totalPaid, 2, ',', ' ') ?> €</b></div>
        <div><span class="mute"><?= e(t('Année de campagne', 'Campaign year')) ?></span><b><?= e((string) $campaign['year']) ?></b></div>
    </div>

    <h3><?= e(t('Impact concret pour les ateliers et salles', 'Concrete impact for workshops and labs')) ?></h3>
    <?php if ($impact === ''): ?>
        <p class="sig"><?= e(t("Aucun texte d'impact n'a encore été rédigé par l'établissement.", 'No impact text has been written by the school yet.')) ?></p>
    <?php else: ?>
        <p><?= e($impact) ?></p>
    <?php endif; ?>

    <p class="mute"><?= e(t("Courrier généré depuis les données de l'établissement. Aucun envoi automatique.", 'Letter generated from school records. No automatic sending.')) ?></p>
</article>
