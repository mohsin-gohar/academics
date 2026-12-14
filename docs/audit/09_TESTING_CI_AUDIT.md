# 09 — Testing & CI Audit

## Executed in this audit (real runs, isolated environment)

| Command | Result | Notes |
|---|---|---|
| `php -l` over all 186 root PHP files (excluding laravel/, node_modules/, storage/cache/, scratch/) | **PASS** — 0 syntax errors | matches CI's lint step |
| `cd laravel && composer validate` | **PASS** — valid | |
| `cd laravel && php vendor/bin/phpunit` (SQLite `:memory:`) | **PASS — 68 tests, 136 assertions** (84s) | 66 PHPUnit deprecation warnings |
| `php database/migrate.php up` (fresh MariaDB 10.4, isolated instance, DB `edusphere_audit`) | **PASS — 17/17 migrations** | |
| `php tests/run_tests.php` (same isolated DB, `FIXTURE_DB_ALLOWLIST=edusphere_audit`) | **PASS — 214/214** | RBAC matrix, tenancy, HR/library/transport schema, fail-closed roles |
| `php tests/concurrency_payment_test.php` | **PASS — 4/4** | two-process payment race: exactly one success, total capped, overpayment rejected |
| `php tests/security_invite_regression.php` | **PASS — 5/5** (one pre-existing PHP warning re: session handler after output in CLI context — cosmetic) | no-DB regression |

Environment caveat: local XAMPP MySQL is down with a corrupted data directory; all DB-backed runs above used a throwaway MariaDB instance on port 3307 in a temp directory (created and destroyed for the audit). Playwright e2e and the PHP web-server smoke suites were **not** re-run locally; their status is taken from CI wiring, not from this audit's execution.

## CI/CD (`.github/workflows/deploy.yml`)

**Quality job (solid):** PHP 8.2 + MySQL 8 service → invite/session regression → migrations → **legacy-schema upgrade verification** (imports `database/schema.sql`, seeds legacy rows, migrates, asserts school/tenant columns and migrated row counts) → full `php -l` lint → `run_tests.php` → concurrency payment test → PHP server + portal smoke + 5-role browser flows + 6-role Playwright.

**Deploy job:** FTP (`SamKirkland/FTP-Deploy-Action`) to **InfinityFree** on push to `main`, gated on the quality job. Sensible excludes (`.env*`, tests, SQL dumps, storage runtime).

**Gaps:**
1. **The Laravel app has zero CI** — not linted, not tested, not deployed by any workflow.
2. Deploy target is InfinityFree; the stated plan is Hostinger — the deploy job needs rework (FTP-only also cannot install Composer deps for Laravel).
3. PHPUnit 11 deprecations (66) in the Laravel suite — fix before they become failures.
4. No dependency-audit step (`composer audit` / `npm audit`) in either app's pipeline.

## Test-suite assessment

- Root suite is genuinely meaningful: it asserts permission matrix outcomes per role, tenant scoping of schemas, fail-closed unknown roles, and a real multiprocess race. It is not a veneer.
- Laravel suite covers auth, RBAC, tenant isolation, classes/sections, student CRUD, messaging — the modules that exist. It cannot cover what has no HTTP layer (tasks, marks, exams — see 04).
- No test exercises the Laravel password-reset full cycle end-to-end (which is why L1 shipped) — add one in the repair phase.
