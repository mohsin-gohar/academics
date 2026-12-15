# 19 — Hostinger Compatibility

**Account access:** not available in this environment. Everything below is a code/config
assessment plus required owner verification. No deployment was performed.

## Verified locally

| Requirement | Status |
|---|---|
| PHP 8.2 runtime | VERIFIED locally (PHP 8.2.12); Hostinger PHP version selection requires owner verification |
| MySQL/MariaDB | VERIFIED against the isolated XAMPP MySQL; Hostinger database creation requires verification |
| Apache + `.htaccess` | Configuration exists (root and `laravel/public`); Hostinger uses LiteSpeed/Apache with `.htaccess` support (owner must confirm mod_rewrite) |
| Composer | Available locally; Hostinger SSH/Composer requires verification |
| Laravel migrations | VERIFIED 30/30 on MySQL |
| PHP extensions | `pdo_mysql`, mbstring, openssl, curl, json used; must be enabled on the host |

## Not verifiable without the account

- SSH access, Composer availability, Node.js availability, cron, persistent workers, Redis, ClamAV.
- Exact document-root control for `laravel/public`.
- Email SMTP credentials and deliverability (SPF/DKIM/DMARC).
- HTTPS certificate provisioning.
- Backup feature availability/retention.

## Deployment blockers identified in the documentation itself

1. **`npm ci` cannot work**: no `package-lock.json` is committed, and `public/build` is
   gitignored. A fresh Hostinger deployment of Laravel must either run Node with a
   generated lockfile or receive prebuilt assets. Hostinger shared plans may not provide Node.
2. **Root deployment copies `laravel/`** into `public_html` (report 03).
3. Laravel needs `vendor/` (Composer) on the host or an uploaded vendor directory.
4. `APP_KEY` must be generated (`php artisan key:generate`) and `.env` configured; none of
   this is automated.
5. Sessions use the database driver: the `sessions` table must exist (it does in the 64 migrated tables).
6. `storage/` and `bootstrap/cache/` must be writable by the web user.

## Classification

| Area | Status |
|---|---|
| Root PHP hosting compatibility | LIKELY COMPATIBLE (PHP 8.2 + MySQL + Apache); owner verification needed |
| Laravel hosting compatibility | CONDITIONAL on Node/Composer/SSH or prebuilt assets; BLOCKED BY ENVIRONMENT for direct verification |
| Deployed | No |
| Production `edusphere_erp`/`edusphere_standalone` databases | Not verified on Hostinger |

## Owner checklist before deploy

1. Confirm PHP 8.2+, `pdo_mysql`, `mbstring`, `openssl`, `curl`, `fileinfo`.
2. Confirm SSH/Composer (or upload `vendor/`).
3. Provide prebuilt Vite assets or Node access.
4. Set document root for the Laravel subdomain to `laravel/public`.
5. Create both databases and production `.env` files.
6. Configure SMTP and DNS (SPF/DKIM/DMARC).
7. Fix the cross-app deployment exclusion and the npm lockfile first.
