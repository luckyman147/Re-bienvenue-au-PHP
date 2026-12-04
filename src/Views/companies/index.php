<?php

declare(strict_types=1);

use App\Security\Auth;

/** @var list<array<string, mixed>> $companies */
/** @var array<int, list<array{month: string, code: string}>> $strips */
/** @var list<string> $sectors */
/** @var string $q */
/** @var string $sector */
/** @var string $program */

$role = Auth::user()['role'] ?? '';
?>
<div class="head">
    <div>
        <h1><?= e(t('Entreprises partenaires', 'Partner companies')) ?></h1>
        <p class="lede"><?= e(t('Annuaire et activité des 12 derniers mois.', 'Directory and 12-month activity strip.')) ?></p>
    </div>
    <?php if (in_array($role, ['relations', 'admin'], true)): ?>
        <div class="row">
            <a href="/companies/new" class="btn"><?= e(t('Ajouter une entreprise', 'Add company')) ?></a>
            <a href="/export/companies.csv" class="btn q"><?= e(t('Exporter en CSV', 'Export CSV')) ?></a>
        </div>
    <?php endif; ?>
</div>

<form method="get" action="/companies" class="band">
    <div class="two">
        <div>
            <label for="q"><?= e(t('Nom ou ville', 'Name or city')) ?></label>
            <input id="q" name="q" type="search" value="<?= e($q) ?>" placeholder="Ex. Sodimat, Dugny">
        </div>
        <div>
            <label for="sector"><?= e(t('Secteur', 'Sector')) ?></label>
            <select id="sector" name="sector">
                <option value=""><?= e(t('Tous les secteurs', 'All sectors')) ?></option>
                <?php foreach ($sectors as $s): ?>
                    <option value="<?= e($s) ?>" <?= $sector === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <label for="program"><?= e(t('Filière', 'Program')) ?></label>
    <input id="program" name="program" type="text" value="<?= e($program) ?>" placeholder="Ex. BTS CPRP, BTS SIO">
    <div class="row">
        <button type="submit"><?= e(t('Filtrer', 'Filter')) ?></button>
        <a href="/companies" class="btn q"><?= e(t('Réinitialiser', 'Reset')) ?></a>
    </div>
</form>

<?php if ($companies === []): ?>
    <p class="band"><?= e(t('Aucune entreprise ne correspond à votre recherche.', 'No company matches your search.')) ?></p>
<?php else: ?>
    <table>
        <thead>
        <tr>
            <th><?= e(t('Entreprise', 'Company')) ?></th>
            <th><?= e(t('Ville', 'City')) ?></th>
            <th><?= e(t('Filières', 'Programs')) ?></th>
            <th><?= e(t('Dernier échange', 'Last contact')) ?></th>
            <th><?= e(t('12 derniers mois', 'Last 12 months')) ?></th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($companies as $c): ?>
            <?php $cid = (int) $c['id']; ?>
            <tr>
                <td>
                    <a href="/companies/<?= $cid ?>"><strong><?= e($c['name']) ?></strong></a><br>
                    <span class="mute"><?= e($c['sector']) ?></span>
                </td>
                <td><?= e($c['city']) ?></td>
                <td><?= e($c['programs']) ?></td>
                <td class="n"><?= $c['last_contact'] !== null ? e((string) $c['last_contact']) : '<span class="sig">' . e(t('Aucun', 'None')) . '</span>' ?></td>
                <td>
                    <div class="strip" aria-label="<?= e(t('Activité sur 12 mois', '12-month activity')) ?>">
                        <?php foreach ($strips[$cid] ?? [] as $cell): ?>
                            <i class="<?= e($cell['code']) ?>" title="<?= e($cell['month']) ?>"></i>
                        <?php endforeach; ?>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <div class="legend">
        <span><i class="a"></i><?= e(t('Élève accueilli', 'Student hosted')) ?></span>
        <span><i class="c"></i><?= e(t('Échange', 'Interaction')) ?></span>
        <span><i class="t"></i><?= e(t('Taxe versée', 'Tax paid')) ?></span>
        <span><i></i><?= e(t('Rien', 'None')) ?></span>
    </div>
<?php endif; ?>
