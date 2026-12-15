# Hostinger Deployment — Academics School Management System

**Status:** procedure only. Nothing has been deployed, and no Hostinger account was
available during this audit, so every hosting-specific row is marked as requiring owner
verification.

## Architecture: two independent deployments

| Application | Deployed to | Database | Public document root |
|---|---|---|---|
| Root PHP | `/public_html/` | `edusphere_standalone` | `/public_html/` |
| Laravel ERP | `/public_html/laravel/` (or a subdomain directory) | `edusphere_erp` | `/public_html/laravel/public/` |

**Hard rule:** a root deployment must never contain `laravel/`, and a Laravel deployment
must never contain root-application files. `.github/workflows/deploy.yml` excludes
`**/laravel/**` and `scripts/deploy_manifest.php root --verify` enforces it.

## Prerequisites (verify on the actual plan)

| Requirement | Root PHP | Laravel ERP | Verified here |
|---|---|---|---|
| PHP 8.2+ | Required | Required | ✅ locally (8.2.12) |
| `pdo_mysql`, `mbstring`, `openssl`, `curl`, `json`, `fileinfo` | Required | Required | ✅ locally |
| MySQL / MariaDB | Required | Required | ✅ isolated instance |
| Apache/LiteSpeed with `.htaccess` + `mod_rewrite` | Required | Required | ⚠️ owner must confirm |
| Composer | Not required | Not required if `vendor/` ships in the artifact | ✅ locally |
| Node.js / npm | Not required | Not required if assets are built in CI | ✅ locally |
| SSH | Not required | Optional | ⚠️ owner must confirm |
| Cron / queue workers | Not required | Not required (no jobs/scheduler) | ✅ source review |
| SSL certificate | Required | Required | ⚠️ owner must enable |

## 1. Root PHP deployment

1. Build the file set with the manifest (it excludes `laravel/`, tests, docs, scripts,
   `.env`, SQL dumps, markdown and dev storage scripts):
   `php scripts/deploy_manifest.php root --verify`
2. Copy only the files from that manifest to `/public_html/` (the FTP workflow applies the
   same exclusions automatically).
3. Create `.env` from `.env.example` with production values:
   `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, `APP_DOMAIN`, DB and SMTP settings.
4. Create the database `edusphere_standalone` in hPanel.
5. Import/migrate: `php database/migrate.php up` (CLI on host or via SSH; otherwise
   phpMyAdmin with the ordered migrations).
6. Ensure `storage/cache/` is writable.
7. Do not import `database.sql` or `database/seed.sql` into production.

Environment variables:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://school.example.com
APP_DOMAIN=school.example.com
DB_HOST=127.0.0.1
DB_PORT=3306
DB_USER=<db-user>
DB_PASS=<db-password>
DB_NAME=edusphere_standalone
MAIL_HOST=smtp.hostinger.com
MAIL_PORT=587
MAIL_USERNAME=<smtp-user>
MAIL_PASSWORD=<smtp-password>
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@school.example.com
MAIL_FROM_NAME=Academics
```

## 2. Laravel ERP deployment (separate process)

The Laravel package is produced by the separate workflow
`.github/workflows/laravel-package.yml` (manual dispatch). It runs
`composer install --no-dev`, `npm ci`, `npm run build`, verifies the deployment
manifest and uploads `laravel-deploy.tar.gz` as an artifact. It never uploads to a server.

1. Download the `laravel-deploy` artifact.
2. Extract it outside the root application's webroot (e.g. `/home/<user>/erp/`), then point
   the domain/subdomain document root at `erp/laravel/public/` in hPanel.
   If the host forces everything under `public_html`, use `/public_html/laravel/` and set
   the document root to `/public_html/laravel/public`.
3. Create `laravel/.env` from `.env.example` (in the Laravel directory, never in
   `public/`): `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, `APP_KEY`
   (`php artisan key:generate`), `DB_DATABASE=edusphere_erp`, SMTP, `SESSION_SECURE_COOKIE=true`.
4. Create the database `edusphere_erp` in hPanel.
5. Run `php artisan migrate --force` (SSH or a one-off terminal). If no SSH is available,
   import the schema with phpMyAdmin and record the migration rows.
6. Create `storage/` symlink if local disks are used; ensure `storage/` and
   `bootstrap/cache/` are writable (775).
7. Cache for production: `php artisan config:cache && php artisan route:cache && php artisan view:cache`.
8. CSP is report-only by default; set `CSP_ENFORCE=true` only after reviewing browser
   reports (see `SECURITY_HARDENING.md`).

The host does **not** need Node.js if the artifact already contains `public/build`.
If you build on the host, run `npm ci && npm run build` (the committed
`package-lock.json` makes it reproducible).

## 3. Production domain configuration (required before deploy)

`APP_DOMAIN` is an owner decision and is never hardcoded.

- Root app deploy: set the GitHub repository variable `APP_DOMAIN`. The deploy job runs
  `php scripts/configure_public_domain.php --domain="$APP_DOMAIN" --write` and refuses to
  deploy if the placeholder is unresolved.
- Locally: `APP_DOMAIN=example.com php scripts/configure_public_domain.php --write`.
- Validate any time with `php scripts/configure_public_domain.php --check`.

This renders `sitemap.xml`, the absolute `Sitemap:` line in `robots.txt`, and the public
links in `llms.txt`.

## HTTPS / SSL

- Enable SSL in hPanel and force HTTPS.
- Set `SESSION_SECURE_COOKIE=true` for Laravel; the root app sets `Secure` automatically when HTTPS is detected.
- HSTS is conditional on HTTPS in both apps.

## SMTP / email

- Configure Hostinger SMTP credentials in both `.env` files.
- Publish SPF, DKIM and DMARC for the sending domain (values come from the mail provider).
- Verify with a real test message before go-live.

## Backups

- Use Hostinger backups in addition to the off-site dumps (see `BACKUP_AND_RECOVERY.md`).
- Take a fresh dump before every migration; keep `.env` escrow encrypted and off-site.

## Rollback

1. Redeploy the previous artifact / git tag.
2. Restore the pre-migration database dump into a disposable DB, verify, then production.
3. Clear Laravel caches: `php artisan config:clear && route:clear && view:clear`.
4. Verify login and core pages.

## Not required

- Redis (not used)
- Docker (not used)
- Queue workers (no jobs exist)
- Cron (no scheduled tasks)
- ClamAV is **not integrated**; uploads are MIME/size limited. Add a malware scanner if
  uploads are enabled in production.
- VPS-level access
