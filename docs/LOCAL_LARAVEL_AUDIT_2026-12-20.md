# Local Laravel audit — 20 December 2026

**Historical first-pass report. Follow-up fixes and current evidence are in [LOCAL_LARAVEL_AUDIT_FOLLOWUP.md](LOCAL_LARAVEL_AUDIT_FOLLOWUP.md). Outstanding items below describe the earlier state.**

Overall status: **Not complete**. Local finance fixes and dependency remediation are available for review. This is not a production sign-off or an exhaustive route-by-route audit.

## Inventory and preservation

- Laravel application: `laravel/`; PHP 8.2.12, Laravel 12.77.0, PHPUnit 11.5.58. Root README describes the separate legacy procedural PHP application; Laravel README is the framework template.
- No AGENTS.md found by repository search. Existing branch: `repair/deep-audit-phase-1`. Numerous user edits/untracked files existed before this work, including both finance views. They were preserved; only focused additions were made to those views.
- Inspected routes, authentication/session middleware, tenant concern, auth requests/controllers, finance controller/models/migrations/views, selected payroll/public/profile/task code and existing security/regression tests. The remaining controllers and workflows still need systematic review.
- Git filename inventory found no tracked `.env`, `.sqlite`, or `.log` files. Tracked SQL schema/seed/dump files exist, including `database.sql`. Their contents and Git history were not comprehensively scanned for sensitive data; no absence-of-secrets claim is made.

## Confirmed fixes

- `laravel/resources/views/accountant/fees/create.blade.php`: invoice form posted to the GET create endpoint instead of the POST store endpoint; required title was absent; description used a field the controller never saved. Corrected action, added title, mapped notes and displayed escaped validation errors.
- `laravel/app/Http/Controllers/Accountant/FinanceDeskController.php`: student selector returned users while store ambiguously searched profile IDs OR user IDs. Selector now returns school-scoped student profiles and store selects the exact profile ID.
- Invoice creation omitted non-null `issued_at`. Added timestamp. SQLite constraint code 19 was incorrectly treated as an invoice-number collision regardless of constraint type; retry now recognizes the invoice-number unique violation specifically.
- Invoice/payment amounts accepted fractional cents and values beyond DECIMAL(10,2). Added decimal precision and upper-bound validation before persistence.
- `laravel/resources/views/accountant/finance-desk.blade.php`: payment form omitted required payment_date, making normal form submission fail. Added date field and validation/success feedback.
- Regression coverage: `FinancePaymentsTest.php` adds profile collision, form contract, fractional-cent and date tests. `Wave1SecurityHardeningTest.php` adds invalid/expired/used reset-token coverage with unchanged-password assertions.

## Validation evidence

Commands below run inside `laravel/` unless specified.

| Command/check | Observed result |
| --- | --- |
| Initial `php vendor/phpunit/phpunit/phpunit --no-progress` | 211 tests, 773 assertions, 3 skipped, exit 0 |
| New finance regressions before fixes | 8 tests, 26 assertions, 3 failures; form action, invoice creation, fractional cents |
| Payment-date regression before fix | 1 test, 2 assertions, 1 failure |
| Full suite after finance/dependency changes | 215 tests, 785 assertions, 3 skipped, exit 0 |
| Final full suite including reset rejection and partial-payment KPI regression | 217 tests, 798 assertions, 3 skipped, exit 0 |
| Final targeted finance + reset rejection coverage | 10 tests, 44 assertions, exit 0 |
| PHP lint over app/config/routes/database/tests | 195 files, zero syntax errors (before final reset test addition; final added test executed successfully) |
| `composer check-platform-reqs` | All installed package requirements pass on local PHP 8.2.12 |
| `php artisan route:list --except-vendor` | 145 routes, exit 0 |
| `php artisan view:cache` | Pass after view changes; `view:clear` run afterward |
| `npm.cmd run build` | Vite 6.4.6 pass, 62 modules; CSS 47.88 kB / gzip 8.88 kB; JS 60.15 kB / gzip 22.59 kB |
| `composer audit --locked --format=summary` after update | No security vulnerability advisories found, exit 0 |

The full suite includes existing RBAC, tenant isolation/defense-in-depth, CRUD, registration transaction, payroll, finance overpayment/cross-school/settlement, authentication/session, upload and performance regressions. Passing tests do not prove every route is secure. SQLite memory database was used. Three skipped tests are live ClamAV integration tests requiring `CLAMAV_LIVE_TEST=1` and a running clamd.

Final full suite includes all changes. The partial-payment KPI test failed before its fix (1 test, 2 assertions), then passed in the final suite. `composer validate --no-check-publish` and focused `git diff --check` also passed. Initial `route:list --compact` failed because that flag is unsupported; the corrected command above passed. Initial sandboxed Composer audit failed with curl error 7; the network-enabled retry succeeded.

## Dependency remediation

Targeted `composer update guzzlehttp/guzzle laravel/pint symfony/error-handler symfony/http-foundation symfony/http-kernel symfony/mailer symfony/mime symfony/routing --with-dependencies --minimal-changes --no-interaction --no-scripts` updated only nine packages:

- Guzzle 7.18.0 → 7.19.1; guzzlehttp/psr7 2.13.7 → 2.13.8.
- Pint 1.30.4 → 1.30.7.
- Symfony error-handler, http-foundation, http-kernel, mailer, mime and routing 7.4.26 → 7.4.27.

`laravel/composer.lock` records updates; composer.json constraints were preserved. No blind full dependency update was used. Audit reports zero remaining advisories at the time checked.

## Security and workflow limits

- Password broker defaults to `password_reset_tokens`; additive migration `2026_12_15_000002_create_password_reset_tokens_table.php` creates the matching schema. Legacy `password_resets` remains separate.
- Payment invoice lock is acquired inside a DB transaction and school predicate; existing tests exercise sequential overpayment and tenant rejection. **Concurrent MySQL requests and lock behavior have not been tested**. No isolated MySQL test database was configured or used; no existing database was modified to obtain coverage.
- Partial-payment retry idempotency still needs design/review; invoice locking alone does not identify duplicate submissions below the outstanding balance.
- Broad tracked secret/data/history scanning, all-route authorization review, real SMTP delivery and all module/manual workflows remain outstanding.
- Invoice category UI currently has no persistence contract in this controller/schema; further owner workflow review is needed.

## Performance and responsive status

- Finance open-invoice/student selectors and payroll period/structure lists use unbounded get(); large-school load testing/pagination remain outstanding. Finance eager-loads student/payments; existing performance tests cover attendance aggregation and notification pagination only.
- Finance Outstanding KPI previously summed whole open invoice amounts without subtracting partial payments. A new regression reproduced the incorrect 100 balance after paying 60; the controller now deducts payments against open invoices with school scoping.
- CDN Bootstrap/Tailwind/fonts remain in layouts; a successful Vite build does not prove these layouts use built assets or work without external connectivity.
- No speed improvement is claimed. Browser checks at 360/390/768/1366/1920 px and interactive workflow validation were **not performed**. These are outstanding work, not passed checks.

## Hostinger deployment gate — do not deploy yet

1. Confirm live domain document root and served entry point in hPanel/server configuration. Local root README and root .htaccess indicate legacy support, but do not prove what the live domain serves. No live hosting inspection took place.
2. Put the entire Laravel application outside public_html (for example a private `academics` directory). Prefer a domain document root pointing directly to that application's `public/`. If hPanel cannot change it, copy only public/ contents into public_html and carefully adapt index.php require paths to private vendor/autoload.php and bootstrap/app.php. Never copy the full repository into public_html. Test this layout in staging first; keep the existing legacy site intact until planned cutover.
3. Verify supported PHP 8.2+ and Composer requirements on the actual host, PDO MySQL, DOM/XML, Fileinfo, OpenSSL and other required extensions. Build frontend assets locally and transfer public/build with the release.
4. Back up private code, uploads, environment and database; test restoring them. Preserve the **existing APP_KEY**. Do not run key:generate. Keep .env private with host-provided DB host/name/user/password, HTTPS APP_URL, APP_ENV=production and APP_DEBUG=false. Do not paste credentials into commands/reports or .env.example.
5. Install from reviewed lock using `composer install --no-dev --prefer-dist --optimize-autoloader`. Review Composer scripts before running on the host. Allow writes only where needed: storage and bootstrap/cache; never use world-writable permissions. Verify HTTPS/session secure cookie configuration and trusted proxies against the actual topology.
6. **Do not run migrations until a staging copy of the live schema and migration history has been compared to both legacy SQL and Laravel migrations.** Existing legacy tables can collide with Laravel create-table migrations. Prepare an explicit, reviewed forward-only reconciliation plan. Never fresh/refresh/rollback/demo-seed production.
7. Verify private paths (.env, vendor, logs, source, SQL, .git) return 403/404 over HTTPS. Test login/reset/email, tenant-role matrix, invoices/payments and responsive layouts in staging. Determine actual queue/scheduler needs and Hostinger support; test any cron command privately.
8. Plan code-release rollback with previous artifact and matching data compatibility. Database recovery must use a reviewed backup/forward repair plan; do not automatically reverse migrations.

## Changed files and production actions

Session edits: FinanceDeskController.php; fees/create.blade.php; finance-desk.blade.php; FinancePaymentsTest.php; Wave1SecurityHardeningTest.php; composer.lock; this report. Existing view edits remain user-owned. Ignored generated build/cache/test artifacts were produced locally.

No Hostinger deployment, PR merge, production database action, APP_KEY regeneration or credential change was performed. Changes remain local and uncommitted.
