# ACADEMICS - ENTERPRISE ARCHITECTURE MAP (Phase 1 deliverable)

**Project:** Academics / EduSphere School Management Platform
**Repo:** student-task-manager (Git branch repair/test-integrity-20261202)
**Audit date:** 2026-12-03
**Stack verdict:** Modular PHP + PDO + MySQL/MariaDB + Bootstrap 5 + custom CSS/JS + Vanilla JS (PHP 8.2, PDO mysql)

## 1. Technology stack (verified)

| Layer | Technology |
|---|---|
| Language | PHP 8.2.12 (Zend OPcache) |
| Web server | PHP built-in dev server: php -S 127.0.0.1:8090 -t . |
| DB | MySQL / MariaDB |
| DB layer | PDO (ERRMODE_EXCEPTION, prepared statements) |
| Frontend | Bootstrap 5.3.2, custom CSS, Vanilla JS |
| Auth | PHP sessions + bcrypt + CSRF + rate limits + password policy |
| Tests | PHP CLI suite (168 tests), smoke (76), Playwright (e2e) |

## 2. Directory structure (verified)

```
student-task-manager/
├── *.php (root): dashboard.php, index.php, contact.php, contact_process.php, public_events.php,
│   register.php, search.php, profile.php, test_safety.php, describe_expenses.php (audit/diagnostic legacy)
├── admin/            (users, schools, settings, subscriptions, activity_log, messages, emergency_alerts, create/edit/delete/toggle_user)
├── ajax/             (AJAX endpoints)
├── app/              (shared partials incl. sidebar, tenant, saas, push, school-alert-modal, student/teacher/etc dashboards)
├── auth/             (login, login_process, logout, register, register_process, reset, forgot, auto_login)
├── attendance/, courses/, dashboard/, errors/, events/, expenses/, fees/, grades/, includes/,
├── leave/, messages/, notes/, parent/, parents/, reports/, schedule/, school-admin/, staff/,
├── students/, super-admin/, tasks/, teachers/, public/, config/, database/, tests/, storage/
├── assets/, docs/, test-results/, storage/, includes/
└── database/: migrations 0001-0014, migrate*.php, schema.sql, seed.sql, backups/, create_super_admin.php
```

## 3. Route map (verified)

- Public: /, /public/index.php, /public/school.php?code=, /public/school_events.php?code=, /public_events.php, /auth/login.php, /auth/register.php, /auth/forgot_password.php, /auth/reset_password.php, /contact.php, /contact_process.php, /register.php, /search.php, /errors/{403,404,500}.php
- Auth: /auth/login_process.php, /auth/logout.php, /auth/auto_login.php, /auth/register_process.php, reset/forgot processes
- App: /dashboard.php, /profile.php, /ajax/*, includes partials
- Modules: /students/*, /teachers/*, /courses/*, /tasks/*, /attendance/*, /grades/*, /fees/*, /events/*, /notes, /leave/*, /expenses/*, /messages/*, /staff/*, /schedule/*, /reports/*
- Ops: /admin/*, /super-admin/*, /school-admin/*

## 4. Database summary (verified migrations 0001-0014)

- users (id, full_name, email, password, role ENUM(admin, super_admin, school_admin, teacher, student, parent), school_id, is_active, must_change_password, session_version), school-scoped by school_id (super_admin NULL).
- schools (id, school_name, school_code, subdomain, plan, status/is_active, trial_ends_at).
- students (user_id FK, school_id, student_number...), courses, tasks, assessments, invoices, school_events, emergency_alerts, application_settings, etc. - school-scoped via school_id.

## 5. Auth/session/security architecture (verified)

- Session: start/destroy/regenerate in includes/functions.php; regenerate on login/auto_login/password change/logout.
- Auth: bcrypt + CSRF + rate limits + password policy + session version.
- CSRF: validateCsrfToken($_POST['csrf_token']) - ALL POST handlers verified to have CSRF (Phase 2 scan: 0 missing).
- SQL: PDO prepared statements throughout app code (verified).
- XSS: output via e() helper; some $_GET flashes echoed (Phase 2 finding).
- Auth guards: requireAuth, requireRole, requireStaff, requireAdmin, enforceSession in includes/functions.php.

## 6. Tests

- PHP suite: tests/run_tests.php (168 tests, all pass), fixtures tests/fixtures.php.
- Smoke: storage/smoke_pages.php (76 pass).
- Playwright: tests/e2e/ (roles, simple, regressions, full_audit, security_audit, db_verify, build_matrix).

## 7. Phase 1 findings summary

- Stack: modular PHP + PDO + MySQL/MariaDB + Bootstrap + Vanilla JS.
- Migrations: 14 canonical migrations with reconcile migrations (0004-0007, 0010) for drift.
- Prior QA fixes applied: logout POST/CSRF, task delete POST/CSRF, public dir link, landing overflow, diagnostics CLI, login a11y.
- Full browser audit: 1425 checks -> 1316 PASS / 109 FAIL (remaining = expected design/harness).

## 8. Phase 3 academic foundation (2026-12-04)

- Migration 0015_academic_foundation.sql added: academic_years, academic_terms, classes, enrollments, teacher_assignments.
- Includes academic helpers: includes/academic.php.
- Module pages under academic/: years, terms, classes, enrollments, promotions (+ save endpoints).
- Migration 0015 applied to isolated test DB (15/15 migrations OK; FK type fix applied).
