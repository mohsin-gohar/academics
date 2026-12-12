# Complete Role & Permission Matrix

Generated from the actual implementation in `includes/functions.php` (`permission_matrix()`, `can()`) and the `users.role` enum after migration `0015_enterprise_roles_and_modules`.

## Canonical roles (10)

| Role ID | Label | Scope |
|---|---|---|
| `super_admin` | Super Admin | Platform (all schools) |
| `school_admin` | School Admin | One school |
| `principal` | Principal | One school |
| `accountant` | Accountant | One school |
| `hr_manager` | HR Manager | One school |
| `librarian` | Librarian | One school |
| `transport_manager` | Transport Manager | One school |
| `teacher` | Teacher | One school |
| `student` | Student | One school |
| `parent` | Parent / Guardian | One school |

`admin` remains a legacy alias with school-level management permissions for backward compatibility with existing accounts.

## Capability matrix (`can('permission')`)

Permissions: ✔ granted · – denied. Every check is server-side and the role is read from the validated session, never from request input.

| Permission | super_admin | school_admin / admin | principal | accountant | hr_manager | librarian | transport_manager | teacher | student | parent |
|---|---|---|---|---|---|---|---|---|---|---|
| `platform.manage` | ✔ | – | – | – | – | – | – | – | – | – |
| `school.manage` | ✔ | ✔ | – | – | – | – | – | – | – | – |
| `academic.manage` | ✔ | ✔ | ✔ | – | – | – | – | – | – | – |
| `students.manage` | ✔ | ✔ | ✔ | – | – | – | – | – | – | – |
| `teachers.manage` | ✔ | ✔ | ✔ | – | ✔ | – | – | – | – | – |
| `attendance.manage` | ✔ | ✔ | ✔ | – | – | – | – | ✔ | – | – |
| `exams.manage` | ✔ | ✔ | ✔ | – | – | – | – | – | – | – |
| `grades.enter` | ✔ | ✔ | ✔ | – | – | – | – | ✔ | – | – |
| `fees.manage` | ✔ | ✔ | – | ✔ | – | – | – | – | – | – |
| `payments.record` | ✔ | ✔ | – | ✔ | – | – | – | – | – | – |
| `expenses.manage` | ✔ | ✔ | – | ✔ | – | – | – | – | – | – |
| `expenses.approve` | ✔ | ✔ | ✔ | – | – | – | – | – | – | – |
| `leave.approve` | ✔ | ✔ | ✔ | – | ✔ | – | – | – | – | – |
| `hr.manage` | ✔ | ✔ | – | – | ✔ | – | – | – | – | – |
| `payroll.manage` | ✔ | ✔ | – | – | ✔ | – | – | – | – | – |
| `library.manage` | ✔ | ✔ | – | – | – | ✔ | – | – | – | – |
| `transport.manage` | ✔ | ✔ | – | – | – | – | ✔ | – | – | – |
| `reports.view` | ✔ | ✔ | ✔ | ✔ | ✔ | ✔ | ✔ | ✔ | – | – |
| `announcements.manage` | ✔ | ✔ | ✔ | – | – | – | – | – | – | – |

`super_admin` holds `*` (every permission) plus `platform.manage`.

## Role helper functions

| Helper | True for |
|---|---|
| `isSuperAdmin()` | super_admin |
| `isSchoolAdmin()` | school_admin |
| `isAdmin()` | admin, super_admin, school_admin |
| `isPrincipal()` | principal |
| `isAccountant()` | accountant |
| `isHRManager()` | hr_manager |
| `isLibrarian()` | librarian |
| `isTransportManager()` | transport_manager |
| `isTeacher()` | teacher |
| `isStudent()` | student |
| `isParent()` | parent |
| `isStaff()` | admin, teacher or any specialist staff role |
| `isSchoolManagement()` | super_admin, school_admin, admin or principal |

## Enforcement rules

- `requirePermission('x')` → 403 for any role without capability `x`.
- `requireAnyRole([...])` → 403 unless the session role is in the list.
- `enforceSession()` re-validates the role against the database on every request (role change forces re-login).
- Unknown roles receive **no** permissions (fail closed) — verified by test.
- The fixture/allowlist guards prevent tests from touching non-test databases.

## Post-login landing pages (`tenant_home_for_role`)

| Role | Landing page |
|---|---|
| super_admin | `dashboard.php` |
| school_admin / admin | `school-admin/dashboard.php` |
| principal | `dashboard/principal.php` |
| accountant | `dashboard/accountant.php` |
| hr_manager | `dashboard/hr-manager.php` |
| librarian | `dashboard/librarian.php` |
| transport_manager | `dashboard/transport-manager.php` |
| parent | `parent/dashboard.php` |
| teacher | `dashboard/teacher.php` |
| student | `dashboard/student.php` |
