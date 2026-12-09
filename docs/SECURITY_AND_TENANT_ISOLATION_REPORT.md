# Security & Tenant Isolation Report

Branch: `feature/complete-school-erp-roles-modules`

## Authentication (pre-existing, verified by tests)

- Passwords hashed with `password_hash()` (bcrypt) and checked with `password_verify()`.
- Session ID regenerated on login (`session_regenerate_id(true)`).
- Secure cookies: `HttpOnly`, `SameSite=Strict`, `Secure` under HTTPS.
- Idle timeout (`SESSION_LIFETIME`, default 30 min).
- Per-email (5/15 min) and per-IP (25/15 min) login rate limits.
- Account deactivation, session-version invalidation and role-change re-login enforced by `enforceSession()`.
- Password reset uses single-use, expiring, hashed tokens with row locking.

## Authorization

- Central capability matrix (`permission_matrix()` / `can()`), server-side, session-derived role only.
- `requireAnyRole()` and `requirePermission()` on every new page; writes additionally re-check the capability inside the POST handler.
- Unknown roles fail closed (tested).
- The new roles are accepted by `enforceSession()` and remain school-scoped; `super_admin` alone is platform-level.

## Input handling

- All SQL uses PDO prepared statements (`ATTR_EMULATE_PREPARES = false`).
- All state-changing requests are POST with CSRF validation (`validateCsrfToken`, 32-byte token, `hash_equals`).
- Output escaped with `e()` (`htmlspecialchars`, ENT_QUOTES, UTF-8).
- Numeric/enum inputs cast and whitelisted; dates validated by regex + range.
- CSV exports use `safeCsvCell()` against formula injection.

## Tenant isolation

| Control | Implementation |
|---|---|
| Session school | `currentSchoolId()` from validated session |
| Query scoping | Every new-module query filters `school_id = ?` |
| Ownership checks | Inserted user/student/route/copy must belong to the school (re-queried before write) |
| Cross-school pages | Tested: specialists are blocked (302/403) from other workspaces |
| Existing isolation tests | TenantIsolationTest + ExpandedTenantIsolationTest (13 module checks) all pass |

## File and deployment protection

- `.htaccess`: `Options -Indexes`, security headers (CSP, nosniff, frame-options, HSTS on HTTPS), denies `.env*`, `.git*`, `*.sql`, `*.log`, docs; blocks `/storage /tests /database /config /includes` over the web.
- `.gitignore` excludes `.env*`, logs, caches, zips.
- Deployment archive verified: no `.env`, no keys, no dumps, no tests/scratch/node_modules, secret scan clean.

## Findings

| Severity | Finding | Status |
|---|---|---|
| Medium (test hygiene) | Fixture probe test hardcoded MySQL port 3306 | Fixed (uses live `DB_PORT`) |
| Low (docs) | Deployment docs contained placeholder credentials that looked real | Sanitized to `<...>` placeholders |
| Low (packaging) | Deploy builder included node_modules/scratch/caches and deleted old archives | Rewritten (exclusions + backup + verification) |

No critical or high-severity application vulnerabilities were found in this pass.
Known remaining risks are external: visual/browser QA and production infrastructure
configuration are still pending (see the final readiness report).
