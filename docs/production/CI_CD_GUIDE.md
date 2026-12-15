# CI/CD Guide — Academics School Management System

## Current CI State

### Root PHP Application
GitHub Actions workflow (`.github/workflows/deploy.yml`) exists and runs on every push/PR:

1. PHP 8.2 + MySQL 8 service
2. Invite/session regression test
3. Migrations (`php database/migrate.php up`)
4. Legacy-schema upgrade verification (imports `database/schema.sql`, migrates, asserts column/row counts)
5. PHP lint (`php -l` on all files)
6. Root test suite (`php tests/run_tests.php`)
7. Concurrency payment test
8. PHP server + portal smoke tests + browser flows
9. FTP deploy to InfinityFree on push to `main` (gated on quality job)

### Laravel ERP Application
**No CI workflow exists.** The Laravel app is not linted, tested, or deployed by any GitHub Action.

## Required CI for Laravel ERP

Create `.github/workflows/laravel.yml` with:

```yaml
name: Laravel ERP CI

on:
  push:
    branches: [main]
  pull_request:
    branches: [main]

jobs:
  quality:
    runs-on: ubuntu-latest
    services:
      mysql:
        image: mysql:8.0
        env:
          MYSQL_ROOT_PASSWORD: root
          MYSQL_DATABASE: edusphere_erp
        ports:
          - 3306:3306
        options: --health-cmd="mysqladmin ping" --health-interval=10s --health-timeout=5s --health-retries=3

    steps:
      - uses: actions/checkout@v4

      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: 8.2
          extensions: pdo_mysql, mbstring, openssl, curl, zip
          coverage: none

      - name: Install Composer dependencies
        run: composer install --no-interaction --prefer-dist

      - name: Validate composer
        run: composer validate

      - name: PHP syntax check
        run: find . -name '*.php' -not -path './vendor/*' -exec php -l {} \;

      - name: Run migrations
        env:
          DB_CONNECTION: mysql
          DB_HOST: 127.0.0.1
          DB_PORT: 3306
          DB_DATABASE: edusphere_erp
          DB_USERNAME: root
          DB_PASSWORD: root
        run: php artisan migrate --force

      - name: Run PHPUnit tests
        env:
          DB_CONNECTION: mysql
          DB_HOST: 127.0.0.1
          DB_PORT: 3306
          DB_DATABASE: edusphere_erp
          DB_USERNAME: root
          DB_PASSWORD: root
        run: php vendor/bin/phpunit

      - name: PHPUnit deprecation check
        run: php vendor/bin/phpunit --no-deprecations
```

## Root PHP CI (Existing)

The existing `deploy.yml` quality job covers:
- `php -l` syntax checks
- `composer validate` (N/A for root — no composer deps)
- `tests/run_tests.php` (264 tests)
- `tests/concurrency_payment_test.php`
- Playwright E2E (6 roles)
- Browser smoke tests

## Deployment

### Root PHP
FTP deploy via `SamKirkland/FTP-Deploy-Action` to InfinityFree on push to `main`. **Needs rework for Hostinger** (see HOSTINGER_DEPLOYMENT.md).

### Laravel ERP
No automated deployment. Manual steps:
1. `composer install --no-dev --optimize-autoloader`
2. `php artisan migrate --force`
3. `php artisan config:cache && route:cache && view:cache`
4. Upload to Hostinger `/public_html/laravel/`

## Security

- `.env*` excluded from FTP deploy
- `tests/` excluded from deploy
- `*.sql` fixtures excluded
- `scratch/` excluded
- CI guard step prevents re-tracking debug `.txt` files

## Dependency Auditing

Not yet implemented. Recommended:
- `composer audit` (PHP dependencies)
- `npm audit` (JavaScript dependencies — Laravel frontend)

Add to CI when Composer/NPM audit tools are available in the runner environment.

## Not Implemented

- Laravel CI workflow (needs to be created)
- Hostinger FTP deploy target (currently InfinityFree)
- Dependency audit in CI
- Automated deployment on merge (manual approval required)
