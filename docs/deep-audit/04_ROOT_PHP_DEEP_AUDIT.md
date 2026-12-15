# 04 — Root PHP Application Deep Audit

**Scope:** repository-root PHP app (excluding `laravel/`). Evidence: source inspection
of the security core (`includes/functions.php`, `includes/tenant.php`,
`includes/saas.php`, `includes/database_session_handler.php`, `includes/push.php`,
`config/db.php`, auth flows, AJAX endpoints, finance helpers, representative module
pages) plus the executed test suites.

## Authentication

| Check | Status | Evidence |
|---|---|---|
| Login with bcrypt verify | VERIFIED PASS | `auth/login_process.php` uses `password_verify`, generic error |
| CSRF on login/registration/reset | VERIFIED PASS | `validateCsrfToken` before any state change |
| Session fixation | VERIFIED PASS | `session_regenerate_id(true)` on login; strict mode |
| Session cookie flags | VERIFIED PASS | HttpOnly, SameSite=Strict, Secure when HTTPS (`startSecureSession`) |
| Idle timeout | VERIFIED PASS | `SESSION_LIFETIME` (default 1800 s) enforced in `startSecureSession` |
| Live session invalidation | PASS WITH DEFECT | `enforceSession()` re-checks active/role/school/version; **auto-login sessions lack `session_version`** |
| Logout | VERIFIED PASS | POST + CSRF, cookie expiry and `session_destroy()` |
| Password reset | VERIFIED PASS | SHA-256-hashed single-use token, 1 h expiry, row lock, generic message, rate limits by email hash/IP |
| Email verification | VERIFIED PASS | Hashed single-use token, 24 h expiry, row lock, activation only for inactive account |
| Rate limiting | VERIFIED PASS | 5 failures/15 min per email, 25 per IP; registration 5/h; reset 3/15 min email, 15/15 min IP |
| Password policy | VERIFIED PASS | Min 10, upper/lower/digit/special (`validatePasswordStrength`) |
| Remember-me | PARTIAL | `user_redis_cache` single-use hashed auto-login tokens (7 days); broken by the `session_version` defect below |

**Confirmed defect (MEDIUM):** `auth/auto_login.php` sets session keys but never
`$_SESSION['session_version']`, and its query does not select `session_version`.
`enforceSession()` (`includes/functions.php:1616-1621`) rejects any session where the
column exists and the session value is missing. Result: an auto-login link lands on a
dashboard that immediately logs the user out (`session_revoked`). Fails closed, so not a
security bypass, but the feature does not work. Correction: select `session_version`
and store it in the session (as `auth/login_process.php:106` does).

## User management

- VERIFIED PASS: `admin/users.php`, `create_user.php`, `edit_user.php`, `delete_user.php`,
  `toggle_user.php` exist and are guarded by `requireAdmin`/CSRF. `edit_user` and
  `toggle_user` bump `session_version` when activation/role changes occur.
- VERIFIED PASS: duplicate email prevention is enforced in the schema and in code.
- VERIFIED PASS: new accounts get no displayed password; setup links are emailed
  (`accountProvisionedMessage`).

## Academic functionality (workflow-level)

| Module | Status | Basis |
|---|---|---|
| Students CRUD + profile | PARTIALLY VERIFIED | Pages exist and are role/tenant scoped; covered by suite tests |
| Courses & enrollments | PARTIALLY VERIFIED | CRUD + roster; uniqueness migration `0016` |
| Tasks (core assignment) | VERIFIED PASS | Full CRUD, AJAX search/filter/pagination, ownership + tenant checks, tests |
| Attendance | VERIFIED PASS | Staff permission gate, date validation, per-student summary, tests |
| Grades | VERIFIED PASS | `requireStaff` + `grades.enter`, enrollment and max-mark validated, tests |
| Fees/invoices/payments | VERIFIED PASS | Server-side totals, `FOR UPDATE`, overpayment rejection, concurrency test 4/4 |
| Fee structures | VERIFIED PASS (root) | `fees/structures.php` exists |
| Leave | VERIFIED PASS | Self-service intake with CSRF; approval page guarded |
| HR/payroll | PARTIALLY VERIFIED | Pages exist; payroll tested by suite, not manually re-executed |
| Library / transport / messages / events / expenses / schedule / notes | PARTIALLY VERIFIED | Pages guarded via header + role checks; not each workflow re-executed manually |
| Reports/CSV | PARTIALLY VERIFIED | `safeCsvCell` used for formula injection; export handler guarded |

## Backend

- VERIFIED PASS: PDO prepared statements throughout inspected code; the only SQL string
  interpolation found is in migration/dev scripts with internal identifiers or ints
  (report 08).
- VERIFIED PASS: transactions + row locking for payments, password reset and email verification.
- VERIFIED PASS: centralized validation at write boundaries (`recordPayment`, `recordMark`,
  `createInvoice`, `markAttendance`).
- **LOW:** `config/db.php` contains hardcoded demo bcrypt hashes (lines 335-339), active only
  when `APP_ENV=local`, request is localhost/CLI and `ALLOW_DEMO_ACCOUNTS=1`. Hashes were
  historically exposed; README says to rotate.
- **LOW:** local DB bootstrap tries candidate credentials (`root`, empty password) on
  3306/3307 and can start XAMPP `mysqld` from CLI (`config/db.php:226-251`). Convenience
  for development, but surprising side effects and hardcoded `F:\Xampp` paths; never in production.
- **INFO:** `rate_limit_exceeded()` docblock says DB failures are "allowed"; the code
  fails closed (deny). The behavior is correct; the comment is stale.

## Frontend

- PARTIALLY VERIFIED: pages include shared header/footer, CSRF meta tag, escaped output
  (`e()`); no direct echo of superglobals was found.
- NOT TESTED in this audit: responsive layout, console errors, broken links, every
  button/form end-to-end. Playwright specs exist (`tests/e2e/roles.spec.js`) but were not
  executed here.
- **LOW:** a few pages echo sanitized-but-raw values into CSS (school colors are
  validated by `tenant_safe_color` regex, so this is safe).

## Test evidence

`php tests/run_tests.php` → 264/264 PASS (isolated MySQL 3307);
`concurrency_payment_test.php` → 4/4; `security_invite_regression.php` → 55/55.
