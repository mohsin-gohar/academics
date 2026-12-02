# ACADEMICS PLATFORM — PRODUCTION DEPLOYMENT GUIDE

**Project:** Academics / EduSphere School Management Platform  
**Target Environment:** Shared Hosting / cPanel / VPS (Apache + PHP 8.2+ + MySQL 8.0+)  
**Branch:** `integration/production-hardening-20261201`  

---

## 1. Overview & Architecture Requirements

The Academics platform is a PHP 8.2+ web application designed to run on standard cPanel / Shared Hosting or VPS environments using Apache with `mod_rewrite` and MySQL/MariaDB.

### System Prerequisites
- **PHP Version:** PHP 8.2.0 or higher (PHP 8.2 / 8.3 recommended)
- **Required Extensions:** `pdo`, `pdo_mysql`, `openssl`, `mbstring`, `curl`, `json`, `session`, `fileinfo`, `zip`, `zlib`
- **Database:** MySQL 8.0+ or MariaDB 10.4+ (InnoDB engine with `utf8mb4_unicode_ci` default collation)
- **Web Server:** Apache 2.4+ with `mod_rewrite` enabled
- **SSL Certificate:** Active Let's Encrypt or Commercial SSL (Mandatory for secure session cookies and HTTPS enforcement)

---

## 2. Directory Structure Setup in cPanel

To ensure maximum security and prevent direct web access to configuration files, `.env`, `.git`, or internal source scripts, follow the recommended non-public directory separation structure in cPanel:

### Recommended Directory Layout

```
/home/username/
├── academics_app/                      <-- Private Application Root (NOT web accessible)
│   ├── app/
│   ├── config/
│   ├── database/
│   ├── includes/
│   ├── storage/                        <-- Must be writable (0755 or 0775)
│   │   └── logs/
│   ├── .env                            <-- Production environment keys (Permissions 0600)
│   ├── .htaccess                       <-- Root safety protection
│   ├── dashboard.php
│   ├── index.php
│   └── ... (all core source files)
│
└── public_html/                        <-- Public Document Root
    ├── assets/                         <-- Static CSS, JS, Images, Icons
    ├── uploads/                        <-- Public uploaded files
    ├── .htaccess                       <-- Rewrite & SSL enforcement rules
    └── index.php                       <-- Front entry file (if mapped)
```

> **Note:** If cPanel allows setting `public_html` or a custom document root directly to the project root directory, ensure `.htaccess` is present in the root folder to block direct access to `.env`, `.git`, and sensitive files.

---

## 3. Step-by-Step Deployment Procedure

### Step 1: Export & Upload Project Code
1. On your local deployment environment, prepare a clean distribution archive excluding `.git`, `tests/`, and local `.env`:
   ```bash
   git archive --format=zip HEAD -o academics_deploy_v1.zip
   ```
2. In cPanel File Manager, upload `academics_deploy_v1.zip` to your target directory (e.g. `/home/username/academics_app/` or `/public_html/`).
3. Extract the ZIP archive in File Manager.

### Step 2: Production `.env` Setup
1. In the application root directory, copy `.env.example` to `.env`.
2. Edit `.env` with production parameters:
   ```ini
   APP_ENV=production
   APP_DOMAIN=yourdomain.com
   APP_URL=https://yourdomain.com
   APP_DEBUG=false
   APP_SUPPORT_EMAIL=support@yourdomain.com

   DB_HOST=localhost
   DB_PORT=3306
   DB_USER=cpaneluser_academics
   DB_PASS=Your_Complex_Production_Password_123!
   DB_NAME=cpaneluser_academics_db
   DB_NAME_TEST=

   # SMTP Email Settings
   MAIL_HOST=smtp.yourdomain.com
   MAIL_PORT=587
   MAIL_USERNAME=support@yourdomain.com
   MAIL_PASSWORD=Your_SMTP_Password_123!
   MAIL_ENCRYPTION=tls
   MAIL_FROM_ADDRESS=support@yourdomain.com
   MAIL_FROM_NAME="Academics Platform"

   # Security Configuration
   SESSION_LIFETIME=1800
   MAX_LOGIN_ATTEMPTS=5
   LOGIN_LOCKOUT_MINUTES=15
   ```
3. Set strict file permissions on `.env`:
   ```bash
   chmod 600 .env
   ```

### Step 3: Database Creation & Migration
1. In cPanel, navigate to **MySQL® Databases**:
   - Create a database: `cpaneluser_academics_db`.
   - Create a user: `cpaneluser_academics` with a strong password.
   - Assign user to database with `ALL PRIVILEGES`.
2. Execute migration script via SSH terminal or PHP CLI:
   ```bash
   php database/migrate.php
   ```
   *Alternatively, if SSH terminal is unavailable, import `database/migrations/0001_initial_schema.sql` through `0014_rate_limits.sql` sequentially in phpMyAdmin.*
3. Provision the initial Super Admin account:
   ```bash
   php database/create_super_admin.php
   ```

### Step 4: Storage Directory Permissions
Ensure `storage/` and `storage/logs/` directories are writable by the web server user:
```bash
chmod -R 0755 storage
```

### Step 5: Web Server Rewrite Rules (`.htaccess`)
Ensure `.htaccess` exists in the public document root with SSL enforcement and sensitive file blocking:

```apacheconf
# Enable Rewrite Engine
<IfModule mod_rewrite.c>
    RewriteEngine On

    # Enforce HTTPS SSL Redirect
    RewriteCond %{HTTPS} off
    RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
</IfModule>

# Block Access to Sensitive Files and Directories
<FilesMatch "^\.env|\.git|\.htaccess|composer\.(json|lock)|package\.(json|lock)$">
    Order allow,deny
    Deny from all
</FilesMatch>

# Options
Options -Indexes
```

---

## 4. DNS, Wildcard & SSL Configuration

1. **DNS Settings:**
   - Add an **A Record** pointing `@` and `www` to your server IP address.
   - For multi-tenant wildcard subdomain routing, add a **Wildcard A Record** (`*`) pointing to your server IP address.
2. **SSL Certificate:**
   - In cPanel, navigate to **Let's Encrypt SSL** or **SSL/TLS Status**.
   - Run **AutoSSL** to issue certificates for `yourdomain.com`, `www.yourdomain.com`, and `*.yourdomain.com`.

---

## 5. Cron Job Setup (Scheduled Tasks)

To automate trial expiration checks, overdue task notifications, and session cleanups, add a cPanel Cron Job running every 15 minutes:

- **Schedule:** `*/15 * * * *`
- **Command:**
  ```bash
  /usr/local/bin/php /home/username/academics_app/database/migrate.php > /dev/null 2>&1
  ```
