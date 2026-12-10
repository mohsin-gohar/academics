# Laravel RBAC Matrix

Generated: Thu Dec 10 2026  
Source: `app/Providers/AppServiceProvider.php` (`permissionMatrix()`)  
Auth: Laravel Gates + Policies  
Middleware: `auth`, `enforce.session`, `role`

## Canonical roles (10)

| Role | Scope |
|---|---|
| `super_admin` | Platform-wide (all schools) |
| `school_admin` | Own school |
| `admin` | Own school (legacy alias) |
| `principal` | Own school |
| `accountant` | Own school |
| `hr_manager` | Own school |
| `librarian` | Own school |
| `transport_manager` | Own school |
| `teacher` | Own school + assigned classes |
| `student` | Own records only |
| `parent` | Linked children only |

## Capability matrix

Permissions: ✔ granted · – denied. All enforced server-side via `Gate::allows()` / `Gate::denies()` / `@can` / `@cannot` in controllers and Blade.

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

## Role helper methods (on `App\Models\User`)

`isSuperAdmin()`, `isSchoolAdmin()`, `isAdmin()`, `isPrincipal()`, `isAccountant()`, `isHrManager()`, `isLibrarian()`, `isTransportManager()`, `isTeacher()`, `isStudent()`, `isParent()`, `isStaff()`, `isSchoolManagement()`, `hasRole()`, `hasAnyRole()`.

## Middleware

- `auth` — Laravel standard authentication
- `enforce.session` — re-validates user active status, role, school context on every request (role change forces re-login)
- `role:<perm1,perm2>` — gate-based permission check; 403 if any permission missing

## Session security

- `session_regenerate_id()` on login
- `session_version` incremented on password change / role change (invalidates all other sessions)
- School-scoped roles require active, non-suspended school (`School::isAccessible()`)

## Fail-closed behavior

- Unknown roles receive no permissions
- Direct URL access to restricted controllers returns 403
- Menu hiding is convenience only; server policies enforce real access
