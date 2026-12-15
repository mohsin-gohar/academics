# 03 — Architecture and Application Separation

## Structure

| | Application A — root PHP | Application B — Laravel ERP |
|---|---|---|
| Location | repository root | `laravel/` |
| Entry point | `index.php`, module pages | `laravel/public/index.php` |
| Framework | Procedural/modular PHP 8.2, PDO | Laravel 12 (`laravel/framework ^12.0`), Eloquent |
| Database config | root `.env` / `config/db.php` | `laravel/.env` / `laravel/config/database.php` |
| Expected DB | `edusphere_standalone` | `edusphere_erp` |
| Sessions | Database session handler (`app_sessions`) | Laravel `database` session driver |
| Auth | Custom session + bcrypt + `session_version` | Laravel guard + `EnforceSession` middleware |
| Tests | `tests/run_tests.php` (264) | `laravel/phpunit.xml` (155) |

## Acceptance checks

1. **Both applications operate independently — PARTIALLY VERIFIED.**
   Root tests run without Laravel; Laravel PHPUnit runs on SQLite without the root app.
   Root migrations applied independently (18 SQL migrations, 56 tables). Laravel
   migrations applied independently (30 migrations, 64 tables on a throwaway MySQL DB).
2. **Database connections cannot accidentally cross — VERIFIED (code level).**
   Each app has its own `.env` and connection layer. Root `config/db.php` never reads
   Laravel config; Laravel uses its own `DB_*` variables. Local values differ
   (`edusphere` root vs `laravel_migrate_test` Laravel), which is configuration drift
   but evidence of separation.
3. **Auth/sessions not unintentionally shared — VERIFIED.**
   Separate session storage and cookie namespaces by host/path; no shared session table.
4. **Separate deployment requirements documented — PARTIALLY VERIFIED.**
   `docs/production/HOSTINGER_DEPLOYMENT.md` separates them, but the root deploy
   procedure copies the whole repository (see finding below).
5. **Shared repository configuration does not break either app — PARTIALLY VERIFIED.**
   Root `.htaccess` blocks Laravel internals while `laravel/public/.htaccess` handles
   Laravel routing. No conflict found in configuration review.
6. **Independent install/testability — VERIFIED for tests; PARTIAL for install docs.**
   Root app has no Composer requirement; Laravel has `composer.json`/`composer.lock`.

## Confirmed finding

**HIGH — cross-application deployment contamination.**
`.github/workflows/deploy.yml` (`web-deploy` job, FTP-Deploy-Action) uploads the
checkout to `htdocs/` with exclusions for tests, `.env*`, markdown, SQL dumps, scratch,
etc., but **no `laravel/**` exclusion**. The root Hostinger procedure
(`docs/production/HOSTINGER_DEPLOYMENT.md`, root section step 1) likewise says to copy
all files except a short list that does not include `laravel/`.
Impact: the root app's deployment publishes the Laravel source tree (routes, config,
models, views, public entry point) under the same web root. The Laravel `.env` and
`vendor/` are excluded, so it is a broken half-deployment rather than a working second
app; error pages may disclose filesystem paths, and it violates the stated separation rule.
Correction: add `**/laravel/**` to the FTP exclusions and to the root deployment copy
list (or deploy each app from its own workflow/artifact).

## Notes

- Root `.htaccess` blocks `laravel/(app|bootstrap/cache|config|database|node_modules|resources|routes|storage|tests|vendor)`, which mitigates exposure when deployed under one webroot, but does not make the mixed deployment correct.
- `laravel/.env` in the working tree points to `laravel_migrate_test` on port 3306, not `edusphere_erp`. It is gitignored; production must set `DB_DATABASE=edusphere_erp`.
