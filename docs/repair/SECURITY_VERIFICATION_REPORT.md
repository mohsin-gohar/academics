# Security Verification Report

**Date:** 2026-12-15
**Branch:** `repair/deep-audit-phase-1` (HEAD `69389c6` + uncommitted repairs)
**Method:** source inspection of both applications, repository-wide static sweeps, secret
scan of the diff and new files, executed security regression suites, and live preview
crawls. No production system was touched.

## 1. Summary

| Verdict | Count |
|---|---|
| New vulnerabilities found in this audit | 0 |
| Security defects previously confirmed and fixed | see table |
| Residual risks / owner decisions | see §6 |

The static sweep found no SQL injection through application query strings, no
`eval`/`system`/`unserialize` in application code, no raw `{!! !!}` Blade output, no
tracked `.env`/key/credential file, and no hardcoded API secret. The current diff and all
new files were scanned for private keys, passwords and API secrets: no matches.

## 2. Controls verified by inspection

### Authentication and sessions

| Control | Root PHP | Laravel ERP |
|---|---|---|
| Password hashing | bcrypt `password_hash` | `Hash::make` (bcrypt) |
| Login verification | `password_verify`, generic error | `Auth::attempt` with `is_active=1` |
| Session fixation | `session_regenerate_id(true)` on login | `$request->session()->regenerate()` |
| Cookie flags | HttpOnly, SameSite=Strict, Secure on HTTPS, strict mode | Laravel defaults + documented `SESSION_SECURE_COOKIE` |
| Idle timeout | `SESSION_LIFETIME` (30 min default) | `SESSION_LIFETIME=120` |
| Live invalidation | `enforceSession()`: active, role, school, trial, `session_version` | `EnforceSession`: active, role, school, `session_version` |
| Logout | POST + CSRF, cookie expiry, destroy | POST, invalidate + regenerate token |
| Password reset | SHA-256 hashed single-use token, 1 h, row lock, generic message | Laravel broker; reset bumps `session_version` |
| Password change | current-password check, strength policy, version bump | same via `ProfileController` |
| Registration | inactive until approved; per-IP quota | transactional since this repair; immediately active (owner decision) |

### Authorization, tenancy, injection

- **RBAC:** role permission matrices in both apps; server-side role from session/DB;
  role changes force re-login. Root regression suite asserts the platform admin does not
  bypass tenant scoping (55/55 pass). Laravel `RbacTest`,
  `AuthorizationHardeningTest`, `TenantIsolationTest` pass within the 167-test suite.
- **IDOR/tenant isolation:** explicit `school_id` filters in inspected controllers and
  root modules; cross-tenant IDs return 403/404 (verified live for parent/unlinked child,
  and in tests). No global Eloquent scope exists (residual risk, not a defect).
- **CSRF:** token validated on state-changing POSTs in both apps; AJAX sends
  `X-CSRF-Token` / `_token`; logout is POST-only.
- **SQL injection:** PDO prepared statements (root) and Eloquent bindings (Laravel).
  The only interpolations are CLI migration scripts with internal identifiers, a test,
  and a diagnostic script with an `(int)` cast.
- **XSS:** `e()` on root output; Blade auto-escaping; zero raw `{!! !!}` in 74 Blade files;
  no direct echo of superglobals found.

### Uploads

- Root: no upload path (`$_FILES` absent).
- Laravel: one path (assignment submissions) with `file|max:10000|mimes:pdf,doc,docx,txt,zip`,
  private `local` disk and random filenames, gated by `courses.manage` + course ownership.
- No download route exists yet; when added it must authorize by school/role.
- **Malware scanning is not implemented** (no ClamAV in the environment).

### Rate limiting

| Surface | Root | Laravel |
|---|---|---|
| Login | 5/15 min per email + 25/15 min per IP | 5/15 min per email+IP + 30/15 min per IP |
| Registration | 5/hour per email+IP (student), per-IP quota (school) | none (public school signup) |
| Password reset | 3/15 min per email hash, 15/15 min per IP | Laravel broker throttling |
| Contact form | honeypot + throttle | honeypot + 5/10 min per IP (added) |

### Secrets, headers, error handling

- No tracked `.env`, private key or credential file. `.env.example` only.
- Root `.htaccess`: CSP, HSTS (HTTPS only), X-Frame-Options, nosniff, Referrer-Policy,
  Permissions-Policy; denies `.env*`, SQL, logs, markdown (except `index.md`) and text
  (except `robots.txt`, `llms.txt`), and server-side directories including `scripts/`.
- Laravel `SecurityHeaders`: nosniff, XFO, Referrer-Policy, Permissions-Policy, HSTS on
  HTTPS, and CSP **report-only by default** (`CSP_ENFORCE=true` to enforce).
- `APP_DEBUG=false` in both `.env.example` files; errors are logged, not rendered, in
  production defaults.

## 3. Findings and dispositions

| Severity | Finding | File / evidence | Status |
|---|---|---|---|
| MEDIUM | Library relations used Eloquent's default `library_copy_id` while the schema uses `copy_id`, causing a 500 on the issue page | `laravel/app/Models/LibraryCopy.php`, `LibraryIssue.php`; live `GET /library/issues/create` returned `SQLSTATE[42S22]` | **FIXED** - explicit `copy_id`; `LibraryIssueTest` 6/6; live page 200 |
| MEDIUM | Parent child page rendered variables the controller never passed (`$school`, `$attendanceData`, `$invoiceData`, `$leaveRequests`) | `laravel/app/Http/Controllers/Parent/ParentController.php`, `parent/child-dashboard.blade.php`; live 500 `Undefined variable` | **FIXED** - controller passes the view contract; `ParentChildPageTest` 2/2; live page 200 |
| MEDIUM | Laravel had no CSP | `app/Http/Middleware/SecurityHeaders.php` | **MITIGATED** - report-only CSP; enforcement requires nonce migration (owner decision) |
| MEDIUM | Laravel contact form unthrottled | `PublicSiteController::submitContact` | **FIXED** - honeypot + 5/10 min/IP; `ContactFormTest` 3/3 |
| MEDIUM | Laravel registration was not transactional | `Auth/RegisterController` | **FIXED** - `DB::transaction`; `RegistrationTransactionTest` 3/3 |
| MEDIUM | No malware scanning for uploads | assignment upload path | **OPEN** - needs ClamAV/external scanner (owner decision) |
| LOW | Laravel forgot-password reveals whether an email exists | `Auth/ForgotPasswordController` | **OPEN** - generic-message change is a UX/security policy decision |
| LOW | Broadcast notifications (`user_id NULL`) can be marked read by any recipient | `NotificationsController::markAsRead` | **OPEN** - schema/policy change needed |
| LOW | No trusted-proxy config for Cloudflare | both apps | **OPEN** - must be done before Cloudflare activation |
| LOW | `index.md` exception in `.htaccess` is by basename | `.htaccess` | **ACCEPTED** - only the root file exists; noted for future folders |
| INFO | Demo bcrypt hashes in `config/db.php` gated to localhost + `ALLOW_DEMO_ACCOUNTS=1` | `config/db.php:335-339` | **OWNER DECISION** - rotate as documented |

## 4. Tests executed (security-relevant)

| Test | Command | Result |
|---|---|---|
| Root security regression | `php tests/security_invite_regression.php` | **55/55 PASS**, exit 0 |
| Root full suite (includes tenant isolation, push SSRF, auth, payment locking) | `php tests/run_tests.php` | **300/300 PASS**, exit 0 |
| Payment concurrency | `php tests/concurrency_payment_test.php` | **4/4 PASS**, exit 0 |
| Laravel suite (RBAC, tenancy, auth, CSP, contact, registration) | `php vendor/bin/phpunit` | **167 tests, 630 assertions, OK**, exit 0 |
| Composer advisories | `composer audit --no-dev` | no advisories, exit 0 |
| npm advisories | `npm audit --audit-level=high` | 0 vulnerabilities, exit 0 |

## 5. Secrets scan

`git diff` plus every new file (`scripts/`, `includes/seo.php`, `laravel/config/security.php`,
new tests/workflow) was scanned for `BEGIN … PRIVATE KEY`, password/secret/API-key
assignments: **no matches**. `git diff --check`: exit 0. Tracked files matching
`.env`/`.sql`/`.log` are only `.env.example`, ordered root migrations, the legacy
`database.sql` dump and `schema.sql`/`seed.sql` (documented, web-denied).

## 6. Remaining security risks

1. CSP is report-only with `'unsafe-inline'` until inline scripts/styles are migrated to nonces.
2. Uploads have no malware scanning.
3. Cloudflare must not be enabled before trusted-proxy handling.
4. Laravel password-reset email enumeration and broadcast read-state are low-severity policy items.
5. Historically exposed lab hashes should be rotated (owner decision).
6. No global tenant scope: isolation depends on each query being written correctly.
