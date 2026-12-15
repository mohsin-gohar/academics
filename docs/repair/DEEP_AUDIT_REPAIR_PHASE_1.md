# Deep Audit Repair — Phase 1

**Branch:** `repair/deep-audit-phase-1` (created from `69389c6` on `repair/wave-1`)
**Date:** 2026-12-15
**Input:** `docs/deep-audit/` (25 reports), verdict READY FOR REPAIR
**Status:** Phase 1 owner-independent repairs complete; ambiguous module work not started.

## 1. Initial safety check

| Item | Observed |
|---|---|
| Branch before repair | `repair/wave-1` |
| HEAD | `69389c6` (matches the reported audited revision) |
| Working tree | Clean apart from the untracked `docs/deep-audit/` reports |
| Audit reports preserved | Yes — no file in `docs/deep-audit/` was modified |
| User work preserved | Yes — no existing change was reverted or overwritten |
| New branch | `repair/deep-audit-phase-1` (no history rewrite) |

## 2. Findings addressed

| # | Finding (deep audit) | Repair | Evidence |
|---|---|---|---|
| 1 | Root deploy ships `laravel/` into the root webroot (03, 20) | FTP exclusions + manifest verification + separate Laravel packaging workflow + rewritten deployment guide | `DEPLOYMENT_SEPARATION_VERIFICATION.md` |
| 2 | Auto-login never sets `session_version` (04, 23) | Atomic token consumption returns the authoritative row; session helper pins the version; single comparison function used by `enforceSession` | `tests/DeepAuditRepairTest.php` (36 new checks) |
| 3 | `llms.txt` / `index.md` blocked by `.htaccess` (12) | FilesMatch exceptions for exactly those two public files; private patterns retained; simulated-regex test | Root suite `.htaccess` checks |
| 4 | `sitemap.xml` `{APP_DOMAIN}` + relative robots sitemap (12) | Deploy-time renderer from `APP_DOMAIN`; deploy refuses unresolved placeholders; no domain invented | Domain round-trip below |
| 5 | Stale migration/table counts (09, 21) | Canonical docs corrected; historical snapshots left intact | Section 5 |
| 6 | Backup guide uses `mysqld` (18) | Corrected guide + safe backup/restore tool; restoration tested | Section 4 |
| 7 | No npm lockfile / `npm ci` impossible (11, 19, 20) | `package-lock.json` pinned to installed baseline; `npm ci` + build verified; CI build step added | Section 4 |
| 8 | Missing CSP, unthrottled contact form, non-transactional registration (05, 08) | Report-only CSP with env enforcement; 5/10 min throttle + honeypot; `DB::transaction` registration | 8 new Laravel tests |

## 3. Files changed

**Modified (26):**
`.github/workflows/deploy.yml`, `.github/workflows/laravel.yml`, `.htaccess`, `README.md`,
`INFINITYFREE_DEPLOYMENT_GUIDE.md`, `auth/auto_login.php`, `includes/functions.php`,
`includes/tenant.php`, `llms.txt`, `robots.txt`, `sitemap.xml`, `tests/run_tests.php`,
`docs/production/{BACKUP_AND_RECOVERY,HOSTINGER_DEPLOYMENT,PRODUCTION_READINESS,CLOUDFLARE_CONFIGURATION,SECURITY_HARDENING,CI_CD_GUIDE,SEO_GEO_IMPLEMENTATION}.md`,
`docs/progress/PROJECT_COMPLETION_CHECKPOINT.md`,
`laravel/.env.example`, `laravel/package.json`,
`laravel/app/Http/Controllers/{Auth/RegisterController,PublicSiteController}.php`,
`laravel/app/Http/Middleware/SecurityHeaders.php`,
`laravel/resources/views/public/contact.blade.php`.

**New:**
`.github/workflows/laravel-package.yml`, `includes/seo.php`,
`scripts/{configure_public_domain,deploy_manifest,database_backup}.php`,
`tests/DeepAuditRepairTest.php`,
`laravel/package-lock.json`, `laravel/config/security.php`,
`laravel/tests/Feature/{ContactFormTest,CspHeaderTest,RegistrationTransactionTest}.php`,
and the `docs/repair/` reports.

No `.env` file, production database, DNS record or credential was touched.

## 4. Root causes and implementation

### 4.1 Deployment separation
**Root cause:** a single FTP action over the whole checkout with no `laravel/` exclusion.
**Fix:** `**/laravel/**`, `**/scripts/**`, `**/docs/**` exclusions; `scripts/deploy_manifest.php`
computes the deployable set from `git ls-files` with the same rules and fails on any
cross-app or private file; the Laravel ERP now has its own artifact workflow and its
document root is `laravel/public`. The root deploy job also refuses to run until
`APP_DOMAIN` is configured and the public placeholders are resolved.

### 4.2 Auto-login session version
**Root cause:** `auth/auto_login.php` duplicated token logic and forgot
`$_SESSION['session_version']`; `enforceSession()` rejects sessions without it.
**Fix:** `consume_auto_login_token()` now locks the row, validates expiry/account/school/
parent-auto-login policy, invalidates the token and returns the joined user row including
the **current** `session_version`; `establish_auto_login_session()` regenerates the session
ID (when headers allow) and stores that version. `session_version_matches()` is the single
comparison used by `enforceSession()`. A client can never supply the version.
Tests cover: valid token, single-use replay, malformed token, expired token, version bumped
after issuance (no stale pin), stale-version rejection.

### 4.3 SEO / GEO accessibility
**Root cause:** the blanket `*.txt`/`*.md` deny rules predated the GEO files.
**Fix:** `(?!robots\.txt$|llms\.txt$).*\.txt` and `(?!index\.md$).*\.md`; `.env`, SQL, logs,
README and other markdown remain denied. `includes/seo.php` renders the sitemap, the
absolute robots sitemap line and `llms.txt` links from a validated domain (scheme, path and
`{PLACEHOLDER}` rejected). No domain was invented.

Round-trip evidence: with placeholders `--check` exits 1 ("Unresolved public placeholders
in: sitemap.xml, llms.txt"); after `--write --domain=school.example.org`, `--check` exits 0;
the repository templates were then restored (check exits 1 again by design).

### 4.4 Backup / restore
**Root cause:** the guide used the server binary (`mysqld`) instead of `mysqldump`.
**Fix:** corrected guide plus `scripts/database_backup.php` (password via `MYSQL_PWD`,
destination outside the webroot enforced, SHA-256 sidecar, dump integrity checks,
disposable-target allowlist on loopback only).

Executed restoration tests on the isolated MySQL (port 3307):

| Source | Dump | Restored DB | Tables | Exit |
|---|---|---:|---:|---:|
| `edusphere_standalone` | 94,179 B | `edusphere_standalone_restore_test` | 56 | 0 |
| `edusphere_erp` | 96,895 B | `edusphere_erp_restore_test` | 64 | 0 |

### 4.5 Frontend reproducibility
`package-lock.json` was generated pinned to the already-installed versions
(`vite 6.4.6`, `tailwindcss 4.3.5`, `axios 1.22.0`, `concurrently 9.2.5`,
`laravel-vite-plugin 1.3.0`, `@tailwindcss/vite 4.3.5`), then the original semver ranges
were restored in `package.json` (only an `engines.node >= 20` field was added).
`npm ci` → exit 0; `npm run build` → exit 0 (62 modules, manifest + CSS/JS emitted).
Assets are built in CI / packaging, not committed (`public/build` remains gitignored).

### 4.6 Laravel security
- **CSP:** `SecurityHeaders` sends `Content-Security-Policy-Report-Only` by default and
  `Content-Security-Policy` when `CSP_ENFORCE=true` (`config/security.php`). Allowed
  origins are the ones actually referenced by the Blade views. `'unsafe-inline'` remains a
  documented exception until inline scripts/styles are migrated to nonces.
- **Contact form:** honeypot field + 5 submissions / 10 minutes per IP; validation intact.
- **Registration:** school and admin user now created in one `DB::transaction`.

## 5. Documentation consistency

| Metric | Before | Corrected |
|---|---|---|
| Laravel migrations | 27 | **30** (source files; 30 applied) |
| Laravel tables | 30 | **64** (fresh MySQL database) |
| Root tables | 51 | **56** (`edusphere_standalone`, isolated MySQL) |
| Root tests | 264 | **300** (executed) |
| Laravel tests | 155 | **167**, 630 assertions (executed) |

Canonical status documents (`docs/production/PRODUCTION_READINESS.md`,
`docs/progress/PROJECT_COMPLETION_CHECKPOINT.md`, `README.md`) were updated. Historical
snapshots in `docs/final/` and `docs/audit/` were deliberately left unchanged as records.
Source-level counts (files) are now explicitly distinguished from environment-specific
database counts.

## 6. Tests executed (this phase)

| Check | Command | Exit | Result |
|---|---|---:|---|
| Root suite | `php tests/run_tests.php` | 0 | **300/300 PASS** |
| Payment concurrency | `php tests/concurrency_payment_test.php` | 0 | **4/4 PASS** |
| Security regression | `php tests/security_invite_regression.php` | 0 | **55/55 PASS** |
| Laravel PHPUnit | `php vendor/bin/phpunit` (in `laravel/`) | 0 | **OK, 167 tests, 630 assertions** |
| Laravel migrations (fresh DB) | `php artisan migrate --force` | 0 | **30/30, 64 tables** |
| PHP syntax (full working tree) | `php -l` over 476 PHP files (vendor/node_modules excluded) | 0 | all clean |
| Composer metadata / audit | `composer validate --strict`; `composer audit --no-dev` | 0 / 0 | valid; no advisories |
| Frontend reproducible install | `npm ci` | 0 | installed from lockfile |
| Frontend production build | `npm run build` | 0 | manifest + assets emitted |
| npm audit | `npm audit --omit=dev` | 0 | 0 vulnerabilities |
| Root deploy manifest | `php scripts/deploy_manifest.php root --verify` | 0 | 194 included / 415 excluded |
| Laravel deploy manifest | `php scripts/deploy_manifest.php laravel --verify` | 0 | 242 included / 367 excluded |

Environment: Windows, PHP 8.2.12, Composer 2.10.3, Node 26.14 / npm 11, isolated MySQL on
127.0.0.1:3307. The XAMPP data directory was never touched.

## 7. Remaining risks

- CSP is report-only with `'unsafe-inline'` until inline scripts/styles are migrated.
- The production domain is still unset by the owner; the deploy guard blocks it.
- GitHub Actions workflows were statically reviewed, not executed.
- Playwright/browser E2E and Core Web Vitals remain unexecuted in this environment.
- `FTP-Deploy-Action` glob behavior was not executed; the CI manifest is the independent check.
- The `index.md` exception applies by basename; future `index.md` files in private folders would also be served (only the root file exists today).
- Backup automation depends on `mysqldump`/`mysql` being available on the host and on an owner-scheduled cron; no schedule exists in the repository.
- Cloudflare is not active; trusted-proxy handling must be implemented before it is.

## 8. Owner-dependent blockers

See `OWNER_DECISIONS_REQUIRED.md`. No ambiguous module (exams, results, timetable, subjects,
fee structures, reports, settings, subscriptions) was implemented. No domain, host,
credential, pricing or grading policy was invented.

## 9. Not done

- No deployment, push, DNS change, credential rotation, database reset or Clarity/Cloudflare activation.
- No development of owner-dependent Laravel modules.

## 10. Live local preview run (2026-12-15, after Phase 1 repairs)

Both applications were served locally and crawled per role. Nothing was deployed.

| App | Command | Database |
|---|---|---|
| Root PHP | `php -S 127.0.0.1:8090 -t .` with `APP_ENV=local DB_HOST=127.0.0.1 DB_PORT=3307 DB_NAME=edusphere_test` | isolated `edusphere_test` |
| Laravel ERP | `php artisan serve --host=127.0.0.1 --port=8001` with `DB_*` overrides | isolated `edusphere_preview` (fresh `migrate --seed`) |

Crawled: public pages (7 root, 6 Laravel), then authenticated pages for
super_admin, school_admin, principal, accountant, hr_manager, librarian, transport,
teacher, student and parent, plus ID-based detail/edit pages
(students, courses, tasks, invoices, messages, users, grades, events, library issues,
transport allocations, employees, expenses, payroll). Result after fixes: **no PHP
runtime errors**.

Runtime defects found and fixed during this preview:

| Severity | Defect | Root cause | Fix | Regression |
|---|---|---|---|---|
| MEDIUM | `GET /library/issues/create` → 500 `Unknown column library_issues.library_copy_id` | `LibraryCopy::issues()/activeIssue()` and `LibraryIssue::copy()` relied on Eloquent's default foreign key, but the schema uses `copy_id` | Explicit `copy_id` on the three relations | `LibraryIssueTest` create-page + relation tests |
| MEDIUM | `GET /parent/children/{id}` → 500 `Undefined variable $school` (then `$attendanceData`, `$invoiceData`, `$leaveRequests`) | `ParentController::child()` passed a different variable set than `parent/child-dashboard.blade.php` renders | Controller now passes the view contract (`school`, `attendanceData`, `invoiceData`, `leaveRequests`) computed from the tenant-scoped child | `ParentChildPageTest` (linked child 200, unlinked child 404) |

Authorization observation (not changed): `school_admin` receives 403 on
`/academic/sections/create` while `SchoolClass` writes allow `school_admin`.
`SectionsController::WRITE_ROLES` omits `school_admin`. This is a policy
inconsistency, not a runtime error; it is recorded in
`OWNER_DECISIONS_REQUIRED.md` because changing it would alter RBAC.

Final suites after these fixes: root **300/300**, Laravel **167/167 (630 assertions)**.

