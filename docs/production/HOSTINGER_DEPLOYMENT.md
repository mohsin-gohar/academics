# Hostinger Deployment — Academics School Management System

## Architecture Overview

Two independent applications deployed separately on Hostinger:

| Application | Location | Database | Document Root |
|-------------|----------|----------|---------------|
| Root PHP (Standalone) | `/public_html/` | `edusphere_standalone` | `/public_html/` |
| Laravel ERP | `/public_html/laravel/` | `edusphere_erp` | `/public_html/laravel/public/` |

Never merge the two applications. They maintain separate authentication, sessions, databases, and configuration.

## Prerequisites Verification (Hostinger Plan)

| Requirement | Root PHP | Laravel ERP |
|-------------|----------|-------------|
| PHP 8.2+ | Required | Required |
| pdo_mysql extension | Required | Required |
| mbstring, openssl, curl, json | Required | Required |
| MySQL / MariaDB | Required | Required |
| Composer | Not required | Required (for `vendor/`) |
| SSH access | Not required | Required (preferred) |
| Node.js / npm | Not required | Required (for Vite build) |
| Apache `.htaccess` | Required | Required |
| Cron access | Not required | Not required (no jobs) |

### Plan Considerations

- Lower shared tiers may not provide SSH. If SSH is unavailable, run `composer install --no-dev --optimize-autoloader` locally and upload the `vendor/` directory.
- Verify PHP 8.2+ is available via Hostinger's PHP version selector.
- Confirm MySQL database creation is available in hPanel.

## Root PHP Application Deployment

### Steps

1. Copy all files (excluding `tests/`, `*.sql`, `scratch/`, `config/db_test.php`, `.git/`, `node_modules/`) to `/public_html/`
2. Copy `.env.example` to `.env` and configure production values (never commit `.env`)
3. Create MySQL database `edusphere_standalone` in hPanel
4. Import schema: `php database/migrate.php up`
5. Configure `.htaccess` (already in repo — security headers + file blocking)
6. Set `APP_ENV=production`, `APP_DEBUG=false`
7. Configure SMTP credentials for password reset email
8. Verify `storage/cache/` is writable

### Environment Variables (Production)

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com
APP_DOMAIN=your-domain.com
DB_HOST=127.0.0.1
DB_PORT=3306
DB_USER=academics_app
DB_PASS=<strong-database-password>
DB_NAME=edusphere_standalone
DB_NAME_TEST=edusphere_standalone_test
MAIL_HOST=smtp.hostinger.com
MAIL_PORT=587
MAIL_USERNAME=<smtp-username>
MAIL_PASSWORD=<smtp-password>
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@your-domain.com
MAIL_FROM_NAME=Academics
```

## Laravel ERP Deployment

### Steps

1. Copy all files (excluding `vendor/`, `node_modules/`, `.git/`, `tests/`, `storage/*`, `bootstrap/cache/*`) to `/public_html/laravel/`
2. Copy `.env.example` to `.env` and configure production values
3. Run `composer install --no-dev --optimize-autoloader` (via SSH or locally then upload)
4. Run `npm ci && npm run build` (locally, upload `public/build/`)
5. Create MySQL database `edusphere_erp` in hPanel
6. Point document root to `/public_html/laravel/public/` (hPanel setting)
7. Run `php artisan migrate --force`
8. Run `php artisan config:cache && php artisan route:cache && php artisan view:cache`
9. Generate `APP_KEY`: `php artisan key:generate`
10. Set `storage/` and `bootstrap/cache/` permissions to 775
11. Set `SESSION_SECURE_COOKIE=true` in production `.env`

### Environment Variables (Production)

```
APP_NAME="Academics ERP"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com
APP_KEY=base64:... (generate via php artisan key:generate)
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=edusphere_erp
DB_USERNAME=academics_app
DB_PASSWORD=<strong-database-password>
SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
MAIL_MAILER=smtp
MAIL_HOST=smtp.hostinger.com
MAIL_PORT=587
MAIL_USERNAME=<smtp-username>
MAIL_PASSWORD=<smtp-password>
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@your-domain.com
QUEUE_CONNECTION=database
CACHE_STORE=database
```

## HTTPS / SSL

- Enable SSL in Hostinger hPanel
- Force HTTPS redirect (via `.htaccess` or hPanel)
- Set `SESSION_SECURE_COOKIE=true` in production
- HSTS header is conditionally set in `.htaccess` when `env=HTTPS`

## SMTP / Email

Hostinger provides SMTP accounts. Configure:
- `MAIL_HOST`: Hostinger SMTP server
- `MAIL_PORT`: 587 (TLS)
- `MAIL_USERNAME` / `MAIL_PASSWORD`: Hostinger email account credentials
- Verify SPF/DKIM/DMARC DNS records for deliverability

## Backups

- Use Hostinger's automatic daily backups
- Before any migration, export the database manually
- Keep git tags per release for rollback

## Rollback

1. Git: `git checkout <previous-tag>`
2. Database: Restore from pre-migration backup
3. Clear Laravel caches: `php artisan config:clear && route:clear && view:clear`
4. Verify site functionality

## Not Required

- Redis (not used)
- Docker (not used)
- Persistent workers / queue workers (no jobs exist)
- ClamAV (upload MIME whitelist used instead)
- VPS-level access
