<?php

declare(strict_types=1);

/** @var list<array<string, mixed>> $offers */
/** @var int $seekingCount */
?>
<h1><?= e(t('Élèves et offres', 'Students & offers')) ?></h1>
<p class="lede"><?= e($seekingCount) ?> <?= e(t("élève(s) actuellement en recherche d'entreprise.", 'student(s) currently seeking a company.')) ?></p>
<div class="cut"></div>

<?php if ($offers === []): ?>
    <p class="band"><?= e(t('Aucune offre ouverte pour le moment.', 'No open offers at the moment.')) ?></p>
<?php else: ?>
    <table>
        <thead>
        <tr>
            <th><?= e(t('Poste', 'Role')) ?></th>
            <th><?= e(t('Entreprise', 'Company')) ?></th>
            <th><?= e(t('Filière', 'Program')) ?></th>
            <th><?= e(t('Reçue le', 'Received')) ?></th>
            <th><?= e(t('Propositions', 'Proposals')) ?></th>
            <th></th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($offers as $o): ?>
            <tr>
                <td><strong><?= e((string) $o['title']) ?></strong></td>
                <td><?= e((string) $o['company_name']) ?></td>
                <td><?= e((string) $o['program']) ?></td>
                <td class="n"><?= e((string) $o['received_on']) ?></td>
                <td class="n"><?= e((string) $o['proposal_count']) ?></td>
                <td><a href="/offers/<?= (int) $o['id'] ?>" class="btn q"><?= e(t("Voir l'offre", 'View offer')) ?></a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
