<?php

declare(strict_types=1);

use App\Security\Csrf;

/** @var ?array{id: int, role: string, full_name: string} $currentUser */
/** @var bool $isAdmin */
/** @var list<array{id: int, email: string, full_name: string, role: string, created_at: string}> $allUsers */

$roles = [
    'pending' => t('En attente (pending)', 'Pending'),
    'teacher' => t('Professeur référent (teacher)', 'Referent teacher'),
    'relations' => t('Relations entreprises (relations)', 'Company relations'),
    'direction' => t('Direction (direction)', 'Leadership'),
    'admin' => t('Administrateur (admin)', 'Administrator'),
];
?>
<h1><?= e(t('Paramètres', 'Settings')) ?></h1>
<p class="lede"><?= e(t('Profil utilisateur et gestion des accès (RBAC).', 'User profile and role-based access control (RBAC).')) ?></p>
<div class="cut"></div>

<section class="band">
    <h2><?= e(t('Votre compte', 'Your account')) ?></h2>
    <dl>
        <dt><?= e(t('Nom', 'Name')) ?></dt>
        <dd><?= e($currentUser['full_name'] ?? '') ?></dd>
        <dt><?= e(t('Rôle actuel', 'Current role')) ?></dt>
        <dd><strong><?= e($roles[$currentUser['role'] ?? ''] ?? ($currentUser['role'] ?? '')) ?></strong></dd>
    </dl>
</section>

<?php if ($isAdmin): ?>
    <h2><?= e(t('Gestion des rôles utilisateurs (Admin uniquement)', 'User role management (Admin only)')) ?></h2>
    <table>
        <thead>
        <tr>
            <th><?= e(t('Nom', 'Name')) ?></th>
            <th><?= e(t('E-mail', 'Email')) ?></th>
            <th><?= e(t('Rôle actuel', 'Current role')) ?></th>
            <th><?= e(t('Attribuer un rôle', 'Assign role')) ?></th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($allUsers as $u): ?>
            <tr>
                <td><strong><?= e($u['full_name']) ?></strong></td>
                <td><?= e($u['email']) ?></td>
                <td><?= e($roles[$u['role']] ?? $u['role']) ?></td>
                <td>
                    <form method="post" action="/settings/users/<?= (int) $u['id'] ?>/role" class="row">
                        <?= Csrf::field() ?>
                        <select name="role" aria-label="<?= e(t('Rôle pour', 'Role for')) ?> <?= e($u['full_name']) ?>">
                            <?php foreach ($roles as $key => $label): ?>
                                <option value="<?= e($key) ?>" <?= $u['role'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit"><?= e(t('Enregistrer', 'Save')) ?></button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <h2><?= e(t('Matrice des permissions (RBAC)', 'Permission matrix (RBAC)')) ?></h2>
    <table>
        <thead>
        <tr>
            <th><?= e(t('Rôle', 'Role')) ?></th>
            <th><?= e(t('Permissions', 'Permissions')) ?></th>
        </tr>
        </thead>
        <tbody>
        <tr><td><strong>pending</strong></td><td><?= e(t('Compte en attente : aucun accès aux entreprises, offres ou taxe.', 'Pending account: no access to companies, offers, or tax.')) ?></td></tr>
        <tr><td><strong>teacher</strong></td><td><?= e(t('Consulter entreprises et offres, proposer des élèves, noter des échanges.', 'View companies and offers, propose students, log interactions.')) ?></td></tr>
        <tr><td><strong>relations</strong></td><td><?= e(t('Créer/gérer entreprises, contacts, offres, campagnes taxe et export CSV.', 'Create/manage companies, contacts, offers, tax campaigns, and CSV export.')) ?></td></tr>
        <tr><td><strong>direction</strong></td><td><?= e(t('Consulter entreprises/tableaux et approuver les campagnes de taxe.', 'View companies/dashboards and approve tax campaigns.')) ?></td></tr>
        <tr><td><strong>admin</strong></td><td><?= e(t('Tous les droits + attribution des rôles dans Paramètres.', 'Full access + role assignment in Settings.')) ?></td></tr>
        </tbody>
    </table>
<?php endif; ?>
