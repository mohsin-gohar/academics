# 09 — Database and Migration Audit

## Connection separation

| App | Config | Local observed value | Expected production |
|---|---|---|---|
| Root | `.env` + `config/db.php` | `DB_NAME=edusphere`, host 127.0.0.1, port 3306 (test run overridden to `edusphere_test` on 3307) | `edusphere_standalone` |
| Laravel | `laravel/.env` | `DB_DATABASE=laravel_migrate_test`, port 3306 | `edusphere_erp` |

Separate credentials and database names; no shared connection code. Note the local values
differ from the documented production names (configuration drift, not a cross-connection).

## Root database (`edusphere_standalone`)

- 18 ordered SQL migrations (`database/migrations/0001…0017`, plus a second `0008_vercel_runtime_storage.sql`), tracked in `schema_migrations` (18 rows observed in the isolated instance).
- 56 tables observed in the isolated MySQL instance (docs claim 51 → stale).
- Migration runner `database/migrate.php` records checksums (drift detection) and is CI-tested, including upgrade from the legacy single-school schema.
- `database.sql` is a legacy dump, explicitly not canonical; `database/seed.sql` is a lab reset with `must_change_password = 1` and unpublished passwords.
- No destructive operation was performed against any existing database during this audit.

## Laravel database (`edusphere_erp`)

- 30 migration files; **executed fresh** on a throwaway MySQL database (`edusphere_deepaudit`): 30/30 applied with exit code 0, producing 64 tables. `migrate:status` shows all Ran.
- Foreign keys and tenant indexes exist (`payments`: FK school/invoice/user, indexes on school_id/invoice_id; 113 `school_id` references and 159 constraint/index constructs across migrations).
- `students.email` uniqueness is scoped per school by migration `2026_12_15_000003`.
- SQLite in-memory is used by PHPUnit; MySQL-specific behavior is exercised by the CI build dry-run and by this audit's fresh migration.

## Documentation drift (confirmed)

| Claim in docs | Actual |
|---|---|
| "27/27 Laravel migrations applied" (`docs/progress/PROJECT_COMPLETION_CHECKPOINT.md`) | 30 migrations |
| "30 tables" in `edusphere_erp` | 64 tables |
| "51 tables" in `edusphere_standalone` | 56 tables |

## Risks and gaps

- **MEDIUM:** No schema-level global tenant constraint strategy in Laravel (no tenant trait/global scope). Tenant columns are indexed and FKs cascade, but a missing `school_id` predicate in a query is still possible (report 07).
- **MEDIUM:** No automated backup/restore of either database (report 18).
- **LOW:** Two `0008_*` migrations in the root app share a prefix; ordering relies on filename sort semantics of the runner. It worked in CI and locally, but the numbering is ambiguous.
- **LOW:** Laravel has `password_resets` (legacy) and `password_reset_tokens` (Laravel broker) tables; duplicated concepts.
- **INFO:** No orphan/duplicate row scan was run against production-like data; only isolated test databases exist in this environment.
