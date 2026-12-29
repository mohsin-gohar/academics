# Academics Laravel — Hostinger recovery quick start

**The repository root is a different, legacy PHP application. Deploy the `laravel/` application only.** The existing InfinityFree workflow does not deploy Laravel to Hostinger.

This is an upgrade/recovery checklist, not a destructive reinstall. Do not run commands until the hosting site, application directory, existing database type and backups are confirmed.

1. In hPanel, open the exact Academics website, inspect the web root and private error log, and verify the PHP runtime and MySQL database assigned to it. Back up the current files (including private configuration) and database; verify a restore path.
2. Stage only the contents of `laravel/` in a private application directory. Serve only its `public/` contents through `public_html`; use a supported document root or a reviewed front controller with the correct private application path. Do not expose the root PHP app, .env, vendor, logs, migrations, or source code.
3. Preserve the existing Laravel APP_KEY and production database. Verify whether existing records are in the legacy PHP schema or Laravel schema before any migration. Legacy databases need a reviewed migration into a separate Laravel staging database and reconciliation.
4. Install locked production dependencies in staging: `composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction`. Use the PHP version supported by Composer's lockfile; check platform requirements.
5. Configure production environment securely (see checklist). From the actual Laravel directory, run `php artisan config:clear`, then `php artisan academics:preflight` and `php artisan migrate:status`. Inspect outstanding migrations in a backup clone first; run only reviewed forward migrations if compatible. Never regenerate the key or refresh/seed live data.
6. Run the automated suite on staging/test data, verify all role workflows, mail/reset, assets, mobile layouts, and financial integrity. Do not switch traffic to staging until release blockers are resolved.
7. After verified backup and approval, atomically switch the web root, build configuration/route/view caches, smoke-test, and retain a rollback copy.

See [DEPLOYMENT_CHECKLIST.md](DEPLOYMENT_CHECKLIST.md) for safe commands and configuration.
