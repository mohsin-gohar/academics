# 08 — Security and Privacy Audit

Method: repository-wide static sweeps (dangerous functions, SQL string interpolation,
superglobal output/inclusion, upload handling, redirects, hardcoded secrets), targeted
source review, and the executed security regression suites.

## OWASP-style checklist

| Area | Status | Evidence |
|---|---|---|
| SQL injection | VERIFIED PASS (app code) | PDO prepared statements; Eloquent bindings. Only interpolations found: `database/migrate_saas.php` (internal column definitions), `database/migrate_multi_school.php` (internal identifiers), `tests/EnterpriseRolesTest.php` (test), `storage/verify_writes.php` (`(int)` cast). |
| XSS | PARTIALLY VERIFIED | `e()` used across root pages; Blade auto-escapes; zero `{!! !!}` in 74 Blade files; no direct echo of `$_GET/$_POST`. Not every one of 188 root pages was manually reviewed. |
| CSRF | VERIFIED PASS | Token validated on state-changing POSTs in inspected flows; logout is POST-only; AJAX uses `X-CSRF-Token`. |
| SSRF | VERIFIED PASS | Push endpoints: HTTPS-only, port 443, public-IP checks (IPv4/IPv6, CGNAT, metadata), `CURLOPT_RESOLVE` pinning, redirects disabled. Tests in `PushSecurityTest` (root suite). |
| IDOR / broken access control | VERIFIED PASS (tested surfaces) | Tenant-scoped finds + 403 on cross-tenant IDs; isolation tests pass (report 07). |
| Privilege escalation | VERIFIED PASS | Server-side role from session/DB, permission matrix, role-change forces re-login. |
| Mass assignment | PARTIALLY VERIFIED | Laravel models use `$fillable`; controllers pass validated arrays. Root uses explicit columns. Not exhaustively checked on all 51 models. |
| Authentication bypass | VERIFIED PASS | No bypass found; session revalidation fails closed if DB unavailable. |
| Session fixation | VERIFIED PASS | ID regenerated at login (both apps). |
| Session invalidation | PASS WITH DEFECT | Version enforcement works; root auto-login does not set the version (report 04). |
| Password reset weaknesses | PASS (root) / LOW (Laravel) | Root: hashed, single-use, locked, generic. Laravel: standard broker; unknown-email message enables enumeration. |
| Rate limiting / brute force | PARTIALLY VERIFIED | Root login/register/reset/verify throttled; Laravel login throttled. **Laravel public contact form unthrottled.** |
| File upload security | VERIFIED PASS (single path) | Laravel assignment submission: `file|max:10000|mimes:pdf,doc,docx,txt,zip`, private `local` disk. No upload path in root app. |
| Unsafe redirects | VERIFIED PASS | `redirect($url)` is called with internal paths; no superglobal-sourced redirect found. |
| Sensitive info exposure | PARTIALLY VERIFIED | `APP_DEBUG=false` in `.env.example` for both; CLI-only guards on `describe_expenses.php` / `test_safety.php`; `.htaccess` blocks `.env`, SQL, logs, md/txt. Root `.htaccess` does not block `docs/` but md is blocked. |
| Debug mode | VERIFIED PASS (templates) | `.env.example` both `APP_DEBUG=false`; local Laravel `.env` has `APP_DEBUG=true` (gitignored, local only). |
| Dependency vulnerabilities | PARTIAL | `composer audit` clean (Laravel); root has no Composer deps; **npm audit blocked (no lockfile)**. |
| Security headers | PARTIAL | Root: CSP, HSTS conditional, XFO, nosniff, Referrer-Policy, Permissions-Policy. Laravel: no CSP. |
| Secret management | VERIFIED PASS | No tracked `.env`/keys/secrets; only `.env.example`. Historical seeded hashes documented for rotation. |
| Logging of sensitive data | PARTIALLY VERIFIED | SMTP failures log the exception, not the password; reset links are never written to disk. QA logs under `storage/` are untracked and web-blocked. |

## Confirmed security-relevant defects

| Severity | Finding |
|---|---|
| MEDIUM | Root `.htaccess` blocks `llms.txt` (all `*.txt` except robots) and `index.md` (`*.md`); GEO files are not served. |
| MEDIUM | Laravel has no Content-Security-Policy. |
| MEDIUM | Laravel contact form: no rate limit/honeypot; stores personal data indefinitely. |
| MEDIUM | Root deployment uploads `laravel/` into the same webroot (report 03). |
| LOW | Laravel forgot-password reveals whether an email exists. |
| LOW | Root `config/db.php` local credential guessing + optional process start; demo hashes gated to local. |
| LOW | Broadcast notifications can be marked read by any recipient (shared state). |
| INFO | `test_safety.php` hardcodes `root`/empty local MySQL credentials (CLI-only; local default). |

## Privacy of educational data

- No analytics/session replay is active. Microsoft Clarity is **not implemented** anywhere
  in code; Vercel Analytics renders only when `VERCEL=1` (cookieless script) and only on
  public pages in the root header.
- Public pages reviewed (directory, per-school page, events) expose school-level data and
  events only; no student/parent records. `public_events.php` refuses to run without a
  tenant context.
- Structured data (`Organization`, `WebSite`) contains no individuals.
- `llms.txt`/`index.md` contain no personal data, but are currently not served (above).
- Contact messages store name/email/IP; no retention or deletion policy exists in either app.
- Activity logs store IP and user agent; retention policy undocumented.

## Verdict

No CRITICAL vulnerability was found in the inspected code. The security baseline is good;
the residual issues are configuration/deployment and defense-in-depth, not exploitable
tenant bypasses as far as the executed tests and inspection show.
