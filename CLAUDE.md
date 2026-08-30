# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this is

RobMenuiserie — marketing site + admin back-office for a carpentry business in Cotonou, Bénin. PHP/Slim 4 app (`robmenuiserie/site` in composer.json), no frontend build step (no Node/npm, no bundler). The public site is a single dynamic page (`/`) plus a `POST /contact` endpoint; everything else lives under `/admin`.

`legacy/` holds the original static HTML site (`index.php`, `includes/header.php`) this was migrated from — kept for reference only, not wired into the app.

## Commands

```bash
composer install                          # install PHP dependencies (no other install step)
php -S localhost:8099 -t public           # run the app locally
php database/migrate.php                  # apply the schema for the configured DB_DRIVER
php database/seed.php [user] [pass]       # seed services/portfolio/testimonials/settings + create admin user
php database/seed.php --force             # re-seed even if services already exist
php -l path/to/file.php                   # syntax-check a single file (no test suite exists)
composer audit                            # check dependencies for known CVEs before deploying
```

There is no automated test suite, linter, or CI config in this repo. Verification is manual: run the built-in server and exercise the flows (see "Verifying changes" below).

## Database: SQLite locally, MySQL in production

`DB_DRIVER` in `.env` switches the driver — `sqlite` (default in the local `.env`, zero setup) or `mysql` (production, matches cheap shared cPanel hosting). Both are supported by the *same* application code, so:

- `database/schema.sql` (MySQL) and `database/schema.sqlite.sql` (SQLite) must be kept in sync when the schema changes — they're not generated from a single source.
- Repository SQL must stay portable between MySQL and SQLite: no `ON DUPLICATE KEY UPDATE` (use `REPLACE INTO`, supported by both), no `NOW() - INTERVAL` (compute the cutoff timestamp in PHP and compare as a string — see `ContactMessageRepository::countRecentByIp()`).
- `src/Database.php` resolves the SQLite file path relative to the project root regardless of CWD — don't assume a relative `DB_SQLITE_PATH` resolves against wherever the script was invoked from.
- `database/migrate.php` applies whichever schema file matches `DB_DRIVER` by splitting the file on `;\n`. Any new multi-statement SQL (e.g. a trigger) must therefore be written on a **single line** ending in the terminating `;` — see the `trg_*_updated_at` triggers in `schema.sqlite.sql` for the pattern.

## Architecture

**Bootstrap**: `public/index.php` is the sole entry point (Apache `.htaccess` in `public/` rewrites everything to it). It calls `App\App::create($basePath)`, which does all wiring in one place: loads `.env`, starts the session, opens the PDO connection, builds every Repository and Controller, registers routes, and registers middleware. There is no DI container — dependencies are constructed and passed explicitly in `src/App.php`.

**Layering**: `Controllers` (public + `Controllers/Admin`) → `Repositories` (one per table, plain PDO with prepared statements, no ORM) → `Database::connection()` (driver-switching PDO singleton). Controllers render via `Slim\Views\Twig`; templates live in `templates/` (`home.twig` + `partials/` for the public page, `admin/` for the back-office, both extending a `layout.twig`).

**Middleware order matters** and is deliberately commented in `src/App.php`. Slim executes middleware LIFO relative to `$app->add()` call order — the *last* `add()` is outermost and its "before" code runs first. Current order (outermost → innermost): `SecurityHeadersMiddleware` (added last on purpose, so headers apply even to error/CSRF-failure responses) → Slim's error middleware → routing middleware → body-parsing middleware → CSRF `Guard` → the Twig-globals closure → route handler. If you add new global middleware, reason about where it needs to sit in that chain rather than appending it at the end by default.

**CSRF**: `slim/csrf` `Guard` is configured with `persistentTokenMode: true` and session-backed storage (must be constructed *after* `session_start()`, see `Database`/`App::startSession()` ordering). Every form-rendering response needs `{{ csrf_name }}`/`{{ csrf_value }}` as hidden inputs named exactly `csrf_name`/`csrf_value` — these are injected as Twig globals per-request by the closure middleware in `App.php`, not passed explicitly by controllers.

**Auth**: session-based (`$_SESSION['admin_id']`), enforced by `AdminAuthMiddleware` attached to the `/admin` route group (not to `/admin/login`). `AdminUserRepository` handles lockout after repeated failed attempts (`failed_attempts`/`locked_until` columns) — login logic must go through it rather than checking passwords ad hoc. New accounts (`AdminUserRepository::create()`) are always flagged `must_change_password = 1`; `ForcePasswordChangeMiddleware` (added to the `/admin` group alongside `AdminAuthMiddleware`) redirects every request to `/admin/change-password` until the flag is cleared, which only happens inside `AdminUserRepository::updatePassword()`. The flag is cached in `$_SESSION['must_change_password']` at login time to avoid a DB read per request — if you add another way to flip `must_change_password` in the DB, remember to also update the session copy or the change won't take effect until next login.

**Image uploads**: `App\Support\ImageUploader` is the only path that should ever write to `public/uploads/portfolio/`. It validates the real MIME type via `finfo`, re-encodes through GD (strips any payload hidden in the file), and generates a random filename — never trust the client-provided filename or extension. `public/uploads/.htaccess` denies execution of script extensions in that directory as defense in depth.

**Settings**: site-wide editable content (phone numbers, email, address, social links, hero stats, brand text) lives in the `site_settings` key/value table via `SettingRepository`, not in `.env` or hardcoded in templates — `Admin\SettingsController::KEYS` is the single source of truth for which keys exist and their defaults. When adding a new editable field, add it there and to `templates/admin/settings/edit.twig`, not just to the template that displays it.

**Portfolio categories**: the fixed category list (`cuisine`, `porte`, `escalier`, `mobilier`, `exterieur`, `objet d'art`) and their display labels live in `App\Support\PortfolioCategories` — both `HomeController` (public filter buttons) and `Admin\PortfolioController` (form dropdown) read from it. Don't duplicate the list elsewhere.

## Verifying changes

No automated tests exist, so changes are verified by running the app and driving the actual flows:

```bash
php database/migrate.php && php database/seed.php admin SomePassword123
php -S localhost:8099 -t public
```

Then check: homepage renders seeded content, `/contact` POST without a valid CSRF pair is rejected (302), a valid submission is stored and rate-limited after repeated attempts, `/admin/*` redirects to `/admin/login` when unauthenticated, and an image upload disguised with a wrong extension (e.g. a `.php` file renamed `.jpg`) is rejected by `ImageUploader` rather than landing in `public/uploads/`.

## Deployment target

Cheap shared Apache/cPanel hosting is the intended production environment (`DB_DRIVER=mysql`, MySQL provisioned via cPanel/phpMyAdmin). `vendor/` is committed-free (gitignored) and expected to be built locally (`composer install`) then uploaded, since shared hosts rarely offer Composer/SSH access. If the host cannot point its document root at `public/`, a bridge `index.php` at the account root that requires `public/index.php` is needed — not yet created, since it depends on the exact hosting layout chosen.
