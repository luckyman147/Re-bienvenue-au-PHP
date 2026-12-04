# Changelog

## 0.1.0 — 2026-12-03
- Socle PHP 8.4 sans framework (`Env`, `Database`, `Request`, `Response`, `Router`, `Csrf`, `Auth`, `RateLimiter`).
- Schéma PostgreSQL, rôle moindre privilège `schuman_app`, migration `002-core-additions.sql` et données de démo.
- Écrans complets : Connexion, Aujourd'hui, Entreprises (avec bande 12 mois), Fiche entreprise, Élèves et offres, Page publique `/offer`, Taxe d'apprentissage et courrier imprimable, export CSV.
- Suite de 10 scripts de tests automatisés (`tests/run-all.php`).
