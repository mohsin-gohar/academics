# Final test evidence

All commands executed on 2026-12-17 in
`F:\Xampp\htdocs\student-task-manager` against disposable infrastructure.

## Automated suites

| Command | Result |
| --- | --- |
| `php artisan test --compact` (in `laravel/`) | **208 passed, 0 failed**, 773 assertions, 95.27s. Log: `storage/laravel-test-run2.log` |
| `APP_ENV=testing DB_HOST=127.0.0.1 DB_PORT=3307 DB_NAME_TEST=codex_root_test php tests/run_tests.php` | **300 passed, 0 failed**, 48.2s |
| `php tests/concurrency_payment_test.php` (same env) | 4 passed, 0 failed (two real PHP processes racing on one invoice) |
| `php tests/security_invite_regression.php` (same env) | 55 passed, 0 failed |
| `php -l` over all first-party PHP | 596 files, 0 syntax errors |
| `php artisan db:seed --force` (no `DEMO_SEED_PASSWORD`) | RuntimeException raised — guard verified |

## Live execution

| Check | Result |
| --- | --- |
| `curl http://127.0.0.1:8090/` | 200, 0.77s |
| `curl http://127.0.0.1:8001/login` | 200, 1.88s |
| Headed Chrome QA run (`browser-qa.cjs`) | 20 role sessions, 46 page probes all 200, 0 console errors, 0 failed requests, 122 screenshots |
| Subjects CRUD browser workflow | created → retired → filtered → duplicate rejected |
| Overflow re-measure after fix | 0px at 360x800 |

## Database

| Check | Result |
| --- | --- |
| `php artisan migrate --force` → `codex_erp_fresh` | 30/30 migrations, 0 pending |
| `php database/migrate.php` → `codex_root_fresh` | 18/18 applied |
| `migrate_features` / `migrate_multi_school` / `migrate_saas` | all applied; SaaS counts 2 schools / 2 subscriptions / 2 trials |
| Backup `codex_root` | SHA-256 verified; restore → 56 tables; users 15=15, schools 2=2 |
| Backup `codex_erp` | 247,966 bytes, SHA-256 recorded |

## Build & deployment

| Check | Result |
| --- | --- |
| `npm run build` (laravel) | success: manifest.json 0.27 kB, app CSS 50.92 kB, app JS 60.15 kB |
| `deploy_manifest.php laravel --stage` | 256 files staged, 766 excluded |
| `composer install --no-dev` in staged package | success |
| `deploy_manifest.php laravel --package-dir --verify` | 6525 files, `[OK]`, no `.env` |
| `deploy_manifest.php root --verify` | 195 files, `[OK]` |

## Exit codes

All commands exited 0 except the two intentionally-failing negative tests
(`db:seed` guard; the first `mysqldump` attempt with the MariaDB client,
resolved by using the 8.4 client) and the 8→0 failing test progression
documented in the checkpoint.
