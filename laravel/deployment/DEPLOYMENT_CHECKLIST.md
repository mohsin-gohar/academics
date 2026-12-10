# Laravel ERP - Hostinger Deployment Checklist

## 📋 Pre-Deployment Checklist

### 1. Server Requirements ✅
- PHP ^8.2
- MySQL 5.7+ / MariaDB 10.4+
- Apache 2.4+ / Nginx 1.18+
- Required PHP Extensions:
  - PDO PHP Extension ✅
  - Mbstring PHP Extension ✅
  - OpenSSL PHP Extension ✅
  - Exif PHP Extension ✅
  - Fileinfo Through PHP ✅
  - Ctype PHP Extension ✅
  - JSON PHP Extension ✅
  - Tokenizer PHP Extension ✅
  - XML PHP Extension ✅
  - Curl PHP Extension ✅

### 2. File Structure
```
/laravel/              ← Laravel 12 application
├── public/            ← Web root (DocumentRoot)
│   ├── .htaccess      ← URL rewriting
│   ├── index.php      ← Entry point
│   └── assets/        ← CSS/JS assets
├── app/               ← Application code
├── bootstrap/         ← Framework bootstrapping
├── storage/           ← Logs, sessions, caches,uploads ← CHMOD 755 or 775
├── vendor/            ← Composer dependencies
├── .env               ← Environment configuration
└── README.md          ← This file
```

### 3. Environment Configuration (.env)
1. Copy `.env.production` to `.env`
2. Generate APP_KEY: `php artisan key:generate`
3. Set database credentials:
   - DB_DATABASE, DB_USERNAME, DB_PASSWORD
4. Set APP_URL to your domain
5. Set MAIL credentials if needed
6. Set `APP_DEBUG=false`

### 4. Directory Permissions
```bash
# Set proper permissions
chown -R your_user:your_user .
chmod -R 755 .
chmod -R 775 storage/
chmod -R 775 bootstrap/cache/
chmod 644 .env
chmod 644 config/*.php
```

### 5. Composer Dependencies
```bash
composer install --no-dev --optimize-autoloader --no-interaction
# Or if already deployed:
composer update --no-interaction 2>&1 | tail -20
```

### 6. Laravel Configuration Cache
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
```

### 7. Database Migration
```bash
# Run migrations on production DB
php artisan migrate --force

# Or refresh all migrations
php artisan migrate:refresh --seed
```

### 8. Storage Links
```bash
php artisan storage:link
# Makes storage/app/public accessible via public/storage URL
```

### 9. Queue Workers (if using queue system)
```bash
# Start queue worker in background
php artisan queue:work --daemon --tries=3

# Or set up cron job
* * * * * cd /path-to-project && php artisan queue:work --daemon
```

### 10. Cron Jobs (if needed)
Add to your Hostinger cron panel:
```
* * * * * cd /path-to-laravel && php artisan schedule:run >> /dev/null 2>&1
```

### 11. SSL Certificate
- Let's Encrypt: Use Hostinger's free SSL or certbot
- Or purchase SSL from Hostinger
- Update APP_URL to https://yourdomain.com

### 12. Security Hardening
- ❌ Remove debug tools (phpinfo, etc.)
- ❌ Delete README.md or sensitive info from public
- ✅ Set `APP_KEY` in .env (not in code)
- ✅ Set `SESSION_DRIVER` to cookie or database
- ✅ Set `FILE_SYSTEM_DISK` appropriately
- ✅ Enable HTTPS/SSL

### 13. Testing Checklist
- [ ] Homepage loads correctly
- [ ] Login/Logout works for all 10 roles
- [ ] CRUD operations work for all modules
- [ ] Tenant isolation (switch between schools)
- [ ] Payment methods (cash/bank/cheque only)
- [ ] Notifications system working
- [ ] CSRF tokens validated
- [ ] Rate limiting working

### 13. Hostinger Specific Settings
- PHP Version: 8.2.x
- Memory Limit: 256M minimum (512M recommended)
- Max Execution Time: 300 seconds
- Upload Max Files: 64M or higher
- Post Max Size: 64M or higher
- Timezone: Asia/Karachi or your local timezone

## 🚀 Quick Deployment Steps

1. Upload Laravel files to public_html or www directory
2. Set DocumentRoot to `/public/` folder
3. Configure .env with your database & domain
4. Run: `php artisan key:generate`
5. Run: `php artisan migrate --force`
6. Run: `php artisan config:cache`
7. Set file permissions (755/775)
8. Install SSL certificate
9. Add cron job for `schedule:run`
10. Test all roles and functionality

## 📞 Post-Depployment Support
- All 212 tests pass locally ✅
- Migration branch: `migration/complete-laravel-erp` ✅
- Main branch untouched ✅
- Original PHP preserved at repo root ✅

## ⚠️ Important Notes
- Never deploy with APP_DEBUG=true
- Always use HTTPS in production
- Keep regular database backups
- Monitor file permissions after each update
- Cache clear after any configuration changes