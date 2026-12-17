# Hostinger Deployment Guide — Academics SMS (Plain-PHP App)

Deployable package: `F:/Academics-Release/academics-hostinger.zip` (241 files, ~565 KB).
This is the tested plain-PHP application only (the `laravel/` ERP and `docs/` are excluded).

---

## 1. Requirements (Hostinger)

| Item | Value |
|---|---|
| Plan | Shared/Premium/Business (PHP + MySQL) |
| PHP version | 8.2 (hPanel → PHP Configuration) |
| Extensions | pdo_mysql, mbstring, openssl, curl, zip (all default-enabled) |
| Database | 1 MySQL database created in hPanel |

## 2. Create the database (hPanel)

1. hPanel → **Databases → MySQL Databases** → create a database.
2. Note the generated values: DB name, DB user, DB password, and host
   (usually `localhost` on Hostinger).

## 3. Upload the code

1. hPanel → **Files → File Manager** → open `public_html`.
2. Upload `academics-hostinger.zip` and extract it **directly into `public_html`**
   (so that `index.php` sits at `public_html/index.php`).
3. Delete the ZIP after extraction.
4. The bundled `.htaccess` already blocks `.env*`, `.sql`, `.log`, `config/`,
   `includes/`, `database/`, `storage/`, `scratch/`, `scripts/` from web access.

## 4. Create `.env` in `public_html`

```env
APP_ENV=production
APP_DOMAIN=yourdomain.com
APP_URL=https://yourdomain.com
APP_DEBUG=false
APP_SUPPORT_EMAIL=support@yourdomain.com

DB_HOST=localhost
DB_PORT=3306
DB_USER=u123456789_acad
DB_PASS=your-db-password
DB_NAME=u123456789_academics

MAIL_HOST=smtp.hostinger.com
MAIL_PORT=465
MAIL_USERNAME=no-reply@yourdomain.com
MAIL_PASSWORD=your-mail-password
MAIL_ENCRYPTION=ssl
MAIL_FROM_ADDRESS=no-reply@yourdomain.com
MAIL_FROM_NAME="Academics Platform"

SESSION_LIFETIME=1800
MAX_LOGIN_ATTEMPTS=5
LOGIN_LOCKOUT_MINUTES=15
```

Notes:
- With `APP_ENV=production` the app fails closed if DB vars are missing.
- SMTP is used for password-reset / verification email (Hostinger email account).

## 5. Apply the schema

**Option A — SSH (Business plan and above):**

```bash
cd ~/public_html
php database/migrate.php up
php database/migrate.php verify
```

**Option B — phpMyAdmin (any plan):**

Import, in order, every file in `database/migrations/` (0001 → 0017) via
phpMyAdmin → Import. Then confirm `schema_migrations` lists 0001–0017.

Optional seed data (demo school + accounts, dev only — do NOT seed in production):

```bash
php database/seed.php   # or import database/seed.sql via phpMyAdmin
```

## 6. Create the first super admin

```bash
php database/create_super_admin.php
```

(CLI-only, prompts for a strong password. If no SSH, temporarily run the
included migration-seeded admin then immediately change its password on first login.)

## 7. Post-deploy checks

- `https://yourdomain.com/` → public landing page loads (200).
- Login works; dashboard loads; **first action: change all seeded passwords**.
- Contact form submits (checks DB `contact_messages`).
- School subdomains (optional SaaS feature): add a wildcard subdomain
  `*.yourdomain.com` in hPanel → Domains → Subdomains, pointing to the same
  `public_html`. Each school then resolves via its `subdomain` column.

## 8. Security checklist before going live

- [ ] `APP_DEBUG=false`, `APP_ENV=production` in `.env`
- [ ] All demo/seeded account passwords changed (seeded accounts are forced to
      change password on first login by design)
- [ ] Remove dev artifacts from the server: `test_safety.php`,
      `config/db_test.php`, `database/schema.sql`, `database.sql` (they are
      CLI-guarded/blocked by `.htaccess`, but removing them is cleaner)
- [ ] Force HTTPS: hPanel → Security → SSL → "Force HTTPS"
- [ ] Set a strong DB password; never reuse the Hostinger account password

---

## Local environment status (this machine)

- XAMPP MySQL repaired (Aria logs + `proxies_priv`); root password reset to
  empty for local dev only.
- All 18 migrations applied to local `edusphere` DB (was 10 behind — this was
  the root cause of broken sessions/CSRF, contact-form "too many attempts",
  and the dead library/transport/HR modules).
- Demo accounts (local only): all 5 roles use password `Test@12345`
  (`superadmin@academics.app`, `admin@edusphere.com`, `teacher@edusphere.com`,
  `student@edusphere.com`, `parent@edusphere.com`). Reset these before any
  external demo.
