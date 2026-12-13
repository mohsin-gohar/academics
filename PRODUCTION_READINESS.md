# Production Readiness

Status date: 2026-12-14 · Branch: `audit/production-readiness`

This document records what has actually been verified for the Academics platform
(root plain-PHP app + the Laravel ERP in `laravel/`). It is intentionally factual:
"implemented" is not "verified", and nothing external is claimed as tested
without credentials or infrastructure to test it with.

## Verified in this audit

| Area | Command | Result |
| :--- | :--- | :--- |
| PHP syntax (all tracked PHP) | `php -l` per file | 398 files checked, 0 failures |
| Root application suite | `APP_ENV=test DB_NAME_TEST=edusphere_test php tests/run_tests.php` | 214 passed, 0 failed |
| Laravel suite | `cd laravel && php artisan test` | 68 passed, 0 failed (136 assertions) |
| Database migrations | `APP_ENV=test DB_NAME_TEST=edusphere_test php database/migrate.php up` | 17/17 applied on an empty database |
| Authenticated page smoke | `ACADEMICS_BASE=http://127.0.0.1:8090 php storage/smoke_pages.php` | 76 passed, 0 failed |
| All-page execution | `APP_BASE_URL=http://127.0.0.1:8090 php tests/test_all_pages.php` | 288 page executions, 0 errors |
| Public route check | `ACADEMICS_BASE=http://127.0.0.1:8090 php tests/verify_web_routes.php` | 7/7 routes correct |
| Browser roles (Playwright) | `npx playwright test --config=tests/e2e/playwright.config.js` | 6/6 passed (6 roles × 3 viewports) |
| cURL role smoke | `ACADEMICS_BASE=http://127.0.0.1:8090 php tests/browser_smoke.php` | 30 passed, 0 failed |
| Payment concurrency | `php tests/concurrency_payment_test.php` | 4 passed, 0 failed |
| Laravel frontend build | `cd laravel && npm run build` | Vite build OK (46.75 kB CSS, 60.15 kB JS) |
| Composer advisories | `cd laravel && composer audit --locked` | No advisories (laravel/framework upgraded to 12.77.0) |

The tests above ran against a disposable MariaDB 10.4 instance on port 3307 with a
freshly migrated `edusphere_test` database. No production database was touched.

## Implemented but NOT externally verified

| Item | Why not verified | Owner action to verify |
| :--- | :--- | :--- |
| Real SMTP delivery | No SMTP credentials. The SMTP client (STARTTLS/SMTPS + AUTH LOGIN) was integration-tested end to end against a local mock SMTP server, including envelope and message capture. | Set `MAIL_HOST`, `MAIL_PORT`, `MAIL_ENCRYPTION`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`, `APP_URL` and send a password reset. |
| Production HTTPS/TLS | Local environment only. | Terminate TLS at the host and confirm HSTS is served. |
| XML sitemap / robots domain | `sitemap.xml` still contains `https://yourdomain.com` placeholders and `robots.txt` references a relative sitemap URL. The production domain is not known from the repository. | Replace the placeholder host in `sitemap.xml` with the production URL (or generate it at deploy time) and make the `Sitemap:` line absolute in `robots.txt`. |
| Google Search indexing | Requires Search Console access. | Verify the domain in Search Console and submit `sitemap.xml`. |
| Off-site backups | Requires the hosting account. | Configure the host's backup facility and test a restore (see `docs/ROLLBACK_AND_RECOVERY.md`). |

## Environment variables

Names only; never commit values. See `.env.example` for the full template.

- Application: `APP_ENV`, `APP_DEBUG`, `APP_URL`, `APP_DOMAIN`, `APP_SUPPORT_EMAIL`
- Database: `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASS`, `DB_NAME`, `DB_NAME_TEST`
- Mail: `MAIL_HOST`, `MAIL_PORT`, `MAIL_ENCRYPTION`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`
- Security: `SESSION_LIFETIME`, `MAX_LOGIN_ATTEMPTS`, `LOGIN_LOCKOUT_MINUTES`, `PASSWORD_MIN_LENGTH`, `REQUIRE_MIXED_CASE_PASSWORD`, `REQUIRE_NUMBER_PASSWORD`
- Web push (optional): `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`, `VAPID_SUBJECT`

The Laravel app reads its own `laravel/.env` (`APP_KEY`, `DB_*`, `MAIL_*`, `SESSION_DRIVER`, `QUEUE_CONNECTION`, etc.).

## Infrastructure notes

- Hosting: the deploy workflow targets InfinityFree shared hosting over FTP.
  Shared hosting does not provide Docker, Redis, ClamAV or long-running queue
  workers; the application is written to degrade gracefully without Redis
  (database cache/queue/session fallbacks).
- Queue workers/scheduler: not required for the root app. If the Laravel app is
  deployed with queues enabled, run `php artisan queue:work` and a cron entry for
  `php artisan schedule:run`; on shared hosting use a cron-triggered worker.
- Uploads: the root app performs no file uploads. The Laravel app accepts an
  assignment submission file, validated by size and MIME type and stored on the
  private `local` disk (never publicly served). Antivirus scanning (ClamAV
  INSTREAM) is not available on the current host; if document uploads become a
  production feature, add a clamd sidecar/VPS and scan before persisting.
- Storage: no S3/Cloudflare R2 integration exists in this repository, so no
  signed-URL or bucket-permission surface is exposed.

## Super Admin provisioning

```bash
php database/create_super_admin.php
```

CLI-only, prompts for a unique email and a strong password, hashes with
`password_hash`, and never seeds a known default password. Public registration
cannot create a `super_admin`.

## Known external blockers

1. SMTP credentials for live mail delivery.
2. The production domain for sitemap/robots/canonical finalization.
3. Google Search Console access for indexing verification.
4. Hosting account access for backup configuration and TLS confirmation.

None of these blocks the application from running; they block only the
corresponding external verification.
