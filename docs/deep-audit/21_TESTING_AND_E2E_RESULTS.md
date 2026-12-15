# 21 — Testing and E2E Results

**Environment:** Windows, PHP 8.2.12, Composer 2.10.3, Node 26.14.0, isolated MySQL on
`127.0.0.1:3307` (XAMPP MySQL 3306 was not running and its data directory was not touched).

## Executed in this audit (current revision `69389c6`)

| # | Suite | Exact command | Environment | Exit | Result |
|---|---|---|---:|---|
| 1 | Root PHP full suite | `php tests/run_tests.php` | `APP_ENV=test`, `DB_HOST=127.0.0.1`, `DB_PORT=3307`, `DB_NAME_TEST=edusphere_test`, `DB_NAME=edusphere_test` | 0 | **264/264 PASS** (7.7 s) |
| 2 | Payment concurrency | `php tests/concurrency_payment_test.php` | same | 0 | **4/4 PASS** |
| 3 | Security regression | `php tests/security_invite_regression.php` | same | 0 | **55/55 PASS** |
| 4 | Laravel PHPUnit | `php vendor/bin/phpunit --no-coverage` (in `laravel/`) | SQLite `:memory:` per `phpunit.xml` | 0 | **OK, 155 tests, 591 assertions** (24 s) |
| 5 | Laravel migrations | `php artisan migrate --force` (DB pointed to throwaway `edusphere_deepaudit` on 3307) | MySQL (MariaDB) | 0 | **30/30 applied**, 64 tables |
| 6 | PHP syntax | `php -l` on all 436 tracked PHP files | N/A | 0 | **all clean** |
| 7 | Composer metadata | `composer validate --strict` | N/A | 0 | valid |
| 8 | Composer vulnerabilities | `composer audit --no-dev` | N/A | 0 | no advisories |

The root fixture loader refuses to run unless `APP_ENV=test` and the DB name is in
`FIXTURE_DB_ALLOWLIST`/`DB_NAME_TEST` on a loopback host, so no real database could be
seeded or overwritten.

## Not executed

| Suite | Reason | Classification |
|---|---|---|
| Playwright E2E (`tests/e2e/roles.spec.js`, 6 roles) | Needs running server + seeded DB + browser; not launched in this audit | NOT TESTED |
| Browser smoke (`tests/browser_smoke.php`) | Same | NOT TESTED |
| Portal smoke pages (`storage/smoke_pages.php`) | Same | NOT TESTED |
| Vite production build | Would write build output; lockfile missing | NOT TESTED |
| npm audit | No `package-lock.json` (`ENOLOCK`) | BLOCKED BY ENVIRONMENT |
| GitHub Actions workflows | Requires GitHub runners | NOT TESTED (static review only) |
| ClamAV scan | Scanner not installed | BLOCKED BY ENVIRONMENT |
| Core Web Vitals / Lighthouse | No browser measurement | NOT TESTED |
| Live SMTP delivery | No credentials / no authorization to send | NOT TESTED |

## Gap analysis

- The 264 root tests and 155 Laravel tests are real and currently green. They cover auth
  helpers, CSRF, tenancy, payments, library, payroll, leave, grades, messaging, and
  hardening regressions.
- They are **not** full end-to-end browser verification. UI workflows, responsive behavior,
  console errors and the actual rendered pages are covered only by the unexecuted
  Playwright/smoke suites.
- Historical results (264, 4, 55, 155) were reproduced exactly at this revision; the
  historical "27 migrations" claim was not reproducible (actual 30).
