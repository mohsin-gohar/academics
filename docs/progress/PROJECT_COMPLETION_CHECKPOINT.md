# Project Completion Checkpoint

**Branch:** `repair/wave-1` @ 34599c4 (Wave 1 + Phase 1 + Wave 2 + Wave 3 + payroll committed)
**Phase:** Wave 4 — items 19-23 (CI job, deploy target, env hygiene, PHPUnit deprecations, perf pass)
**Last updated:** after Phase 4/5 verification + Phase 7-9 sweep

## Completed (all committed)

- Full production audit (13 reports in `docs/audit/`) — verdict READY FOR REPAIR PHASE.
- Wave 1: 6 production blockers fixed + committed (Laravel reset/session/gates/tenant, webroot creds, push SSRF).
- Phase 1: B7/S11 payment lock inside transaction + B9 overpayment validation error (FinancePaymentsTest, 5 tests).
- Wave 2 (all fixed + tested + committed):
  - B11 dashboard allowlist alignment (DashboardAllowlistTest, 4)
  - B13 library double-issue lock (LibraryIssueTest, 4)
  - B12 students.email school-scoped (migration 2026_12_15_000003 + resolveLoginEmail; StudentEmailScopingTest, 3)
  - B10 login throttle email+IP + per-IP limiter (LoginThrottleTest, 4)
  - B14/S7 registration hardening: admin starts inactive + email verification flow (migration 0017, auth/verify_email.php, per-IP quota) (EmailVerificationTest, 8)
  - B15/B16/R5 dev-surface deploy guards
- Wave 3 (all fixed + tested + committed):
  - Item 14 platform school management: SuperAdmin/SchoolsController (index/show/suspend/reactivate), double-gated (role.only:super_admin + platform.manage), activity_logs history, EnforceSession lockout verified (SuperAdminSchoolsTest, 9) — c37987b
  - Item 15 grades write path: Academic/GradesController (assessment CRUD + transactional marks entry, enrollment + max-marks validation, teacher scoped to own courses), parent grades page now shows assessment marks (GradesTest, 10) — 4b2c895
  - Item 16 leave intake: LeaveController (staff apply, approver notifications), fixed Student::leaveRequests FK bug (parent page 500), HR approval queue verified end-to-end (LeaveIntakeTest, 7) — c774899
  - Item 17 task assignment: TasksController (staff assign to same-school students, complete gated to assigner/admins), student dashboard task panel now backed by real data (TaskAssignmentTest, 8) — 666b41e
  - Item 18 staff inbox: MessagingController (inbox/sent tabs, compose to same-school active users, receiver-only mark-read; enum-safe message type) (StaffMessagingTest, 8) — 2100a5a
- Phase 5 payroll write path (committed 34599c4):
  - Hr/PayrollController rewrite: structure upsert (blocks student/parent, payroll.manage gate), period generation from active structures (server-side gross/tax/net in transaction, duplicate-period rejection), transactional mark-paid with double-pay rejection
  - Fixed PayrollPeriod::items() FK (period_id) and duplicate check (whereDate; date casts store timestamps on SQLite)
  - hr/payroll.blade.php rewrite + routes hr.payroll.{structure,generate,pay} (PayrollWorkflowTest, 9)

## Phase 4/5 verification result

- Laravel finance loop verified solid: invoice create/store -> payment with row lock in transaction -> overpayment ValidationException -> status flip (FinancePaymentsTest, 5). FeeStructure model/migration exists but has NO HTTP surface — documented as known limitation (invoice creation is ad-hoc and functional); invoices carry nullable fee_structure_id.
- HR surface complete: EmployeeProfile CRUD (school-scoped, hr.manage gated), leave intake + approval, payroll write path.
- Phase 7-9 sweep clean: 112 named-route references in Blade all resolve (1 false positive: request()->route('token') param accessor); every table with school_id has an index/unique covering it; the single file upload (assignment submission) is validated (mime whitelist + 10MB cap) and stored on the private local disk; no unguarded models, no open redirects.

## Test status

- Laravel: 153 tests / 584 assertions passing (full suite, verified after payroll commit). PHPUnit deprecations outstanding (Wave 4 item 22).
- Root: 264/264 (run_tests.php incl. 40 SSRF + 10 email-verification tests); concurrency 4/4; invite 55/55.
- Root DB: disposable MariaDB @ 127.0.0.1:3307 (temp datadir `C:\Users\mohsi\AppData\Local\Temp\mysql-p2-7HzQ`, process `process-bb5ba353875f-ce0ae180878a81be6de64d07` — stop + delete when done). XAMPP MySQL data dir corrupted — never touch.

## Outstanding

- Wave 4 (items 19-23): 19 Laravel CI job, 20 deploy-target resolution + artisan migrate in deploy, 21 prod env hygiene, 22 PHPUnit deprecations, 23 performance pass.
- Phase 12: full regression + `docs/final/FINAL_PROJECT_COMPLETION_REPORT.md`.
- Deferred (not defects): global tenant scopes trait, CSP rollout, B21.

## Next exact tasks

1. Wave 4 item 19: add Laravel CI job to .github/workflows (lint, composer validate, PHPUnit on SQLite).
2. Wave 4 items 20-21: resolve deploy-target configs, prod env hygiene (APP_DEBUG, deploy excludes, backup/rollback doc).
3. Wave 4 items 22-23: PHPUnit deprecation patterns, perf pass (P1/P2 if in scope).
4. Phase 12: full regression + final report.

## Recommended commands

- Root: `export APP_ENV=test DB_HOST=127.0.0.1 DB_PORT=3307 DB_USER=root DB_PASS=root DB_NAME=edusphere_audit DB_NAME_TEST=edusphere_audit FIXTURE_DB_ALLOWLIST=edusphere_audit && php database/migrate.php up && php tests/run_tests.php`
- Laravel: `cd laravel && php vendor/bin/phpunit`
- Boot test DB: mysqld --no-defaults --console --datadir=<fresh temp dir> --port=3307 --bind-address=127.0.0.1 (mysql_install_db.exe first)

## Blockers

- None. Push/deploy still require owner approval.
