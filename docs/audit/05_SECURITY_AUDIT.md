# 05 — Security Audit (both applications, OWASP-mapped)

Classification: findings are **confirmed** unless marked POTENTIAL. Full per-app detail lives in `03` and `04`.

## Confirmed findings by severity

### HIGH

| ID | App | OWASP | Where | Issue |
|---|---|---|---|---|
| S1 | Root | A10 SSRF | `includes/push.php:305-389` | Blind SSRF: user-controlled push `endpoint` curled server-side on alert dispatch; no scheme/host validation; allows `http://127.0.0.1:*`, metadata IPs. |
| S2 | Root | A07 AuthZ | `full_test_output.txt` (webroot) + `database/seed.sql:100-105` + `.htaccess` FilesMatch gap (`*.txt` unblocked) | Seeded super-admin password (`Admin@123`) publicly readable on deployed webroots; forced password change does not prevent first-comer takeover. |
| S3 | Laravel | A07 AuthZ | `ResetPasswordController.php:23-26` + missing migration | Password reset writes a nonexistent column → reset flow 500s after token consumption; self-service account recovery broken. |
| S4 | Laravel | A06 | `EnforceSession.php` (no check) vs `ResetPasswordController.php:27` | `session_version` incremented but never compared → stolen sessions survive password reset. |

### MEDIUM

| ID | App | OWASP | Where | Issue |
|---|---|---|---|---|
| S5 | Laravel | A01 | `routes/web.php:98-105` | Attendance/assignment writes reachable by all staff roles (no gates in controller). |
| S6 | Root | A05 | `config/db_test.php:8-11` | Hardcoded DB creds in webroot; `.htaccess`-only protection. |
| S7 | Root | A07 | `register.php` + `includes/saas.php:413-416` | Unverified, unthrottled-per-IP tenant registration creates active admin accounts. |
| S8 | Laravel | A07 | `LoginController.php:25-29` | Throttle keyed on email only (lockout DoS; per-IP unthrottled stuffing). |
| S9 | Laravel | A01 | `Teacher/CoursesController.php:57,123,134-139` | Malformed unique rules + precedence-broken instructor tenant check. |
| S10 | Root | A05 | `scratch/` + `.htaccess:56-63` | Destructive dev scripts protected only by Apache config. |
| S11 | Laravel | A05 | `FinanceDeskController.php:105-135` | Payment row-lock outside transaction → concurrent overpayment possible. |

### LOW / INFORMATIONAL (summary — evidence in 03/04)

- Laravel: no CSP; `SESSION_SECURE_COOKIE`/`SESSION_ENCRYPT` unset; no rate limit on `/register` POST or `/contact`; forgot-password throttle thin + lockout message leaks seconds; attendance future dates; notifications global-row mutation; local `.env` has `APP_DEBUG=true` (prod template correct).
- Root: CSP allows `unsafe-inline`; password algo policy inconsistency; duplicate session bootstrap in `logout.php`.
- Both: `.env` files correctly gitignored (`git check-ignore` verified) and blocked from web serving; no secrets committed; dependency trees clean (framework current, no debug packages).

## Verified-absent (checked, not found — both apps)

- SQL injection (0 raw-SQL sinks Laravel; 100% prepared statements root)
- Stored/reflected XSS sinks (0 `{!! !!}`; pervasive `e()` root)
- Mass assignment (all Laravel models `$fillable`; explicit payloads root)
- CSRF exemptions (0)
- Open redirects (all redirects hardcoded or `intended()`)
- Insecure file uploads (Laravel: validated, private disk; root: no uploads at all)
- Cross-tenant IDOR (full matrix in `06` — every action scoped server-side)
- Committed secrets / debug packages in dependency lockfiles

## Sweep coverage statement

Both `composer.lock` files reviewed at metadata level (framework versions, no debug/telescope packages). No automated SAST/DAST scanner was run; this is a manual source audit. `routes/api.php` does not exist — there is no stateless API surface to audit.
