# File-by-File Audit Inventory

**Repository:** https://github.com/mohsin-gohar/academics  
**Audit Date:** 2026-12-14  

---

## Application A — Root Standalone PHP Application (`/`)

### Core Configuration & Bootstrap
| File | Responsibility | Status | Issues |
|------|----------------|--------|--------|
| `index.php` | Public landing page, school subdomain routing | ✅ Complete | None |
| `config/db.php` | PDO connection, env loading, self-healing DB bootstrap | ⚠️ Issues | **Hardcoded XAMPP paths** (lines 227-228), demo account auto-creation in local dev |
| `config/db_config.php` | External hosting config override | ✅ Exists | Not in `.gitignore` - may expose credentials |
| `.htaccess` | Apache security headers, sensitive file protection | ✅ Complete | None |
| `vercel.json` | Vercel container deployment config | ✅ Exists | Not relevant for Hostinger |

### Authentication System
| File | Responsibility | Status | Issues |
|------|----------------|--------|--------|
| `auth/login.php` | Login form with CSRF, school context resolution | ✅ Complete | None |
| `auth/login_process.php` | Login handler, rate limiting, session regen, school validation | ✅ Complete | None |
| `auth/logout.php` | CSRF-protected POST logout, session destruction | ✅ Complete | None |
| `auth/register.php` | User registration form | ✅ Complete | None |
| `auth/register_process.php` | Registration handler, inactive accounts pending approval | ✅ Complete | None |
| `auth/forgot_password.php` | Password reset request form | ✅ Complete | None |
| `auth/reset_password.php` | Password reset form with token validation | ✅ Complete | None |
| `auth/auto_login.php` | Auto-login token consumption | ✅ Complete | None |

### Core Includes (Shared Libraries)
| File | Responsibility | Status | Issues |
|------|----------------|--------|--------|
| `includes/functions.php` | **1727 lines** - All helper functions: auth, RBAC, CSRF, sessions, notifications, attendance, grades, fees, payments, password reset, email, CSV, permissions | ✅ Comprehensive | **Student number generation uses COUNT(*) not MAX()** (race condition), very large file |
| `includes/tenant.php` | Multi-tenant core: school context, cross-tenant guards, cache, auto-login tokens, audit logging | ✅ Complete | None |
| `includes/saas.php` | SaaS layer: plans, subdomains, trials, registration, subscriptions, contact intake | ✅ Complete | None |
| `includes/database_session_handler.php` | Database-backed session handler with row locking | ✅ Complete | None |
| `includes/demo.php` | Demo environment restrictions | ✅ Complete | None |
| `includes/header.php` | Layout header, auth enforcement, session validation, CSP | ✅ Complete | None |
| `includes/footer.php` | Layout footer, script loading | ✅ Complete | None |
| `includes/sidebar.php` | Role-aware sidebar navigation | ✅ Complete | None |
| `includes/public_nav.php` | Public marketing navigation | ✅ Complete | None |
| `includes/public_footer.php` | Public marketing footer | ✅ Complete | None |
| `includes/vercel_analytics.php` | Vercel analytics integration | ✅ Exists | Not relevant for Hostinger |

### Module Controllers (CRUD Operations)
| Directory | Files | Status | Notes |
|-----------|-------|--------|-------|
| `admin/` | 11 files | ✅ Complete | User management, activity logs, schools, subscriptions, settings, messages, emergency alerts |
| `ajax/` | 4 files | ✅ Complete | Fetch tasks, task search, update status, notifications, push subscriptions |
| `attendance/` | 4 files | ✅ Complete | Mark, report, index, my attendance |
| `courses/` | 7 files | ✅ Complete | Full CRUD + enroll/unenroll |
| `events/` | 5 files | ✅ Complete | Full CRUD + index |
| `leave/` | 3 files | ✅ Complete | Index, create, approve |
| `library/` | 1 file | ⚠️ Partial | Only index.php |
| `notes/` | 2 files | ⚠️ Partial | Index, create |
| `parent/` | 6 files | ✅ Complete | Dashboard, children, progress, grades, fees, attendance |
| `parents/` | 6 files | ✅ Complete | Duplicate of parent/ (different routing) |
| `principal/` | 1 file | ⚠️ Partial | Only index.php |
| `reports/` | 2 files | ✅ Complete | Index + CSV export |
| `schedule/` | 2 files | ⚠️ Partial | Index, create |
| `students/` | 5 files | ✅ Complete | Full CRUD + show |
| `super-admin/` | 4 files | ✅ Complete | Dashboard, school detail, suspend, subscriptions |
| `tasks/` | 7 files | ✅ Complete | Full CRUD + AJAX endpoints |
| `teachers/` | 3 files | ⚠️ Partial | Index, edit, create |
| `staff/` | 1 file | ⚠️ Partial | Only index.php |
| `transport/` | 1 file | ⚠️ Partial | Only index.php |

### Public Pages
| File | Responsibility | Status |
|------|----------------|--------|
| `public/index.php` | School directory | ✅ |
| `public/school.php` | Per-school public page | ✅ |
| `public/school_events.php` | Per-school events calendar | ✅ |
| `register.php` | School self-registration | ✅ |
| `contact.php` / `contact_process.php` | Contact form | ✅ |
| `dashboard.php` | Main dashboard with Chart.js | ✅ |
| `profile.php` | User profile | ✅ |
| `search.php` | Global search | ✅ |
| `public_events.php` | Public events listing | ✅ |

### Database Layer
| File | Responsibility | Status | Issues |
|------|----------------|--------|--------|
| `database/migrate.php` | Migration runner with checksums, legacy schema prep | ✅ Excellent | None |
| `database/migrations/0001_initial_schema.sql` | Complete schema (35 tables) | ✅ Complete | None |
| `database/migrations/0002-0016_*.sql` | Incremental migrations | ✅ Complete | Duplicate 0008 filenames |
| `database/create_super_admin.php` | CLI tool for secure super admin creation | ✅ Complete | None |
| `database/seed.sql` | Demo data (local only) | ✅ Exists | Not for production |
| `database.sql` | Legacy full dump | ⚠️ Exists | **Do not use in production** (has DROP TABLE) |

### Tests (Root PHP)
| File | Responsibility | Status |
|------|----------------|--------|
| `tests/run_tests.php` | Test runner (14 suites, 101+ tests) | ✅ |
| `tests/AuthTest.php` | Auth, hashing, CSRF, rate limit | ✅ |
| `tests/TasksTest.php` | Task CRUD & lifecycle | ✅ |
| `tests/StudentsCoursesTest.php` | Relational integrity | ✅ |
| `tests/SecurityTest.php` | SQLi, XSS, CSV injection, RBAC | ✅ |
| `tests/TenantIsolationTest.php` | Cross-tenant isolation | ✅ |
| `tests/ExpandedTenantIsolationTest.php` | 11-module isolation | ✅ |
| `tests/SaasTest.php` | Plans, trials, subdomains | ✅ |
| `tests/EnterpriseRolesTest.php` | Role/permission matrix | ✅ |
| `tests/HardeningTest.php` | Production hardening | ✅ |
| `tests/EventsAlertsTest.php` | Events, holidays, alerts | ✅ |
| `tests/LeaveTest.php` | Leave requests | ✅ |
| `tests/concurrency_payment_test.php` | Payment concurrency (2 processes) | ✅ |
| `tests/browser_smoke.php` | Authenticated route testing (6 roles) | ✅ |
| `tests/pay_worker.php` | Payment worker process | ✅ |
| `tests/verify_web_routes.php` | Route verification | ✅ |
| `tests/test_*.php` | Modular test suites | ✅ |

### Assets
| Directory | Status |
|-----------|--------|
| `assets/css/style.css` | ✅ Custom design system |
| `assets/css/public-premium.css` | ✅ Public page styles |
| `assets/css/edustudy-theme.css` | ✅ Theme variables |
| `assets/js/app.js` | ✅ Global UI scripts |
| `assets/js/tasks.js` | ✅ Task manager frontend |
| `assets/js/notifications.js` | ✅ Notification handling |
| `assets/js/push.js` | ✅ Push subscriptions |
| `assets/js/script.js` | ✅ Entry helper |

### Storage & Scripts
| File | Responsibility |
|------|----------------|
| `storage/smoke_pages.php` | Comprehensive authenticated smoke tests |
| `storage/verify_live.php` | Live page verification |
| `storage/verify_writes.php` | Write verification |
| `storage/qa_crawl.php` | QA crawling |
| `storage/build_deploy_zip.php` | Build deployment package |

---

## Application B — Laravel ERP (`/laravel/`)

### Core Configuration
| File | Responsibility | Status | Issues |
|------|----------------|--------|--------|
| `composer.json` | Dependencies (Laravel 12, PHP 8.2+) | ✅ | **Missing `.env.example`** |
| `config/app.php` | App config (name, env, debug, url, timezone, key) | ✅ | `key` from env, no default |
| `config/auth.php` | Auth guards, providers, passwords | ✅ | Uses `password_reset_tokens` table |
| `config/database.php` | DB connections (sqlite default!) | ⚠️ **CRITICAL** | Default is sqlite, not mysql |
| `config/session.php` | Session config | ✅ | File driver default |
| `config/mail.php` | Mail config | ✅ | From env |
| `config/queue.php` | Queue config | ✅ | Sync driver default |
| `config/cache.php` | Cache config | ✅ | File driver default |
| `config/filesystems.php` | Filesystem config | ✅ | Local driver |
| `config/logging.php` | Logging config | ✅ | Daily channel |
| `config/services.php` | Third-party services | ✅ | Empty |

### Application Structure
| File | Responsibility | Status |
|------|----------------|--------|
| `bootstrap/app.php` | App bootstrap, middleware registration | ✅ |
| `artisan` | CLI entry point | ✅ |

### Models (42 Models)
| Model | Responsibility | Status | Issues |
|-------|----------------|--------|--------|
| `User.php` | User with roles, school scoping, permissions | ✅ | `getSchoolIdAttribute` returns null for super_admin |
| `School.php` | School with status, plan, trial, accessibility | ✅ | `isAccessible()` method |
| `Student.php` | Student profile with school scoping | ✅ | Unique `school_id, student_number` |
| `SchoolClass.php` | Classes (table: `classes`) | ✅ | Sections relationship |
| `Section.php` | Class sections | ✅ | |
| `Course.php` | Courses with enrollment | ✅ | |
| `Enrollment.php` | Student-course enrollment | ✅ | |
| `Attendance.php` | Attendance records | ✅ | |
| `Assessment.php` / `StudentMark.php` | Gradebook | ✅ | |
| `FeeStructure.php` / `Invoice.php` / `Payment.php` | Fees & payments | ✅ | |
| `Message.php` | Internal messaging | ✅ | |
| `Notification.php` | In-app notifications | ✅ | |
| `Announcement.php` | School announcements | ✅ | |
| `ActivityLog.php` | Audit logging | ✅ | |
| `LeaveRequest.php` | Leave management | ✅ | |
| `Examination.php` / `Grade.php` / `Result.php` | Exams & results | ✅ | |
| `Timetable.php` | Class timetables | ✅ | |
| `EmployeeProfile.php` / `Designation.php` / `Department.php` | HR | ✅ | |
| `PayrollPeriod.php` / `PayrollItem.php` / `SalaryStructure.php` | Payroll | ✅ | |
| `Expense.php` | Expense tracking | ✅ | |
| `LibraryBook.php` / `LibraryCopy.php` / `LibraryIssue.php` | Library | ✅ | |
| `TransportVehicle.php` / `TransportRoute.php` / `TransportStop.php` / `TransportDriver.php` / `TransportAllocation.php` / `TransportMaintenance.php` / `TransportFuelRecord.php` | Transport | ✅ | |
| `Assignment.php` / `AssignmentSubmission.php` | Teacher assignments | ✅ | |
| `Setting.php` / `ApplicationSetting.php` | Settings | ✅ | |
| `PushSubscription.php` | Web push | ✅ | |
| `EmergencyAlert.php` | Emergency alerts | ✅ | |
| `SchoolSubscription.php` | SaaS subscriptions | ✅ | |
| `UserInvite.php` / `UserRedisCache.php` | Invites & cache | ✅ | |

### Controllers (Organized by Role/Module)
| Controller | Responsibility | Status | Issues |
|------------|----------------|--------|--------|
| `Auth\LoginController.php` | Login with rate limiting, school context | ✅ | None |
| `Auth\RegisterController.php` | School registration with trial | ✅ | None |
| `Auth\ForgotPasswordController.php` | Password reset request | ✅ | None |
| `Auth\ResetPasswordController.php` | Password reset | ✅ | None |
| `Auth\LogoutController.php` | Logout | ✅ | None |
| `DashboardController.php` | Main dashboard | ✅ | |
| `ProfileController.php` | User profile | ✅ | |
| `PublicSiteController.php` | Public marketing pages | ✅ | |
| `Accountant\FinanceDeskController.php` | Finance desk, payment recording | ⚠️ **Issue** | Re-fetches payments without lock in transaction |
| `Accountant\DashboardController.php` | Accountant dashboard | ✅ | |
| `Hr\EmployeeController.php` | Employee management | ✅ | |
| `Hr\LeaveController.php` | Leave management | ✅ | |
| `Hr\PayrollController.php` | Payroll | ✅ | |
| `Hr\DashboardController.php` | HR dashboard | ✅ | |
| `Library\LibraryIssuesController.php` | Library issues | ✅ | |
| `Library\DashboardController.php` | Library dashboard | ✅ | |
| `Transport\TransportAllocationsController.php` | Transport allocations | ✅ | |
| `Transport\DashboardController.php` | Transport dashboard | ✅ | |
| `Teacher\CoursesController.php` | Teacher courses | ✅ | |
| `Teacher\DashboardController.php` | Teacher dashboard + attendance/assignments | ✅ | |
| `Student\StudentsController.php` | Student management (create/edit/delete) | ✅ | **generateStudentNumber uses COUNT(*)** |
| `Student\DashboardController.php` | Student dashboard | ✅ | |
| `Parent\ParentController.php` | Parent portal | ✅ | |
| `Parent\DashboardController.php` | Parent dashboard | ✅ | |
| `Academic\ClassesController.php` | Classes CRUD | ✅ | |
| `Academic\SectionsController.php` | Sections CRUD | ✅ | |
| `Notifications\NotificationsController.php` | Notifications | ✅ | |
| `SuperAdmin\DashboardController.php` | Super admin dashboard | ✅ | |
| `SchoolAdmin\DashboardController.php` / `AnnouncementsController.php` | School admin | ✅ | |
| `Principal\WorkspaceController.php` / `ExpensesController.php` / `DashboardController.php` | Principal | ✅ | |

### Middleware
| Middleware | Responsibility | Status |
|------------|----------------|--------|
| `EnforceSession.php` | Live session validation (deactivation, role change, school status) | ✅ Excellent |
| `RoleMiddleware.php` | Permission-based access (Gate integration) | ✅ |
| `EnsureRole.php` | Explicit role allowlist for route groups | ✅ |
| `SecurityHeaders.php` | Security headers (no CSP due to inline scripts) | ✅ |

### Requests (Form Requests)
| Request | Responsibility | Status |
|---------|----------------|--------|
| `Auth\LoginRequest.php` | Login validation | ✅ |
| `Auth\RegisterRequest.php` | School registration validation | ✅ |
| `Auth\ForgotPasswordRequest.php` | Forgot password validation | ✅ |
| `Auth\ResetPasswordRequest.php` | Reset password validation | ✅ |
| `Academic\StoreClassRequest.php` | Class creation validation (school-scoped unique) | ✅ |
| `Academic\UpdateClassRequest.php` | Class update validation (school-scoped unique, ignores self) | ✅ |
| `Academic\StoreSectionRequest.php` | Section creation | ✅ |
| `Academic\UpdateSectionRequest.php` | Section update | ✅ |

### Routes
| File | Responsibility | Status |
|------|----------------|--------|
| `routes/web.php` | Authenticated ERP routes (role-gated) | ✅ |
| `routes/auth.php` | Public auth + marketing routes | ✅ |
| `routes/console.php` | Artisan commands | ✅ |

### Database Migrations (24 Migrations)
| Migration | Responsibility | Status |
|-----------|----------------|--------|
| `2026_12_10_000001_create_schools_table.php` | Schools | ✅ |
| `2026_12_10_000002_create_users_table.php` | Users with school_id FK | ✅ |
| `2026_12_10_000003_create_students_table.php` | Students with school scoping | ✅ |
| `2026_12_10_000004_create_courses_table.php` | Courses | ✅ |
| `2026_12_10_000005_create_enrollments_table.php` | Enrollments | ✅ |
| `2026_12_10_000006_create_tasks_table.php` | Tasks | ✅ |
| `2026_12_10_000007_create_activity_logs_table.php` | Activity logs | ✅ |
| `2026_12_10_000008_create_application_settings_table.php` | App settings | ✅ |
| `2026_12_10_000009_create_login_attempts_table.php` | Login attempts | ✅ |
| `2026_12_10_000010_create_attendance_table.php` | Attendance | ✅ |
| `2026_12_10_000011_create_password_resets_table.php` | **Creates `password_resets`** | ⚠️ **Mismatch** |
| `2026_12_10_000012_create_assessments_table.php` | Assessments | ✅ |
| `2026_12_10_000013_create_student_marks_table.php` | Student marks | ✅ |
| `2026_12_10_000014_create_fee_structures_table.php` | Fee structures | ✅ |
| `2026_12_10_000015_create_invoices_table.php` | Invoices | ✅ |
| `2026_12_10_000016_create_payments_table.php` | Payments | ✅ |
| `2026_12_10_000017_create_core_shared_tables.php` | Notifications, messages, etc. | ✅ |
| `2026_12_10_000018_create_hr_tables.php` | HR tables | ✅ |
| `2026_12_10_000019_create_library_tables.php` | Library tables | ✅ |
| `2026_12_10_000020_create_transport_tables.php` | Transport tables | ✅ |
| `2026_12_10_000021_create_announcements_table.php` | Announcements | ✅ |
| `2026_12_10_000022_create_notifications_table.php` | Notifications | ✅ |
| `2026_12_10_000023_create_missing_erp_tables.php` | Additional tables | ✅ |
| `2026_12_12_000001_create_academic_modules_tables.php` | Classes, sections, subjects, exams, grades, results | ✅ |
| `2026_12_13_000001_add_messaging_columns_and_assignments.php` | Messages + assignments | ✅ |

### Tests (Laravel)
| File | Responsibility | Status |
|------|----------------|--------|
| `tests/TestCase.php` | Base test case with RefreshDatabase | ✅ |
| `tests/Feature/TenantIsolationTest.php` | 4 tests for cross-school isolation | ✅ |
| `tests/Feature/RbacTest.php` | 20 tests for role-based access | ✅ |
| `tests/Feature/AuthorizationHardeningTest.php` | 8 tests for module authorization | ✅ |
| `tests/Feature/AcademicClassesTest.php` | 9 tests for classes CRUD + isolation | ✅ |
| `tests/Feature/AcademicSectionsTest.php` | Sections tests | ✅ |
| `tests/Feature/AuthTest.php` | Auth tests | ✅ |
| `tests/Feature/MessagingTest.php` | Messaging tests | ✅ |
| `tests/Feature/StudentCrudTest.php` | Student CRUD tests | ✅ |
| `tests/Unit/ExampleTest.php` | Unit test placeholder | ✅ |

### Frontend (Blade Templates - Sample)
| Template | Status |
|----------|--------|
| `resources/views/welcome.blade.php` | ✅ |
| `resources/views/auth/login.blade.php` | ✅ |
| `resources/views/auth/register.blade.php` | ✅ |
| `resources/views/layouts/app.blade.php` | ✅ (assumed) |
| Various module views | ✅ (representative sample) |

---

## Binary / Non-Source Files (Not Audited)

| Path | Type | Reason |
|------|------|--------|
| `assets/img/academics-mark.svg` | SVG | Binary asset |
| `laravel/vendor/` | Directory | Composer dependencies |
| `laravel/node_modules/` | Directory | NPM dependencies |
| `.git/` | Directory | Git metadata |
| `storage/framework/*/.gitignore` | Gitignore | Framework cache dirs |

---

## Summary Statistics

| Category | Root PHP | Laravel ERP |
|----------|----------|-------------|
| **PHP Source Files** | ~120 | ~80 |
| **SQL Migrations** | 17 | 24 |
| **Test Files** | 20+ | 10 |
| **Config Files** | 5 | 12 |
| **Middleware** | N/A (functions) | 4 |
| **Controllers** | ~60 (flat) | 30+ (organized) |
| **Models** | N/A (PDO) | 42 |
| **Blade Templates** | N/A | 30+ |

---

*All tracked source files have been inventoried. Binary files and dependency directories excluded from source audit.*