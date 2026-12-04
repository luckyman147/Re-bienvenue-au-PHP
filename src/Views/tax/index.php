<?php

declare(strict_types=1);

use App\Security\Auth;
use App\Security\Csrf;

/** @var list<array<string, mixed>> $campaigns */
/** @var ?array<string, mixed> $activeCampaign */
/** @var list<array<string, mixed>> $recipients */

$role = Auth::user()['role'] ?? '';
?>
<h1><?= e(t("Taxe d'apprentissage", 'Apprenticeship tax')) ?></h1>
<p class="lede"><?= e(t('Campagnes auprès des entreprises ayant accueilli un élève depuis 2024.', 'Campaigns for companies that hosted a student since 2024.')) ?></p>
<div class="cut"></div>

<div class="two">
    <section>
        <h2><?= e(t('Campagnes', 'Campaigns')) ?></h2>
        <?php if ($campaigns === []): ?>
            <p class="mute"><?= e(t('Aucune campagne créée.', 'No campaigns created yet.')) ?></p>
        <?php else: ?>
            <table>
                <thead><tr><th><?= e(t('Année', 'Year')) ?></th><th><?= e(t('Date', 'Date')) ?></th><th><?= e(t('Destinataires', 'Recipients')) ?></th><th><?= e(t('Statut', 'Status')) ?></th><th></th></tr></thead>
                <tbody>
                <?php foreach ($campaigns as $c): ?>
                    <tr>
                        <td class="n"><strong><?= e((string) $c['year']) ?></strong></td>
                        <td class="n"><?= e((string) $c['scheduled_on']) ?></td>
                        <td class="n"><?= e((string) $c['recipient_count']) ?></td>
                        <td><?= $c['approved_by'] !== null ? '<i class="mk g"></i>' . e(t('Approuvée', 'Approved')) : '<i class="mk a"></i>' . e(t('En attente', 'Pending')) ?></td>
                        <td><a href="/tax?campaign=<?= (int) $c['id'] ?>" class="btn q"><?= e(t('Ouvrir', 'Open')) ?></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <?php if ($activeCampaign !== null): ?>
            <h2><?= e(t('Destinataires — Campagne', 'Recipients — Campaign')) ?> <?= e((string) $activeCampaign['year']) ?></h2>
            <?php if (in_array($role, ['direction', 'admin'], true) && $activeCampaign['approved_by'] === null): ?>
                <form method="post" action="/tax/campaigns/<?= (int) $activeCampaign['id'] ?>/approve" class="band">
                    <?= Csrf::field() ?>
                    <p><?= e(t("Relire le texte d'impact avant d'approuver :", 'Review impact text before approving:')) ?> <em><?= e((string) ($activeCampaign['impact_text'] ?: t('Aucun texte saisi', 'No text entered'))) ?></em></p>
                    <button type="submit"><?= e(t('Approuver la campagne', 'Approve campaign')) ?></button>
                </form>
            <?php endif; ?>

            <table>
                <thead><tr><th><?= e(t('Entreprise', 'Company')) ?></th><th><?= e(t('Contact', 'Contact')) ?></th><th><?= e(t('Envoi', 'Sent')) ?></th><th><?= e(t('Actions', 'Actions')) ?></th></tr></thead>
                <tbody>
                <?php foreach ($recipients as $r): ?>
                    <?php
                    $cid = (int) $activeCampaign['id'];
                    $compId = (int) $r['company_id'];
                    $email = (string) ($r['contact_email'] ?? '');
                    ?>
                    <tr>
                        <td><strong><?= e((string) $r['name']) ?></strong></td>
                        <td><?= e((string) ($r['contact_name'] ?? t('Non renseigné', 'Not specified'))) ?></td>
                        <td class="n"><?= $r['sent_on'] !== null ? e((string) $r['sent_on']) : '<span class="mute">' . e(t('Non envoyé', 'Not sent')) . '</span>' ?></td>
                        <td>
                            <a href="/tax/campaigns/<?= $cid ?>/letter/<?= $compId ?>" class="btn q"><?= e(t('Courrier', 'Letter')) ?></a>
                            <?php if ($email !== ''): ?>
                                <a href="mailto:<?= e($email) ?>?subject=Taxe%20d%27apprentissage%20Lyc%C3%A9e%20Robert%20Schuman" class="btn q"><?= e(t('Ouvrir mail', 'Open email')) ?></a>
                            <?php endif; ?>
                            <?php if (in_array($role, ['relations', 'admin'], true) && $r['sent_on'] === null): ?>
                                <form method="post" action="/tax/campaigns/<?= $cid ?>/sent/<?= $compId ?>">
                                    <?= Csrf::field() ?>
                                    <button type="submit"><?= e(t('Marquer comme envoyé', 'Mark as sent')) ?></button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

    <?php if (in_array($role, ['relations', 'admin'], true)): ?>
        <section>
            <h2><?= e(t('Nouvelle campagne', 'New campaign')) ?></h2>
            <form method="post" action="/tax/campaigns">
                <?= Csrf::field() ?>
                <label for="year"><?= e(t('Année', 'Year')) ?></label>
                <input id="year" name="year" type="number" required value="<?= date('Y') ?>">
                <label for="scheduled_on"><?= e(t('Date prévue', 'Scheduled date')) ?></label>
                <input id="scheduled_on" name="scheduled_on" type="date" required value="<?= date('Y-m-d') ?>">
                <label for="impact_text"><?= e(t("Texte d'impact rédigé par l'établissement", 'Impact text written by the school')) ?></label>
                <textarea id="impact_text" name="impact_text" rows="4" placeholder="<?= e(t("Ex. Financement d'un banc de test réseau pour les BTS SIO.", 'e.g. Funding a network test bench for BTS SIO students.')) ?>"></textarea>
                <div class="row"><button type="submit"><?= e(t('Créer la campagne', 'Create campaign')) ?></button></div>
            </form>
        </section>
    <?php endif; ?>
</div>
