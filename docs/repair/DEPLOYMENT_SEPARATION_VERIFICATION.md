# Deployment Separation Verification

**Branch:** `repair/deep-audit-phase-1` (from `69389c6`)
**Date:** 2026-12-15
**Status:** separation implemented and verified locally; no upload performed.

## Finding addressed

Deep-audit reports 03 and 20: the root PHP FTP workflow uploaded the nested Laravel
application into the root webroot, and the Hostinger root procedure copied everything.

**Root cause:** one CI job ran `FTP-Deploy-Action` over the whole checkout with an
exclusion list that never mentioned `laravel/`; the deployment guide repeated the same
"copy all files" instruction.

## Changes

| File | Change |
|---|---|
| `.github/workflows/deploy.yml` | FTP excludes now include `**/laravel/**`, `**/scripts/**`, `**/docs/**`; quality job runs `php scripts/deploy_manifest.php root --verify`; deploy job refuses to run without `APP_DOMAIN` and runs the domain renderer + `--check` |
| `.github/workflows/laravel-package.yml` | **New** separate Laravel packaging workflow (manual dispatch, artifact only, no deploy): `composer install --no-dev`, `npm ci`, `npm run build`, manifest verify, Laravel-only tar artifact |
| `scripts/deploy_manifest.php` | **New** manifest/separation verifier for `root` and `laravel` targets |
| `docs/production/HOSTINGER_DEPLOYMENT.md` | Rewritten: separate procedures, explicit "root must never contain laravel/", document root `laravel/public`, CI-built assets, no invented host choice |

## Manifest evidence (executed locally)

| Command | Included | Excluded | Exit | Result |
|---|---:|---:|---:|---|
| `php scripts/deploy_manifest.php root --verify` | 194 | 415 | 0 | `[OK] No cross-application or private files in the deployment.` |
| `php scripts/deploy_manifest.php laravel --verify` | 242 | 367 | 0 | `[OK] No cross-application or private files in the deployment.` |

The verifier asserts, not just prints:

- the root set contains **no** path starting with `laravel/`;
- the Laravel set contains **only** `laravel/` paths (no root `auth/`, `includes/`,
  `admin/`, `students/`, `index.php`, …);
- no `.env*` file is included in either set;
- no SQL dump/log is included (ordered migration SQL is allowed);
- required files are present (`index.php`, `includes/functions.php`, `config/db.php`,
  `robots.txt`, `sitemap.xml` for root; `public/index.php`, `routes/web.php`,
  `composer.json` for Laravel);
- the Laravel frontend manifest exists (`public/build/manifest.json`).

## Inspected resulting structure

- **Root deployment:** the standalone app plus ordered migrations and public assets;
  excludes `laravel/`, `tests/`, `docs/`, `scripts/`, `.env*`, dumps, markdown and runtime
  storage scripts.
- **Laravel deployment:** `laravel/` only, with `public/` as document root, `app/`,
  `routes/`, `config/`, `resources/`, `vendor/` (installed in the package job) and built
  `public/build` assets; excludes `.env`, `tests/`, runtime `storage/` contents,
  `bootstrap/cache/*.php` and `public/hot`.
- The two sets are disjoint by construction.

## CI gates added

1. Root workflow quality job: `deploy_manifest.php root --verify` (fails the PR on any
   cross-app file).
2. Laravel workflow: after `npm ci && npm run build`, `deploy_manifest.php laravel --verify`.
3. Root deploy job: refuses to deploy while `sitemap.xml`/`llms.txt` still contain
   `{APP_DOMAIN}`; renders the domain from the `APP_DOMAIN` repository variable first.
4. The Laravel packaging workflow asserts `public/index.php` exists and `.env`/root-app
   directories do not.

## What is NOT verified

- The GitHub Actions workflows were not executed (no push, no runner access). YAML is
  statically reviewed only.
- `FTP-Deploy-Action` glob semantics were not executed; the manifest enforces the same
  intent independently, and the explicit `**/laravel/**` exclusion is the primary control.
- No live upload was performed, by instruction.

## Residual risks

- The FTP action's exclude patterns are a second line of defense; if the action's glob
  handling changes, the CI manifest step still blocks cross-app files.
- The root app's `.htaccess` continues to deny `laravel/` internals as defense in depth.
- Hostinger document-root configuration (`laravel/public`) requires owner verification in
  hPanel; it cannot be set from the repository.
