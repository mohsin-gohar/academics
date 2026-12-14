# 07 — Database & Data Integrity Audit

## Laravel ERP (27 migrations, in-memory-SQLite test-verified)

**Schema quality: good.** Verified patterns:
- Tenant FKs everywhere with explicit `onDelete` behavior (`invoices`: cascade on school/student; `payments`: cascade; `users.school_id` nullable cascade; `students`: composite `unique(school_id, student_number)` at migration `000003:32`).
- Tenant-scoped indexes on `school_id` across invoice/payment/user/student tables; status/enrollment indexes present.
- `invoice_number` globally unique; class codes unique per school via composite index matching the FormRequest rules.

**Issues:**
| ID | Severity | Where | Issue |
|---|---|---|---|
| D1 | HIGH | `ResetPasswordController.php:23-26` vs migrations | `must_change_password` column referenced but never created — resets fail at the DB level (see S3/L1). |
| D2 | MEDIUM | `FinanceDeskController.php:105-135` | Payment integrity: lock acquired outside transaction (see S11/L5). Balance math itself is correct (`amount - Σpayments`, paid threshold `>= amount - 0.005`). |
| D3 | LOW | `Users` migration | `session_version` is `string(20)` in the migration but cast to integer in the model — type mismatch on the one column meant to drive session revocation. |
| D4 | LOW | `LibraryIssuesController` | No uniqueness constraint on active library issues per copy — double-issue is possible at the DB level (application check missing, see L11). |

**Transactional integrity:** students create/update/delete and class/section deletes are wrapped in `DB::transaction`. Invoice creation is a single insert (acceptable). Rollback safety: the business-rule exception in `storePayment` correctly aborts the transaction.

**Orphaning / cascade review:** student delete removes the linked user inside a transaction; invoices/payments cascade from students — deleting a student silently destroys their financial history. That is a **data-retention policy decision** to make consciously before production (finance records usually must outlive the student).

## Root app (17 SQL migrations, isolated-MariaDB-verified)

- Migration chain runs clean: `php database/migrate.php up` → 17/17 applied on a fresh MariaDB 10.4 (audit-run instance on port 3307).
- CI additionally proves the **legacy single-school → multi-tenant upgrade path** (`deploy.yml` "Verify upgrade from the legacy single-school schema" step) with column-count and row-count assertions.
- Root fee payments use `SELECT ... FOR UPDATE` inside transactions — proven by the two-process concurrency test (4/4 PASS in this audit's run).
- Tracked SQL artifacts: `database.sql` (59KB), `schema.sql`, `seed.sql`. `seed.sql` contains documented demo credentials (see S2) — safe only if never run against production and if the webroot disclosure is fixed.
- No destructive migration was run against any real database in this audit; all execution used throwaway databases (`:memory:` SQLite / fresh `edusphere_audit` on an isolated instance).

## Environment findings (not code defects, but deployment-relevant)

- The developer's local XAMPP MariaDB data directory is **corrupted** (missing `aria_log.00000002`, plugin table unreadable — verified via `mysqld --console` before aborting). MySQL does not start on this machine until that is repaired. No repo data was touched; the audit used a throwaway instance instead.
- Laravel local `.env` points at `laravel_migrate_test` (MySQL), currently unreachable for the same reason. Tests are unaffected (SQLite `:memory:`).
