# 03 — Root PHP Application Audit

Scores: auth 90 · tenancy/IDOR 92 · SQLi 96 · XSS/CSRF 88 · uploads n/a · workflows 90 · config 68 · roles 93 → **overall 88/100**

## Authentication

- Passwords: `PASSWORD_DEFAULT` on registration/reset, `PASSWORD_BCRYPT` in `hashPassword()` (`includes/functions.php:1147` vs `:472`) — minor inconsistency, LOW.
- Login: rate-limited (`MAX_LOGIN_ATTEMPTS`, `LOGIN_LOCKOUT_MINUTES`), DB-backed sessions (`includes/database_session_handler.php`) with locking, fixation-safe regeneration, `session_version` revocation **implemented and enforced** in the root app.
- Registration: roles hardcoded (`student` / `school_admin`); cross-checks POST `school_id` against registration context (`auth/register_process.php:59`).
- Reset: functional; one cosmetic bug — HTML anchor destroyed by `e()` escaping (`auth/reset_password.php:75`, echoed `:114`).

## Tenancy / IDOR — no cross-tenant access found

Every ID-bearing endpoint binds `school_id` or calls `require_record_school()` / `can_access_school()`. Tenant resolved from `$_SESSION['school_id']`, which is set only from the DB user row at login (`auth/login_process.php:99`, `includes/functions.php:1522`) — not user-controlled. `setUserSchoolId()` (`includes/functions.php:260-264`) accepts a caller value but has zero call sites (dead code — recommend removal).

Conditional-scope gap (defense-in-depth, LOW): `parent/fees.php:16`, `parent/grades.php:16` omit the school filter when `$schoolId <= 0`; unreachable today because `enforceSession()` fails school-scoped roles without a school, but should fail closed.

## SQL injection — zero exploitable instances

100% prepared statements; dynamic SQL fragments built only from internal whitelisted constants. `ajax/fetch_tasks.php:118-120` interpolates `LIMIT/OFFSET` but both are `(int)`-cast and clamped (`max(5, min(50, ...))`) — mitigated.

## XSS / CSRF

Pervasive `e()` / `nl2br(e())` escaping (spot-checked chat, schools, fees, dashboards). CSRF token on every state-changing form and ajax handler; logout POST-only. CSP present but allows `unsafe-inline`.

## File uploads

None exist (`$_FILES` / `move_uploaded_file`: 0 hits) — the attack surface is absent by design.

## Key workflows (traced end-to-end)

Login, student CRUD, task CRUD, fee payment, attendance: complete, transactional where needed, `SELECT ... FOR UPDATE` on payments/deletes. The two-process payment race test (`tests/concurrency_payment_test.php`) passes: 4/4.

## Roles / permissions

Canonical `permission_matrix()` + `requirePermission()`; unknown roles fail closed (verified by tests); only super_admin can mint super_admins (`admin/create_user.php:49-56`); school-scoped admins pinned to `currentSchoolId()`.

## Findings

| # | Severity | Where | Issue |
|---|---|---|---|
| R1 | **HIGH** | `includes/push.php:305-324, 375-389` | **Blind SSRF.** Push `endpoint` stored with only non-empty validation (`ajax/save_push_subscription.php:44`), then `curl_init($endpoint)` + POST whenever staff fire an alert. Any authenticated user (students included) can plant `http://127.0.0.1:3306`, cloud-metadata IPs, internal admin panels. Fix: require `https://`, parse host, reject private/link-local ranges or whitelist `fcm.googleapis.com`/`apns` hosts. Test: save `http://127.0.0.1/x` → rejected. |
| R2 | **HIGH** | `full_test_output.txt` + `database/seed.sql:100-105` | **Seeded super-admin credentials web-reachable.** Test output in the webroot shows `Admin@123` for `superadmin@academics.app`; `.htaccess` FilesMatch blocks `*.sql|*.log|*.md` but **not `*.txt`**. On seeded deployments, attacker logs in, is forced to `profile.php`, sets own password, owns the platform. Fix: delete the three `*_output.txt` files from the webroot, add `*.txt` to FilesMatch, randomize seed passwords when `IS_PRODUCTION`. Test: `GET /full_test_output.txt` → 403. |
| R3 | MEDIUM | `config/db_test.php:8-11` | Hardcoded root/'' DB credentials + DB-creation logic in webroot; protected only by `.htaccess` RewriteRule. Executes on nginx/built-in server. Fix: delete or gate `if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }`. |
| R4 | MEDIUM | `register.php:44-50`, `includes/saas.php:326-416` | Public school self-registration creates an **active** school_admin with no email verification; throttle is honeypot + 45s session cooldown only — no per-IP `rate_limit_exceeded()` (contrast `contact_process.php:47`). Fix: per-IP rate limit + email verification before `is_active=1`. |
| R5 | MEDIUM | `scratch/` contents | Destructive/dev scripts (`cleanup_phase3.php`, `db_override_probe.php`, `debug_login.php`, …) one config mistake away from web access. Blocked by `.htaccess` only. Fix: move outside webroot or add CLI guards. |
| R6 | LOW | `auth/reset_password.php:75` | Anchor tag destroyed by escaping (cosmetic). |
| R7 | LOW | `auth/logout.php:5,8` | `startSecureSession()` invoked twice. |
| R8 | LOW | `parent/fees.php:16`, `parent/grades.php:16` | Conditional school-scope; fail closed instead. |
| R9 | LOW | `includes/functions.php:1147` | `PASSWORD_BCRYPT` vs `PASSWORD_DEFAULT` divergence. |

## Verified positive controls

Zero SQLi; CSRF everywhere; escaping discipline; no upload surface; role escalation fenced; payment race handled (test-proven); tenant resolution not user-controlled.

## Not inspected (declared)

Full line-level logic of every page in `courses/`, `grades/`, `leave/`, `library/`, `transport/`, `schedule/`, `notes/`, `events/`, `expenses/` (guards + scoping grep-verified); `assets/js/*` client scripts; Playwright e2e internals (executed in CI, not locally in this pass).
