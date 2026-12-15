# 23 — Previous Findings Reconciliation

Sources reconciled: `docs/audit/*` (13 reports), `docs/repair/WAVE_1_REPAIR_REPORT.md`,
`docs/final/*`, `docs/progress/PROJECT_COMPLETION_CHECKPOINT.md`, and the production
readiness documents. Each item below was re-checked against current source/tests, not
against the prior report's claim.

| Previous finding | Current status | Evidence |
|---|---|---|
| Password reset (C1) | **FIXED & TESTED** | Root: hashed single-use token, row lock, generic message; Laravel: broker + session bump; suites pass |
| Session version enforcement (C4) | **PARTIALLY FIXED** | Enforced in `enforceSession()`/`EnforceSession`; **root `auto_login.php` does not set `session_version`** → auto-login rejected |
| Attendance authorization | **FIXED** | Root `requireStaff` + `attendance.manage`; Laravel teacher course scope + tests |
| Assignment authorization | **FIXED** | `Gate::authorize('courses.manage')` + `assertOwnsCourse` |
| Instructor tenant check | **FIXED** | Course lookup always includes `school_id` |
| Debug file exposure | **FIXED** | `describe_expenses.php`/`test_safety.php` CLI-only (404 on web); `.htaccess` blocks `.txt/.sql/.log/.md` |
| Seeded credentials | **PARTIALLY FIXED (OWNER DECISION)** | `seed.sql` hashes remain with `must_change_password=1`; demo hashes remain in `config/db.php` gated by `ALLOW_DEMO_ACCOUNTS=1`; rotation pending |
| Push subscription SSRF | **FIXED & TESTED** | Endpoint validation, public-IP checks, `CURLOPT_RESOLVE`; `PushSecurityTest` passes |
| Payment locking (B7/S11) | **FIXED & TESTED** | `FOR UPDATE` inside transaction in both apps; concurrency test 4/4 |
| Overpayment validation (B9) | **FIXED** | Rejected with validation error before insert |
| Validation rules | **FIXED on inspected write paths** | `recordPayment`, `recordMark`, `createInvoice`, `markAttendance`, Laravel form requests |
| Email throttling | **FIXED (root)** | Reset attempts table; verification resend limit |
| Tenant registration | **IMPLEMENTED** | Root `saas_register_school` (transactional); Laravel `RegisterController` (**not transactional**) |
| Missing task workflow | **FIXED** | Laravel `TasksController` + tests |
| Missing examination workflow | **STILL INCOMPLETE** | Laravel: `Examination`/`Result` models/migrations only, no routes/controllers |
| Payroll workflow | **FIXED** | `Hr\PayrollController` structures/generate/pay; `PayrollWorkflowTest` passes |
| Leave workflow | **FIXED** | Staff intake + HR approval; `LeaveIntakeTest` passes |
| Super Admin management | **FIXED** | `SuperAdmin\SchoolsController` + `role.only` + `platform.manage`; `SuperAdminSchoolsTest` passes |
| SEO domain placeholders | **STILL BROKEN** | `sitemap.xml` contains `{APP_DOMAIN}` |
| Cloudflare activation | **STILL NOT ACTIVE** | Documentation only |
| Clarity privacy | **RESOLVED BY ABSENCE** | No Clarity code; Vercel analytics env-gated; privacy decision documented |
| Hostinger compatibility | **NOT VERIFIED** | No account access; docs exist; `npm ci` blocker |
| Library double-issue (B13) | **FIXED** | `lockForUpdate` + active-issue check; `LibraryIssueTest` passes |
| Login throttle (B10) | **FIXED** | Email+IP limits both apps |
| Student email school-scoping (B12) | **FIXED** | Migration `2026_12_15_000003`; `StudentEmailScopingTest` |
| Registration hardening (B14/S7) | **FIXED (root)** | Inactive account + verification + per-IP quota |
| Dev surface deploy guards (B15/B16/R5) | **PARTIAL** | `.htaccess` and CI guards exist; FTP deploy still ships `laravel/` |
| Dashboard allowlist (B11) | **FIXED** | Role match + `DashboardAllowlistTest` |

## New findings not present in earlier reports

1. Root auto-login session defect (above).
2. Cross-application FTP deployment contamination.
3. GEO files blocked by `.htaccess`.
4. Backup documentation uses `mysqld` instead of `mysqldump`.
5. Missing npm lockfile makes the documented `npm ci` impossible.
6. Migration/table counts in docs are wrong (30/64 and 56 actual).
