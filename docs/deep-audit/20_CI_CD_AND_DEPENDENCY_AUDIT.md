# 20 — CI/CD and Dependency Audit

## Workflows

### `.github/workflows/deploy.yml` (root PHP + FTP deploy)

- Triggers: push/PR to `main`/`master`, manual dispatch.
- Quality job: MySQL service, sensitive-artifact guards, PHP lint, legacy-schema upgrade test,
  root test suite, payment concurrency, PHP server + role smoke pages, browser smoke,
  Playwright E2E (6 roles), diagnostics on failure.
- Deploy job: FTP to InfinityFree on pushes to `main` only, using `FTP_*` repository secrets.
- **HIGH finding:** the FTP sync has no `laravel/**` exclusion → deploys the Laravel tree into
  the root app's webroot (report 03).
- Deployment target is InfinityFree, while the intended production host is undecided (Hostinger doc exists). Owner decision.

### `.github/workflows/laravel.yml` (Laravel quality)

- Triggers: push to `main`/`master`, PRs, manual dispatch.
- Steps: secret-artifact guard, PHP 8.2, `composer install`, `composer validate --strict`,
  PHP syntax, PHPUnit (SQLite).
- Production build dry-run job runs **only on workflow_dispatch**: MySQL service, `--no-dev`,
  config/route/view cache, migrations. Good, but not on every PR.

## Separation assessment

| Requirement | Status |
|---|---|
| Root deploy cannot deploy Laravel files | **FAIL** (no exclusion) |
| Laravel workflow does not deploy root files | PASS (no deploy job) |
| Secrets handled via GitHub secrets | PASS (FTP credentials referenced as secrets; no secrets in files) |
| Workflow permissions | Default `GITHUB_TOKEN` permissions; no explicit `permissions:` block (LOW hardening item) |
| Branch protection | UNKNOWN (repository settings not visible locally) |
| Actions pinned by tag, not SHA | LOW supply-chain risk (`actions/checkout@v5`, `FTP-Deploy-Action@v4.3.5`, `shivammathur/setup-php@v2`) |

## Dependencies

| Ecosystem | Lockfile | Audit result |
|---|---|---|
| Laravel Composer | `laravel/composer.lock` present | `composer audit --no-dev`: **no advisories** |
| Root PHP | No Composer dependencies | N/A |
| Laravel npm | **`package-lock.json` MISSING** | `npm audit` fails with `ENOLOCK` |
| Root npm | No `package.json` tracked | N/A (Playwright is installed ad hoc in CI) |

## Findings

| Severity | Finding |
|---|---|
| HIGH | Cross-app FTP deployment. |
| MEDIUM | Missing npm lockfile → non-reproducible frontend dependency installs; `npm ci` (documented) impossible; no dependency audit possible. |
| LOW | No explicit least-privilege `permissions:` in workflows; actions not pinned to commit SHAs. |
| LOW | Laravel production build dry-run is manual-only. |
| INFO | CI was not executed in this audit; workflow correctness is static review only. |

## Verdict

CI/CD readiness: **PARTIAL**. The pipelines are thoughtful and include real tests, but the
deployment separation defect and missing frontend lockfile must be fixed before they can be
trusted for production.
