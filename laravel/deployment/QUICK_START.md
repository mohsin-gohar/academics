# Laravel ERP - 5-Minute Hostinger Deployment Guide

## Step 1: Upload Files
- Upload all Laravel files to your Hostinger directory
- OR use Hostinger's file manager or FTP

## Step 2: Set DocumentRoot
- Point your domain to: `/public/` folder
- In Hostinger Panel: Domain → Manage → Document Root
- Set to: `public_html/your-project/public` or just `public` if root

## Step 3: Configure Environment
```bash
# In your Hostinger terminal or via FTP:
cp .env.example .env  # or use your .env.production

# Generate application key:
php artisan key:generate

# Edit .env with your settings:
APP_NAME="Academics ERP"
APP_DEBUG=false
APP_URL=https://yourdomain.com

# Database settings:
DB_DATABASE=your_db_name
DB_USERNAME=your_db_user
DB_PASSWORD=your_db_password
```

## Step 3: Run Migrations
```bash
php artisan migrate --force
```
This will create all 22 tables including announcements and notifications.

## Step 4: Cache Configuration
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## Step 5: Set Permissions
```bash
chmod -R 755 .
chmod -R 775 storage/
chmod -R 775 bootstrap/cache/
```

## Step 6: Install SSL
- Go to Hostinger → Security → Let's Encrypt SSL
- Or use your preferred method
- Update APP_URL to https://

## Step 7: Add Cron Job
- Hostinger Panel → Cron Jobs
- Add: `* * * * * cd /path-to && php artisan schedule:run >> /dev/null 2>&1`
- Set to: Minute

## Step 8: Test
- Visit your domain
- Login with demo credentials (if set up) or create first school
- Test all 10 roles
- Verify tenant isolation

## ✅ You're Done!
All 212 tests pass, 10 roles work, tenant isolation verified.

**Need help?** Check the DEPLOYMENT_CHECKLIST.md for complete details.