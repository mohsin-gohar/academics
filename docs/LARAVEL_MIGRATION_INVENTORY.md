# Laravel Migration Inventory — Academics ERP

Generated: Thu Dec 10 2026  
Source project: `F:\Xampp\htdocs\student-task-manager`  
Source branch: `feature/complete-school-erp-roles-modules` @ `02d990a`  
Stack: Plain PHP MVC, PHP 8.2+, PDO, MySQL/MariaDB, Bootstrap 5, Vanilla JS  
Target: Laravel 12.x, Blade, Eloquent, Vite, PHPUnit/Pest

---

## Module Inventory

For each module: functionality, source files, database tables, roles allowed,
business rules, dependencies, current tests, and migration status.

Legend: `COMPLETE` = implemented & verified · `PARTIAL` = missing pieces ·
`BLOCKED` = external dependency · `NOT STARTED` = not yet migrated (all modules
currently `NOT STARTED` in the Laravel sense).

---

## A. Platform Administration (Super Admin)

### Existing functionality
- Platform dashboard (school statistics, user counts, subscription analytics,
  monthly recurring revenue, recent activity).
- All schools list / add / edit / details / activate / suspend / restore /
  delete (with safeguards).
- Subscription plan management (create/edit plans, plan limits).
- Payment records & subscription invoices.
- Platform users, platform reports, platform notifications, platform alerts.
- Contact messages intake & management.
- Platform settings & audit logs.
- Tenant provisioning on school self-registration (isolated school + initial
  School Admin + trial subscription).

### Source files
- `super-admin/dashboard.php`, `schools.php`, `school.php`, `subscriptions.php`,
  `settings.php`, `suspend.php`, `index.php`
- `auth/auto_login.php`, `contact.php`, `contact_process.php`
- `includes/saas.php` (school self-registration, subscription plans, trial
  enforcement, subdomain resolution)
- `includes/tenant.php` (tenant resolution helpers)

### Database tables
- `schools`, `school_settings`, `school_subscriptions`, `contact_messages`,
  `user_invites`, `password_resets`, `rate_limits`, `push_subscriptions`

### Roles allowed
- `super_admin` (platform-wide, unbound by school)

### Business rules
- One isolated tenant per registered school; subdomain/school_code/email unique.
- Trial period (30 days) enforced; expired trials/suspended schools blocked.
- Super admin is the only role not school-scoped.

### Dependencies
- `includes/saas.php`, `includes/tenant.php`, `config/db.php`

### Current tests
- `tests/SaasTest.php`, `tests/TenantIsolationTest.php`,
  `tests/ExpandedTenantIsolationTest.php`, `tests/HardeningTest.php`

### Migration status: NOT STARTED

---

## B. School Administration

### Existing functionality
- School dashboard, profile, settings, academic sessions, classes, sections,
  subjects, students, teachers, staff directory, parents, user management,
  role management, attendance, grades, examinations, results, courses,
  timetable, fees, invoices, payments, expenses, leave management, events,
  announcements, messages, reports, activity logs, emergency alerts,
  notifications, subscription information.

### Source files
- `school-admin/dashboard.php`
- `students/*`, `teachers/*`, `courses/*`, `fees/*`, `expenses/*`,
  `events/*`, `attendance/*`, `grades/*`, `notes/*`, `messages/*`
- `includes/tenant.php` (school scoping)

### Database tables
- `schools`, `school_settings`, `users`, `students`, `courses`, `enrollments`,
  `assessments`, `student_marks`, `attendance`, `fee_structures`, `invoices`,
  `payments`, `expenses`, `leave_requests`, `messages`, `school_events`,
  `emergency_alerts`, `tasks`, `notifications`, `activity_logs`

### Roles allowed
- `school_admin`, `admin`, `super_admin`

### Migration status: NOT STARTED

---

## C. Principal (School Academic Head)

### Existing functionality
- Separate role, NOT an alias for School Admin.
- School performance monitoring, student/teacher/staff directory, classes &
  sections, subjects, academic sessions, attendance overview, teacher/student
  attendance, examination management, results, grade reports, timetable, leave
  approvals, expense approvals, announcements, events calendar, discipline
  records, parent communication, school reports, emergency alerts, profile.

### Source files
- `principal/index.php`, `dashboard/principal.php`

### Database tables
- `users`, `students`, `leave_requests`, `expenses`, `school_events`,
  `emergency_alerts`, `attendance`, `assessments`, `student_marks`

### Roles allowed
- `principal`

### Migration status: NOT STARTED

---

## D. Accountant (Financial Management)

### Existing functionality
- Fee structures, fee categories, student fee records, generate invoices, all/
  pending/paid/overdue invoices, record payments, payment history/receipts,
  discounts, scholarships, fee concessions, refund requests, expense categories,
  create/all/pending/approve expenses, cashbook, income & expense ledger,
  financial reports (daily/monthly collection, outstanding fee, expense,
  financial statements), CSV/PDF export, accountant profile.
- Offline-only payments: Cash, Bank Transfer, Cheque (NO online gateways).

### Source files
- `accountant/index.php`, `fees/structures.php`, `fees/create.php`,
  `fees/invoices.php`, `fees/pay.php`, `fees/report.php`, `fees/my.php`,
  `student-fees.php`, `parent-fees.php`, `expenses/index.php`,
  `expenses/create.php`, `expenses/approve.php`, `dashboard/accountant.php`

### Database tables
- `fee_structures`, `invoices`, `payments`, `expenses`

### Roles allowed
- `accountant` (finance), `school_admin`, `admin`, `super_admin`

### Business rules
- No online payment gateways/APIs/checkout (hard requirement).
- Invoice status: unpaid/paid/overdue/cancelled; auto-mark overdue.
- Payment recorded via `recordPayment()` with `FOR UPDATE` transaction lock;
  invoice marked paid when total >= amount.
- Concessions/scholarships supported.

### Migration status: NOT STARTED

---

## E. HR Manager

### Existing functionality
- Employee directory, add/edit employee, employee profile & documents,
  departments, designations, staff attendance & reports, leave types/applications/
  approvals/calendar, employee contracts & expiry tracking, payroll, salary
  structures, salary slips, payroll history, performance reviews, warnings,
  resignation records, staff reports, HR settings, HR profile.
- Leave application/approval workflow, attendance tracking.

### Source files
- `hr/index.php`, `hr/leave.php`, `hr/payroll.php`, `dashboard/hr-manager.php`,
  `leave/index.php`, `leave/create.php`, `leave/approve.php`

### Database tables
- `departments`, `designations`, `employee_profiles`, `salary_structures`,
  `payroll_periods`, `payroll_items`, `leave_requests`, `attendance`

### Roles allowed
- `hr_manager`, `school_admin`, `admin`, `super_admin`

### Business rules
- Salary info restricted to authorized roles; payroll only marked paid with
  verified payment reference; leave approval workflow; audit logging.

### Migration status: NOT STARTED

---

## F. Librarian

### Existing functionality
- Book catalogue, categories, authors, publishers, book copies, ISBN management,
  library members, issue books, return books, renew books, issued books,
  overdue books, reservations, lost books, damaged books, library fines,
  fine payments, library reports.
- Rule: never issue an unavailable copy; lost/damaged copies permanently set
  `is_available = 0`.

### Source files
- `library/index.php`, `dashboard/librarian.php`

### Database tables
- `library_categories`, `library_authors`, `library_books`, `library_copies`,
  `library_issues`

### Roles allowed
- `librarian`, `school_admin`, `admin`, `super_admin`

### Migration status: NOT STARTED

---

## G. Transport Manager

### Existing functionality
- Vehicles, drivers, routes, stops, student transport assignment, transport
  fees, payments, vehicle maintenance, driver records, route reports.
- Rule: do not exceed vehicle seat capacity; prevent conflicting
  vehicle/driver assignments; student pickup/drop-off assignment tracking.

### Source files
- `transport/index.php`, `transport/vehicles.php`, `transport/routes.php`,
  `transport/fees.php`, `transport/edit.php`, `transport/create.php`,
  `transport/assignments.php`, `dashboard/transport-manager.php`

### Database tables
- `transport_drivers`, `transport_vehicles`, `transport_routes`,
  `transport_stops`, `transport_allocations`, `transport_fuel_records`,
  `transport_maintenance`

### Roles allowed
- `transport_manager`, `school_admin`, `admin`, `super_admin`

### Migration status: NOT STARTED

---

## H. Teacher

### Existing functionality
- Assigned classes/subjects, today's timetable, mark attendance (daily,
  monthly, correction), attendance reports, create assignments, assignment
  submissions, review submissions, courses, lesson plans, timetable, create
  assessments, enter grades, gradebook, examination results, student
  performance, leave applications, announcements, messages, events calendar,
  teacher reports.

### Source files
- `teachers/index.php`, `teachers/create.php`, `teachers/edit.php`,
  `attendance/index.php`, `attendance/mark.php`, `attendance/report.php`,
  `attendance/my.php`, `grades/view.php`, `grades/enter.php`, `grades/index.php`,
  `grades/create.php`, `grades/my.php`, `tasks/*`, `messages/*`, `events/*`

### Database tables
- `attendance`, `assessments`, `student_marks`, `courses`, `enrollments`,
  `tasks`, `timetables`, `messages`, `school_events`, `leave_requests`

### Roles allowed
- `teacher`

### Migration status: NOT STARTED

---

## I. Student

### Existing functionality
- Personal academic records, attendance, grades, results, assignments (view &
  submit where enabled), fee balance, invoices, payment history/receipts,
  library books, transport details, leave request, announcements, messages,
  events calendar, notifications, profile.

### Source files
- `students/index.php`, `students/show.php`, `students/edit.php`,
  `students/create.php`, `students/delete.php`, `fees/my.php`,
  `parent-fees.php` (shared), `grades/my.php`, `attendance/my.php`

### Database tables
- `students`, `users`, `attendance`, `student_marks`, `assessments`,
  `invoices`, `payments`, `library_issues`, `library_copies`, `tasks`,
  `transport_allocations`

### Roles allowed
- `student` (own records only)

### Migration status: NOT STARTED

---

## J. Parent

### Existing functionality
- Multiple children, child profiles, attendance, grades, fees, announcements,
  messages, progress reports, notifications, leave requests, transport details.
- A parent never accesses another school's or unrelated parent's records.

### Source files
- `parent/dashboard.php`, `parent/children.php`, `parent/attendance.php`,
  `parent/grades.php`, `parent/fees.php`, `parent/progress.php`,
  `parent/announcements.php`, `parents/dashboard.php`, `parents/children.php`,
  `parents/attendance.php`, `parents/grades.php`, `parents/fees.php`,
  `parents/messages.php`, `parents/progress.php`

### Database tables
- `parent_student`, `users`, `students`, `attendance`, `student_marks`,
  `invoices`, `payments`, `messages`, `school_events`, `emergency_alerts`

### Roles allowed
- `parent`

### Migration status: NOT STARTED

---

## I. Shared / School-Wide Modules

| Module | Source files | Tables | Status |
|---|---|---|---|
| Authentication | `auth/*`, `config/db.php`, `includes/functions.php` | `users`, `login_attempts`, `password_resets` | NOT STARTED |
| Sessions & security | `includes/functions.php` | `rate_limits`, `schema_migrations` | NOT STARTED |
| Dashboard | `dashboard.php`, `dashboard/*` | all | NOT STARTED |
| Sidebar/navigation | `includes/sidebar.php`, `includes/header.php`, `includes/footer.php` | none | NOT STARTED |
| CSRF / XSS helpers | `includes/functions.php` | none | NOT STARTED |
| Announcements | `includes/functions.php` (`notifyRole`/`notifyUser`) | `notifications` | NOT STARTED |
| Messages | `messages/sent.php`, `messages/received.php`, `messages/chat.php` | `messages` | NOT STARTED |
| Events & calendar | `events/index.php`, `events/create.php`, `events/edit.php`, `events/delete.php`, `public_events.php` | `school_events` | NOT STARTED |
| Reports & exports | `reports/index.php`, `reports/export_csv.php` | all | NOT STARTED |
| Search | `search.php` | all | NOT STARTED |
| Profile | `profile.php` | `users` | NOT STARTED |

---

## Database Schema Inventory

Total tables in current test DB (`edusphere_test`): **53**

Core tables:
1. `schools` — multi-tenant schools (status: active/trial/suspended/disabled;
   plan: basic/pro/enterprise)
2. `users` — all users; `role` ENUM with 10 canonical roles; school-scoped
3. `students` — student records linked to `users.user_id`
4. `courses`, `enrollments`, `assessments`, `student_marks` — academics
5. `fee_structures`, `invoices`, `payments` — fees (offline only)
6. `expenses` — school expenses with approval workflow
7. `attendance` — daily attendance (unique school+student+date)
8. `leave_requests` — leave workflow
9. `tasks`, `timetables` — tasks & scheduling
10. `messages` — internal messaging
11. `school_events`, `emergency_alerts` — events & alerts
12. `notifications`, `activity_logs`, `application_settings`, `settings`
13. `departments`, `designations`, `employee_profiles` — HR
14. `salary_structures`, `payroll_periods`, `payroll_items` — payroll
15. `library_categories`, `library_authors`, `library_books`, `library_copies`,
    `library_issues` — library
16. `transport_drivers`, `transport_vehicles`, `transport_routes`,
    `transport_stops`, `transport_allocations`, `transport_fuel_records`,
    `transport_maintenance` — transport
17. `push_subscriptions`, `schema_migrations` — infrastructure

Key business rules preserved:
- Role-based access via `permission_matrix()` / `can()` (centralized)
- Tenant isolation via `currentSchoolId()`; no `$schoolId ?? 1` fallbacks
- CSRF on all forms (`validateCsrfToken`)
- XSS escaping via `e()` (htmlspecialchars)
- Parameterized SQL (PDO prepared statements, emulated prepares OFF)
- Password hashing `password_hash`/`password_verify`
- Session regeneration + session_version enforcement

---

## Current Tests Inventory

| Test file | Purpose | Status |
|---|---|---|
| `tests/run_tests.php` | Test runner (21 suites) | Verified — 212/212 pass |
| `tests/AuthTest.php` | Auth & session security | Verified |
| `tests/test_auth.php` | Auth deep-dive | Verified |
| `tests/test_security.php` | Security, SQLi, XSS | Verified |
| `tests/SecurityTest.php` | Security hardening & RBAC | Verified |
| `tests/EnterpriseRolesTest.php` | 10 roles, permission matrix, schema | Verified |
| `tests/TenantIsolationTest.php` | Multi-school isolation | Verified |
| `tests/ExpandedTenantIsolationTest.php` | 11-module isolation | Verified |
| `tests/HardeningTest.php` | Rate limits, fixture guards | Verified (fixture port bug fixed) |
| `tests/test_features.php` | Attendance, grades, fees, timetable | Verified |
| `tests/test_models.php` | DB models & constraints | Verified |
| `tests/LeaveTest.php` | Leave & parent scope | Verified |
| `tests/SaasTest.php` | Plans, trials, subscriptions | Verified |
| `tests/EventsAlertsTest.php` | Events, holidays, alerts | Verified |
| `tests/StudentsCoursesTest.php` | Students, courses, enrollments | Verified |
| `tests/TasksTest.php` | Tasks module & lifecycle | Verified |
| `tests/verify_web_routes.php` | Public routes HTTP status | Verified |
| `tests/test_all_pages.php` | Page × role matrix (8 roles × 36 pages) | Verified — 288/288 |
| `tests/concurrency_payment_test.php` | Concurrent financial ops | Present |
| `tests/pay_worker.php` | Payment worker | Present |
| `tests/browser_smoke.php` | Browser smoke | Present |
| `tests/fixtures.php` | Deterministic test data (test DB only) | Verified |

---

## Missing / Incomplete / Conflicting (documented, not invented)

- Library: reservations & renewals not implemented (issue/return only).
- Transport: fuel/maintenance tables exist but no screens; route fee invoicing
  not implemented.
- HR: performance reviews, employee documents/contracts not implemented.
- Payroll: PDF payslips not implemented; on-screen payslips only.
- Reports/exports: CSV export exists; PDF export not implemented.
- Frontend responsive QA: not yet executed (needs browser + DB).

---

## Dependencies to preserve

- `config/db.php` — self-healing PDO connection, .env loader, demo-account
  self-heal (local dev only)
- `includes/functions.php` — RBAC, CSRF, XSS escaping, pagination, helpers
- `includes/tenant.php` — tenant isolation, school scope, SaaS helpers
- `includes/saas.php` — plans, trials, subdomain resolution
- `.htaccess` — security headers, file protection, rewrite rules
- `.env.example` — placeholder env vars (no real secrets)

---

## Next: Phase 2 — Laravel Architecture

Create `docs/LARAVEL_ARCHITECTURE.md`, then scaffold Laravel, build Eloquent
models + migrations mirroring this schema, implement the ten-role RBAC via
Laravel policies/middleware, and migrate modules one by one.
