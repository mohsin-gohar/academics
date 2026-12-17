# Feature completion matrix

Status legend: VERIFIED (implemented + executed evidence this session),
TESTED (automated suite), PARTIAL, MISSING, OWNER (needs decision), N/A.

## Laravel ERP (port 8001)

| Feature | Status | Evidence |
| --- | --- | --- |
| Multi-tenant auth (10 roles) | VERIFIED | Browser QA: 10/10 role logins OK |
| Tenant isolation (defense-in-depth) | VERIFIED | `BelongsToSchool` on 47 models; `TenantIsolationDefenseInDepthTest` (3 pass) |
| Academic classes / sections CRUD | TESTED | `AcademicClassesTest`, `AcademicSectionsTest` |
| Subjects CRUD (new this session) | VERIFIED | Browser workflow: create → edit → retire → filter → duplicate rejected; `AcademicSubjectsTest` |
| Grades & assessments | TESTED | `GradesTest` in suite |
| Examinations / results / report cards | TESTED | suite (`Result` FK verified: explicit `exam_id`) |
| Timetable | TESTED | suite |
| Attendance | TESTED | suite |
| Admissions / student management | TESTED | `StudentCrudTest`, `StudentEmailScopingTest` |
| Teacher courses + assignment submissions (with malware-scan gate) | TESTED | `MalwareScanUploadTest` |
| Parent portal | VERIFIED | Browser QA pages 200 |
| Finance desk (payments, row locking) | TESTED | `FinancePaymentsTest`; `lockForUpdate` in `FinanceDeskController` |
| HR / payroll (concurrency-guarded) | TESTED | `PayrollWorkflowTest`; `lockForUpdate` in `PayrollController` |
| Library | VERIFIED | Browser QA pages 200 (`/library`, `/library/issues`) |
| Transport | VERIFIED | Browser QA pages 200 (`/transport`, `/transport/allocations`) |
| School admin / super admin consoles | VERIFIED | Browser QA pages 200 |
| Notifications (per-recipient read state) | TESTED | `NotificationIsolationTest` |
| CSP enforced headers | TESTED | `CspHeaderTest` |
| Forgot-password anti-enumeration | TESTED | `ForgotPasswordEnumerationTest` |
| Trusted proxy config | TESTED | default empty (never trust by default) |
| Demo seeding guard | VERIFIED | `db:seed` throws RuntimeException without `DEMO_SEED_PASSWORD` (executed) |

## Root PHP app (port 8090)

| Feature | Status | Evidence |
| --- | --- | --- |
| Role auth + sessions (super admin, school admin, principal, teacher, student, parent, accountant, HR, librarian, transport) | VERIFIED | Browser QA: 10/10 logins, pages 200 |
| Tasks module | TESTED | `TasksTest` in 300-test suite |
| Students / courses / enrollments | TESTED | `StudentsCoursesTest` |
| Leave requests + parent scope | TESTED | `LeaveTest` |
| Events / alerts | TESTED | `EventsAlertsTest` |
| SaaS / subscriptions | TESTED | `SaasTest`; migration chain seeds plans/trials |
| Tenant isolation | TESTED | `TenantIsolationTest`, `ExpandedTenantIsolationTest` |
| Payment concurrency (row lock) | VERIFIED | 4/4 two-process concurrent payment test |
| Email verification flow | TESTED | `EmailVerificationTest` (10 checks) |
| Enterprise roles | TESTED | `EnterpriseRolesTest` |
| Push notifications security | TESTED | `PushSecurityTest` |
| SEO (sitemap/robots/llms/index.md) | TESTED | `DeepAuditRepairTest` seo/geo checks |
| .htaccess public/private split | TESTED | 11 allow/deny checks |
| File uploads | N/A | grep proves zero `$_FILES`/`move_uploaded_file` usage in the root app |

## Missing / owner-decision items

See `REMAINING_OWNER_DECISIONS.md` (grading formula config surface, fee
policy values, retention periods, payment gateway, and pricing are
policy-neutral placeholders by instruction — not invented).
