<?php

declare(strict_types=1);

use App\Security\Csrf;

/** @var array<string, mixed> $offer */
/** @var list<array<string, mixed>> $students */
/** @var list<array<string, mixed>> $proposals */

$oid = (int) $offer['id'];
?>
<div class="head">
    <div>
        <h1><?= e((string) $offer['title']) ?></h1>
        <p class="lede"><?= e((string) $offer['company_name']) ?> — <?= e((string) $offer['program']) ?></p>
    </div>
    <a href="/offers" class="btn q"><?= e(t('Retour aux offres', 'Back to offers')) ?></a>
</div>

<?php if ($offer['description'] !== ''): ?>
    <p class="band"><?= e((string) $offer['description']) ?></p>
<?php endif; ?>

<div class="two">
    <section>
        <h2><?= e(t('Élèves compatibles', 'Matching students')) ?> (<?= e((string) $offer['program']) ?>)</h2>
        <?php if ($students === []): ?>
            <p class="mute"><?= e(t('Aucun élève en recherche dans cette filière.', 'No seeking students in this program.')) ?></p>
        <?php else: ?>
            <table>
                <thead>
                <tr>
                    <th><?= e(t('Initiales', 'Initials')) ?></th>
                    <th><?= e(t('Trajet', 'Commute')) ?></th>
                    <th><?= e(t('Propositions passées', 'Past proposals')) ?></th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($students as $s): ?>
                    <tr>
                        <td><strong><?= e((string) $s['initials']) ?></strong></td>
                        <td><?= e((string) ($s['commute_note'] ?? '')) ?></td>
                        <td class="n"><?= e((string) $s['past_proposals']) ?></td>
                        <td>
                            <?php if ($s['already_proposed']): ?>
                                <span class="mute"><?= e(t('Déjà proposé', 'Already proposed')) ?></span>
                            <?php else: ?>
                                <form method="post" action="/offers/<?= $oid ?>/proposals">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="student_id" value="<?= (int) $s['id'] ?>">
                                    <button type="submit"><?= e(t('Proposer cet élève', 'Propose this student')) ?></button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

    <section>
        <h2><?= e(t('Propositions enregistrées', 'Recorded proposals')) ?></h2>
        <?php if ($proposals === []): ?>
            <p class="mute"><?= e(t('Aucun élève proposé pour cette offre.', 'No students proposed for this offer yet.')) ?></p>
        <?php else: ?>
            <table>
                <tbody>
                <?php foreach ($proposals as $p): ?>
                    <tr>
                        <td><strong><?= e((string) $p['initials']) ?></strong></td>
                        <td class="n"><?= e((string) $p['proposed_on']) ?></td>
                        <td><?= e((string) $p['outcome']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>
