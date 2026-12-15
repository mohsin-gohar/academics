# 05 — Laravel ERP Deep Audit

**Scope:** `laravel/`. Evidence: `bootstrap/app.php`, `routes/web.php`,
`routes/auth.php`, middleware, controllers, form requests, models, `AppServiceProvider`
gates, migrations, `phpunit.xml`, and the executed PHPUnit suite.

## Framework

| Check | Status | Evidence |
|---|---|---|
| Laravel version | VERIFIED | `composer.json`: `laravel/framework ^12.0` |
| PHP compatibility | VERIFIED | Runs on PHP 8.2.12; CI uses 8.2 |
| Composer valid / no advisories | VERIFIED PASS | `composer validate --strict`; `composer audit --no-dev` |
| Bootstrap & middleware registration | VERIFIED PASS | `bootstrap/app.php` aliases `enforce.session`, `role`, `role.only`; appends `EnforceSession`, `SecurityHeaders` to web |
| Route surface | VERIFIED | `routes/web.php` + `routes/auth.php` (~60 routes) |
| Form requests | VERIFIED | 8 request classes, tenant-aware `Rule::exists(...)->where(school_id)` |
| Gates / permission matrix | VERIFIED | `AppServiceProvider` defines gates from a role→permission matrix |
| Policies | NOT IMPLEMENTED | Uses gates and inline role/tenant checks instead |
| Events/listeners/jobs | NOT IMPLEMENTED | No jobs; `QUEUE_CONNECTION=database` is configured but unused |
| API | NOT IMPLEMENTED | No `routes/api.php`, no Sanctum/token auth |

## Authentication

- VERIFIED PASS: login (`LoginRequest` + throttle per email/IP, `is_active` in the credential
  check, session regeneration, `session_version` pinned).
- VERIFIED PASS: logout invalidates session and regenerates CSRF token.
- VERIFIED PASS: password reset uses Laravel broker; reset bumps `session_version` so other
  sessions are evicted (`EnforceSession`).
- VERIFIED PASS: `EnforceSession` re-checks active flag, role change, version, school access.
- **LOW:** Forgot-password returns the broker's message for unknown emails ("We can't find a
  user with that email address"), which is an account-enumeration oracle. Root app is generic.

## Registration

- **MEDIUM:** `Auth\RegisterController::store()` creates the `School` and then the admin
  `User` without a database transaction. A failure between the two (or a race on
  `users.email`) leaves an orphan school with no administrator and consumes the unique
  school code/subdomain. Correction: wrap both inserts in `DB::transaction`.
- Registration logs the new admin in immediately; email ownership is not verified
  (differs from the root app's inactive-until-verified policy). Owner decision needed.

## RBAC

Verified role allowlists in `RoleMiddleware` (`adminRoles` + teacher), explicit
`role.only` in routes, gates in controllers (`students.manage`, `fees.manage`,
`payroll.manage`, `courses.manage`), and school-scoped `Rule::exists`.
`EnsureRole` fails closed for unknown roles. Super-admin platform actions additionally
re-check `platform.manage` (`SuperAdmin\SchoolsController::authorizePlatform`).
Feature tests `RbacTest`, `AuthorizationHardeningTest`, `TenantIsolationTest`,
`DashboardAllowlistTest` cover both allow and deny cases (all 155 tests pass).

## Module verification (HTTP surface vs schema)

**Implemented with routes and controllers:** dashboard, profile, principal expenses and
workspace, accountant finance desk (invoices/payments), HR employees/leave/payroll,
library issues, transport allocations, teacher courses/attendance/assignments, student
dashboard and student CRUD, parent portal (children/attendance/grades/fees/leave/messages),
notifications, super-admin schools, school-admin announcements, staff messaging, tasks,
staff leave, grades/assessments, academic classes and sections.

**Schema/model only, no controller or route (NOT IMPLEMENTED as workflows):** examinations,
results, timetable, subjects, departments, designations, fee structures, school events,
emergency alerts, push subscriptions, transport fleet (vehicles/routes/stops/drivers/fuel/
maintenance beyond allocations), library book/copy catalogue (issues only), expenses beyond
principal desk, school settings, subscriptions management, reports. Contrast: the root app
has working modules for most of these.

**Consequence:** claims that the Laravel ERP is a "complete school ERP" are not supported by
the HTTP surface. Classification: PARTIALLY IMPLEMENTED.

## Other confirmed findings

- **MEDIUM:** No CSP in Laravel (`SecurityHeaders` sets only baseline headers; documented
  as intentional). Root app ships a CSP.
- **MEDIUM:** public contact form (`PublicSiteController::submitContact`) has no throttle
  or honeypot and stores name/email/IP indefinitely.
- **LOW:** `NotificationsController::markAsRead` permits marking broadcast notifications
  (`user_id IS NULL`) as read, changing shared state for every recipient.
- **LOW:** `PayrollController::pay()` checks `status === 'paid'` outside the transaction
  without `lockForUpdate`; concurrent requests can both proceed (no duplicate ledger rows
  are created, but the state guard is racy).
- **LOW:** `Student\StudentsController::show()` renders the edit view for staff; a teacher
  can open any student's edit form (update itself is gated by `students.manage`).
- **INFO:** `User::getSchoolIdAttribute()` returns `null` for super admins; code paths
  that assume `$user->school` is non-null (e.g. student creation by a super admin) can
  produce a 500 rather than a clean 403.

## Test evidence

`php vendor/bin/phpunit` → **OK (155 tests, 591 assertions)** on SQLite in-memory.
Fresh MySQL migration on a throwaway database → **30/30 migrations, 64 tables**.
