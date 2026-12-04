<?php

declare(strict_types=1);

use App\Security\Csrf;

/** @var array<string, string> $errors */
/** @var array<string, string> $values */
?>
<h1><?= e(t('Nouvelle entreprise', 'New company')) ?></h1>
<p class="lede"><?= e(t('Créer une fiche partenaire.', 'Create a partner company file.')) ?></p>
<div class="cut"></div>

<form method="post" action="/companies">
    <?= Csrf::field() ?>

    <label for="name"><?= e(t("Nom de l'entreprise", 'Company name')) ?></label>
    <input id="name" name="name" type="text" required maxlength="120" value="<?= e($values['name']) ?>">
    <?php if (isset($errors['name'])): ?><p class="field-error"><?= e($errors['name']) ?></p><?php endif; ?>

    <label for="sector"><?= e(t("Secteur d'activité", 'Industry sector')) ?></label>
    <input id="sector" name="sector" type="text" value="<?= e($values['sector']) ?>">

    <div class="two">
        <div>
            <label for="city"><?= e(t('Ville', 'City')) ?></label>
            <input id="city" name="city" type="text" required value="<?= e($values['city']) ?>">
            <?php if (isset($errors['city'])): ?><p class="field-error"><?= e($errors['city']) ?></p><?php endif; ?>
        </div>
        <div>
            <label for="postal_code"><?= e(t('Code postal', 'Postal code')) ?></label>
            <input id="postal_code" name="postal_code" type="text" maxlength="10" value="<?= e($values['postal_code']) ?>">
        </div>
    </div>

    <label for="programs"><?= e(t('Filières concernées', 'Relevant programs')) ?></label>
    <input id="programs" name="programs" type="text" value="<?= e($values['programs']) ?>" placeholder="<?= e(t('Ex. BTS CPRP, BTS SIO SISR', 'e.g. BTS CPRP, BTS SIO SISR')) ?>">

    <label for="notes"><?= e(t('Notes internes', 'Internal notes')) ?></label>
    <textarea id="notes" name="notes" rows="3"><?= e($values['notes']) ?></textarea>

    <div class="row">
        <button type="submit"><?= e(t("Enregistrer l'entreprise", 'Save company')) ?></button>
        <a href="/companies" class="btn q"><?= e(t('Annuler', 'Cancel')) ?></a>
    </div>
</form>
