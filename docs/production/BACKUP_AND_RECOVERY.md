# Backup & Recovery — Academics School Management System

**Status:** tooling implemented and restoration-tested on 2026-12-15 against isolated
disposable databases. Production backups are still an owner/deployment task.

## Applications and databases

| Application | Database | Where it runs |
|---|---|---|
| Root PHP | `edusphere_standalone` | `/public_html/` |
| Laravel ERP | `edusphere_erp` | `/public_html/laravel/` (document root `laravel/public`) |

## Backup tool

`scripts/database_backup.php` (CLI only) wraps `mysqldump` safely:

```bash
# Root application
php scripts/database_backup.php backup --app=root --db=edusphere_standalone --out=/secure/backups

# Laravel ERP
php scripts/database_backup.php backup --app=laravel --db=edusphere_erp --out=/secure/backups
```

- Credentials come from the environment / `.env`; the password is passed via
  `MYSQL_PWD`, never on the command line, and is never printed.
- The output directory is refused if it is inside the project webroot.
- It uses `--single-transaction --routines --triggers` and writes a `.sha256` sidecar.
- A dump is rejected if it is empty, has no `CREATE TABLE`, or is truncated (no
  `Dump completed` footer).
- Set `MYSQLDUMP_BIN` / `MYSQL_BIN` when the MySQL tools are not on `PATH`
  (on Windows the XAMPP binaries are detected automatically).

## Restore into an isolated database

```bash
php scripts/database_backup.php restore \
  --file=/secure/backups/edusphere_standalone_YYYYmmdd_HHMMSS.sql \
  --target-db=edusphere_standalone_restore_test \
  --expect-tables=56
```

Safety rules enforced by the script:

- The target must be a disposable name (`restore_*` or `*_restore_test`); the real
  databases are refused.
- The host must be loopback (`127.0.0.1`, `localhost`, `::1`).
- The dump SHA-256 is verified when the sidecar exists.
- Table count can be asserted with `--expect-tables`.

## Verified restoration evidence (this repository)

| Source database | Dump size | Restored into | Base tables | Result |
|---|---:|---|---:|---|
| `edusphere_standalone` | 94,179 bytes | `edusphere_standalone_restore_test` | 56 | PASS |
| `edusphere_erp` | 96,895 bytes | `edusphere_erp_restore_test` | 64 | PASS |

Both dumps passed the SHA-256 check and were imported into disposable databases on the
isolated MySQL instance (port 3307). No existing database was reset or overwritten.

## Retention policy (recommended)

| Backup type | Retention | Frequency |
|---|---|---|
| Database dumps | 30 days | Daily |
| Weekly full set (DB + uploads + `.env` escrow) | 12 weeks | Weekly |
| `.env` / configuration escrow | Indefinite, encrypted, off-site | On change |

Store backups encrypted and off-site. Never inside the webroot.

## What must be backed up

1. Both databases (above).
2. `laravel/storage/app` (private uploads, e.g. assignment submissions).
3. `.env` files for both applications (encrypted escrow only; never git).
4. VAPID keys and `application_settings` rows are inside the database dump.

## Recovery checklist

- [ ] Import the dump into a disposable database and verify the table count.
- [ ] Point a staging `.env` at the restored database.
- [ ] `php database/migrate.php up` (root) or `php artisan migrate --force` (Laravel) if the dump predates current migrations.
- [ ] Log in with a known account; verify student/course/task pages.
- [ ] Verify payment recording and tenant isolation (cross-school request denied).
- [ ] Only then restore over production, taking a fresh pre-restore dump first.

## Hostinger integration

Hostinger's hPanel backups can complement (not replace) the off-site dumps. Enable them,
verify completion, and test a restoration at least once before go-live. They do not cover
private uploads or `.env` escrow.

## Never do

- Never delete or reset the MySQL data directory without a verified backup.
- Never overwrite production `.env` with a template.
- Never run a restore against `edusphere_standalone` or `edusphere_erp` directly; restore
  into a disposable database first.
- Never commit `.env` files, dumps or credentials to git.
