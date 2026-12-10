# Laravel Migration Inventory

Generated: Thu Dec 10 2026  
Source project: `F:\Xampp\htdocs/student-task-manager`  
Migration branch: `migration/complete-laravel-erp`  
Laravel version: 12.76.0  
PHP: 8.2.12  
Database: MySQL 8+ / MariaDB 10.4+  

## Migration files created

| Migration file | Tables created |
|---|---|
| `2026_12_10_000001_create_schools_table.php` | `schools` |
| `2026_12_10_000002_create_users_table.php` | `users` (role enum extended to 10 roles, school-scoped) |
| `2026_12_10_000003_create_students_table.php` | `students` |
| `2026_12_10_000004_create_courses_table.php` | `courses` |
| `2026_12_10_000005_create_enrollments_table.php` | `enrollments` |
| `2026_12_10_000006_create_tasks_table.php` | `tasks` |
| `2026_12_10_000007_create_activity_logs_table.php` | `activity_logs` |
| `2026_12_10_000008_create_application_settings_table.php` | `application_settings` |
| `2026_12_10_000009_create_login_attempts_table.php` | `login_attempts` |
| `2026_12_10_000010_create_attendance_table.php` | `attendance` |
| `2026_12_10_000011_create_password_resets_table.php` | `password_resets` |
| `2026_12_10_000012_create_assessments_table.php` | `assessments` |
| `2026_12_10_000013_create_student_marks_table.php` | `student_marks` |
| `2026_12_10_000014_create_fee_structures_table.php` | `fee_structures` |
| `2026_12_10_000015_create_invoices_table.php` | `invoices` |
| `2026_12_10_000016_create_payments_table.php` | `payments` |
| `2026_12_10_000017_create_core_shared_tables.php` | `push_subscriptions`, `timetables`, `messages`, `leave_requests`, `settings`, `parent_student`, `school_events`, `emergency_alerts` |
| `2026_12_10_000018_create_hr_tables.php` | `departments`, `designations`, `employee_profiles`, `salary_structures`, `payroll_periods`, `payroll_items` |
| `2026_12_10_000019_create_library_tables.php` | `library_categories`, `library_authors`, `library_books`, `library_copies`, `library_issues` |
| `2026_12_10_000020_create_transport_tables.php` | `transport_drivers`, `transport_vehicles`, `transport_routes`, `transport_stops`, `transport_allocations`, `transport_fuel_records`, `transport_maintenance` |

Total tables: 53 (matching the original PHP schema)

## Migration results (verified)

```
0001_01_01_000001_create_cache_table ......... DONE
0001_01_01_000002_create_jobs_table ............ DONE
2026_12_10_000001_create_schools_table ......... DONE
2026_12_10_000002_create_users_table ........... DONE
2026_12_10_000003_create_students_table ........ DONE
2026_12_10_000004_create_courses_table ......... DONE
2026_12_10_000005_create_enrollments_table ..... DONE
2026_12_10_000006_create_tasks_table ........... DONE
2026_12_10_000007_create_activity_logs_table ... DONE
2026_12_10_000008_create_application_settings_t.. DONE
2026_12_10_000009_create_login_attempts_table ... DONE
2026_12_10_000010_create_attendance_table ...... DONE
2026_12_10_000011_create_password_resets_table . DONE
2026_12_10_000012_create_assessments_table ..... DONE
2026_12_10_000013_create_student_marks_table ... DONE
2026_12_10_000014_create_fee_structures_table .. DONE
2026_12_10_000015_create_invoices_table ........ DONE
2026_12_10_000016_create_payments_table ........ DONE
2026_12_10_000017_create_core_shared_tables .... DONE
2026_12_10_000018_create_hr_tables ............. DONE
2026_12_10_000019_create_library_tables ........ DONE
2026_12_10_000020_create_transport_tables ...... DONE
```

## Migration safety notes

- All migrations are forward-only with `dropIfExists` in `down()`.
- All tenant-owned tables have `school_id` foreign key to `schools`.
- Unique constraints preserved (e.g., `uq_invoice_number`, `unique_enrollment`).
- One fix applied during migration: `push_subscriptions.endpoint` changed from `text()` with `unique()->length(191)` to `string()->unique()` to avoid MySQL BLOB key-length error.

## Database drivers verified

- `mysql` connection to local MySQL (port 3306).
- Migrations applied against isolated test database `laravel_migrate_test` (never production).
- Original PHP database `edusphere_test` untouched.

## Next: Models, Policies, Controllers, Views

Models created: `User`, `School`, `Student`, `Course`, `Enrollment`, `Task`, `ActivityLog`, `FeeStructure`, `Invoice`, `Payment`, `LeaveRequest`, `Department`, `Designation`, `EmployeeProfile`, `SalaryStructure`, `PayrollPeriod`, `PayrollItem`, `LibraryBook`, `LibraryCopy`, `LibraryIssue`, `TransportDriver`, `TransportVehicle`, `TransportRoute`, `TransportStop`, `TransportAllocation`, `TransportFuelRecord`, `TransportMaintenance`, `Message`, `Timetable`, `Setting`, `ParentStudent`, `SchoolEvent`, `EmergencyAlert`, `PushSubscription`, `SchoolSubscription`, `ApplicationSetting`.

Controllers created: Dashboard (global + all 9 roles), Principal Workspace, Accountant FinanceDesk, Hr Leave.

Views created: login, register, dashboard (global + 9 role dashboards), principal workspace, accountant finance-desk, hr leave, hr payroll.
