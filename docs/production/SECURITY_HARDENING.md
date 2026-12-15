# Security Hardening — Academics School Management System

## Verified Security Controls

### Authentication & Sessions
- Password hashing: `password_hash()` with `PASSWORD_BCRYPT` (cost 10)
- Password verification: `password_verify()` with timing-safe comparison
- Session fixation protection: `session_regenerate_id(true)` on login
- Database-backed sessions with row locking (`DatabaseSessionHandler`)
- Session idle timeout: 30 minutes with auto-destruction
- Cookie flags: `HttpOnly`, `SameSite=Strict`, `Secure` (HTTPS only)
- `session.use_strict_mode = 1`
- Session version enforcement: password reset increments `session_version`; stale sessions are invalidated on next request (`EnforceSession` middleware)

### CSRF Protection
- `random_bytes(32)` → 64-char hex token per session
- Validated on all state-changing POST requests
- `X-CSRF-Token` header for Fetch API requests
- Logout is POST-only (CSRF-protected)

### SQL Injection Prevention
- 100% PDO prepared statements (root PHP app)
- Eloquent ORM with parameter binding (Laravel)
- Zero string concatenation in SQL queries

### XSS Prevention
- `e()` helper: `htmlspecialchars($val, ENT_QUOTES, 'UTF-8')` on all output
- Zero `{!! !!}` raw Blade output in Laravel
- JS escaping in `tasks.js`

### CSRF / SSRF / IDOR
- SSRF protection: `push_validate_endpoint()` + `push_ip_is_public()` in `includes/push.php` — rejects loopback, private, link-local, CGNAT, multicast, reserved ranges; HTTPS-only, port 443, no credentials, DNS rebinding protection via `CURLOPT_RESOLVE`
- IDOR protection: all resource queries scoped by `school_id`; cross-tenant access returns 403/404
- Tenant isolation verified via `ExpandedTenantIsolationTest` (root) and `TenantIsolationTest` (Laravel)

### Rate Limiting
- Login: 5 attempts/15 min per email+IP
- Registration: per-IP quota (7/hour max)
- Password reset: account-independent rate limit
- Contact form: honeypot + throttling (root and Laravel: 5 submissions / 10 min per IP)

### Content Security Policy
- Root `.htaccess`: CSP with `unsafe-inline` documented as a temporary exception (Bootstrap inline bootstrap snippets), plus `object-src 'none'`, `base-uri 'self'`, `form-action 'self'`, `frame-ancestors 'self'`.
- Laravel `SecurityHeaders`: CSP sent as `Content-Security-Policy-Report-Only` by default (`config/security.php`); set `CSP_ENFORCE=true` only after reviewing reports and migrating inline scripts/styles to nonces. Origins allowed: self, jsDelivr, cdnjs, Google Fonts, Tailwind CDN.

### File Upload Security
- Assignment submissions: MIME whitelist (`pdf,doc,docx,txt,zip`), 10MB max, stored on private local disk, no public exposure
- No other file upload surface exists in root app

### Security Headers (.htaccess)
- `X-Content-Type-Options: nosniff`
- `X-Frame-Options: SAMEORIGIN`
- `X-XSS-Protection: 1; mode=block`
- `Referrer-Policy: strict-origin-when-cross-origin`
- `Permissions-Policy: geolocation=(), microphone=(), camera=()`
- `Cross-Origin-Opener-Policy: same-origin`
- Content Security Policy (CSP)
- HSTS when HTTPS detected
- `.env*`, `.git*`, `*.sql`, `*.log`, `*.md`, `*.txt` (except robots.txt) blocked from web access
- `storage/`, `tests/`, `database/`, `config/`, `includes/`, `scratch/` blocked
- Laravel internals blocked except `laravel/public`

### Sensitive File Protection
- `.env` and `.env.example` gitignored and blocked from web serving
- No production credentials committed to repository
- `config/db_test.php` blocked via `.gitignore` and `.htaccess`
- `scratch/` directory blocked via `.htaccess`

## Residual Risk (Accepted / Deferred)

- CSP allows `unsafe-inline` (required for Bootstrap theme init); refinement deferred
- No CSP nonce-based script loading (would require significant frontend refactor)
- No global Eloquent tenant scopes (isolation is explicit per-controller)
- No Redis dependency (file/database cache only — appropriate for shared hosting)

## Not Implemented (By Design)

- MFA: Not required for current scope; can be added later
- API authentication: No stateless API surface (`routes/api.php` does not exist)
- Dependency auditing in CI: Not yet wired (see CI_CD_GUIDE.md)
- ClamAV/malware scanning: Not available on shared hosting; upload MIME whitelist used as fail-closed control
