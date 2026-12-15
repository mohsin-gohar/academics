# Backup & Recovery — Academics School Management System

## Backup Strategy

Two independent databases require separate backup procedures:

| Application | Database | Backup Method |
|-------------|----------|---------------|
| Root PHP | `edusphere_standalone` | `mysqldump` or Hostinger backup |
| Laravel ERP | `edusphere_erp` | `mysqldump` or Hostinger backup |

## Database Backup Procedure

### Root PHP (`edusphere_standalone`)

```bash
mysqld -h 127.0.0.1 -P 3307 -u root edusphere_standalone > backup_edusphere_standalone_$(date +%F).sql
```

### Laravel ERP (`edusphere_erp`)

```bash
mysqld -h 127.0.0.1 -P 3307 -u root edusphere_erp > backup_edusphere_erp_$(date +%F).sql
```

### Private Files

- `storage/` — Laravel file uploads, cache, sessions
- `config/` — Application configuration (`.env` must be backed up separately, never in git)
- `database/migrations/` — Migration files (already in git)

## Retention Policy

| Backup Type | Retention | Frequency |
|-------------|-----------|-----------|
| Database dump | 30 days | Daily (via Hostinger) |
| Full system backup | 7 days | Weekly |
| `.env` and config | Indefinite | Manual, off-site |

## Restoration Procedure

### Root PHP

1. Create/restore database: `mysql -u root edusphere_standalone < backup_edusphere_standalone_YYYY-MM-DD.sql`
2. Run migrations (if needed): `php database/migrate.php up`
3. Verify application functionality
4. Check `storage/cache/db_target.json` cache (delete if connection issues)

### Laravel ERP

1. Create/restore database: `mysql -u root edusphere_erp < backup_edusphere_erp_YYYY-MM-DD.sql`
2. Run migrations: `php artisan migrate --force`
3. Clear caches: `php artisan config:clear && route:clear && view:clear`
4. Verify application functionality

## Recovery Verification

**A backup is not considered verified until a restoration test succeeds.**

### Restoration Test Checklist

- [ ] Database imports without errors
- [ ] All tables present (`SHOW TABLES`)
- [ ] Migration count matches schema_migrations table
- [ ] Application can connect to database
- [ ] Login works for at least one account
- [ ] Core CRUD operations function (create student, create course, create task)
- [ ] Payment/concurrency operations work (root app)
- [ ] Tenant isolation intact (cross-school access denied)

## What Is NOT Backed Up Automatically

- `.env` files (contain secrets — manual off-site backup required)
- Uploaded files in `storage/` (manual backup required)
- Demo/seed data (should not exist in production)

## Hostinger Backup Integration

Use Hostinger's automatic daily backup feature:
- Enable daily backups in hPanel
- Verify backup completion notifications
- Test restoration from Hostinger backup at least once before go-live

## Never Do

- Never delete or reset the existing MySQL data directory without a verified backup
- Never overwrite production `.env` with a template
- Never run destructive migrations (`DROP TABLE`) against production without explicit approval
- Never commit `.env` or production credentials to git
