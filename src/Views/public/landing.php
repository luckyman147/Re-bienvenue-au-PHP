<?php

declare(strict_types=1);

use App\I18n;
use App\Security\Auth;
?>
<!doctype html>
<html lang="<?= e(I18n::current()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(t('Partenaires Schuman – Relations entreprises du lycée et UFA', 'Partenaires Schuman – School & Company Relations')) ?></title>
    <link rel="stylesheet" href="/assets/app.css">
</head>
<body class="land-page">
<?php require dirname(__DIR__) . '/partials/public-header.php'; ?>

<section class="land-hero">
    <div>
        <h1><?= e(t('Partenaires Schuman', 'Partenaires Schuman')) ?></h1>
        <p class="lede"><?= e(t(
            'Le carnet partagé et la liste du jour du Lycée et UFA Robert Schuman : suivez chaque entreprise partenaire, placez vos élèves avant le 31 décembre et préparez la taxe d’apprentissage.',
            'The shared notebook and daily to-do list for Lycée et UFA Robert Schuman: track every partner company, place students before December 31, and manage apprenticeship tax campaigns.'
        )) ?></p>
        <div class="cut"></div>
        <div class="row">
            <?php if (Auth::user() !== null): ?>
                <a href="/" class="btn"><?= e(t('Accéder à mon espace', 'Go to dashboard')) ?></a>
                <a href="/settings" class="btn q"><?= e(t('Mon profil', 'My profile')) ?></a>
            <?php else: ?>
                <a href="/login" class="btn"><?= e(t('Se connecter', 'Log in')) ?></a>
                <a href="/register" class="btn q"><?= e(t('Créer un compte', 'Sign up')) ?></a>
            <?php endif; ?>
            <a href="/offer" class="btn q"><?= e(t('Déposer une offre', 'Submit an offer')) ?></a>
        </div>
    </div>

    <div class="land-preview">
        <h2><?= e(t('Suivi des partenaires en un coup d’œil', 'Partner activity at a glance')) ?></h2>
        <table>
            <thead>
            <tr>
                <th><?= e(t('Entreprise', 'Company')) ?></th>
                <th><?= e(t('État', 'Status')) ?></th>
                <th><?= e(t('12 mois', '12 months')) ?></th>
            </tr>
            </thead>
            <tbody>
            <tr>
                <td><strong>Sodimat 93</strong><br><span class="mute">Aulnay-sous-Bois</span></td>
                <td><i class="mk a" aria-hidden="true"></i><?= e(t('À rappeler', 'Call due')) ?></td>
                <td>
                    <div class="strip" aria-hidden="true">
                        <i class="a"></i><i class="a"></i><i class="a"></i><i class="c"></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i><i></i>
                    </div>
                </td>
            </tr>
            <tr>
                <td><strong>Duval Mécanique</strong><br><span class="mute">Dugny</span></td>
                <td><i class="mk s" aria-hidden="true"></i><?= e(t('Offre ouverte', 'Open offer')) ?></td>
                <td>
                    <div class="strip" aria-hidden="true">
                        <i></i><i></i><i class="a"></i><i class="a"></i><i class="a"></i><i class="a"></i><i class="c"></i><i class="t"></i><i></i><i></i><i class="c"></i><i></i>
                    </div>
                </td>
            </tr>
            <tr>
                <td><strong>Réseaux Aubervilliers</strong><br><span class="mute">Aubervilliers</span></td>
                <td><i class="mk g" aria-hidden="true"></i><?= e(t('Suivi à jour', 'Up to date')) ?></td>
                <td>
                    <div class="strip" aria-hidden="true">
                        <i></i><i></i><i></i><i></i><i></i><i></i><i class="a"></i><i class="a"></i><i class="a"></i><i class="a"></i><i class="c"></i><i class="c"></i>
                    </div>
                </td>
            </tr>
            </tbody>
        </table>
        <div class="legend">
            <span><i class="a"></i><?= e(t('Élève accueilli', 'Student hosted')) ?></span>
            <span><i class="c"></i><?= e(t('Échange', 'Call / email')) ?></span>
            <span><i class="t"></i><?= e(t('Taxe versée', 'Tax paid')) ?></span>
        </div>
    </div>
</section>

<section class="land-band">
    <h2><?= e(t("L'idée en 10 secondes", 'The idea in 10 seconds')) ?></h2>
    <div class="story-strip">
        <div class="story-item">
            <h3><i class="mk s" aria-hidden="true"></i><?= e(t('Avant', 'Before')) ?></h3>
            <p><?= e(t(
                'Les contacts, anciens stages et offres sont dispersés dans des e-mails : une entreprise reste 10 mois sans appel et une offre attend sans réponse.',
                'Contacts, past internships, and offers live in scattered emails—so good partners go 10 months without a call and offers sit unanswered.'
            )) ?></p>
        </div>
        <div class="story-item">
            <h3><i class="mk" aria-hidden="true"></i><?= e(t('Avec le site', 'With this app')) ?></h3>
            <p><?= e(t(
                'Une fiche par entreprise, une liste « Aujourd’hui » chaque matin et un formulaire direct pour recevoir les offres sans compte.',
                'One file per company, a daily "Today" action list each morning, and a no-login form for companies to post offers.'
            )) ?></p>
        </div>
        <div class="story-item">
            <h3><i class="mk g" aria-hidden="true"></i><?= e(t('Au final', 'Outcome')) ?></h3>
            <p><?= e(t(
                'Plus d’élèves placés avant le 31 décembre, plus de taxe d’apprentissage collectée et des partenaires suivis dans la durée.',
                'More students placed before December 31, more apprenticeship tax collected, and stronger long-term company ties.'
            )) ?></p>
        </div>
    </div>
</section>

<section id="features" class="land-band">
    <h2><?= e(t('Ce que vous pouvez faire', 'What you can do')) ?></h2>
    <div class="module-grid">
        <article class="module-card">
            <h3><i class="mk s" aria-hidden="true"></i><?= e(t('Priorités du jour', 'Daily priorities')) ?></h3>
            <p><?= e(t(
                'Voyez chaque matin les entreprises à rappeler, les offres sans réponse et le décompte avant le 31 décembre.',
                'See every morning which companies to call, which offers need a reply, and the days left before December 31.'
            )) ?></p>
        </article>

        <article class="module-card">
            <h3><i class="mk" aria-hidden="true"></i><?= e(t('Fiches entreprises', 'Company files')) ?></h3>
            <p><?= e(t(
                'Centralisez contacts, appels, visites, élèves accueillis et versements de taxe sur une seule fiche par partenaire.',
                'Keep contacts, calls, visits, hosted students, and tax payments together on one file per partner.'
            )) ?></p>
        </article>

        <article class="module-card">
            <h3><i class="mk" aria-hidden="true"></i><?= e(t('Placement des élèves', 'Student matching')) ?></h3>
            <p><?= e(t(
                'Associez les offres reçues aux élèves encore en recherche dans la même filière, en quelques clics.',
                'Match incoming offers with seeking students from the same program in a few clicks.'
            )) ?></p>
        </article>

        <article class="module-card">
            <h3><i class="mk g" aria-hidden="true"></i><?= e(t('Dépôt d’offre direct', 'Direct offer form')) ?></h3>
            <p><?= e(t(
                'Les entreprises proposent un stage ou une alternance sans créer de compte ; l’équipe reçoit l’offre aussitôt.',
                'Partner companies submit an internship or apprenticeship offer with no account; your team sees it right away.'
            )) ?></p>
        </article>

        <article class="module-card">
            <h3><i class="mk a" aria-hidden="true"></i><?= e(t("Taxe d'apprentissage", 'Apprenticeship tax')) ?></h3>
            <p><?= e(t(
                'Ciblez les entreprises ayant accueilli un élève, faites valider par la direction et imprimez des courriers chiffrés.',
                'Target companies that hosted students, get leadership approval, and print letters with real figures.'
            )) ?></p>
        </article>

        <article class="module-card">
            <h3><i class="mk" aria-hidden="true"></i><?= e(t('Équipe & export', 'Team & export')) ?></h3>
            <p><?= e(t(
                'Accès adapté pour les relations entreprises, les professeurs et la direction, avec export tableur à tout moment.',
                'Tailored access for company relations, teachers, and leadership, plus spreadsheet export anytime.'
            )) ?></p>
        </article>
    </div>
</section>

<section id="actors" class="land-band">
    <h2><?= e(t('4 acteurs sur la plateforme', '4 actors on the platform')) ?></h2>
    <div class="grid-4">
        <article class="module-card">
            <span class="card-tag"><?= e(t('Acteur 1', 'Actor 1')) ?></span>
            <h3><i class="mk" aria-hidden="true"></i><?= e(t('Relations entreprises', 'Company relations')) ?></h3>
            <p><?= e(t('Gère les fiches, note les échanges, suit les offres, prépare la taxe et exporte en CSV.', 'Manages company files, logs calls, handles offers, prepares tax campaigns, and exports CSV.')) ?></p>
        </article>
        <article class="module-card">
            <span class="card-tag"><?= e(t('Acteur 2', 'Actor 2')) ?></span>
            <h3><i class="mk" aria-hidden="true"></i><?= e(t('Professeur référent', 'Referent teacher')) ?></h3>
            <p><?= e(t('Consulte les offres, propose des élèves en recherche et ajoute des notes de suivi.', 'Views offers, proposes seeking students, and adds follow-up notes.')) ?></p>
        </article>
        <article class="module-card">
            <span class="card-tag"><?= e(t('Acteur 3', 'Actor 3')) ?></span>
            <h3><i class="mk a" aria-hidden="true"></i><?= e(t('Direction', 'School leadership')) ?></h3>
            <p><?= e(t('Suit l’avancement et valide les campagnes de taxe d’apprentissage avant envoi.', 'Reviews progress and approves apprenticeship tax campaigns before letters are sent.')) ?></p>
        </article>
        <article class="module-card">
            <span class="card-tag"><?= e(t('Acteur 4 — Sans compte', 'Actor 4 — No account')) ?></span>
            <h3><i class="mk g" aria-hidden="true"></i><?= e(t('Entreprise partenaire', 'Partner company')) ?></h3>
            <p><?= e(t('Dépose une offre de stage ou d’alternance en une minute sans créer de compte.', 'Submits an internship or apprenticeship offer in one minute with no account required.')) ?></p>
        </article>
    </div>
</section>

<section id="how-to" class="land-band">
    <h2><?= e(t("Comment utiliser l'application ?", 'How to use this app')) ?></h2>
    <div class="grid-4">
        <article class="module-card">
            <span class="card-tag"><?= e(t('Étape 1', 'Step 1')) ?></span>
            <h3><?= e(t('Créer un compte équipe', 'Create a team account')) ?></h3>
            <p><?= e(t('Inscrivez-vous selon votre rôle dans l’établissement ou connectez-vous.', 'Sign up with your school role or log in to your workspace.')) ?></p>
        </article>
        <article class="module-card">
            <span class="card-tag"><?= e(t('Étape 2', 'Step 2')) ?></span>
            <h3><?= e(t('Consulter « Aujourd’hui »', 'Check "Today"')) ?></h3>
            <p><?= e(t('Traitez en priorité les offres en attente et les entreprises silencieuses.', 'Handle waiting offers and silent partner companies first.')) ?></p>
        </article>
        <article class="module-card">
            <span class="card-tag"><?= e(t('Étape 3', 'Step 3')) ?></span>
            <h3><?= e(t('Noter & placer', 'Log & match')) ?></h3>
            <p><?= e(t('Enregistrez chaque appel ou visite et proposez les élèves disponibles sur les offres.', 'Record calls or visits and match seeking students to open offers.')) ?></p>
        </article>
        <article class="module-card">
            <span class="card-tag"><?= e(t('Étape 4', 'Step 4')) ?></span>
            <h3><?= e(t('Partager le lien offre', 'Share the offer form')) ?></h3>
            <p><?= e(t('Envoyez les entreprises vers le formulaire direct pour recevoir leurs besoins.', 'Send partner companies to the direct offer form to receive their needs.')) ?></p>
        </article>
    </div>
</section>

<section id="faq" class="land-band">
    <h2><?= e(t('Questions fréquentes', 'Frequently asked questions')) ?></h2>
    <div class="faq-list">
        <details open>
            <summary><?= e(t('Une entreprise doit-elle créer un compte pour déposer une offre ?', 'Does a company need an account to submit an offer?')) ?></summary>
            <p><?= e(t(
                'Non. Le formulaire entreprise est accessible directement sans connexion.',
                'No. The company offer form works directly without logging in.'
            )) ?></p>
        </details>
        <details>
            <summary><?= e(t('Les noms complets des élèves sont-ils affichés ?', 'Are full student names displayed?')) ?></summary>
            <p><?= e(t(
                'Non. Seules les initiales et la filière des élèves sont enregistrées sur le serveur de l’établissement.',
                'No. Only student initials and their program are stored on the school server.'
            )) ?></p>
        </details>
        <details>
            <summary><?= e(t('L’application envoie-t-elle des e-mails automatiquement ?', 'Does the app send emails automatically?')) ?></summary>
            <p><?= e(t(
                'Non. L’outil prépare le courrier prêt à imprimer et ouvre votre messagerie ; l’équipe garde la main sur chaque envoi.',
                'No. The tool prepares the print-ready letter and opens your mail client; your team stays in control of every send.'
            )) ?></p>
        </details>
        <details>
            <summary><?= e(t('Qui peut valider une campagne de taxe d’apprentissage ?', 'Who can approve an apprenticeship tax campaign?')) ?></summary>
            <p><?= e(t(
                'Seule la direction peut approuver une campagne, une fois le texte d’impact rédigé.',
                'Only school leadership can approve a campaign, once the impact message is filled in.'
            )) ?></p>
        </details>
    </div>
</section>

<footer class="land-footer">
    <div>
        <h3>Lycée et UFA Robert Schuman</h3>
        <p><?= e(t('Dugny (93) — Formations BTS (SIO SISR/SLAM, CPRP, Maintenance des systèmes), Bac Pro et STI2D.', 'Dugny (93) — BTS (SIO SISR/SLAM, CPRP, Systems Maintenance), Bac Pro and STI2D programs.')) ?></p>
        <p class="land-footer-meta"><?= e(t('Données conservées sur le serveur de l’établissement (initiales uniquement pour les élèves).', 'Data kept on the school server (student initials only).')) ?></p>
    </div>

    <div>
        <h3><?= e(t('Contacts du lycée', 'School contacts')) ?></h3>
        <ul>
            <li><strong><?= e(t('Relations entreprises', 'Company relations')) ?> :</strong> relations@schuman.example</li>
            <li><strong><?= e(t('Secrétariat UFA', 'UFA office')) ?> :</strong> ufa@schuman.example</li>
            <li><strong><?= e(t('Direction', 'Leadership')) ?> :</strong> direction@schuman.example</li>
            <li><a href="/offer"><?= e(t('Formulaire entreprise (sans compte)', 'Company offer form (no account)')) ?></a></li>
        </ul>
    </div>

    <div>
        <h3><?= e(t('Liens rapides', 'Quick links')) ?></h3>
        <ul>
            <li><a href="/"><?= e(t('Accueil', 'Home')) ?></a></li>
            <li><a href="/#features"><?= e(t('Fonctionnalités', 'Features')) ?></a></li>
            <li><a href="/#actors"><?= e(t('4 acteurs & mode d’emploi', '4 actors & how to use')) ?></a></li>
            <li><a href="/#faq"><?= e(t('Questions fréquentes', 'FAQ')) ?></a></li>
            <li><a href="/login"><?= e(t('Se connecter', 'Log in')) ?></a></li>
            <li><a href="/register"><?= e(t('Créer un compte', 'Sign up')) ?></a></li>
        </ul>
    </div>
</footer>
</body>
</html>
