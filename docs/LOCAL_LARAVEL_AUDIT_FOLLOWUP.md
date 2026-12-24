# Laravel audit follow-up

**Current owner-approved scope: local production preparation now; no live email checks or Hostinger deployment until requested later. Local release package and current readiness evidence: [PRODUCTION_HANDOFF.md](PRODUCTION_HANDOFF.md).**

Final additional verification: real portable ClamAV engine with controlled EICAR-only test signatures passed the complete SQLite suite: **223 tests, 843 assertions, zero failures, zero skips**. This does not establish production antivirus signature coverage. Production package verifier passed 6,526 files; production platform requirements pass. ZIP includes .htaccess, built assets and the new migration, excludes .env and private runtime data. Temporary ClamAV daemon stopped after tests.

Status: **Blocked for production acceptance by external verification**. Local fixes and reproducible tests are available, uncommitted. This report supersedes the first-pass report's outstanding-check list. No blanket claim that every possible defect is absent is made.

## Additional confirmed fixes

- Gradebook routes used generic staff middleware: accountants, HR, librarians and transport staff could access assessments. Applied the canonical `grades.enter` permission to the complete route group, before validation and writes.
- HR employee listing and expense listing lacked read authorization. Added explicit HR role allowlist (including principal) and expenses.manage gate.
- School admins were omitted from section write roles despite managing classes. Added school_admin consistently.
- Transport forms sent student profile IDs while the controller validated/looked up user IDs. Fixed exact school-scoped profile lookup; profiles without login accounts render correctly. Stop validation now requires the chosen route as well as school; academic_session matches the schema's 20-character limit.
- Payment retries could create duplicate partial payments. Added required UUID request_id, hidden form field, nullable column for historical rows and unique (school_id, request_id) constraint. The invoice row lock serializes same-invoice attempts; an identical request returns success without another row; conflicting reuse is rejected. Existing clients must send a UUID per intended payment and preserve it on retries. A new reviewed migration is required before deploying this code.
- Parent dashboard, child page and fee summaries overstated balances after partial payments. Deduct actual payments and include partial payments in collected totals; eager-load the ledger. Fee view expected an object while the controller returned an array, hiding invoices/totals; corrected view contract. Nullable invoice due dates no longer crash parent pages.
- Reset-password validation now requires string token/password, rejecting array payloads before the password broker.
- Layouts depended on remote Tailwind/Bootstrap while ignoring built assets. Added pinned local Bootstrap 5.3.8, compiled Tailwind and Bootstrap through Vite, and wired authenticated, guest and public layouts to the build. Removed runtime Tailwind configuration/CDN scripts. Fonts/icons still have optional remote dependencies; offline use falls back to system fonts and icons may be unavailable.
- Added responsive header wrapping and table scrolling. Replaced nonfunctional announcement status links with status badges; removed invoice Category selector that had no persistence contract.
- Paginated HR employees, library issues, transport allocations, expenses and payroll periods at 25 rows, with navigation. Reference selectors and some other lists still load all matching records; large-school load testing remains advisable. No measured speedup is claimed.
- Fixed existing test fixtures that assumed auto-increment IDs restart at 1 or inserted invalid enum role `teacher-2`. Explicit ID-collision regression is now database-independent.

## Evidence

- Final full SQLite run: 223 tests, 830 assertions, 3 skipped, exit 0.
- Final full isolated MariaDB 10.4.32 run: 223 tests, 830 assertions, 3 skipped, exit 0. This verifies MariaDB compatibility, not a separate Oracle MySQL 8 runtime.
- Three skips require a running ClamAV daemon and explicit CLAMAV_LIVE_TEST=1. Mocked upload/scanner regressions run in the suite; no live antivirus claim is made.
- `node tests/audit/audit-payment-concurrency.cjs`: separate PHP processes and MariaDB connections. Simultaneous 60+60 against 100 produced one acceptance, one rejection, one payment row totaling 60. Same request UUID submitted twice for 20 produced two successful responses but one row totaling 20. PASS. These are controller transaction tests, not a concurrent HTTP benchmark.
- `node tests/audit/audit-smtp.cjs`: loopback SMTP server accepted exactly one synthetic reset notification containing the reset link. No real inbox was contacted, no message or token printed. PASS.
- Final browser harness: **126 checks, zero failures**. Ten synthetic role logins, authenticated and public pages at widths 360/390/768/1366/1920, and real browser invoice creation plus partial payment. Initial authenticated run found 11 overflow cases; extended guest coverage found missing guest build integration, fixed and rerun. Evidence: scratch/audit-responsive-results.json. These are automated status/overflow/form checks, not a claim of pixel-perfect visual review.
- Vite build PASS: 66 modules, CSS 260.57 kB (gzip 37.57), JS 141.25 kB (gzip 46.95). These totals now include Bootstrap previously fetched remotely; they are not comparable to the earlier incomplete bundle as a speed metric.
- npm install/audit reported zero vulnerabilities. Composer locked audit previously returned zero advisories; no subsequent Composer dependency changes were made.
- PHP lint: 197 application/config/routes/migration/test files, zero errors at the recorded lint run. Later reset-request change executed in passing targeted tests. Composer validate, Blade cache compilation/clear and 145-route inventory pass. Focused git diff --check passes after whitespace cleanup.
- Deployment manifest validation: 256 current manifest files, no cross-application or private files included. New untracked local files must be reviewed/committed before Git-based packaging; do not deploy an artifact omitting the new migration. No deployment package was uploaded.
- Secret-pattern scan: tracked PHP/JSON/YAML/SQL/example/Markdown files checked for AWS key IDs, private-key headers, GitHub tokens and OpenAI project keys; zero matches. Git history filename inventory found no tracked .env/.env.production/.sqlite/.log paths. This is a limited pattern/history-path scan, not proof that dumps or all historical blobs contain no sensitive material. Existing tracked SQL must remain private and be reviewed before publishing the repository.
- SQL/XSS/mass-assignment static search covered raw SQL APIs, unescaped Blade output, shell/eval/unserialize, request-all create/update and upload persistence. Routes, canonical permission matrix, session/tenant middleware and controllers were inspected with existing role/tenant regression coverage. A static search and passing suite do not prove every possible access path secure.

## Reproduction and initial failures

Run commands inside laravel unless prefixed node tests/audit (repository root):

```
php vendor/phpunit/phpunit/phpunit --no-progress
php artisan route:list --except-vendor
php artisan view:cache
php artisan view:clear
composer check-platform-reqs
composer validate --no-check-publish
composer audit --locked
npm.cmd run build
```

For MariaDB use only a disposable instance: DB_CONNECTION=mysql, DB_HOST=127.0.0.1, DB_PORT=33319, DB_DATABASE=academics_audit_test, DB_USERNAME=root, DB_PASSWORD empty on the isolated loopback-only instance created for this audit. Never use those test overrides on a shared/production instance. PHPUnit RefreshDatabase operates on the configured test database. Integration harness setup and limits: [tests/audit/README.md](../tests/audit/README.md).

Initial MariaDB run exposed five fixture errors and one ID-collision assertion failure; fixed their causes and reran successfully. One later run overlapped the concurrency fixture with the suite, producing three row-count failures; rerunning alone passed. Browser harness selectors were corrected for real role-dashboard redirects, the separate Sign Out submit button, and choosing the newly created invoice rather than a previously partially paid fixture. These harness failures are not hidden as successful runs.

## External gates — exact limits

1. Live Hostinger document root, PHP/extensions, HTTPS, permissions, private-file HTTP denial, backups and live schema/migration history require account/server access. Tool discovery/search exposed only agent-readiness/changelog operations, not hosting website/PHP/filesystem/database configuration. No live configuration was guessed or changed. Use the project-specific safe deployment checklist in the first-pass report; **do not execute migrations until the live schema/history reconciliation is reviewed**. The new payment migration is additive but still requires that review.
2. Real SMTP authentication/TLS, provider acceptance and actual inbox/spam delivery require the intended deployment mail account and test recipient. Local SMTP transport and reset-token behavior pass; those do not establish live delivery.
3. Live ClamAV tests need an actual clamd daemon. No daemon was available/started. Do not claim uploads are live-scanned unless the deployment scanner is configured and tested.

No deployment, production database mutation, APP_KEY regeneration, credential alteration, PR merge or outbound real-user email occurred. Existing .env files and user edits were preserved. Temporary databases contain synthetic records only and stay outside the Laravel public directory.

The isolated MariaDB and temporary Laravel server were stopped after verification. Disposable fixture files remain under protected scratch for local evidence.

## Session changes

Controllers: Academic/SectionsController, Accountant/FinanceDeskController, Hr/EmployeeController, Hr/PayrollController, Library/LibraryIssuesController, Parent/ParentController, Principal/ExpensesController, Transport/TransportAllocationsController. Also routes/web.php, Requests/Auth/ResetPasswordRequest, Models/Payment and the new 2026_12_20_000001_add_payment_request_id migration.

Frontend: package.json/package-lock.json, resources/css/app.css, resources/js/app.js; components/app-layout and guest-layout, public/layout; accountant forms, parent fee/child pages, transport create/edit; paginated HR/library/transport/expense/payroll views and announcement status view. Some already contained user edits; only focused changes were layered onto them.

Tests: new RemainingAuditTest; FinancePaymentsTest, ForgotPasswordEnumerationTest, TaskAssignmentTest, ParentChildPageTest; integration harnesses under tests/audit. Earlier session also changed composer.lock and Wave1SecurityHardeningTest. Both audit reports are local documentation. Generated build/cache/fixture/result files are ignored artifacts, not production data.

CI: `.github/workflows/laravel.yml` now runs PHPUnit after building the Vite manifest required by the layouts, and generates an ephemeral CI-only key in the test process without writing any .env. Workflow was inspected locally; no remote GitHub Actions execution is claimed.
