# Academics Laravel production recovery and release gate

## Before changes

- Identify the exact website and version served by its current document root.
- A legacy PHP database failure can produce a 503 before Laravel ever executes. Do not assume fixing Laravel .env changes that legacy runtime.
- Back up both website files and the database in private storage; confirm restoration. Keep a copy of the current APP_KEY and deployment configuration without posting secrets.
- Inspect the deployed root and private PHP/Laravel error logs. Record only sanitized error codes.
- Leave the root-level InfinityFree deploy workflow alone unless intentionally replacing its separate target. It is not a Hostinger Laravel deployment pipeline.

## Stage Laravel separately

Deploy the contents of `laravel/`, not the repository root. Keep application files above/outside the public web directory. If Hostinger's shared plan fixes the root at `public_html`, copy only the Laravel `public/` files into it and adjust the entry point to the verified private application directory (maintenance file, Composer autoloader and bootstrap). Keep its .htaccess and public assets. If the plan supports a custom root, set it to the Laravel public directory instead. Check that .env, storage/logs, composer files, database dumps, and directories containing code are unreachable over HTTP.

Use PHP >=8.2 and compatible extensions (including PDO MySQL, mbstring, OpenSSL, fileinfo, DOM/XML, cURL). From the private Laravel project directory:

```bash
php -v
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
composer check-platform-reqs --no-dev
php artisan --version
```

Do not run dependency updates on production. Styles, icons, fonts and JavaScript are bundled locally by Vite. In a clean checkout of the exact release commit, use its lockfile:

```bash
npm ci
npm run build
```

Package the entire `public/build/` directory, including `manifest.json` and every emitted asset, along with the PHP release. Do not ship `public/hot` or `node_modules`. Record the commit SHA and SHA-256 digests of the packaged manifest and assets. On an isolated clean install, check that the manifest entry CSS, JS and fonts return HTTP 200 with external requests disabled. If hosting cannot run Node, build on the release machine and upload the same verified static files; Node is not needed at PHP runtime.

## Production configuration

Edit the existing private .env via hPanel or SSH. Do not overwrite it, commit it, or paste it into chat.

```dotenv
APP_NAME=Academics
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-hostinger-domain
# Preserve existing APP_KEY
DB_CONNECTION=mysql
DB_HOST=the-host-provided-by-hpanel
DB_PORT=3306
DB_DATABASE=existing-verified-database
DB_USERNAME=authorized-database-user
DB_PASSWORD=private-value
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
AUTH_PASSWORD_RESET_TOKEN_TABLE=password_reset_tokens
# Configure working SMTP credentials privately; do not use the log mailer.
```

Generate a key only on a genuinely new installation. Rotate a compromised key only through a reviewed recovery process. Confirm `DB_URL` is not overriding the selected connection. Use least-privilege database credentials and permissions; only storage and bootstrap/cache must be writable by the PHP process. No recursive world-writable permissions.

```bash
php artisan config:clear
php artisan academics:preflight
php artisan migrate:status
```

These check configuration/database readiness without deleting data. Preflight may report missing tables before reviewed forward migrations. Verify both the DB and migrations history. If a legacy schema is present, stop and create a separate Laravel staging database; migrate and reconcile a backed-up copy via an explicit data mapping. If an existing Laravel database has a missing, extra, or inconsistent migration ledger, stop for reconciliation. An earlier wave-1 branch independently created the password reset table and message subject column. The candidate adopts only compatible objects with those exact historical entries, and preserves them on rollback. This is not an approval to combine branch histories: inventory all preexisting tables, columns and indexes (including assignments and user/student identity schema), reconcile and rehearse the actual upgrade on a private backup clone before any production release.

On an approved compatible Laravel database **after** verified backups and staging validation:

```bash
php artisan migrate --force
php artisan academics:preflight
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Never run database refresh, fresh, rollback, or demo seeding on production. The historical demo seeder is restricted to local/testing environments; do not copy runtime admissions uploads or public shared demo credentials into a real release database. If password reset token or other forward migration already exists outside Laravel history, reconcile it before migration. Verify the configured session, cache and mail services. Do not run unbounded queue workers as overlapping cron tasks; use a supported worker or reviewed bounded scheduled job only if needed.

## Optional Clerk and Cloudflare

Follow [the staged authentication release guide](../../docs/ACADEMICS_CLERK_CLOUDFLARE_RELEASE.md). Keep Clerk disabled unless the exact intended provider instance, issuer/origin, signing key, server secret and account linkage have been verified. Do not remove password fallback before a reviewed rollout. Use Cloudflare only on a verified owned Academics domain with valid origin TLS; bypass caching on dynamic and authenticated routes. Never point an unrelated domain at this app.

## Release gate

- Laravel CI passes independently of legacy PHP CI; do not infer this from the root workflow.
- Test homepage/login/registration/password reset with a real mail delivery test and test-only accounts.
- Verify all 11 roles, same-school/cross-school authorization, sensitive reads/writes, finance concurrency, and student data integrity.
- Complete teacher assignment and attendance flows, announcement notifications, and other unfinished modules before release.
- Verify responsive UI at 360/390/768/1366/1920 widths, browser console/network, performance and accessible form/table behavior.
- Review dependency advisories and verify no demo credentials/records in production.
- Confirm HTTP responses for /, /login, authenticated routes, and /up. Laravel's built-in /up is a boot check, not a proof of database readiness.
- Keep protected backups, rollback plan, and verify on a staging clone. Do not overwrite the live website until the owner approves the verified release.

References: https://laravel.com/docs/12.x/deployment and https://www.hostinger.com/support/6152127-how-to-deploy-laravel-at-hostinger/
