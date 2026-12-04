# Déploiement sur Render + Supabase

Render exécute l'application PHP dans un conteneur Docker. Supabase héberge PostgreSQL.
Render fournit la configuration par variables d'environnement : l'image ne contient
volontairement aucun fichier `.env` (`.dockerignore` l'exclut).

## 1. Préparer la base Supabase

1. Créer un projet Supabase, puis noter le **mot de passe de la base**
   (Project Settings → Database). Ce n'est ni la clé `anon`, ni la clé `service_role`.
2. Dans **SQL Editor**, exécuter les fichiers dans cet ordre :
   - `database/schema.sql`
   - `database/roles.sql`
   - `database/migrations/002-core-additions.sql`
   - `database/migrations/003-rbac-roles.sql`
3. Définir le mot de passe du rôle applicatif, dans le SQL Editor (jamais dans un fichier) :

   ```sql
   ALTER ROLE schuman_app WITH LOGIN PASSWORD 'remplacer-par-un-mot-de-passe-fort';
   ```

   `roles.sql` crée `schuman_app` sans mot de passe. Sans cette étape, la connexion
   échoue avec le code `28P01`.

   Pour une démonstration, exécuter aussi `database/seed.sql` après
   `002-core-additions.sql`. Les données sont fictives.
4. Vérifier que `schuman_app` n'a que `SELECT`, `INSERT`, `UPDATE` et `DELETE`.
   C'est ce que fait `roles.sql`, qui révoque aussi l'accès public au schéma `public`.
   Cette révocation est importante : sans elle, les tables seraient exposées par
   l'API REST auto-générée de Supabase.

Le plan gratuit met un projet en pause après une période d'inactivité : la première
requête peut échouer jusqu'à la reprise du projet.

## 2. Configurer la connexion

Dans le dashboard Supabase : **Connect** → **Session pooler** (port 5432).

Ne pas utiliser « Direct connection » : elle est en IPv6 et Render est IPv4 uniquement.
Ne pas utiliser le « Transaction pooler » (port 6543) : il ne supporte pas les requêtes
préparées, que PDO utilise ici.

### Option A — une seule URL (recommandé)

Copier la chaîne « Session pooler » et la placer dans `DATABASE_URL` :

```
DATABASE_URL=postgresql://schuman_app.<project-ref>:<mot-de-passe-du-role>@aws-0-<region>.pooler.supabase.com:5432/postgres?sslmode=require
```

Le mot de passe est celui du rôle `schuman_app` défini à l'étape 1, pas la clé API
Supabase ni le mot de passe du rôle `postgres`. Si le mot de passe contient `@`, `:`,
`/`, `?`, `#` ou `%`, il faut l'encoder dans l'URL (`@` devient `%40`, par exemple).

Quand `DATABASE_URL` est définie, elle est prioritaire sur les variables `DB_*`.

### Option B — variables séparées

| Variable | Valeur |
|---|---|
| `DB_HOST` | hôte du Session pooler, par exemple `aws-0-eu-west-3.pooler.supabase.com` |
| `DB_PORT` | `5432` |
| `DB_NAME` | `postgres` |
| `DB_USER` | `schuman_app.<project-ref>` (ou `postgres.<project-ref>`) |
| `DB_PASS` | mot de passe du rôle choisi |
| `DB_SSLMODE` | `require` |

Le pooler partagé accepte un rôle personnalisé sous la forme `<role>.<project-ref>`.
Avec seulement `schuman_app`, la connexion renvoie
`(ENOTFOUND) tenant/user ... not found`.

## 3. Configurer le service Render

1. **New** → **Web Service**, choisir le dépôt Git.
2. Language : **Docker**. Dockerfile : `./Dockerfile`. Aucune commande de build.
3. Health check path : `/login`.
4. Ajouter dans **Environment** soit `DATABASE_URL` (option A), soit les variables
   `DB_*` (option B), plus `TRUST_PROXY_HEADERS=1`. Cette dernière fait lire l'IP
   réelle du client dans les en-têtes de Render afin que la limitation des tentatives
   de connexion reste par visiteur au lieu d'être partagée par le proxy.
5. Ne pas définir `PORT` : Render l'injecte et le `Dockerfile` l'utilise déjà.
6. Déployer. L'application se connecte à Supabase à chaque requête, y compris pour
   afficher la page de connexion.

## 4. Créer le premier compte

Le seed ne contient aucun utilisateur. Depuis le **Shell Render** du service
(les variables d'environnement y sont déjà définies) :

```bash
php bin/create-user.php --email=admin@example.org --name="Admin" --role=admin
```

Ou en local, dans un terminal PowerShell, en renseignant les mêmes variables que
Render puis en les supprimant après usage. `DATABASE_URL` est prioritaire : si le
`.env` local en contient une, retirer cette ligne ou utiliser la même URL ici.

```powershell
$env:DB_HOST = "aws-0-<region>.pooler.supabase.com"
$env:DB_PORT = "5432"
$env:DB_NAME = "postgres"
$env:DB_USER = "schuman_app.<project-ref>"
$env:DB_PASS = Read-Host "Mot de passe Supabase"
$env:DB_SSLMODE = "require"
php bin/create-user.php --email=admin@example.org --name="Admin" --role=admin
Remove-Item Env:DB_HOST, Env:DB_PORT, Env:DB_NAME, Env:DB_USER, Env:DB_PASS, Env:DB_SSLMODE
```

Rôles disponibles : `pending`, `relations`, `teacher`, `direction`, `admin`.

## 5. Diagnostiquer une erreur 500

Ouvrir **Logs** dans le dashboard Render. L'application y écrit deux lignes utiles :

- `Unhandled error: ...`
- `Database connection failed with SQLSTATE code: ...`

Aucun mot de passe ni nom d'utilisateur n'est écrit dans les logs.

| Message dans les logs | Cause probable |
|---|---|
| `Missing required configuration key: DB_USER` | variable absente ou mal orthographiée dans Render |
| `Invalid DATABASE_URL.` | URL incomplète, ou mot de passe non encodé (`@`, `#`, `?`…) |
| `could not translate host name` | « Direct connection » IPv6, ou hôte du pooler recopié de travers |
| `tenant/user ... not found` | `DB_USER` sans le suffixe `.<project-ref>` |
| `SQLSTATE code: 28P01` | mauvais mot de passe, ou rôle sans mot de passe défini |
| `SQLSTATE code: 08006` | SSL désactivé : mettre `DB_SSLMODE=require` |
| `SQLSTATE code: 42P01` | schéma non chargé : rejouer les fichiers SQL de l'étape 1 |
| `SQLSTATE code: 42501` | droits manquants : rejouer `database/roles.sql` |

Après un changement de variable d'environnement, Render doit redéployer le service.
Les sessions PHP sont stockées sur le disque éphémère du conteneur : un redéploiement
ou une mise en veille du service déconnecte les utilisateurs.
