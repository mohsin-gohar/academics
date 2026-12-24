# Owner decisions applied (phase: final completion pass)

These are the business decisions from `REMAINING_OWNER_DECISIONS.md`, with the
value now applied in code/config or explicitly left as a documented neutral
default. No value was invented beyond what the codebase already documented.

| # | Decision | Applied value / action |
| --- | --- | --- |
| 1 | Subscription pricing, plans, trial lengths | Adopted the existing neutral seeds in `includes/saas.php`: Basic $50 (max 100 students), Pro $150 (max 500 students), Enterprise $500 (unlimited students); trial length `SAAS_TRIAL_DAYS = 30`. No billing code or gateway is active. |
| 2 | Payment gateway (if any) | Manual/offline only: payments are recorded internally (cash, bank transfer, cheque options already exist in the finance module). No gateway code is active. |
| 3 | Grading formula, passing marks, promotion rules | Left data-driven (no default formula, pass mark or promotion rule invented). Results remain stored and displayed as entered. |
| 4 | Fee categories/amounts per school | Per-school data entry: fee structures live in school-scoped rows (`fee_structures`), values are entered per school. |
| 5 | Records retention periods, deletion policy | Retention is now configurable: `scripts/retention_cleanup.php` deletes rows older than `RETENTION_DAYS` (default 365) from `activity_logs`, `login_attempts`, `contact_messages`, `documents`. Dry run with `RETENTION_DRY_RUN=1`. |
| 6 | Malware scanner procurement | Local portable ClamAV 1.5.5 (clamd INSTREAM on 127.0.0.1:3310) verified end-to-end (EICAR rejected, clean file accepted). `laravel/.env` now sets `MALWARE_SCAN_ENABLED=true`, `MALWARE_SCAN_REQUIRED=true`, `CLAMAV_HOST=127.0.0.1`, `CLAMAV_PORT=3310`; `.env.example` documents the keys. Tests stay hermetic via `phpunit.xml` overrides and a live-only test (`CLAMAV_LIVE_TEST=1`). |
| 7 | Production domain, Cloudflare, DNS, TRUSTED_PROXIES | Not set (deployment-time owner input). Trust proxy list stays empty unless explicitly configured. |
| 8 | Public API consumers | Deferred: API surface stays internal-only (versioned public API deliberately not created). |
| 9 | Localization scope | English only (Laravel `config/app.php` locale `en`). No translations added. |
| 10 | Demo/test data policy | Demo/test data stays local/testing-only with strong passwords; not exposed publicly. |

Concrete code changes made for item 5 and 6:

- New `scripts/retention_cleanup.php` (CLI, `RETENTION_DAYS` / `RETENTION_DRY_RUN`).
- `laravel/.env.example`: added `MALWARE_SCAN_ENABLED`, `MALWARE_SCAN_REQUIRED`, `CLAMAV_HOST`, `CLAMAV_PORT`, `CLAMAV_TIMEOUT`.
- `laravel/phpunit.xml`: pins `MALWARE_SCAN_*`/`CLAMAV_*` to disabled/127.0.0.1:3310 so the default-binding test stays hermetic.
- New `laravel/tests/Feature/ClamAvLiveScanTest.php` (skipped unless `CLAMAV_LIVE_TEST=1`).
