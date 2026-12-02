# CPANEL ENVIRONMENT CONFIGURATION & DIRECTORY MAPPING

**Project:** Academics / EduSphere School Management Platform  
**Target Platform:** cPanel Shared Hosting / Web Host Manager (WHM)  

---

## 1. Overview

This document provides exact step-by-step instructions for configuring cPanel hosting accounts (such as Namecheap, Bluehost, Hostinger, GoDaddy, A2Hosting, or InfinityFree) for the Academics platform.

---

## 2. PHP Version & Extension Configuration

In cPanel, open **Select PHP Version** or **MultiPHP Manager**:

1. **Set PHP Version:** Select **PHP 8.2** or **PHP 8.3**.
2. **Enable Required Extensions:**
   - [x] `pdo_mysql`
   - [x] `openssl`
   - [x] `mbstring`
   - [x] `curl`
   - [x] `json`
   - [x] `session`
   - [x] `fileinfo`
   - [x] `zip`
   - [x] `zlib`
3. **Configure `php.ini` Directives (via MultiPHP INI Editor):**
   ```ini
   max_execution_time = 60
   max_input_time = 60
   memory_limit = 256M
   post_max_size = 32M
   upload_max_filesize = 32M
   display_errors = Off
   log_errors = On
   error_log = /home/username/academics_app/storage/logs/error.log
   session.gc_maxlifetime = 1800
   session.cookie_httponly = 1
   session.cookie_samesite = "Lax"
   ```

---

## 3. MySQL Database Setup in cPanel

1. **Navigate to MySQL® Databases:**
   - Create Database: `cpaneluser_academics`
   - Create User: `cpaneluser_academics_usr`
   - Generate Password: Copy strong generated password into `.env`.
   - Add User to Database: Check `ALL PRIVILEGES` and click **Make Changes**.
2. **Database Character Set:**
   - Ensure default collation is `utf8mb4_unicode_ci` or `utf8mb4_0900_ai_ci`.

---

## 4. Document Root & Subdomain Routing

### Primary Domain Configuration
If your host permits custom document roots:
- Set Document Root for `yourdomain.com` to `/public_html` or the project root directory.

### Multi-Tenant Subdomain Setup
If using SaaS multi-tenant subdomains (`tenant.yourdomain.com`):
1. In cPanel, navigate to **Subdomains**.
2. Create Subdomain: `*` (Wildcard).
3. Set Document Root for `*.yourdomain.com` to the same folder as `yourdomain.com` (`/public_html`).

---

## 5. Security File Protection (`.htaccess`)

Upload `.htaccess` to `/public_html/` with strict security rules:

```apacheconf
# Force HTTPS
RewriteEngine On
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]

# Protect Hidden Files (.env, .git, .htaccess)
<FilesMatch "^\.env|\.git|\.htaccess">
    Order allow,deny
    Deny from all
</FilesMatch>

# Disable Directory Index Browsing
Options -Indexes

# Security Headers
<IfModule mod_headers.c>
    Header set X-Content-Type-Options "nosniff"
    Header set X-Frame-Options "SAMEORIGIN"
    Header set X-XSS-Protection "1; mode=block"
    Header set Referrer-Policy "strict-origin-when-cross-origin"
</IfModule>
```

---

## 6. Verification Checklist for cPanel Admin

- [x] PHP 8.2 active with `pdo_mysql` enabled.
- [x] `display_errors = Off` in INI editor.
- [x] Database created and assigned to user.
- [x] `.env` permissions set to `0600`.
- [x] `storage/` directory permissions set to `0755`.
- [x] AutoSSL certificate active for domain and wildcard subdomains.
