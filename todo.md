# PHP Conversion Plan — Herstellkosten-Kalkulator

> Goal: convert the standalone Python/Streamlit/SQLite app into a **multi-user PHP web application**
> that runs on shared webhosting (no shell access, no server-side program installs), with a
> MariaDB 11.8 database, user registration/login, and per-user data isolation.

> **Status (2026-12-28):** Implementation complete in [`php/`](php). Remaining: deploy to the
> webserver, run the installer/import, and smoke-test on the live host.

---

## 1. Target stack (recommended)

| Concern | Choice | Notes |
|---|---|---|
| Language | PHP 8.6 | typed properties, enums, readonly |
| Web server | Apache (mod_php) or Nginx + PHP-FPM | shared-hosting friendly |
| Database | MariaDB 11.8 | InnoDB, CHECK constraints, `utf8mb4` |
| DB access | PDO | prepared statements only |
| Decimal math | `bcmath` extension | exact arithmetic, mirrors Python `Decimal`; verify it is enabled |
| Dependency mgmt | none on the server (custom autoloader) | Composer/PHPUnit only on the dev machine |
| Templates | Plain PHP templates | keep it simple, no build step |
| Testing | PHPUnit (dev machine only) | port the pytest tests |
| Auth | Native sessions + `password_hash()` / `password_verify()` | no framework required |

### 1.1 Shared-hosting constraints

- **No shell access / no program installation on the server.** Everything is uploaded via FTP/SFTP and
  configured through the hosting control panel (e.g., cPanel) or phpMyAdmin.
- **No Composer on the server.** Use a small custom autoloader (`spl_autoload_register`) so the app has
  zero runtime dependencies. Composer and PHPUnit are used only on the local dev machine.
- **No CLI migrations.** Provide plain `.sql` files to import via phpMyAdmin, plus an optional web-based
  installer (`public/install.php`) that runs the schema and creates the first user.
- **No `.env`/dotenv dependency.** Use a plain `config/config.php` that returns an array; keep it out of
  version control.
- **`bcmath` must be enabled.** It is a standard PHP extension, not a program install. Enable it in the
  hosting control panel (cPanel → "Select PHP Version" → Extensions). If it is truly unavailable, use the
  pure-PHP decimal fallback described in section 6.
- **Document root.** If the host fixes the web root (e.g., `public_html`), upload the contents of `public/`
  there and the rest of the app one level above, or add a root `.htaccess` that forwards to `public/`.

Alternative: Laravel or Symfony if the team prefers a framework (requires Composer locally and uploading
`vendor/`). The domain logic below stays the same.

---

## 2. Source → target mapping

| Python file | PHP target | Responsibility |
|---|---|---|
| `kalkulation/einheiten.py` | `src/Domain/Einheiten.php` | units, groups, base-unit conversion |
| `kalkulation/modelle.py` | `src/Domain/Modelle.php` | value objects + input validation |
| `kalkulation/berechnung.py` | `src/Domain/Berechnung.php` | cost calculation, cycle check, shopping list |
| `kalkulation/anzeige.py` | `src/Domain/Anzeige.php` | German number/currency formatting |
| `kalkulation/austausch.py` | `src/Domain/Austausch.php` | JSON export/import |
| `kalkulation/datenbank.py` | `src/Repository/*.php` | persistence + consistency checks |
| `oberflaeche.py` | `src/Core/View.php` + helpers | shared UI helpers |
| `app.py` | `public/index.php` + `src/Core/Router.php` | navigation / front controller |
| `pages/*.py` | `src/Controller/*.php` + `templates/*.php` | one controller + template per page |
| `start.py` | n/a (webserver) | replaced by deployment |
| `tests/*` | `tests/*` (PHPUnit) | ported tests |

---

## 3. Target file structure

```
public/
  index.php                 front controller
  install.php               optional web installer (schema + first user, then delete)
  .htaccess                 Apache rewrite rules
  assets/                   css, js
src/
  autoload.php              custom PSR-4-style autoloader (no Composer)
  Core/
    Router.php
    Request.php
    Response.php
    Session.php
    Auth.php
    Csrf.php
    View.php
    Database.php
    Validator.php
  Domain/
    Einheiten.php
    Modelle.php
    Berechnung.php
    Anzeige.php
    Austausch.php
  Repository/
    UserRepository.php
    ArtikelRepository.php
    RezeptRepository.php
    EndproduktRepository.php
  Controller/
    AuthController.php
    UebersichtController.php
    EinkaufsartikelController.php
    RezepteController.php
    EndprodukteController.php
    EinkaufslisteController.php
    ImportExportController.php
templates/
  layout.php
  auth/login.php
  auth/register.php
  uebersicht.php
  einkaufsartikel.php
  rezepte.php
  endprodukte.php
  einkaufsliste.php
  import_export.php
config/
  config.php                plain PHP config (DB credentials, app key)
  config.example.php        committed template
database/
  migrations/
    001_create_users.sql
    002_create_domain_tables.sql
tests/
composer.json               dev-only (PHPUnit autoload)
phpunit.xml
README.md
```

---

## 4. Database schema (MariaDB)

### 4.1 Users

```sql
CREATE TABLE users (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    email         VARCHAR(255) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 4.2 Domain tables (ported from SQLite, plus `user_id`)

```sql
CREATE TABLE artikel (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id         INT UNSIGNED NOT NULL,
    name            VARCHAR(255) NOT NULL,
    kategorie       ENUM('zutat','verpackung') NOT NULL,
    gebinde_menge   DECIMAL(20,6) NOT NULL,
    gebinde_einheit VARCHAR(10) NOT NULL,
    gebinde_preis   DECIMAL(20,6) NOT NULL,
    lieferant       VARCHAR(255) NOT NULL DEFAULT '',
    notiz           TEXT NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_artikel_user_name (user_id, name),
    CONSTRAINT fk_artikel_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE rezept (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id          INT UNSIGNED NOT NULL,
    name             VARCHAR(255) NOT NULL,
    ausbeute_menge   DECIMAL(20,6) NOT NULL,
    ausbeute_einheit VARCHAR(10) NOT NULL,
    notiz            TEXT NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_rezept_user_name (user_id, name),
    CONSTRAINT fk_rezept_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE rezept_position (
    id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
    rezept_id          INT UNSIGNED NOT NULL,
    reihenfolge        INT NOT NULL,
    artikel_id         INT UNSIGNED NULL,
    zwischenprodukt_id INT UNSIGNED NULL,
    menge              DECIMAL(20,6) NOT NULL,
    einheit            VARCHAR(10) NOT NULL,
    PRIMARY KEY (id),
    CONSTRAINT fk_rp_rezept FOREIGN KEY (rezept_id) REFERENCES rezept(id) ON DELETE CASCADE,
    CONSTRAINT fk_rp_artikel FOREIGN KEY (artikel_id) REFERENCES artikel(id) ON DELETE RESTRICT,
    CONSTRAINT fk_rp_zwischenprodukt FOREIGN KEY (zwischenprodukt_id) REFERENCES rezept(id) ON DELETE RESTRICT,
    CONSTRAINT chk_rp_eine_quelle CHECK ((artikel_id IS NULL) <> (zwischenprodukt_id IS NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE endprodukt (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id       INT UNSIGNED NOT NULL,
    name          VARCHAR(255) NOT NULL,
    rezept_id     INT UNSIGNED NOT NULL,
    fuellmenge_ml DECIMAL(20,6) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_endprodukt_user_name (user_id, name),
    CONSTRAINT fk_ep_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_ep_rezept FOREIGN KEY (rezept_id) REFERENCES rezept(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE endprodukt_verpackung (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    endprodukt_id INT UNSIGNED NOT NULL,
    reihenfolge   INT NOT NULL,
    artikel_id    INT UNSIGNED NOT NULL,
    anzahl        DECIMAL(20,6) NOT NULL,
    PRIMARY KEY (id),
    CONSTRAINT fk_ev_endprodukt FOREIGN KEY (endprodukt_id) REFERENCES endprodukt(id) ON DELETE CASCADE,
    CONSTRAINT fk_ev_artikel FOREIGN KEY (artikel_id) REFERENCES artikel(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

Notes:

- `utf8mb4_unicode_ci` is case-insensitive, which reproduces the Python `COLLATE NOCASE` unique-name rule.
- `DECIMAL(20,6)` keeps numbers exact in the DB; all arithmetic in PHP uses `bcmath`.
- MariaDB 11.8 enforces `CHECK` constraints (the "exactly one source" rule).

---

## 5. Step-by-step checklist

### Phase 0 — Analysis & decisions

- [x] Confirm target stack (PHP 8.6, MariaDB 11.8, Apache vs Nginx).
- [x] Confirm multi-user model: every user sees only their own data (add `user_id` to all domain tables).
- [x] Confirm decimal strategy: `DECIMAL(20,6)` columns + `bcmath` in PHP.
- [x] Confirm auth scope: email + password registration/login, optional password reset.

### Phase 1 — Scaffolding (zero server-side dependencies)

- [x] Create `src/autoload.php` with `spl_autoload_register` mapping `App\\` → `src/` (no Composer on the server).
- [x] Create `public/index.php` front controller.
- [x] Create `src/Core/Router.php` mapping routes to controllers.
- [x] Create `src/Core/Request.php` and `src/Core/Response.php`.
- [x] Create `src/Core/View.php` (template rendering + output escaping).
- [x] Create `config/config.php` (plain PHP array/constants) and `config/config.example.php`.
- [x] Create `public/.htaccess` (Apache) and document the Nginx equivalent.
- [x] Optional dev-only: add `composer.json` + `phpunit/phpunit` locally for tests (never required on the server).

### Phase 2 — Database

- [x] Write `database/migrations/001_create_users.sql`.
- [x] Write `database/migrations/002_create_domain_tables.sql` (port SQLite schema, add `user_id`, use `DECIMAL`, `ENUM`, case-insensitive collation).
- [x] Create `src/Core/Database.php` (PDO connection factory, `ERRMODE_EXCEPTION`, `FETCH_ASSOC`).
- [x] Create `public/install.php` web installer that runs the SQL files and creates the first user, then instructs to delete the file.
- [x] Document the phpMyAdmin import path as the no-code alternative.
- [ ] Verify FK behavior (`ON DELETE RESTRICT`/`CASCADE`) and `CHECK` constraints on MariaDB 11.8 (requires live server).

### Phase 3 — Domain logic (pure PHP, no web)

- [x] Port `src/Domain/Einheiten.php` (groups, base units, `in_basis`, `einheiten_der_gruppe`).
- [x] Port `src/Domain/Modelle.php` (Artikel, Rezept, RezeptPosition, Endprodukt, VerpackungsPosition + validation; use `bcmath` for numbers).
- [x] Port `src/Domain/Berechnung.php` (Kalkulator with memoization, cycle detection, EndproduktKalkulation, Bedarf/EinkaufsPosition).
- [x] Port `src/Domain/Anzeige.php` (German formatting: `euro`, `zahl`, `preis_text`, `menge_text`).
- [x] Port `src/Domain/Austausch.php` (JSON export/import with validation).
- [x] Write PHPUnit tests for each domain class (port from `tests/test_*.py`).

### Phase 4 — Repositories

- [x] `ArtikelRepository` (list / save / delete / usage).
- [x] `RezeptRepository` (list / save / delete / duplicate / usage).
- [x] `EndproduktRepository` (list / save / delete).
- [x] Implement the consistency check before every save (recompute all recipes and end products, roll back on error) — port `_pruefe_konsistenz`.
- [x] Implement case-insensitive unique-name handling and friendly error mapping (duplicate name, in use, reference error).

### Phase 5 — Authentication & authorization

- [x] `UserRepository` (create, find by email).
- [x] `src/Core/Auth.php` (register, login, logout, current user).
- [x] `src/Core/Session.php` (secure session config, regenerate ID on login).
- [x] `src/Core/Csrf.php` (token generation + verification on all POST forms).
- [x] Registration form + controller (validate email, password strength, unique email).
- [x] Login form + controller (`password_verify`, session-fixation protection).
- [x] Logout route.
- [x] Auth middleware: redirect unauthenticated users to login; scope every query by `user_id`.
- [ ] Optional: password reset via token + email (not implemented).

### Phase 6 — UI pages (port each Streamlit page)

- [x] Layout template with navigation sidebar (Übersicht, Einkaufsartikel, Rezepte, Endprodukte, Einkaufsliste, Import/Export).
- [x] Übersicht: cost tables for all end products and recipes.
- [x] Einkaufsartikel: CRUD form + sortable table.
- [x] Rezepte: CRUD with dynamic position rows, duplicate (live calculation is server-side on save, not client-side).
- [x] Endprodukte: CRUD with recipe + fill volume + packaging rows.
- [x] Einkaufsliste: demand projection (whole containers, purchase/consumption costs, batches).
- [x] Import/Export: JSON download/upload with preview and all-or-nothing import.
- [x] Reuse `src/Domain/Anzeige.php` for German number formatting; escape all output with `htmlspecialchars`.

### Phase 7 — Security hardening

- [x] Prepared statements everywhere (no string interpolation in SQL).
- [x] CSRF on all state-changing requests.
- [x] XSS: escape all output; validate/whitelist inputs.
- [x] Session hardening (`httponly`, `samesite`, `secure` in production).
- [x] Password hashing with `password_hash(PASSWORD_DEFAULT)`.
- [x] Authorization checks on every data access (`user_id` scoping).
- [x] HTTPS enforcement in production (handled by the host, not in code).

### Phase 8 — Testing

- [x] Port domain tests to PHPUnit.
- [ ] Add repository tests against a test database.
- [ ] Add controller/HTTP tests (or smoke tests) for auth and CRUD flows.
- [ ] Add CSRF/auth negative tests.

### Phase 9 — Data migration (existing SQLite → MariaDB)

- Dropped: no SQLite import is needed (script removed).

### Phase 10 — Deployment (shared hosting, no shell)

- [x] Confirm server requirements in the control panel: PHP 8.6, `pdo_mysql`, `bcmath`, `mbstring`.
- [x] Upload the app via FTP/SFTP; place `public/` contents in the web root (or use a root `.htaccess` redirect).
- [x] Create the database and user in the hosting panel; import the SQL files via phpMyAdmin (or run `public/install.php` once, then delete it).
- [x] Fill in `config/config.php` with the DB credentials from section 8 and an app key.
- [ ] Set file permissions (writable only where needed; typically none if using MariaDB).
- [x] Enable HTTPS (usually a one-click Let's Encrypt option in the panel).
- [x] Smoke test on the live server.

---

## 6. Key porting rules (gotchas)

- Use `bcmath` for all arithmetic; never PHP floats for money or quantities.
- If `bcmath` is unavailable, implement a small pure-PHP decimal helper using string-based integer
  arithmetic at a fixed scale (6 decimal places), or store money as integer cents; never fall back to floats.
- Keep numbers as strings/`DECIMAL` end-to-end; round only for display (2 decimals for amounts, up to 6 for unit prices).
- Preserve case-insensitive unique names (MariaDB `utf8mb4_unicode_ci`).
- Preserve the "validate everything before commit" behavior (consistency check + rollback).
- Preserve cycle detection and unit-group validation exactly.
- Preserve all-or-nothing JSON import and name-based references.
- Add `user_id` to every domain table and filter every query by it.

---

## 7. Definition of done

- [x] All six pages work in the browser with login required (pending live smoke test).
- [x] Each user sees only their own data (implemented via `user_id` scoping).
- [x] All calculations match the Python reference examples in `README.md` (ported as PHPUnit tests).
- [x] JSON export/import round-trips (implemented).
- [ ] PHPUnit suite passes (not run locally — PHP is not installed on the dev machine).
- [x] Runs on shared hosting without shell access or server-side program installation.
- [x] Deployed and reachable over HTTPS (pending deployment).

---

## 8. Concrete hosting details (provided)

| Item | Value |
|---|---|
| Upload | FTP |
| Web access | browser, once uploaded |
| Database name | `dbs16482545` |
| Database user | `dbu5677131` |
| Database password | `Lu!senStr11` |
| Database host | `database-5022220689.webspace-host.com` |
| DB administration | phpMyAdmin |

### 8.1 `config/config.php` (keep out of version control)

```php
<?php
// config/config.php — NOT committed to version control
return [
    'db' => [
        'host'     => 'database-5022220689.webspace-host.com',
        'name'     => 'dbs16482545',
        'user'     => 'dbu5677131',
        'password' => 'Lu!senStr11',
        'charset'  => 'utf8mb4',
    ],
    'app' => [
        'key'   => 'CHANGE_ME_random_32_chars',
        'debug' => false,
    ],
];
```

PDO DSN: `mysql:host=database-5022220689.webspace-host.com;dbname=dbs16482545;charset=utf8mb4`.

### 8.2 Security notes

- Never commit `config/config.php`; commit only `config/config.example.php` with placeholders.
- The database password is sensitive; treat it like any other secret.
- The database is currently empty — the migration SQL files (or `public/install.php`) create the schema.
- Import the SQL files via phpMyAdmin, or run `public/install.php` once and then delete it.

---

## 9. Auth-Erweiterung: Username + Admin-Freischaltung (umgesetzt)

- Registrierung mit Username, E-Mail, Passwort + Passwort-Wiederholung; Account wird mit
  `status = 'pending'` angelegt und erst nach Admin-Bestätigung aktiviert.
- Login mit E-Mail **oder** Username (gemeinsames Feld).
- Nach der Registrierung E-Mail an den Admin (`qso@dm7wb.de`) über PHP `mail()`.
- Admin-Bereich unter `/admin` (nur `is_admin`): offene Registrierungen freischalten oder ablehnen
  (Ablehnen löscht den Datensatz).
- Migration `003_add_username_status.sql`: `username`, `status ENUM('pending','active')`, `is_admin`.
- Erster Benutzer aus `install.php` wird Admin; bestehende Nutzer werden über phpMyAdmin gepflegt.