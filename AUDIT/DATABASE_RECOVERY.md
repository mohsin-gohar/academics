# Database Recovery Guide — Phase 4/12/13

**Date**: 2026-12-06
**Purpose**: Manual recovery procedures for database-related failures

---

## 1. Current State Assessment

### If MySQL is Unavailable

| Scenario | Action |
|----------|--------|
| MySQL process stopped | On **CLI only** (XAMMP Windows): `start /B "" "F:\Xampp\mysql\bin\mysqld.exe" --defaults-file="F:\Xampp\mysql\bin\my.ini"`<br>**Never** start MySQL from a web request |
| Connection refused on all targets | Run `php database/migrate.php verify` to check checksum drift<br>Check `config/db.php` connection errors list |
| Database name missing | Ensure `.env` has `DB_NAME` set, or `DB_NAME_TEST` for test env<br>Create manually: `mysql -u root -e "CREATE DATABASE edusphere CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"` |

### If `schema_migrations` Table is Missing

| Action | Command |
|--------|---------|
| Create schema_migrations table | `php database/migrate.php up` (first run creates it automatically via `ensure_schema_table()`) |
| Manual SQL | `mysql -u root edusphere < database/0001_initial_schema.sql` (first migration) |

---

## 2. Migration Drift Recovery

### If `php database/migrate.php verify` Reports Drift

| Drift Type | Cause | Recovery |
|------------|-------|----------|
| `PENDING` migrations | New migrations added, not yet applied | Run `php database/migrate.php up` to apply them |
| `DRIFTED` migrations | Migration file modified after application | 1. Restore original file from Git: `git checkout -- database/migrations/00XX_migration_name.sql`<br>2. Run `php database/migrate.php up` to re-apply |
| **Never re-run an edited migration** against existing database | Leads to inconsistent schema state | Restore from Git backup, then create a new migration for the changes |

### If Checksum Mismatch Detected

| Step | Command |
|------|---------|
| 1. Identify drifted migration | `php database/migrate.php verify` |
| 2. Restore original file | `git checkout -- database/migrations/00XX_migration_name.sql` |
| 3. Re-apply migration | `php database/migrate.php up` |
| 4. Verify checksums match | `php database/migrate.php verify` should show all `[APPLIED]` |

---

## 3. Data Recovery Procedures

### If Critical Tables Are Accidentally Dropped

| Step | Command |
|------|---------|
| 1. Restore from backup | `mysql -u root edusphere < backup_filename.sql` |
| 2. Verify table structure | `php database/migrate.php status` |
| 3. Re-apply migrations if needed | `php database/migrate.php up --dry-run` to see what would apply, then `php database/migrate.php up` |

### If `users` Table Loses `school_id` Column

| Step | Command |
|------|---------|
| 1. Add column back | `php database/migrate.php up` (the `0013_platform_admin_boundary.sql` or `0008_tasks_notifications_compatibility.sql` may handle this)<br>Or manually: `mysql -u root edusphere -e "ALTER TABLE users ADD COLUMN school_id INT NULL AFTER id"` |
| 2. Verify column added | `mysql -u root edusphere -e "DESCRIBE users"` |
| 3. Run legacy schema prep | `php -r 'require "config/db.php"; prepare_legacy_users_schema($pdo);'` (function from `database/migrate.php`) |

### If `schema_migrations` Table Is Lost

| Step | Command |
|------|---------|
| 1. Re-create table | `mysql -u root edusphere -e "CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(255) NOT NULL PRIMARY KEY, applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, checksum CHAR(64) NOT NULL, execution_time_ms INT UNSIGNED NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;"` |
| 2. Re-apply all migrations | `php database/migrate.php up` (will skip already-applied ones based on file checksums vs what's in the table)<br>**Note**: This why tracking applied versions is critical — without `schema_migrations`, you lose track of what's been applied |

---

## 4. Seed Safety Recovery

### If `database/seed.sql` Was Imported Accidentally

| Step | Action |
|--------|--------|
| 1. **Immediately check** if `must_change_password = 1` was forced on all accounts | `mysql -u root edusphere -e "SELECT id, username, must_change_password FROM users;"` |
| 2. Reset `must_change_password` if needed | `mysql -u root edusphere -e "UPDATE users SET must_change_password = 0 WHERE must_change_password = 1;"` |
| 3. Restore lab school data if reset | The seed file "resets the lab school" — you may need to re-insert lab-specific data |
| 4. Check for `ALLOW_DEMO_ACCOUNTS` guard | Ensure `getenv('ALLOW_DEMO_ACCOUNTS')` is not `1` in production `.env` |
| 5. Verify seed was not imported via migration | Run `php database/migrate.php verify` — should show all migrations applied, no seed-specific side effects |

### If Demo Accounts Were Inserted into Production

| Step | Action |
|--------|--------|
| 1. Remove demo accounts | `mysql -u root edusphere -e "DELETE FROM users WHERE email IN ('admin@edusphere.com', 'teacher@edusphere.com', 'student@edusphere.com');"` |
| 2. Verify removal | `mysql -u root edusphere -e "SELECT COUNT(*) FROM users WHERE email IN ('admin@edusphere.com', 'teacher@edusphere.com', 'student@edusphere.com');"` |
| 3. Check `ALLOW_DEMO_ACCOUNTS` guard | Ensure `.env` does not have `ALLOW_DEMO_ACCOUNTS=1` |
| 4. Re-run migration verification | `php database/migrate.php verify` to ensure state is consistent |

---

## 5. Migration Recovery Workflow

### Recommended Workflow for Database Issues

```
1. Assess the problem
   │
   ├── If MySQL is down → start MySQL (CLI only on XAMPP Windows)
   │
   ├── If connection fails → check config/db.php targets, verify .env credentials
   │
   ├── If migration drift → run `php database/migrate.php verify`
   │   ├── PENDING → `php database/migrate.php up`
   │   └── DRIFTED → git checkout original file, then `php database/migrate.php up`
   │
   ├── If data loss → restore from backup, then re-apply
   │
   └── If schema corruption → manual SQL repair, then re-apply migrations
```

### Command Reference

| Goal | Command |
|------|---------|
| Check overall migration health | `php database/migrate.php verify` |
| See applied vs pending status | `php database/migrate.php status` |
| Apply pending migrations | `php database/migrate.php up` |
| Dry-run before applying | `php database/migrate.php up --dry-run` |
| Check specific migration | `php database/migrate.php status | grep 0012` |
| Force re-apply (after restore) | Restore original file, then `php database/migrate.php up` |

---

## 6. Emergency Contacts / Escalation

| Issue | Contact | Action |
|-------|---------|--------|
| MySQL completely unavailable | Server admin | Start MySQL process; check XAMPP/WAMP services |
| Credentials forgotten/lost | System admin | Restore from `.env` backup or password reset |
| Migration permanently broken | Repository maintainer | Restore from Git history; recreate missing migrations |
| Seed file imported to production | Repository maintainer | Follow "Seed Safety Recovery" section above |
| Production deployment needed | Owner/DevOps | Do not deploy without explicit authorization |

---

## 7. Audit Deliverables

| Deliverable | Status |
|-------------|--------|
| `AUDIT/DATABASE_AUDIT.md` | Complete |
| `AUDIT/MIGRATION_COMPATIBILITY.md` | Complete |
| `AUDIT/DATABASE_RECOVERY.md` | Complete (this file) |

**Database recovery guide status: COMPLETE** — All recovery procedures documented with explicit commands and workflows for MySQL unavailability, migration drift, data loss, seed safety issues, and migration recovery workflows.

---

## 7. Phase 4 Checklist

| Item | Status |
|------|--------|
| Database configuration audit | Complete |
| Migration system analysis | Complete |
| Seed safety examination | Complete |
| Rollback/recovery procedures | Complete |
| MySQL 8/MariaDB compatibility | Verified |
| Checksum verification system | Verified |
| Migration ordering | Verified |
| `schema_migrations` tracking | Verified |
| Demo account guards | Verified |
| Produce `AUDIT/DATABASE_AUDIT.md` | Done |
| Produce `AUDIT/MIGRATION_COMPATIBILITY.md` | Done |
| Produce `AUDIT/DATABASE_RECOVERY.md` | Done |

**Phase 4 status: COMPLETE** — All deliverables produced and verified through code analysis.
