# Partenaires Schuman

Application web de gestion des relations entreprises pour le Lycée et UFA Robert Schuman (Dugny), développée en PHP 8.4 sans framework ni dépendance Composer, avec PostgreSQL (PDO).

> Les chiffres et les données de démonstration sont fictifs. Le diagnostic du problème ci-dessous est une hypothèse construite à partir de sources publiques : il reste à confirmer avec l'équipe du lycée.

---

## Démo vidéo (60 s)

[▶ Voir la démo de 60 secondes](docs/partenaires-schuman-demo-60s.mp4)

---

## 1. Le problème

Le lycée vit de ses entreprises partenaires : elles accueillent les stagiaires, signent les contrats d'apprentissage (une semaine au lycée, une semaine en entreprise) et reversent la taxe d'apprentissage. Pourtant, l'historique avec chaque entreprise est éparpillé dans des boîtes mail, des tableurs et la mémoire des personnes.

Conséquences concrètes :

- **Des entreprises oubliées.** Une entreprise qui a accueilli deux stagiaires peut rester dix mois sans un appel. Elle se sent inconnue et finit par aller voir ailleurs.
- **Des offres qui attendent.** Une offre de stage ou d'alternance reçue par mail peut rester sans réponse pendant plusieurs jours, voire se perdre.
- **Des élèves sans entreprise.** Les offres et les élèves en recherche ne sont jamais mis en relation de façon systématique. Au 31 décembre, certains contrats ne sont toujours pas signés.
- **Une taxe d'apprentissage suivie à la main.** Qui a versé quoi, qui relancer, qui remercier : tout dépend d'un suivi manuel.
- **Une dépendance aux personnes.** Quand la personne en charge des relations entreprises s'absente ou change de poste, la connaissance part avec elle.

## 2. La solution

Une application web simple, pensée pour être ouverte chaque matin.

### Aujourd'hui : l'écran d'accueil

Chaque matin, l'application répond à une seule question : *que dois-je faire aujourd'hui ?* Elle liste :

- les entreprises qui accueillent des élèves mais qui sont silencieuses depuis trop longtemps (seuil de 180 jours par défaut) ;
- les offres reçues qui attendent une réponse (seuil de 3 jours par défaut) ;
- les relances à envoyer.

### Une fiche par entreprise

Contacts, historique des échanges (appels, mails, visites), élèves accueillis et taxe d'apprentissage versée sont réunis au même endroit, avec une frise sur 12 mois qui montre d'un coup d'œil les périodes de silence.

### Les offres et la mise en relation

- Les entreprises n'ont **pas de compte** : un formulaire public leur permet de déposer une offre.
- Chaque offre est rapprochée des élèves qui n'ont pas encore d'entreprise (filière, trajet). On propose un élève à une entreprise, et on suit la réponse : en attente, acceptée, refusée.
- Seules les **initiales** des élèves sont stockées, avec le minimum de champs.

### La taxe d'apprentissage

Suivi des versements par entreprise, campagnes de relance et lettres de remerciement prêtes à imprimer, avec validation par la direction.

### Rôles et droits

| Rôle | Qui | Peut faire |
|---|---|---|
| `relations` | Responsable des relations entreprises | Tout : entreprises, contacts, échanges, offres, mise en relation, taxe |
| `teacher` | Professeur référent d'une filière | Voir les entreprises et offres de sa filière, proposer des élèves, ajouter des notes |
| `direction` | Direction | Lire les tableaux de bord, consulter et valider les campagnes de taxe |
| `admin` | Administration | Gérer les comptes et promouvoir les nouveaux inscrits |
| `pending` | Nouvel inscrit | Compte en attente de validation, sans accès aux données |

## ## Accès jury : compte administrateur (démonstration)

Pour découvrir l'ensemble des fonctionnalités, un compte administrateur de démonstration est disponible :

- **E-mail** : `iyed@gmail.com`
- **Mot de passe** : `12345678`

Ce compte a tous les droits (gestion des comptes, tableaux de bord, validation des campagnes de taxe). Il contient uniquement des données fictives et sera désactivé après la présentation.
### Sécurité et confidentialité

- Mots de passe hachés, protection CSRF sur tous les formulaires, limitation des tentatives de connexion, expiration des sessions inactives.
- La base est accessée par un rôle PostgreSQL à privilèges minimaux (`schuman_app`).
- Aucun identifiant n'est jamais écrit dans le code ni affiché dans une erreur (testé par `tests/credentials-not-leaked.php`).
- Aucun appel à une API externe à l'exécution. Les données restent sur le serveur du lycée.
- Interface en français et en anglais.

## 3. Le résultat attendu

Ce qui est visé est mesurable. Aucun de ces résultats n'est encore mesuré en conditions réelles.

| Objectif | Indicateur à suivre |
|---|---|
| Moins d'élèves sans entreprise au 31 décembre | Nombre d'élèves au statut « en recherche » à cette date, d'une année sur l'autre |
| Réponse rapide aux offres | Délai moyen entre la réception d'une offre et la première réponse |
| Entreprises mieux suivies | Nombre d'entreprises accueillant des élèves sans échange depuis plus de 180 jours (doit tendre vers zéro) |
| Plus de taxe d'apprentissage collectée | Montant versé et taux de relance transformé en versement |
| Une mémoire qui reste | Un nouveau responsable retrouve tout l'historique dès son premier jour |

## 4. Sur le long terme

**Première année.** L'outil remplace les boîtes mail et les tableurs comme source de vérité. L'équipe prend l'habitude d'ouvrir *Aujourd'hui* chaque matin, et les échanges sont saisis au fil de l'eau.

**Deuxième année et suivantes.** C'est là que la valeur se cumule :

- l'historique de plusieurs rentrées permet de repérer les entreprises fidèles, celles qui se refroidissent et celles qui n'ont jamais répondu ;
- les comparaisons d'une année sur l'autre (élèves placés, délais, taxe) deviennent possibles et alimentent les décisions de la direction ;
- un changement de personnel ne fait plus perdre le réseau du lycée ;
- les professeurs référents s'appuient sur des données partagées plutôt que sur des contacts personnels.

**Pistes d'évolution** (non faites, à valider avec le lycée) :

- envoi réel des mails de relance (l'application n'envoie rien pour l'instant) ;
- tableau de bord de direction avec tendances pluriannuelles ;
- import des entreprises et élèves existants depuis des tableurs ;
- rappels automatiques et notifications.

**Risques à surveiller.** L'outil n'a de valeur que s'il est alimenté : sans saisie régulière, *Aujourd'hui* se vide de sens. Les données personnelles doivent rester minimales. Le diagnostic du problème doit être confirmé auprès du lycée avant d'investir davantage.

---

## Installation rapide (5 commandes)

```bash
cp .env.example .env
# Renseigner DB_PASS et DB_ADMIN_PASS dans .env (ex. openssl rand -hex 24)
docker compose up -d
php bin/create-user.php --email=relations@schuman.example --name="Marie Martin" --role=relations
php -S localhost:8081 -t public
```

Ouvrir `http://localhost:8081`.

Le fichier `.env` contient des mots de passe : il est ignoré par git, ne le publiez jamais.

## Compte administrateur au déploiement

Au déploiement (`docker compose -f docker-compose.prod.yml up -d`), le service `seed-admin` crée automatiquement un compte `admin` à partir de ces variables du fichier `.env` du serveur :

| Variable | Rôle |
| --- | --- |
| `ADMIN_EMAIL` | Identifiant de connexion de l'administrateur |
| `ADMIN_NAME` | Nom affiché |
| `ADMIN_PASSWORD` | Mot de passe (8 caractères minimum) |

Le script est idempotent : si l'e-mail existe déjà, rien n'est modifié. Choisissez un mot de passe fort propre à votre serveur (ex. `openssl rand -hex 12`) et ne le publiez jamais dans le dépôt. Les valeurs de `.env.example` ne sont que des exemples.

## Tests

Créer une base de test isolée `schuman_test` (avec `schema.sql`, `roles.sql`, `migrations/002-core-additions.sql`, `seed.sql`), puis :

```bash
php tests/run-all.php
```

## Documentation

- `PLAN.md` : plan de construction détaillé et modèle de données.
- `AGENTS.md` : règles de code.
- `docs/maquettes.html` : maquettes des écrans.
- `docs/progress.md` : journal d'avancement.
- `docs/deploy-lightsail.md` : déploiement sur AWS Lightsail (Docker, Caddy, HTTPS).
- `docs/deploy-lightsail-operations.md` : vérification, sauvegardes et maintenance sur Lightsail.
- `docs/deploy-render-supabase.md` : déploiement sur Render avec une base Supabase.
