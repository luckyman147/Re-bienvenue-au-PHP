<?php

declare(strict_types=1);

use App\Config;

$today = new DateTimeImmutable('today');
$deadline = new DateTimeImmutable($today->format('Y') . '-' . Config::CONTRACT_DEADLINE);
$daysLeft = max(0, (int) $today->diff($deadline)->format('%r%a'));
?>
<div class="auth-visual">
    <div class="auth-photo-wrap">
        <img src="/assets/schuman-campus.jpg" alt="<?= e(t('Atelier et laboratoire informatique du Lycée Robert Schuman', 'Lycée Robert Schuman engineering and IT lab')) ?>" class="auth-photo">
        <div class="auth-badge">
            <img src="/assets/logo-schuman.png" alt="Logo Robert Schuman">
            <span>Lycée &amp; UFA<br>Dugny (93)</span>
        </div>
    </div>

    <div class="auth-pulse">
        <div class="auth-countdown">
            <strong>J-<?= e($daysLeft) ?></strong>
            <span><?= e(t('avant le 31 décembre pour placer chaque élève en entreprise', 'before December 31 to place every student in a company')) ?></span>
        </div>
        <div class="pulse-bars" aria-hidden="true" title="<?= e(t('Rythme annuel des relations entreprises', 'Annual company relations pulse')) ?>">
            <i></i><i class="hi"></i><i class="hi"></i><i></i><i></i><i class="hi"></i><i class="hi"></i><i></i><i class="sig"></i><i class="hi"></i><i class="hi"></i><i></i>
        </div>
    </div>
</div>
