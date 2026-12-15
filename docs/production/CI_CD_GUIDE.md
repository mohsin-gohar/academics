# CI/CD Guide — Academics School Management System

All workflows are in `.github/workflows/`. Nothing is deployed automatically to a
production host without owner approval of the branch and target.

## Workflows

### 1. `deploy.yml` — root PHP quality + FTP deploy (InfinityFree target)

Runs on push/PR to `main`/`master` and manual dispatch.

Quality job:
1. MySQL 8 service.
2. Sensitive-artifact guards (debug `.txt`, `config/db_test.php`, `scratch/`, plaintext lab passwords).
3. `security_invite_regression.php` (no DB needed).
4. Root migrations + legacy-schema upgrade verification.
5. PHP syntax check (all files).
6. **Deployment separation check:** `php scripts/deploy_manifest.php root --verify`.
7. Root test suite (300 checks), payment concurrency test.
8. PHP server + portal smoke pages + browser smoke + Playwright (6 roles).

Deploy job (push to `main` only):
1. Checkout.
2. **Domain guard:** requires the `APP_DOMAIN` repository variable; renders sitemap/robots/llms.txt and runs `--check`, refusing to deploy unresolved placeholders.
3. FTP sync with exclusions (`laravel/`, `scripts/`, `docs/`, `tests/`, `.env*`, dumps, markdown, dev storage scripts, …).

### 2. `laravel.yml` — Laravel ERP quality

Runs on push/PR to `main`/`master` and manual dispatch.

1. Guard against tracked `.env`/logs in `laravel/`.
2. PHP 8.2 with `pdo_sqlite`.
3. `composer install`, `composer validate --strict`, `composer audit --no-dev`.
4. PHP syntax check of `app config database routes tests`.
5. PHPUnit on SQLite in-memory (163 tests).
6. Node 22, `npm ci`, `npm audit --audit-level=high`, `npm run build`.
7. `php ../scripts/deploy_manifest.php laravel --verify`.

A second manual-only job (`laravel-build`) runs a production build dry-run with a MySQL
service: `composer install --no-dev`, config/route/view cache, and `php artisan migrate`.

### 3. `laravel-package.yml` — separate Laravel deployment package (artifact only)

Manual dispatch. Builds `composer install --no-dev`, `npm ci`, `npm run build`, verifies
the manifest, stages a Laravel-only directory and uploads `laravel-deploy.tar.gz` as an
artifact. It **never uploads to a server**, cannot overwrite the root application, and the
root deployment cannot overwrite it.

## Deployment

### Root PHP
- FTP via `SamKirkland/FTP-Deploy-Action` to InfinityFree (`htdocs/`), or the Hostinger
  procedure in `docs/production/HOSTINGER_DEPLOYMENT.md`.
- The FTP exclusion list includes `**/laravel/**`; the manifest check enforces the same rule independently.

### Laravel ERP
- Build/download the `laravel-deploy` artifact, extract outside the root webroot, and point
  the (sub)domain document root at `laravel/public`.
- Install `vendor/` (already included in the artifact) and configure `.env`, then run
  `php artisan migrate --force` and the production caches.

## Security

- `.env*`, tests, SQL dumps and dev scripts are excluded from deployments.
- `laravel/` is excluded from the root deployment.
- CI guards prevent re-tracking debug output and plaintext lab credentials.
- FTP credentials are GitHub Actions secrets; nothing is stored in the repository.

## Dependency auditing

- `composer audit --no-dev` runs in Laravel CI (currently: no advisories).
- `npm audit --audit-level=high` runs in Laravel CI with the committed `package-lock.json`
  (currently: 0 vulnerabilities).
- Root PHP has no Composer/npm dependency manifest of its own (Playwright is installed ad hoc in CI).

## Not implemented

- Hostinger FTP target selection (owner decision; currently InfinityFree).
- Any automatic deployment of the Laravel ERP (artifact + owner upload only).
- Branch protection rules (repository settings, not in code).
