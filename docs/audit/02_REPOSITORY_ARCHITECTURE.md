# 02 — Repository Architecture

**Commit:** `3682769e2fb4c8b97019c50d1c10a31c80977ed0` (branch `audit/production-readiness`)

## Inventory (tracked files: 547)

| Category | Count | Notes |
|---|---|---|
| PHP (total) | 404 | Root app ~250, Laravel app ~150 (app+tests+config) |
| Blade templates | 66 | Laravel only |
| JS/TS | 11 | Root `assets/js`, Laravel `public/` build assets |
| SQL (dumps + migrations) | 20 | `database.sql` (59KB), `schema.sql`, `seed.sql`, 16 SQL migrations, 17 Laravel PHP migrations |
| Test files | 37 | Root: 11 PHPUnit-style + harness + Playwright e2e; Laravel: 8 Feature + 1 Unit + examples |
| Previous audit/report MDs (repo root) | ~25 | `AUDIT_*`, `LIVE_WEBSITE_*`, `PHASE_2_*` — historical claims, treated as unverified input only |
| CI workflows | 1 | `.github/workflows/deploy.yml` |

## Application A — Root PHP app (repository root)

A **multi-school PHP application** (contrary to the "lightweight task manager" framing):

- Role portals: `admin/`, `super-admin/`, `school-admin/`, `principal/`, `accountant/`, `teachers/`, `students/`, `parent/`, `parents/`, `staff/`, `hr/`
- Modules: `attendance/`, `courses/`, `dashboard/`, `events/`, `expenses/`, `fees/`, `grades/`, `leave/`, `library/`, `messages/`, `notes/`, `reports/`, `schedule/`, `tasks/`, `transport/`, `public/`
- Shared core: `includes/` (`functions.php` ≈1.5k lines, `tenant.php`, `saas.php`, `database_session_handler.php`, `push.php`), `config/db.php` (+ `db_config.php`, `db_test.php` — duplication), `ajax/` (5 endpoints), `auth/`
- DB: local `.env` → `edusphere` (the audit brief expected `edusphere_standalone`; the configured name is `edusphere`). 17 SQL migrations with a legacy-upgrade path verified in CI.
- Tests: `tests/run_tests.php` (214 tests), `tests/concurrency_payment_test.php`, `tests/security_invite_regression.php`, `tests/e2e/` (Playwright, 6 roles).

## Application B — Laravel ERP (`laravel/`)

- Laravel `^12.0` (locked v12.77.0), PHP `^8.2`, custom auth (no Breeze/Spatie).
- 50 models, 34 controllers (all routed — 0 orphan controllers), 27 migrations, 118 URIs.
- RBAC: single `role` column + gate matrix in `app/Providers/AppServiceProvider.php`; middleware aliases `role` (fail-closed staff gate), `role.only` (explicit allowlist), `enforce.session` (per-request revalidation), `SecurityHeaders`.
- DB: local `.env` → `laravel_migrate_test`; tests use in-memory SQLite.
- 11 test files: Auth, RBAC, TenantIsolation, AcademicClasses/Sections, StudentCrud, Messaging, AuthorizationHardening.
- Deployment: `laravel/deployment/DEPLOYMENT_CHECKLIST.md` (Hostinger-oriented), `nginx-config.txt`; **not** covered by any CI workflow.

## Repository-level separation

- **Boundary is intact.** Separate DBs (`edusphere` vs `laravel_migrate_test`), separate sessions (PHP native handler vs Laravel), separate auth. No cross-imports found: root PHP never includes `laravel/`, Laravel never references root paths. Root `.htaccess` explicitly shields `laravel/` internals while leaving `laravel/public` deployable.
- **Deploy-config drift (finding):** three coexisting deployment targets — `vercel.json` + `Dockerfile.vercel` (container runtime), `Caddyfile`, `.htaccess` + CI FTP to InfinityFree. Only the last is wired to CI. Pick one.
- **Stray artifacts in webroot:** `full_test_output.txt`, `test_pages_output.txt`, `test_suite_output.txt`, `test_safety.php` (self-gating, OK), `describe_expenses.php`, `.rnd` (ignored), `scratch/` (ignored + blocked), `IMPLEMENTATION_COMPLETE_MARKER`, 25+ historical report MDs. Root `.htaccess` blocks `*.sql|*.log|*.md` but **not `*.txt`** — this is the credential-disclosure vector in `03_ROOT_PHP_AUDIT.md`.

## Duplicate / abandoned code

- `config/db.php` vs `config/db_config.php` vs `config/db_test.php` (root).
- `parents/` vs `parent/` (root) — shims, by design but confusing.
- Laravel dead module surface: ~20 models with migrations but no routes/controllers (Task, Assessment, StudentMark, Examination, Result, Subject, FeeStructure, Timetable, EmergencyAlert, Setting, ApplicationSetting, ActivityLog, PushSubscription, SalaryStructure, PayrollPeriod, PayrollItem, TransportVehicle/Driver/FuelRecord/Maintenance, LibraryBook, SchoolSubscription).
- Root: `setUserSchoolId()` in `includes/functions.php:260-264` — zero call sites (dead, but a dangerous primitive to leave).
