<?php

declare(strict_types=1);

/** @var list<array{full_name: string, email: string}> $admins */
?>
<h1><?= e(t('Compte en attente de validation', 'Account pending role assignment')) ?></h1>
<p class="lede"><?= e(t(
    "Votre compte a bien été créé, mais un administrateur doit encore vous attribuer un rôle avant d'accéder aux données de l'établissement.",
    'Your account has been created, but an administrator must assign your role before you can access school data.'
)) ?></p>
<div class="cut"></div>
<?php if ($admins !== []): ?>
<p class="band"><?= e(t('Votre demande a été transmise à l’administrateur :', 'Your request has been referred to the administrator:')) ?>
<?php foreach ($admins as $admin): ?>
    <br><strong><?= e($admin['full_name']) ?></strong> — <a href="mailto:<?= e($admin['email']) ?>"><?= e($admin['email']) ?></a>
<?php endforeach; ?>
</p>
<?php endif; ?>
<p class="band"><?= e(t(
    'Contactez le responsable relations entreprises ou la direction pour activer votre profil.',
    'Contact the company relations officer or school leadership to activate your profile.'
)) ?></p>
