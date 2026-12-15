# 25 — Final Repair Roadmap

**Verdict: READY FOR REPAIR.** Priority order below. This roadmap is a proposal; per the
audit rules, no repair is implemented until the owner approves it.

## P0 — Correctness / deployment blockers (fix first)

| # | Item | Location | Recommended correction |
|---|---|---|---|
| 1 | Cross-app FTP deployment | `.github/workflows/deploy.yml`; `docs/production/HOSTINGER_DEPLOYMENT.md` | Exclude `laravel/**` from the root deploy (or deploy each app from its own artifact/workflow). |
| 2 | Auto-login rejected by session enforcement | `auth/auto_login.php` | Select `session_version` and set `$_SESSION['session_version']`; also unset `school_id` instead of storing `null`. |
| 3 | Backup guide command wrong | `docs/production/BACKUP_AND_RECOVERY.md` | Replace `mysqld` with `mysqldump --single-transaction --routines --triggers`; add a tested restore procedure. |
| 4 | Documented frontend build impossible | `laravel/package-lock.json` (missing), `docs/production/HOSTINGER_DEPLOYMENT.md` | Commit the lockfile; run `npm ci && npm run build` once and verify; or commit built assets for the chosen host. |
| 5 | Sitemap domain placeholder | `sitemap.xml` | Replace `{APP_DOMAIN}` with the production domain (owner must provide it). |

## P1 — Security / privacy / SEO hardening

| # | Item | Location | Recommended correction |
|---|---|---|---|
| 6 | GEO files not served | `.htaccess` | Add explicit exceptions for `llms.txt` and `index.md` (or move them to allowed paths). |
| 7 | Relative sitemap directive | `robots.txt` | Use an absolute `https://domain/sitemap.xml`. |
| 8 | No CSP in Laravel | `SecurityHeaders.php`, Blade layouts | Migrate inline scripts, then add a nonce-based CSP. |
| 9 | Contact form abuse/PII | `PublicSiteController::submitContact` | Add throttle + honeypot, define retention/deletion. |
| 10 | Registration not transactional | `Auth\RegisterController` | Wrap school + admin creation in `DB::transaction`. |
| 11 | Account enumeration on forgot password | `Auth\ForgotPasswordController` | Return a generic success message. |
| 12 | Trusted proxies missing for Cloudflare | both apps | Configure trusted proxies before edge activation. |
| 13 | Broadcast notification read state | `NotificationsController::markAsRead` | Require `user_id = current user` (create per-user rows for broadcasts). |
| 14 | Payroll mark-paid race | `Hr\PayrollController::pay` | `lockForUpdate` on the period inside the transaction. |
| 15 | Malware scanning absent | assignment uploads | Add ClamAV or an external scan before enabling uploads in production. |

## P2 — Completeness / quality

| # | Item | Recommended correction |
|---|---|---|
| 16 | Laravel missing modules | Prioritize: school settings, fee structures, examinations/results, timetable, reports. Either implement or remove the unused schema and stop claiming completeness. |
| 17 | Laravel SEO | Add canonical/OG/Twitter/robots to public layout; add robots.txt + sitemap for the Laravel domain. |
| 18 | Pagination / performance | Paginate finance desk, student roster, library issues; queue email/push; add search indexes. |
| 19 | Documentation consolidation | Keep one canonical status document; correct 27→30 migrations, 30→64 tables, 51→56 tables; remove stale marker. |
| 20 | Static analysis | Add PHPStan/Psalm and fix baseline issues; add axe/Lighthouse once browser tests run. |
| 21 | Refund/reversal and receipts | Owner decision; if approved, add audited reversal workflow (never delete payments). |
| 22 | npm/Vite reproducibility | Lockfile + CI build step. |

## Owner-dependent decisions (cannot be fixed by engineering alone)

1. **Production host**: Hostinger vs InfinityFree (current FTP target).
2. **Production domain**: required for sitemap, canonical URLs, SPF/DKIM/DMARC.
3. **Credential rotation**: historically exposed seeded hashes must be rotated at production setup.
4. **Cloudflare activation**: DNS/nameserver change requires owner approval.
5. **Laravel scope**: must it reach feature parity with the root app or remain a subset?
6. **Fee structures / refunds / receipts**: confirm the financial scope.
7. **Privacy policy & data retention**: approve policy for minors' data, contact messages, logs.
8. **Clarity/analytics**: confirm the no-tracking default and Vercel Analytics decision.

## Suggested acceptance gate for "PRODUCTION READY"

- [ ] P0 items fixed and re-tested.
- [ ] Root deployment no longer contains `laravel/`; Laravel deployment builds from a lockfile.
- [ ] Production domain configured; sitemap/robots/llms/index.md served and validated.
- [ ] Backups executed and restored into an isolated database successfully.
- [ ] Playwright/smoke suites executed in CI (or locally) and green.
- [ ] Cloudflare (if used) configured with trusted proxies; WAF/rate rules verified.
- [ ] Owner signs off on Laravel module scope and privacy policy.
