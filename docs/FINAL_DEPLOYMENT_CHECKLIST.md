# PRODUCTION DEPLOYMENT & OPERATIONS CHECKLIST

**Project:** Academics / EduSphere School Management Platform  
**Audit Date:** December 2026  

---

## 1. Server Environment Requirements

- **PHP Version:** PHP 8.2 or higher
- **Required PHP Extensions:** `pdo_mysql`, `openssl`, `mbstring`, `curl`, `json`, `session`, `fileinfo`
- **Database Engine:** MySQL 8.0+ or MariaDB 10.4+ (InnoDB engine with UTF-8 `utf8mb4_unicode_ci` default collation)
- **Web Server:** Apache 2.4+ with `mod_rewrite` enabled OR Nginx 1.20+

---

## 2. Environment Configuration (`.env`)

Create `.env` in the project root directory based on `.env.example`:

```ini
APP_NAME="Academics"
APP_ENV=production
APP_DEBUG=false
APP_URL="https://yourdomain.com"
APP_DOMAIN="yourdomain.com"
APP_SUPPORT_EMAIL="support@yourdomain.com"

DB_HOST="127.0.0.1"
DB_PORT="3306"
DB_NAME="academics_prod"
DB_USER="academics_dbuser"
DB_PASS="SECURE_RANDOM_PASSWORD_HERE"

FIXTURE_DB_ALLOWLIST=""
```

---

## 3. Web Server Rewrite Rules

### Apache (`.htaccess`)
Ensure `.htaccess` exists in root:
```apacheconf
<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteCond %{HTTPS} off
    RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
</IfModule>
```

### Nginx Configuration
```nginx
server {
    listen 80;
    server_name yourdomain.com *.yourdomain.com;
    return 301 https://$host$request_uri;
}

server {
    listen 443 ssl http2;
    server_name yourdomain.com *.yourdomain.com;
    root /var/www/academics;
    index index.php;

    ssl_certificate /etc/letsencrypt/live/yourdomain.com/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/yourdomain.com/privkey.pem;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(ht|git|env) {
        deny all;
    }
}
```

---

## 4. Database Setup & Initial Migration

1. Create production database and dedicated user:
   ```sql
   CREATE DATABASE academics_prod CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'academics_dbuser'@'127.0.0.1' IDENTIFIED BY 'SECURE_RANDOM_PASSWORD_HERE';
   GRANT ALL PRIVILEGES ON academics_prod.* TO 'academics_dbuser'@'127.0.0.1';
   FLUSH PRIVILEGES;
   ```
2. Execute migrations:
   ```bash
   php database/migrate.php
   ```
3. Provision Initial Super Admin Account:
   ```bash
   php database/create_super_admin.php
   ```

---

## 5. Pre-Flight Security Check

- [x] Verify `APP_DEBUG=false` in `.env`.
- [x] Verify `.env` file permissions (`chmod 600 .env`).
- [x] Verify `.git`, `.env`, and `storage/` directories are protected from direct web access.
- [x] Confirm default super-admin passwords are disabled (`0011_disable_public_default_super_admin.sql` applied).
- [x] Confirm HTTPS SSL certificate is valid and active.
- [x] Test production database connection and perform a dry backup restore test.

---

## 6. Backup & Disaster Recovery Directives

- **Database Backup Command:**
  ```bash
  mysqldump -u academics_dbuser -p'SECURE_RANDOM_PASSWORD_HERE' academics_prod | gzip > /backups/academics_$(date +%Y%m%d_%H%M%S).sql.gz
  ```
- **Database Restore Command:**
  ```bash
  gunzip < /backups/academics_backup.sql.gz | mysql -u academics_dbuser -p'SECURE_RANDOM_PASSWORD_HERE' academics_prod
  ```
