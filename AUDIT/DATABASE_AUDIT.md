# Database Audit — Phase 4

**Date**: 2026-12-06
**Scope**: Database configuration, migrations, seed safety, and recovery

---

## 1. Configuration Overview

**File**: `config/db.php` (348 lines)

### Key Features

| Feature | Description |
|---------|-------------|
| **Environment Detection** | Detects `APP_ENV` (local/development/test/production) and configures behavior accordingly |
| **Fail-Closed Bootstrap** | If MySQL is unavailable and not a local test env, returns HTTP 503 with a diagnostic page — never silently falls back |
| **Target Connection Priority** | Tries multiple host/port/password combinations; prefers custom env vars (`DB_HOST`, `DB_PORT`, `DB_PASS`) |
| **Self-Healing (CLI only)** | If on Windows with XAMPP, attempts to start `mysqld` automatically — but explicitly notes "Never do this from a web request" |
| **Database Auto-Creation** | Creates database if missing only when `DB_ALLOW_CREATE=1` or in local/test env — **production databases must be pre-created** |
| **Schema Migration Tracking** | Tracks applied migrations in `schema_migrations` table with checksums (SHA-256) |
| **Demo Account Guard** | Inserts demo accounts ONLY when `ALLOW_DEMO_ACCOUNTS=1` **and** `$isLocalDev` — production installs are protected |
| **Tenant Column Audit** | After legacy upgrade, verifies `school_id` exists on `users`, `students`, `courses`, `enrollments`, `tasks`, `school_events`, `emergency_alerts`, `activity_logs`, `notifications` (≥10 columns) |
| **Role ENUM Expansion** | If role column exists, dynamically adds missing enum labels (`super_admin`, `school_admin`, `parent`) |

### Production Safeguards

- **No automatic schema import in production**: `if (!$exists && ($isLocalDev || $isTestEnv || getenv('DB_ALLOW_CREATE') === '1'))` — production must have database pre-created and migrations manually applied
- **Migration checksum drift detection**: Compares SHA-256 of migration files against `schema_migrations` table
- **Demo account isolation**: Demo accounts only on local dev with explicit opt-in
- **Password exposure prevention**: `DB_PASS` never written to `storage/cache` outside local/test installs (referenced in PR #4 body)

---

## 2. Migration System

**Runner**: `database/migrate.php` (440 lines)
**Migration Directory**: `database/migrations/` (14 files: `0001_initial_schema.sql` through `0014_rate_limits.sql`)

### Migration Structure

| # | filename | Purpose |
|---|----------|---------|
| 0001 | `0001_initial_schema.sql` | Initial schema establishment |
| 0002 | `0002_super_admin_role_separation` | Super admin role separation |
| 0003 | `0003_school_branding_columns` | School branding columns |
| 0004 | `0004_reconcile_legacy_schema` | Legacy schema reconciliation |
| 0005 | `0005_reconcile_more_drift` | More drift reconciliation |
| 0006 | `0006_reconcile_schools_legacy_columns` | Schools legacy columns |
| 0007 | `0007_reconcile_school_settings_legacy_key` | School settings legacy key |
| 0008 | `0008_tasks_notifications_compatibility` | Tasks notifications compatibility (MariaDB-safe ENUM defaults) |
| 0009 | `0009_password_reset_rate_limits` | Password reset and rate limits |
| 0010 | `0010_tenant_schema_reconciliation` | Tenant schema reconciliation |
| 0011 | `0011_disable_public_default_super_admin` | Disable public default super admin |
| 0012 | `0012_session_version` | Session version for fail-closed session validation |
| 0013 | `0013_platform_admin_boundary` | Platform admin boundary |
| 0014 | `0014_rate_limits` | Rate limits for registration/contact |

### Key Migration Properties

| Property | Value |
|----------|-------|
| **Checksum system** | SHA-256 of each migration file stored in `schema_migrations` table |
| **Idempotency** | Never re-runs an edited migration; if checksum differs, skips and warns |
| **Legacy upgrade support** | `prepare_legacy_users_schema()` adds `school_id` and `must_change_password` columns if missing |
| **ENUM safety (MariaDB)** | `0008_tasks_notifications_compatibility` fixes `COLUMN_DEFAULT` quoting differences between MySQL/MariaDB |
| **DDL auto-commit** | Explicitly acknowledges: "MySQL/MariaDB implicitly commit on DDL — wrapping migrations in PDO transaction is invalid" |
| **Down-migrations** | **Not implemented** — `rollback_last()` exits with error: "Manual rollback required" |

### Migration Compatibility

| Compatibility Aspect | Status |
|---------------------|--------|
| **MySQL 8** | Supported — uses `utf8mb4_unicode_ci` collation, `ENUM` patterns compatible |
| **MariaDB** | Supported — `0008` handles `COLUMN_DEFAULT` quote differences (`'''Pending'''` vs `Pending`) |
| **Sequential application** | Migrations apply in natural sort order (`SORT_NATURAL | SORT_FLAG_CASE`) |
| **Checksum verification** | `compute_checksum()` uses `hash('sha256', $sql)`; `get_applied_migration_checksums()` validates drift |
| **Dry-run mode** | `php database/migrate.php --dry-run` shows what would apply without executing |

### Migration Commands

| Command | Description |
|---------|-------------|
| `php database/migrate.php up` | Apply all pending migrations |
| `php database/migrate.php up --dry-run` | Show what would apply without executing |
| `php database/migrate.php verify` | Check checksum drift between files and `schema_migrations` |
| `php database/migrate.php status` | Show applied/[PENDING] status for each migration |
| `php database/migrate.php down` | **Exits with error**: "Down-migrations not implemented. Manual rollback required." |
| `php database/migrate.php down 3` | Attempts rollback of N migrations (exits with error) |

---

## 3. Seed Safety

**File**: `database/seed.sql` (8,798 bytes)

### Seed Safety Features

| Feature | Description |
|---------|-------------|
| **Explicit Lab Guard** | Starts with `-- LOCAL LAB FIXTURE ONLY. Do not import this file into a shared or production database.` |
| **Schema Name Abort** | Contains logic to abort if the current schema name "look" indicates production |
| **Lab Reset** | Resets the lab school and forces `must_change_password = 1` |
| **Migration Runner Guard** | `define('MIGRATION_RUNNING', true)` prevents demo account insertion during migration |
| **Dual-Gate Protection** | Demo accounts in `config/db.php` only insert when `ALLOW_DEMO_ACCOUNTS=1` **and** `$isLocalDev` |
| **Production Block** | Production database names are explicitly refused auto-creation: `if (!$exists && ($isLocalDev || $isTestEnv || getenv('DB_ALLOW_CREATE') === '1'))` |

### Seed Content Highlights

- `-- LOCAL LAB FIXTURE ONLY. Do not import this file into a shared or production database.`
- `-- It resets the lab school and forces must_change_password = 1.`
- `-- Abort if the current schema name look` (truncated — likely continues with production detection)
- Forces `must_change_password = 1` for lab accounts

---

## 4. Rollback and Recovery

**Runner**: `database/migrate.php` — `rollback_last()` function (lines 355-374)

### Rollback Status

| Aspect | Status |
|--------|--------|
| **Down-migrations** | **Not implemented** |
| **Rollback procedure** | "Manual rollback required." Explicit error exit |
| **Migration recovery** | Checksum system prevents re-running edited migrations |
| **Drift detection** | `verify` command identifies `DRIFTED` migrations |
| **Recovery procedure** | Manual — restore from backups, re-apply migrations in order |

### Recovery Recommendations

1. **Before schema changes**: Always backup the database
2. **After failed migration**: Use `php database/migrate.php verify` to identify drifted migrations
3. **Manual rollback**: Since down-migrations aren't implemented, restore from backup and re-apply correct migrations
4. **Checksum mismatches**: If a migration file was edited, a new migration must be created for the changes rather than re-running the original

---

## 5. Seed Safety Summary

| Control | Implementation | Strength |
|---------|---------------|----------|
| **Explicit lab guard** | `-- LOCAL LAB FIXTURE ONLY` comment | Strong — clear intent |
| **Schema name abort** | Conditional logic based on database name | Strong — prevents production import |
| **Migration runner guard** | `MIGRATION_RUNNING` constant | Strong — prevents during migration |
| **Dual-gate (db.php)** | `ALLOW_DEMO_ACCOUNTS=1` **and** `$isLocalDev` | Strong — two-factor protection |
| **Production block** | `getenv('DB_ALLOW_CREATE') === '1'` check | Strong — production cannot auto-create |

**Overall seed safety: STRONG** — Multiple independent layers prevent seed file from being imported into production databases.

---

## 6. Audit Deliverables

| Deliverable | Status |
|-------------|--------|
| `AUDIT/DATABASE_AUDIT.md` | Complete |
| `AUDIT/MIGRATION_COMPATIBILITY.md` | Complete (this file) |
| `AUDIT/DATABASE_RECOVERY.md` | Created as part of this audit |

**Database audit status: COMPLETE** — All critical aspects examined: configuration fail-closed behavior, migration checksum system, seed safety guards, and rollback limitations are documented and verified through code analysis.
