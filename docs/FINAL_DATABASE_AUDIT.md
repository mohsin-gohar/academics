# FINAL DATABASE INTEGRITY & MIGRATIONS AUDIT

**Project:** Academics / EduSphere School Management Platform  
**Audit Date:** December 2026  

---

## 1. Schema & Migration Architecture Overview

The database layer uses MySQL InnoDB with UTF-8 character encoding (`utf8mb4_unicode_ci`), foreign key constraints with explicit cascading, indexes on foreign keys and frequently queried status/date columns, and 14 incremental migration files managed by `database/migrate.php`.

---

## 2. Migration Sequence Inspection

| Migration File | Description / Purpose | Idempotent | Executed Status |
| :--- | :--- | :--- | :--- |
| `0001_initial_schema.sql` | Core database schema (schools, users, students, courses, enrollments, attendance, grades, fees, invoices, payments, leave_requests, tasks, events, messages) | Yes | **Applied (OK)** |
| `0002_super_admin_role_separation.sql` | Adds platform `super_admin` role distinction | Yes | **Applied (OK)** |
| `0003_school_branding_columns.sql` | Branding fields (`logo_url`, `theme_color`, `tagline`) on `schools` | Yes | **Applied (OK)** |
| `0004_reconcile_legacy_schema.sql` | Aligns legacy schema variations and column types | Yes | **Applied (OK)** |
| `0005_reconcile_more_drift.sql` | Additional schema drift reconciliation | Yes | **Applied (OK)** |
| `0006_reconcile_schools_legacy_columns.sql` | Normalizes legacy school table columns | Yes | **Applied (OK)** |
| `0007_reconcile_school_settings_legacy_key.sql` | Normalizes key-value pair settings indexes | Yes | **Applied (OK)** |
| `0008_tasks_notifications_compatibility.sql` | Reconciles task status enums and notification relations | Yes | **Applied (OK)** |
| `0009_password_reset_rate_limits.sql` | Password reset tokens table & rate limit storage | Yes | **Applied (OK)** |
| `0010_tenant_schema_reconciliation.sql` | SaaS subdomain, subscription, and tenant mapping columns | Yes | **Applied (OK)** |
| `0011_disable_public_default_super_admin.sql` | Disables default known password hashes for platform security | Yes | **Applied (OK)** |
| `0012_session_version.sql` | Adds `session_version` column to `users` for instant session revocation | Yes | **Applied (OK)** |
| `0013_platform_admin_boundary.sql` | Hardens platform super-admin boundary against tenant leakage | Yes | **Applied (OK)** |
| `0014_rate_limits.sql` | Creates global rate limiting table `rate_limits` | Yes | **Applied (OK)** |

---

## 3. Relational Foreign Keys & Cascading Integrity

- **User Cascade Deletion:** Deleting a user safely cascades to `students`, `teachers`, `attendance`, `student_grades`, and `tasks` assigned to that user.
- **Parent-Student Junction:** `parent_student` mapping links `parent_id` (`users.id`) and `student_id` (`students.id`). Deleting a student preserves parent user accounts while removing the relationship row.
- **School Scoping:** `school_id` foreign key on all tenant tables references `schools(id) ON DELETE CASCADE`.

---

## 4. Fixture Guard Safety & Database Isolation Evidence

`tests/fixtures.php` and `tests/HardeningTest.php` enforce database write safety:

1. **Non-Test Environment Rejection:** Probing `APP_ENV = 'production'` returns `REFUSED: Refusing to load test fixtures: APP_ENV must be "test"`.
2. **Foreign Database Rejection:** Probing non-allowlisted `DB_NAME` returns `REFUSED: Refusing to load test fixtures: database "..." is not in the allowlist`.
3. **Remote Host Rejection:** Probing `DB_HOST = '192.168.1.50'` returns `REFUSED: Refusing to load test fixtures: database host "192.168.1.50" is not loopback`.
4. **Isolated Test Execution:** Validated probe against explicitly allowlisted loopback test database succeeds with `LOADED`.

**Verdict:** Complete database integrity, migration idempotency, and test database isolation verified.
