# Partenaires Schuman

Application web de gestion des relations entreprises pour le Lycée et UFA Robert Schuman (Dugny), développée en PHP 8.4 sans framework ni dépendance Composer, avec PostgreSQL (PDO).

## Installation rapide (5 commandes)

```bash
cp .env.example .env
# Renseigner DB_PASS et DB_ADMIN_PASS dans .env (ex. openssl rand -hex 24)
docker compose up -d
php bin/create-user.php --email=relations@schuman.example --name="Marie Martin" --role=relations
php -S localhost:8081 -t public
```

Ouvrir `http://localhost:8081`.

## Tests

Créer une base de test isolée `schuman_test` (avec `schema.sql`, `roles.sql`, `migrations/002-core-additions.sql`, `seed.sql`), puis :

```bash
php tests/run-all.php
```
