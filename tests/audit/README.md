# Local integration audit harnesses

Run from repository root. Requires existing Composer/npm installs and Playwright Chromium. All records are synthetic. Never point these at an existing database or deploy these scripts publicly.

- `php tests/audit/audit-browser-fixture.php`: creates **new** scratch/audit-browser.sqlite and refuses to replace it. Uses Laravel migrations on this isolated file.
- Serve Laravel on 127.0.0.1:8193 with APP_ENV=testing, APP_DEBUG=false, DB_CONNECTION=sqlite, DB_DATABASE set to the absolute scratch/audit-browser.sqlite path, SESSION_DRIVER=file, CACHE_STORE=array, MAIL_MAILER=array. Preserve the existing application key.
- `node tests/audit/audit-responsive.cjs`: synthetic role logins; 90 page/viewport checks at widths 360, 390, 768, 1366, 1920; writes scratch/audit-responsive-results.json. Requires the frontend build.
- `node tests/audit/audit-smtp.cjs`: starts a loopback-only SMTP sink, sends a reset notification to a synthetic account, checks delivery and presence of a reset link without printing the message/token. Uses only the synthetic SQLite fixture.
- `node tests/audit/audit-payment-concurrency.cjs`: requires an **isolated** MariaDB instance at 127.0.0.1:33319 with disposable database academics_audit_test and migrations applied. Uses the fixture instance's root account without a password on loopback only. Creates synthetic invoices, runs two PHP processes against each and checks rejected overpayment and idempotent retry behavior. Controller-level transaction test, not an HTTP throughput benchmark. Do not overlap with PHPUnit on that same database.

The HTTP application server is single-worker on Windows; financial concurrency is therefore exercised using separate PHP processes and separate MariaDB connections. These tests do not establish production network/mail/hosting configuration.
