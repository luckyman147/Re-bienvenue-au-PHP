# PLAN.md — Partenaires Schuman

Build plan for an AI coding agent (Antigravity or any other). Read `AGENTS.md` first for the coding rules, then this file. Open `docs/maquettes.html` in a browser: it is the visual source of truth for every screen.

Written 2026-12-03. `schema.sql`, `roles.sql`, `seed.sql` and the "Aujourd'hui" query were run against PostgreSQL 16 in Docker on that date and the page works. Everything in section 5 (migration 002) and after is untested.

---

## 0. How to work from this plan

1. Work **one milestone at a time** (section 9), in order. Do not start M(n+1) before M(n) passes its verification.
2. After each milestone: run `php -l` on every changed file, run the tests, and fix before moving on.
3. Do not invent facts about the school, its numbers, its companies or its people. Demo data stays fictional (`database/seed.sql`).
4. Never write a credential anywhere (code, SQL, docs, commits, logs, chat). See section 8.
5. If something in section 12 (open questions) blocks you, stop and ask the user. Do not guess.
6. Keep each file under 300 lines. No Composer packages. No framework.

---

## 1. Product in brief

**Client:** Lycée et UFA Robert Schuman, Dugny (93). Private school under contract. BTS (CPRP, SIO SISR/SLAM, Maintenance des systèmes), bac pro, STI2D. Apprenticeship runs one week at school, one week in a company.

**Problem (hypothesis from public sources, not confirmed by the school):** the school depends on companies for internships, apprenticeship contracts and apprenticeship tax, but its history with each company lives in mails and files. A company that hosted two interns can go ten months without a call, and an offer can wait unanswered.

**Solution:** a web app. Each company has a file (contacts, history, students hosted, tax paid). The home screen, **Aujourd'hui**, lists each morning who to call, which offer to handle and which reminder to send. Incoming offers are matched with students who still have no company.

**Result wanted:** fewer students without a company on 31 December, more apprenticeship tax collected, companies that feel the school knows them.

**Users and roles (stored in `users.role`):**

| Role value | Who | Can do |
|---|---|---|
| `relations` | Person in charge of company relations | Everything: companies, contacts, interactions, offers, matching, tax campaigns |
| `teacher` | Referent teacher of a BTS | See companies and offers for their program, propose students, add interaction notes |
| `direction` | School head | Read dashboards, view and approve tax campaigns, no editing of company data |

**Company side:** no account. Companies use one public form to submit an offer.

**Challenge constraints (from the national challenge sheet):** site fully developed in PHP from scratch. Deliverable: a demo video plus the code in a zip.

---

## 2. Hard constraints

- PHP 8.4, `declare(strict_types=1);` everywhere, no framework, **no Composer dependency**.
- PostgreSQL through PDO (`pdo_pgsql`), run locally with Docker (`docker-compose.yml`). The app uses the least-privilege role `schuman_app` (see `database/roles.sql`).
- UI text in French, sentence case. Code, identifiers, comments in English.
- Runs with `php -S localhost:8081 -t public` after `docker compose up -d`.
- No real mail sending in the MVP (see M7). No external API calls at runtime.
- Student data: initials only, minimum fields, kept on the school's server.

---

## 3. Current state

Built and checked (`php -l` and `tests/credentials-not-leaked.php` pass):

```
public/index.php                       front controller, currently renders only "Aujourd'hui"
src/Env.php                            reads .env, values stay private
src/Database.php                       PDO connection, never leaks credentials
src/Models/CompanyRepository.php       findSilent(): companies hosting students but silent
src/Views/today.php                    minimal unstyled view
database/schema.sql                    7 tables
database/roles.sql                     least-privilege role, no password in file
database/seed.sql                      4 fictional companies
tests/credentials-not-leaked.php       proves a failed connection leaks nothing
docs/maquettes.html                    plan page and 6 mockup screens (open in a browser)
public/assets/logo-schuman.png         cropped school logo, PNG on a white background
```

Not built: router, auth, layout, CSS, every screen except the minimal "Aujourd'hui", offers, tax, public form, tests for SQL. The query in `CompanyRepository::findSilent()` works on PostgreSQL 16; its first version failed on a type error (`CURRENT_DATE - :param`), fixed with `CAST(:min_days AS integer)`. Keep that cast when adding similar queries.

---

## 4. Architecture

### Request flow
`public/index.php` → bootstrap (autoload, `Env::load`, error settings, session start) → `Router::dispatch(Request)` → controller method → returns `Response` (rendered view, redirect or JSON-free HTML) → emit.

### Target tree
```
public/
  index.php                front controller only
  assets/                  app.css, logo-schuman.png, fonts/ (self-hosted)
src/
  Env.php  Database.php
  Http/        Request.php  Response.php  Router.php
  Security/    Csrf.php  Auth.php  RateLimiter.php  Password.php
  Controllers/ AuthController  TodayController  CompanyController
               OfferController  PublicOfferController  TaxController
  Models/      CompanyRepository  InteractionRepository  ContactRepository
               OfferRepository  StudentRepository  TaxRepository  UserRepository
  Views/       layout.php  partials/  today.php  companies/  offers/  tax/  public/
bin/
  create-user.php          CLI, asks the password on stdin, hashes it
database/
  schema.sql  roles.sql  seed.sql  migrations/002-*.sql
tests/                     plain PHP scripts, one per concern
docs/                      maquettes.html, notes
```

### Conventions
- Namespace `App\`, PSR-4 style, one class per file, autoloader already in `public/index.php` (move it to `src/bootstrap.php`).
- Router: array of `[method, regex, handler, requiredRole|null]`. Path params become typed arguments. Unknown route → 404 page. Wrong role → 403 page.
- Controllers read the request and pick a view. Models run SQL. Views only render and escape with `e()`.
- Pass `PDO` and repositories by constructor. No globals, no static state except `Env`.
- Flash messages in the session (`flash('success', ...)`), shown once by the layout.
- Thresholds as constants in `src/Config.php`: `SILENT_DAYS = 180`, `OFFER_WAIT_DAYS = 3`, `CONTRACT_DEADLINE = '12-31'`.

---

## 5. Data model

`database/schema.sql` already creates: `companies`, `contacts`, `interactions`, `hosted_students`, `tax_payments`, `offers`, `users`. Read it before changing anything.

### Migration `database/migrations/002-core-additions.sql` (to write in M1)

```sql
-- Students who still need a company (initials only).
CREATE TABLE seeking_students (
    id            bigserial PRIMARY KEY,
    initials      text NOT NULL,
    program       text NOT NULL,
    commute_note  text,
    status        text NOT NULL DEFAULT 'seeking'
                  CHECK (status IN ('seeking', 'interview', 'signed')),
    updated_on    date NOT NULL DEFAULT CURRENT_DATE
);

-- A student proposed to a company for an offer.
CREATE TABLE offer_proposals (
    id           bigserial PRIMARY KEY,
    offer_id     bigint NOT NULL REFERENCES offers(id) ON DELETE CASCADE,
    student_id   bigint NOT NULL REFERENCES seeking_students(id) ON DELETE CASCADE,
    proposed_on  date NOT NULL DEFAULT CURRENT_DATE,
    outcome      text NOT NULL DEFAULT 'pending'
                 CHECK (outcome IN ('pending', 'accepted', 'declined')),
    UNIQUE (offer_id, student_id)
);

-- End of hosting, so the 12-month strip can show "student present".
ALTER TABLE hosted_students ADD COLUMN ended_on date;

-- Contact details needed to reply to a public offer.
ALTER TABLE offers
    ADD COLUMN contact_name  text,
    ADD COLUMN contact_email text,
    ADD COLUMN company_name_submitted text;
-- Public submissions may come from an unknown company: company_id becomes optional.
ALTER TABLE offers ALTER COLUMN company_id DROP NOT NULL;

-- Tax campaigns. impact_text is written by the school, never invented by the app.
CREATE TABLE tax_campaigns (
    id            bigserial PRIMARY KEY,
    year          integer NOT NULL,
    scheduled_on  date NOT NULL,
    impact_text   text NOT NULL DEFAULT '',
    approved_by   bigint REFERENCES users(id),
    created_at    timestamptz NOT NULL DEFAULT now()
);
CREATE TABLE tax_campaign_recipients (
    campaign_id  bigint NOT NULL REFERENCES tax_campaigns(id) ON DELETE CASCADE,
    company_id   bigint NOT NULL REFERENCES companies(id) ON DELETE CASCADE,
    sent_on      date,
    PRIMARY KEY (campaign_id, company_id)
);

-- Login throttling.
CREATE TABLE login_attempts (
    id            bigserial PRIMARY KEY,
    ip            inet NOT NULL,
    attempted_at  timestamptz NOT NULL DEFAULT now()
);
CREATE INDEX login_attempts_ip_time_idx ON login_attempts (ip, attempted_at DESC);

GRANT SELECT, INSERT, UPDATE, DELETE ON ALL TABLES IN SCHEMA public TO schuman_app;
GRANT USAGE, SELECT ON ALL SEQUENCES IN SCHEMA public TO schuman_app;
```

No open-tracking and no mail log in the MVP. Whether a company paid is entered by hand in `tax_payments`.

---

## 6. Screens and routes

Each screen has a matching tab in `docs/maquettes.html`. Copy its structure and copy text. Routes marked "public" need no login.

| Route | Method | Role | Mockup tab | Acceptance |
|---|---|---|---|---|
| `/login` | GET, POST | public | Connexion | Wrong credentials give one generic message. 5 failures from one IP in 10 minutes lock that IP for 10 minutes. |
| `/logout` | POST | any | rail | Destroys the session, redirects to `/login`. |
| `/` | GET | any | Aujourd'hui | Shows days left to 31 Dec and the count of `seeking` students. Lists actions from the four rules below, most urgent first. Empty state: "Rien à faire pour l'instant." |
| `/companies` | GET | any | Entreprises | Search by name or city. Filter by sector and program. Silent companies first. Each row shows the 12-month strip. |
| `/companies/new`, `/companies` | GET, POST | relations | Fiche entreprise | Creates a company with validation errors shown per field. |
| `/companies/{id}` | GET | any | Fiche entreprise | Next action, contacts, history timeline, hosted students, tax, programs of interest. |
| `/companies/{id}/interactions` | POST | relations, teacher | Fiche entreprise | Adds a call, mail, visit or note. Redirects back with a flash message. |
| `/companies/{id}/contacts` | POST | relations | Fiche entreprise | Adds a contact. |
| `/offers` | GET | relations, teacher | Élèves et offres | Open offers. Teachers see only their program (see open question 5). |
| `/offers/{id}` | GET | relations, teacher | Élèves et offres | Offer details and `seeking` students of the same program, with commute note and past outcomes. |
| `/offers/{id}/proposals` | POST | relations, teacher | Élèves et offres | Records a proposal. A student cannot be proposed twice to the same offer. |
| `/tax` | GET | relations, direction | Taxe d'apprentissage | Campaign summary, recipients, letter preview. |
| `/tax/campaigns` | POST | relations | Taxe d'apprentissage | Creates a campaign for companies that hosted a student since 2024. |
| `/tax/campaigns/{id}/approve` | POST | direction | Taxe d'apprentissage | Sets `approved_by`. |
| `/tax/campaigns/{id}/letter/{companyId}` | GET | relations, direction | Taxe d'apprentissage | Print-friendly letter. `@media print` hides the app chrome. |
| `/offer` | GET | public | Page pour l'entreprise | Public form. |
| `/offer` | POST | public | Page pour l'entreprise | Validates, stores, redirects to `/offer/merci`. |
| `/export/companies.csv` | GET | relations | none | CSV download, UTF-8 with BOM, quoted. |

### "Aujourd'hui" rules (implement as methods, each returns a list)
1. **Silent company:** hosted at least one student and last interaction older than `SILENT_DAYS` (already in `CompanyRepository::findSilent`).
2. **Offer waiting:** open offer with no proposal and `received_on` older than `OFFER_WAIT_DAYS`.
3. **Tax missing:** company hosted a student since 2024 and has no `tax_payments` row for the current year.
4. **Deadline counter:** `CONTRACT_DEADLINE` of the current year minus today, and the count of `seeking_students` with status `seeking`.

Sort: offer waiting, silent company, tax missing. Each item has one primary button that goes to the right page.

### 12-month strip
For each company, 12 cells (last 12 full months). Per month: `a` if a hosted student was present (`started_on <= month end AND (ended_on IS NULL OR ended_on >= month start)`), else `c` if an interaction occurred (kind other than `tax`), `t` if a tax payment was recorded that year in that month, else empty. One query, grouped in PHP. Legend as in the mockup.

---

## 7. Design system

Source: `docs/maquettes.html` (copy its CSS into `public/assets/app.css`, keep the same tokens).

**Tokens**
```
--blue #0040ff   school blue, taken from the logo
--blue-d #0a2fb8
--wash #eef1fb   very pale blue for bands
--ink #10193d    text
--mute #5b6488
--line #c9d0e6
--signal #e4481b late or silent
--amber #c98600
--ok #17803d
```

**Type:** Barlow Semi Condensed 600/700 for headings, Source Sans 3 for body. Both are open fonts: self-host them in `public/assets/fonts/` instead of calling Google at runtime. Fallbacks: Bahnschrift, Arial Narrow, then system sans.

**Logo:** `public/assets/logo-schuman.png` on white. The left rail has a white block at the top holding the logo. Do not recolor or stretch it. Ask the user for permission before using the logo on a public page (open question 6).

**One memorable thing:** the slanted marker (a small parallelogram echoing the logo's trapezoid) in front of every status, and the 12-month strip.

**Rules to avoid a generic look**
- Sentence case everywhere. No all-caps labels, no eyebrows above headings, no middle-dot meta strings.
- No gradients, no card grids, no soft shadows. Use rules, whitespace and tables.
- Buttons say what they do: "Noter l'appel", "Envoyer l'offre". No arrows in button text.
- Motion: none by default.
- Accessibility: visible `:focus-visible` outline, color never the only signal (statuses always have text), labels tied to inputs, contrast at least 4.5:1, works down to 360 px wide, honors `prefers-reduced-motion`.

---

## 8. Security requirements

Check every item before calling a milestone done.

1. **Credentials only in `.env`** at the project root, outside `public/`. Never in code, SQL, docs, logs, screenshots or commits. `.env` is git-ignored. If a credential is ever exposed, tell the user to rotate it.
2. **Connection errors:** catch `PDOException`, log only the code, throw a generic `RuntimeException`. Never chain the original exception (`Database::connect()` already does this; keep it).
3. `display_errors=0`, `zend.exception_ignore_args=1`. Users see short French messages only.
4. **SQL:** prepared statements only, `ATTR_EMULATE_PREPARES` off. No string-built SQL from input, including `ORDER BY` (use an allow-list).
5. **Output:** every dynamic value goes through `e()` (`htmlspecialchars`, `ENT_QUOTES`, UTF-8). No inline event handlers.
6. **CSRF:** a token in the session, a hidden field in every POST form, checked with `hash_equals`. Reject with 403 otherwise.
7. **Sessions:** `session_regenerate_id(true)` at login, cookie flags `HttpOnly`, `SameSite=Lax`, `Secure` when HTTPS. Idle timeout 2 hours.
8. **Passwords:** `password_hash(PASSWORD_DEFAULT)`, `password_verify`, rehash when needed. Same message for unknown user and wrong password. Create users with `bin/create-user.php`, which reads the password from stdin without echo and never prints it.
9. **Authorization:** every route declares its allowed roles in the router. Check ownership rules (teacher sees only their program) in the model query, not only in the view.
10. **Public form:** length limits, email validation, a honeypot field, a rate limit per IP (5 per hour), and no echo of submitted values in error messages beyond escaped field contents.
11. **Headers:** `Content-Security-Policy: default-src 'self'` (no inline scripts), `X-Content-Type-Options: nosniff`, `Referrer-Policy: same-origin`, `X-Frame-Options: DENY`.
12. **Uploads:** none in the MVP. CSV import is out of scope; if added later, validate type and size and parse with `fgetcsv`.
13. **Personal data:** initials only for students. Contacts' emails and phones are personal data too: mention this in the privacy note and ask the school about a data protection officer (open question 4).
14. `public/` holds nothing but `index.php` and `assets/`. Block dotfiles if served by Apache (`.htaccess`) or Nginx.

---

## 9. Milestones

Each milestone ends with its verification. Keep a short `docs/progress.md` log: milestone, date, what passed, what did not.

### M0. Run the existing slice
- Docker is set up: `docker-compose.yml` starts PostgreSQL 16 on `127.0.0.1:5439` (other projects on this machine already use 5433, 5434 and 8000, so do not reuse them). Passwords come from `.env`, never from a file in the repo.
- Steps: `cp .env.example .env`, replace the two placeholder secrets with random values (`openssl rand -hex 24`), `docker compose up -d`, then `php -S localhost:8081 -t public`.
- On first start Docker runs `schema.sql`, `roles.sql`, `docker/initdb/03-app-password.sh` (sets the app role password from `.env`) and `seed.sql`. To reset: `docker compose down -v`.
- **Verify:** `/` lists Sodimat 93 and Logipack as silent, and not Duval Mécanique or Réseaux Aubervilliers (recent offers). Run `php tests/credentials-not-leaked.php`. Already confirmed on 2026-12-03.
- Apply migration 002 in M1 to the running database with `docker compose exec -T db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB"' < database/migrations/002-core-additions.sql`, and also add it to the compose init list as `05-...` so a fresh volume gets it.

### M1. Core framework
- `src/bootstrap.php`, `Http/Request`, `Response`, `Router`, `Security/Csrf`, `views/layout.php`, error pages 403/404/500, flash helper.
- `database/migrations/002-core-additions.sql` from section 5, run it, update `seed.sql` with fictional `seeking_students`, an open offer, a user placeholder note (users are created by CLI).
- **Verify:** `tests/router.php` (routes match, params typed, 404, 403). `tests/csrf.php` (valid and invalid token).

### M2. Authentication and roles
- `Security/Auth`, `RateLimiter`, `AuthController`, `bin/create-user.php`, login view from the mockup.
- Router enforces roles. Idle timeout.
- **Verify:** `tests/auth.php` (login ok, wrong password gives same message as unknown user, lockout after 5 failures, session id changes at login). Manual: log in as each role and confirm what each can open.

### M3. Layout and design system
- Port the mockup CSS into `public/assets/app.css`. Left rail with the logo, nav items per role, active state, mobile layout (nav on top).
- Self-host fonts.
- **Verify:** open every page at 360 px and 1280 px. Keyboard-only walk through the nav shows focus at each stop. No horizontal page scroll.

### M4. Companies
- List with search, filters, 12-month strip. Company file with next action, contacts, history timeline, hosted students, tax. Create, edit, add interaction, add contact.
- **Verify:** `tests/company-strip.php` for the month computation (edge cases: student started mid-month, no `ended_on`). Manual: create a company, add a call, see it in the history and the strip.

### M5. Aujourd'hui (complete)
- Implement the four rules and the deadline counter. Replace the minimal view with the mockup layout.
- **Verify:** with the seed, the page shows one item per applicable rule. Changing `received_on` or adding an interaction moves items as expected.

### M6. Offers, public form and matching
- Public `/offer` form with honeypot and rate limit. `/offers`, `/offers/{id}` with student list, proposals.
- **Verify:** submit the public form, see the offer in `/offers`, propose two students, confirm a duplicate proposal is refused. Submit 6 times from one IP and confirm the 6th is refused.

### M7. Tax campaign
- `/tax` with campaign creation, recipients list, approval by direction, printable letter. The letter uses real database values (what the company paid, students hosted) and the `impact_text` typed by the school. If `impact_text` is empty, the letter says so and the campaign cannot be approved.
- No mail sending. Provide a "Copier le message" button and a `mailto:` link, and a "Marquer comme envoyé" button that sets `sent_on`.
- **Verify:** create a campaign, try to approve with empty impact text (refused), fill it, approve as direction, open the letter, use the browser print preview.

### M8. Polish and delivery
- CSV export. Empty states for every list. Error states with a fix. French copy review (sentence case, verbs on buttons).
- `README.md` with setup in five commands, no secrets.
- Update `CHANGELOG.md`.
- Deliverable zip: the code, `database/*.sql`, `docs/`, **without** `.env`, `.git`, or any local database dump. Check the zip contents list before sharing.
- **Verify:** unzip into an empty folder on a clean machine or container, follow only the README, reach a working login. Run all tests.

---

## 10. Testing

- Tests are plain PHP scripts in `tests/`, each exiting non-zero on failure and printing `OK: ...` on success. Add `tests/run-all.php` that runs them all.
- SQL tests run against a **separate** database (`schuman_test`) and load `schema.sql`, the migration and `seed.sql` before each run. Never run tests against a database holding real data.
- Always include the existing `tests/credentials-not-leaked.php`.
- Manual checklist at the end of M8: each role, each screen, keyboard, 360 px, print letter.

---

## 11. Demo video (about 3 minutes)

1. Log in as the relations officer. "Aujourd'hui" shows 28 days left and the list of actions.
2. Open a silent company, add a call note, see it in the history and the strip.
3. A company submits an offer on the public form. The offer appears in `/offers`.
4. Open the offer, propose two students.
5. Create the tax campaign, fill the impact text, approve as direction, show the printable letter.
6. Mention: PHP only, PostgreSQL, no framework, no credential in the code.

---

## 12. Open questions (stop and ask the user)

1. How much apprenticeship tax does the school really receive, and what share can it solicit itself (the rest may go through the CFA Cerfal)? The "Taxe" screen assumes the school can solicit companies directly.
2. How many students are without a company in October and November, and who tracks this today? This is the real size of the problem.
3. Does Cerfal already give the school a tracking tool (extranet, bestrecrue)? Avoid duplicating it.
4. May student initials and company contacts be stored here, and who is the school's data protection contact?
5. Teacher visibility: does a teacher see only their own program? How is a teacher linked to a program (no column yet; add `users.program` if confirmed)?
6. Is the school logo allowed on a public page, and does the school have official brand colors beyond the blue taken from the logo?
7. Where will it be hosted, and is there a PostgreSQL server (and TLS) there? Set `DB_SSLMODE=require` if the database is remote.
8. Mail: does the school have an SMTP account it may use? Until then, no sending.

---

## 13. Definition of done

- Every milestone's verification passed and is logged in `docs/progress.md`.
- `php -l` clean on all files, `tests/run-all.php` passes.
- Security checklist (section 8) ticked, with a one-line note per item.
- No credential in any file of the zip (search for the database password, host names and `.env` content before delivery).
- Demo script runs end to end on the seed data.
- `README.md` lets a stranger run the project from an empty folder.
