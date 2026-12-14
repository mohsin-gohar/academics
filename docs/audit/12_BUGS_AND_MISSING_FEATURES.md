# 12 — Bugs & Missing Features (consolidated)

Confirmed bugs and gaps across both apps, with severity and evidence pointers (full detail in 03/04/05/07).

## Confirmed bugs

| ID | Severity | App | Summary | Evidence |
|---|---|---|---|---|
| B1 | HIGH | Laravel | Password reset writes nonexistent `must_change_password` column → completed resets throw SQL error; recovery broken | `ResetPasswordController.php:23-26`; grep over `database/migrations/` — 0 hits |
| B2 | HIGH | Root | Seeded super-admin credentials readable via webroot `*.txt`; `.htaccess` doesn't block `*.txt` | `full_test_output.txt`; `database/seed.sql:100-105`; `.htaccess` FilesMatch line |
| B3 | HIGH | Root | Blind SSRF via push `endpoint` (curl of arbitrary URL on alert dispatch) | `includes/push.php:305-324, 375-389` |
| B4 | HIGH | Laravel | `session_version` never checked → password reset doesn't evict stolen sessions | `EnforceSession.php` (no comparison); grep `session_version app/` — write-only |
| B5 | HIGH | Laravel | Attendance/assignment writes open to all staff roles (no gates) | `routes/web.php:98-105`; `Teacher/DashboardController.php:62-119,196-204` |
| B6 | HIGH | Laravel | Instructor tenant guard broken by operator precedence (`!==` vs `??`); un-scoped `instructor_id` exists rule | `Teacher/CoursesController.php:66,134-139,151` |
| B7 | MEDIUM | Laravel | Payment row-lock outside transaction → concurrent overpayment window | `FinanceDeskController.php:105-135` |
| B8 | MEDIUM | Laravel | Malformed `unique` rules on course codes (global-ish constraint; false "taken" on unchanged update) | `Teacher/CoursesController.php:57,123` |
| B9 | MEDIUM | Laravel | Overpayment error surfaces as HTTP 500 | `FinanceDeskController.php:127-129` |
| B10 | MEDIUM | Laravel | Login throttle email-only (lockout DoS / per-IP unthrottled stuffing) | `LoginController.php:25-29` |
| B11 | MEDIUM | Laravel | school_admin/principal get 403 on accountant/library/transport/hr dashboards (route allowlist vs controller check conflict) | `routes/web.php:41-49,79-83,87-89` vs 4 DashboardControllers |
| B12 | MEDIUM | Laravel | `students.email` global uniqueness blocks legitimate cross-school duplicates | `StudentsController.php:88,175-179` |
| B13 | MEDIUM | Laravel | Library copy double-issue (no server-side availability check in `store`) | `LibraryIssuesController.php:63-88` |
| B14 | MEDIUM | Root | Unverified, per-IP-unthrottled school self-registration creates active admin accounts | `register.php:44-50`; `includes/saas.php:413-416` |
| B15 | MEDIUM | Root | `config/db_test.php` hardcoded creds in webroot (Apache-only protection) | `config/db_test.php:8-11` |
| B16 | MEDIUM | Root | Destructive dev scripts in `scratch/` protected only by `.htaccess` | `scratch/` contents |
| B17 | LOW | Laravel | Attendance: future dates allowed; no student↔course enrollment check | `Teacher/DashboardController.php:69-99` |
| B18 | LOW | Laravel | Notifications: unbounded fetch; global rows mutable by any user | `NotificationsController.php:17-44` |
| B19 | LOW | Laravel | `show()` renders edit form + staff role list to students/parents | `StudentsController.php:43-65` |
| B20 | LOW | Root | Reset-success message anchor destroyed by escaping; duplicate session bootstrap in logout | `auth/reset_password.php:75`; `auth/logout.php:5,8` |
| B21 | LOW | Root | Conditional school-scope in parent fees/grades (fail-open pattern, currently unreachable) | `parent/fees.php:16`, `parent/grades.php:16` |
| B22 | LOW | Root | `PASSWORD_BCRYPT` vs `PASSWORD_DEFAULT` divergence | `includes/functions.php:1147` vs `:472` |

## Missing features (migrated schema but no HTTP surface — Laravel)

Tasks (the repo's namesake), assessments/marks/examinations/results/grades entry, timetable, subjects, fee structures, payroll generation, leave request intake, library book/copy management, transport fleet (routes/stops/vehicles/drivers) management, department/designation management, **platform administration (school suspension/reactivation, subscription plans, settings)** — the last is the most consequential: a suspended school currently cannot be un-suspended by anyone, in-app or otherwise.

## Missing infrastructure

- CI for the Laravel app (none exists)
- Automated dependency auditing in CI
- Backup/rollback procedure for either app
- Email verification for new schools/admin accounts

## Previously identified risks — recheck verdicts (Phase-11 targets)

| # | Risk | Current status | Evidence |
|---|---|---|---|
| 1 | Finance payment transaction/row-locking | **Root: FIXED (test-proven). Laravel: PARTIAL** — transaction present, lock placed outside it | `tests/concurrency_payment_test.php` 4/4; `FinanceDeskController.php:105-135` |
| 2 | School-scoped class-update uniqueness | **FIXED** | `UpdateClassRequest.php` — school-scoped `Rule::unique` + `ignore` + tenant 403 in `authorize()` |
| 3 | Student update validation / validated-data handling | **FIXED** | `StudentsController::update` — validate + `Rule::unique(...)->ignore` + transaction |
| 4 | Student number generation under concurrency | **MITIGATED** — retry loop + composite unique index; count-based numbers may gap under load (LOW) | `StudentsController.php:110-155, 268-283` |
| 5 | Student deletion / FK behavior | **FIXED** — transactional user+student delete; note invoices/payments cascade-delete with the student (data-retention decision needed) | `StudentsController::destroy`; migrations |
| 6 | Role middleware & permission fallback | **FIXED** — fail-closed on unknown roles (root test asserts it); both `role` and `role.only` semantics explicit | `RoleMiddleware.php:44-66`; `EnsureRole.php` |
| 7 | Multi-role permission handling | **RESOLVED BY DESIGN** — single `role` column; gate matrix aggregates permissions across roles; no user holds multiple roles (document as intentional) | `AppServiceProvider.php:22-28` |
| 8 | Global settings key conflicts across schools | Root: `0007_reconcile_school_settings_legacy_key` migration + CI assertion address legacy key collision. Laravel: `application_settings` table exists with no write surface — nothing to conflict *yet* | root migrations + deploy.yml assertions |
| 9 | Sensitive routes & server-side authorization | **HOLDS** — full IDOR matrix scoped (see 06); residual role-scope gap is B5 | 06_TENANT_ISOLATION_AUDIT.md |
| 10 | Root vs Laravel DB separation | **HOLDS** — distinct DBs (`edusphere` vs `laravel_migrate_test`), no cross-imports, independent sessions; note the brief's expected `edusphere_standalone` does not match the configured `edusphere` | local `.env` values (names only); grep for cross-includes — 0 hits |
