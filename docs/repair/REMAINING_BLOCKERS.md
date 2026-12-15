# Remaining Blockers

**Date:** 2026-12-15
**Branch:** `repair/deep-audit-phase-1` (HEAD `69389c6` + uncommitted repairs)
**Verdict:** not production ready until the owner-dependent blockers below are resolved.
No blocker is a code-level showstopper for either application; they are decisions,
credentials, external services and scope approvals.

## 1. Owner decisions (cannot be resolved by engineering)

| # | Blocker | Severity | Why it blocks | Current evidence |
|---|---|---|---|---|
| 1 | **Production domain** (`APP_DOMAIN`) | HIGH | Sitemap, robots, `llms.txt`, canonical URLs and the deploy guard need it. Deployment refuses to run with `{APP_DOMAIN}`. | `scripts/configure_public_domain.php --check` exits 1 until configured |
| 2 | **Hosting provider** (Hostinger vs InfinityFree) | HIGH | CI currently targets InfinityFree; Hostinger docs exist and are untested. | `deploy.yml`, `docs/production/HOSTINGER_DEPLOYMENT.md` |
| 3 | **Push/deploy approval** | HIGH | All work is local/uncommitted on `repair/deep-audit-phase-1`; nothing is pushed. | `git status`; no upstream branch |
| 4 | **Production credentials** (DB ×2, SMTP, Laravel `APP_KEY`) | HIGH | Cannot run in production without them. | `.env.example` placeholders only |
| 5 | **Credential rotation** for historically exposed lab hashes | HIGH | Treat the seeded hashes as compromised. | `README.md`, `config/db.php` demo block |
| 6 | **Cloudflare activation** | MEDIUM | Documented but not configured; DNS changes need approval. Must configure trusted proxies first. | `docs/production/CLOUDFLARE_CONFIGURATION.md` |
| 7 | **Laravel module scope** (exams, results, timetable, subjects, fee structures, reports, school settings, subscriptions) | HIGH | Schema/models exist but no HTTP workflows; business rules must not be invented. | `docs/repair/OWNER_DECISIONS_REQUIRED.md` |
| 8 | **Fee/refund/receipt policy** | MEDIUM | No refund or receipt workflow exists in either app. | Deep audit report 10 |
| 9 | **Privacy policy & retention** (contact messages, activity logs, uploads) | MEDIUM | Personal data is stored indefinitely; no in-app policy. | Deep audit report 08 |
| 10 | **CSP enforcement** | MEDIUM | Report-only with `'unsafe-inline'` until inline scripts/styles migrate to nonces. | `laravel/config/security.php` |
| 11 | **Malware scanning** for uploads | MEDIUM | No ClamAV or external scanner. | Deep audit report 16 |
| 12 | **Vercel Analytics consent** | LOW | Env-gated cookieless script without a consent UI. | `includes/vercel_analytics.php` |

## 2. External services not configured

- Cloudflare DNS/WAF/cache: not active.
- SPF/DKIM/DMARC: no sending domain or mail provider selected.
- SMTP delivery: unverified (no credentials, no test email sent).
- GitHub Actions: workflows are static-reviewed only; no runner executed them in this environment.
- Search Console / Bing Webmaster: no indexing evidence exists.

## 3. Environment blockers during this audit

| Item | Status |
|---|---|
| Hostinger/shared-hosting account | Unavailable - all hosting rows need owner verification |
| Production databases | Not used - only isolated MySQL on port 3307 |
| XAMPP MySQL data directory | Untouched by instruction |
| ClamAV | Not installed |
| GitHub runner / push access | Not used |
| Browser E2E | Available locally (Playwright + Chromium); executed in this audit, see `MOBILE_AND_BROWSER_VERIFICATION.md` |

## 4. Technical debt (non-blocking, recommended)

1. Global tenant scope / repository layer for defense in depth.
2. Full-text or prefix search indexes instead of `LIKE '%…%'`.
3. Queue email and push instead of synchronous delivery.
4. Paginate finance-desk, student and library listings.
5. Laravel public SEO (canonical, Open Graph, sitemap, robots).
6. Consolidate the 100+ historical markdown reports into one canonical status document.
7. Add PHPStan/Psalm and a11y tooling to CI.

## 5. What is NOT a blocker

- No Redis, queue worker, cron, Docker or VPS is required.
- Both databases migrate from scratch (30/30 Laravel, 64 tables, 127 FKs).
- No MongoDB dependency exists; MySQL is the only database.
- Frontend build is reproducible (`npm ci && npm run build` verified).
- Backups and restores are verified for both databases (56 and 64 tables).
