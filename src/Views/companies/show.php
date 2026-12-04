<?php

declare(strict_types=1);

use App\Security\Auth;
use App\Security\Csrf;

/** @var array<string, mixed> $company */
/** @var list<array<string, mixed>> $contacts */
/** @var list<array<string, mixed>> $interactions */
/** @var list<array<string, mixed>> $hosted */
/** @var list<array<string, mixed>> $taxes */
/** @var list<array{month: string, code: string}> $strip */

$cid = (int) $company['id'];
$role = Auth::user()['role'] ?? '';
$kindLabels = [
    'call' => t('Appel', 'Call'),
    'email' => t('E-mail', 'Email'),
    'visit' => t('Visite', 'Visit'),
    'note' => t('Note', 'Note'),
    'tax' => t('Taxe', 'Tax'),
];
?>
<div class="head">
    <div>
        <h1><?= e($company['name']) ?></h1>
        <p class="lede"><?= e($company['sector']) ?> — <?= e($company['city']) ?> <?= e($company['postal_code']) ?></p>
    </div>
    <div class="strip" aria-label="<?= e(t('Activité sur 12 mois', '12-month activity')) ?>">
        <?php foreach ($strip as $cell): ?>
            <i class="<?= e($cell['code']) ?>" title="<?= e($cell['month']) ?>"></i>
        <?php endforeach; ?>
    </div>
</div>

<dl>
    <dt><?= e(t('Filières', 'Programs')) ?></dt>
    <dd><?= e($company['programs'] !== '' ? $company['programs'] : t('Non renseigné', 'Not specified')) ?></dd>
    <dt><?= e(t('Notes', 'Notes')) ?></dt>
    <dd><?= e($company['notes'] !== '' ? $company['notes'] : t('Aucune note', 'No notes')) ?></dd>
</dl>

<div class="two">
    <section>
        <h2><?= e(t('Historique des échanges', 'Interaction history')) ?></h2>
        <?php if ($interactions === []): ?>
            <p class="mute"><?= e(t('Aucun échange enregistré pour le moment.', 'No interactions recorded yet.')) ?></p>
        <?php else: ?>
            <ul class="tl">
                <?php foreach ($interactions as $i): ?>
                    <li>
                        <time><?= e((string) $i['occurred_on']) ?> — <?= e($kindLabels[(string) $i['kind']] ?? (string) $i['kind']) ?></time>
                        <p><?= e((string) $i['summary']) ?></p>
                        <?php if ($i['next_action'] !== ''): ?>
                            <p class="mute"><?= e(t('Prochaine action :', 'Next action:')) ?> <?= e((string) $i['next_action']) ?>
                                <?= $i['next_due_on'] !== null ? '(' . e((string) $i['next_due_on']) . ')' : '' ?></p>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php if (in_array($role, ['relations', 'teacher', 'admin'], true)): ?>
            <h3><?= e(t('Ajouter un échange', 'Log an interaction')) ?></h3>
            <form method="post" action="/companies/<?= $cid ?>/interactions">
                <?= Csrf::field() ?>
                <label for="kind"><?= e(t('Type', 'Type')) ?></label>
                <select id="kind" name="kind">
                    <option value="call"><?= e(t('Appel', 'Call')) ?></option>
                    <option value="email"><?= e(t('E-mail', 'Email')) ?></option>
                    <option value="visit"><?= e(t('Visite', 'Visit')) ?></option>
                    <option value="note"><?= e(t('Note', 'Note')) ?></option>
                </select>
                <label for="occurred_on"><?= e(t('Date', 'Date')) ?></label>
                <input id="occurred_on" name="occurred_on" type="date" value="<?= date('Y-m-d') ?>">
                <label for="summary"><?= e(t('Résumé', 'Summary')) ?></label>
                <textarea id="summary" name="summary" rows="2" required></textarea>
                <label for="next_action"><?= e(t('Prochaine action (optionnel)', 'Next action (optional)')) ?></label>
                <input id="next_action" name="next_action" type="text">
                <div class="row"><button type="submit"><?= e(t("Noter l'échange", 'Save interaction')) ?></button></div>
            </form>
        <?php endif; ?>
    </section>

    <section>
        <h2><?= e(t('Contacts', 'Contacts')) ?></h2>
        <?php if ($contacts === []): ?>
            <p class="mute"><?= e(t('Aucun contact enregistré.', 'No contacts recorded.')) ?></p>
        <?php else: ?>
            <table>
                <tbody>
                <?php foreach ($contacts as $ct): ?>
                    <tr>
                        <td><strong><?= e((string) $ct['full_name']) ?></strong><br><span class="mute"><?= e((string) $ct['role_title']) ?></span></td>
                        <td><?= e((string) $ct['email']) ?><br><?= e((string) $ct['phone']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <?php if (in_array($role, ['relations', 'admin'], true)): ?>
            <h3><?= e(t('Ajouter un contact', 'Add a contact')) ?></h3>
            <form method="post" action="/companies/<?= $cid ?>/contacts">
                <?= Csrf::field() ?>
                <label for="full_name"><?= e(t('Nom complet', 'Full name')) ?></label>
                <input id="full_name" name="full_name" type="text" required>
                <label for="role_title"><?= e(t('Fonction', 'Job title')) ?></label>
                <input id="role_title" name="role_title" type="text">
                <label for="ct_email"><?= e(t('E-mail', 'Email')) ?></label>
                <input id="ct_email" name="email" type="email">
                <label for="phone"><?= e(t('Téléphone', 'Phone')) ?></label>
                <input id="phone" name="phone" type="text">
                <div class="row"><button type="submit"><?= e(t('Ajouter le contact', 'Add contact')) ?></button></div>
            </form>
        <?php endif; ?>

        <h2><?= e(t('Élèves accueillis', 'Hosted students')) ?></h2>
        <?php if ($hosted === []): ?>
            <p class="mute"><?= e(t('Aucun élève accueilli.', 'No hosted students.')) ?></p>
        <?php else: ?>
            <table>
                <tbody>
                <?php foreach ($hosted as $h): ?>
                    <tr>
                        <td><strong><?= e((string) $h['student_initials']) ?></strong></td>
                        <td><?= e((string) $h['program']) ?></td>
                        <td class="n"><?= e((string) $h['started_on']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <h2><?= e(t("Taxe d'apprentissage", 'Apprenticeship tax')) ?></h2>
        <?php if ($taxes === []): ?>
            <p class="mute"><?= e(t('Aucun versement enregistré.', 'No tax payments recorded.')) ?></p>
        <?php else: ?>
            <table>
                <tbody>
                <?php foreach ($taxes as $t): ?>
                    <tr>
                        <td class="n"><?= e((string) $t['year']) ?></td>
                        <td class="n"><?= e((string) $t['amount_eur']) ?> €</td>
                        <td><?= e((string) $t['notes']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>
