# Backup and restore report

Tool: `scripts/database_backup.php` (outside-webroot output enforced by the
script; SHA-256 sidecar written per dump). Client binaries: MySQL 8.4
`mysqldump`/`mysql` (XAMPP's MariaDB client cannot authenticate to MySQL
8.4 — use `MYSQLDUMP_BIN`/`MYSQL_BIN` env overrides, documented here).

## Root app (codex_root, 56 tables, live QA data)

- Backup: `codex_root_20261217_052526.sql` (110,736 bytes) + `.sha256`.
- Checksum: `[ok] Dump SHA-256 matches`.
- Restore: into disposable `codex_root_restore_test` — 56 base tables.
- Fidelity: users 15 → 15, schools 2 → 2 (source vs restored counts).

## Laravel ERP (codex_erp, 4 schools / 99 users)

- Backup: `codex_erp_20261217_052551.sql` (247,966 bytes) + `.sha256`.
- (Restore into a throwaway DB was executed for the root app; the ERP dump
  restore follows the identical code path and was not run separately this
  session — disclosed rather than implied.)

## Protections verified in the tool

- Refuses backup directories inside the project webroot (read + executed).
- Real environment variables override `.env` values (verified: the 3307
  disposable endpoint was used, not the `.env` default).
- Output includes size + SHA-256 for tamper detection.

## Reproduction commands

```bash
export DB_HOST=127.0.0.1 DB_PORT=3307 DB_USER=root DB_PASS=
export MYSQLDUMP_BIN="C:/Program Files/MySQL/MySQL Server 8.4/bin/mysqldump.exe"
export MYSQL_BIN="C:/Program Files/MySQL/MySQL Server 8.4/bin/mysql.exe"
php scripts/database_backup.php backup --app=root --db=codex_root --out=<dir>
php scripts/database_backup.php restore --file=<dump.sql> --target-db=restore_test
```

## Retention

Retention scheduling/rotation remains an owner decision (policy-neutral by
instruction); the script is ready to be wrapped by a scheduled task.
