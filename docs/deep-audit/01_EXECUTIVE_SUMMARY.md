# 01 — Executive Summary

**Audit date:** 2026-12-15
**Repository:** `https://github.com/mohsin-gohar/academics`
**Local path:** `F:\Xampp\htdocs\student-task-manager`

## Repository state at audit start (discovered, not assumed)

| Item | Observed |
|---|---|
| Branch | `repair/wave-1` |
| HEAD | `69389c6` (Phase 15: Progress and final handover documentation) |
| Remote tracking | `origin/repair/wave-1` = `69389c6` (in sync); `origin/main` = `41a480e` |
| Working tree | Clean at start |
| Tracked files | 609 |
| Previously reported HEAD `3e17448` | An ancestor of current HEAD, not current |

No local changes were overwritten, and no source file was modified during this audit.

## Verdict

**READY FOR REPAIR** (not production ready).

Both applications are real, bootable and tested, but several confirmed defects and
owner-dependent blockers remain. Nothing found indicates the architecture must be
restarted; the defects are bounded and repairable.

## Evidence actually executed during this audit

| Check | Command | Result |
|---|---|---|
| Root PHP full suite | `php tests/run_tests.php` (isolated MySQL, port 3307) | **264/264 PASS** |
| Payment concurrency | `php tests/concurrency_payment_test.php` | **4/4 PASS** |
| Security regression | `php tests/security_invite_regression.php` | **55/55 PASS** |
| Laravel PHPUnit | `php vendor/bin/phpunit` (SQLite in-memory) | **155 tests, 591 assertions, OK** |
| Laravel migrations from scratch | `php artisan migrate --force` on throwaway MySQL DB | **30/30 applied**, 64 tables |
| PHP syntax | `php -l` on 436 tracked PHP files | **all clean** |
| Composer metadata | `composer validate --strict` | valid |
| Composer vulnerabilities | `composer audit --no-dev` | no advisories |
| Tenancy/finance/security sources | Manual inspection of auth, tenant, session, payment, push, RBAC, middleware | see reports 04–10 |

## Not executed (and therefore not claimed as passing)

- Playwright E2E (`tests/e2e/roles.spec.js`) and `tests/browser_smoke.php` — need a
  running web server, seeded DB and browser; not run in this audit.
- Vite production build / npm audit — no `package-lock.json` exists; build output
  (`public/build`) is gitignored. `npm audit` fails with `ENOLOCK`.
- ClamAV malware scan — scanner not present in the environment.
- Core Web Vitals / Lighthouse — no browser measurement infrastructure.
- Live Cloudflare, DNS, HTTPS, SMTP delivery, Hostinger account checks.
- GitHub Actions execution (workflows reviewed statically only).

## Confirmed top findings

| # | Severity | Finding |
|---|---|---|
| 1 | HIGH | Root FTP deployment workflow (`.github/workflows/deploy.yml`) uploads the whole repository to `htdocs/` without excluding `laravel/`; the documented Hostinger root-app step likewise copies everything. One app's deploy ships the other app's files. |
| 2 | MEDIUM | `auth/auto_login.php` does not put `session_version` in the session, while `enforceSession()` requires it. Auto-login sessions are rejected on the next protected page (`session_revoked`). |
| 3 | MEDIUM | `llms.txt` and `index.md` are blocked by the root `.htaccess` (`*.txt` except robots, `*.md`). GEO assets exist in git but are not served by Apache. |
| 4 | MEDIUM | `sitemap.xml` still contains the unresolved `{APP_DOMAIN}` placeholder; `robots.txt` references `Sitemap: /sitemap.xml` as a relative URL, which the robots spec does not accept. |
| 5 | MEDIUM | Documentation is materially stale: it reports 27 Laravel migrations / 30 tables and 51 root tables; actual state is 30 migrations / 64 tables (Laravel) and 56 tables (root standalone). |
| 6 | MEDIUM | `docs/production/BACKUP_AND_RECOVERY.md` gives `mysqld ... > backup.sql` instead of `mysqldump`; the documented backup procedure is wrong. No backup script or restore test exists. |
| 7 | MEDIUM | Laravel frontend cannot be built with the documented `npm ci` because no lockfile is committed; `public/build` is gitignored. Deployment requires Node on the host or a manual asset upload. |
| 8 | MEDIUM | Laravel ERP has no HTTP surface for many schema modules (examinations, results, timetable, subjects, fee structures, reports, school settings, subscriptions, emergency alerts, transport fleet tables, library catalogue). Models/migrations exist; workflows do not. |
| 9 | MEDIUM | `RegisterController` creates the school and admin user without a transaction: a failure after `School::create()` leaves an orphan tenant. |
| 10 | MEDIUM | Laravel public contact form has no throttling, honeypot or retention policy, and Laravel has no CSP (root app does). |

## Security posture summary

Static and dynamic checks found **no** SQL injection through string interpolation in
application queries, no `eval`/`system`/`unserialize` in application code, no hardcoded
API secrets, no tracked `.env` files, no Clarity/session-replay tracking, and no
`{!! !!}` raw output in Blade. Authentication uses bcrypt/`Hash::make`, CSRF is
enforced, session IDs are regenerated at login, tenant scoping is explicit and covered
by dedicated isolation tests. Residual risks are listed in reports 07–08.

## What the owner still has to decide / provide

1. Production host (Hostinger vs current InfinityFree FTP target).
2. Production domain (needed for sitemap/canonical/SEO).
3. Credential rotation for historically exposed lab hashes.
4. Cloudflare activation (documented only, not active).
5. Whether the Laravel ERP must reach feature parity with the root app or is
   intentionally a subset.
