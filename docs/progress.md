# Progress Log

- **2026-12-03 — M0–M8 implemented:**
  - Docker PostgreSQL 16 (`schuman` + `schuman_test`) initialized with `schema.sql`, `roles.sql`, `002-core-additions.sql`, and `seed.sql`.
  - Core framework (`Env`, `Database`, `Request`, `Response`, `Router`, `Csrf`), authentication (`Auth`, `RateLimiter`, `Password`, `bin/create-user.php`), design system (`public/assets/app.css`), and all controllers/models/views implemented.
  - All 10 test suites (`tests/run-all.php`) and `php -l` syntax checks passed.
