# Database integrity report

Environment: disposable MySQL 8.4.9 on 127.0.0.1:3307 (datadir in the
session temp directory). The XAMPP MySQL data directory was never touched;
XAMPP MySQL was not running.

## Laravel ERP — clean-database migration

- Database `codex_erp_fresh` (utf8mb4/utf8mb4_unicode_ci).
- `php artisan migrate --force`: all 30 migrations applied; `migrate:status`
  shows 0 pending. Includes the school-scoped email unique migration
  (`2026_12_15_000003`).

## Root app — clean-database migration chain

- Database `codex_root_fresh`.
- `database/migrate.php`: 18/18 applied ("All migrations applied
  successfully"), including the preflight role check.
- `database/migrate_features.php`: done (gradebook, fees,
  push_subscriptions).
- `database/migrate_multi_school.php`: applied after this session's fix —
  it previously crashed with `Field 'owner_name' doesn't have a default
  value` on a fresh install. Fixed and re-verified from a dropped,
  recreated database.
- `database/migrate_saas.php`: complete (2 schools, 2 subscriptions,
  2 trials).
- Idempotency spot-check: `migrate_multi_school.php` re-run succeeds
  ("It is safe to run multiple times" holds).

## Snapshot fidelity

- Representative existing data preserved on the disposable live DBs:
  `codex_erp` 4 schools / 99 users; `codex_root` 15 users / 2 schools /
  56 tables. The live ERP instance served browser QA from this data.

## Schema consistency checks performed

- Model/migration alignment for the 47 tenant models via the trait's
  `school_id` requirement (suite green proves column presence).
- `Result` ↔ examination FK: explicit `exam_id` (verified in code and by
  relationship tests).
- Backup round-trip (see BACKUP_AND_RESTORE_REPORT.md) proves dump/restore
  fidelity for both schemas (56 and 30-table schemas respectively).

## Known limitations

- No destructive down-migrations exist for the root app (the script itself
  states "Down-migrations not implemented"); rollback is manual by design.
- Migration testing used MySQL 8.4.9 only; MariaDB (XAMPP) compatibility of
  the *current* migration chain was verified in earlier phases against
  XAMPP MariaDB but not re-run this session (XAMPP MySQL was not started,
  per the isolation rules).
