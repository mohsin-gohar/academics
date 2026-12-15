# 06 — Module-by-Module Functional Audit

Legend: **PASS** = workflow inspected and/or exercised by the executed suites;
**PARTIAL** = page/controller exists but the full workflow was not exercised or has gaps;
**SCHEMA ONLY** = table/model/migration without an HTTP workflow;
**MISSING** = no implementation.

## Application A — root PHP

| Module | Status | Notes |
|---|---|---|
| Auth (login/logout/register/reset/verify) | PASS (auto-login PARTIAL) | Auto-login session defect (report 04) |
| Users & roles admin | PASS | Create/edit/delete/toggle; session revocation on change |
| Students | PASS | CRUD, profile, scoped search |
| Teachers | PARTIAL | CRUD pages present; not re-executed manually |
| Courses & enrollments | PASS | CRUD, roster, unique enrollment |
| Attendance | PASS | Mark, report, student/parent views |
| Grades / gradebook | PASS | Assessment creation, marks entry, summaries |
| Fees / invoices / payments | PASS | Fee structures, invoices, payments with locking |
| Expenses | PARTIAL | Pages + approval exist; covered by suite only |
| Leave | PASS | Intake + approval |
| HR / payroll | PARTIAL | HR hub and payroll page; suite covers |
| Library | PARTIAL | Catalogue/issues page; suite covers |
| Transport | PARTIAL | Single module page; suite covers |
| Messaging | PASS | School-confined chat with explicit recipient checks |
| Announcements / events / emergency alerts | PARTIAL | Pages present; suite covers |
| Notes / schedule | PARTIAL | Pages present |
| Reports / CSV export | PARTIAL | Guarded export with formula-injection protection |
| SaaS platform admin (schools/subscriptions/messages) | PASS | Super-admin guarded, CSRF, scoped contact inbox |
| Public marketing site / directory / public school page | PASS (code review) | Escaped output; tenant-scoped public queries |
| Search | PASS | Role-aware, school-scoped |
| Profile / password change | PASS | Session version bumped and refreshed |

## Application B — Laravel ERP

| Module | Status | Notes |
|---|---|---|
| Auth, profile, password reset | PASS | 155 tests include auth hardening |
| Dashboard routing by role | PASS | Explicit match, default view |
| Student CRUD | PASS | Gated, tenant-scoped, parent/student restrictions |
| Teacher courses, attendance, assignments | PASS | Course ownership enforced |
| Classes & sections | PASS | CRUD with tenant-aware requests |
| Grades / assessments / marks | PASS | Teacher restricted to instructed courses |
| Fees: invoices & payments | PASS | Row-locked payment recording |
| Fee structures | SCHEMA ONLY | Model/migration; no controller/route |
| Exams / results | SCHEMA ONLY | `Examination`, `Result` models; no routes |
| Timetable / subjects / departments / designations | SCHEMA ONLY | Models/migrations only |
| Attendance (student dashboards) | PARTIAL | Teacher intake exists; broad reporting not exposed |
| Assignments/submissions | PARTIAL | Teacher-side create/submit; no student submission portal |
| Tasks | PASS | Staff assign; complete |
| Leave | PASS | Staff intake + HR approval |
| Payroll | PASS (race note) | Structures, generation, mark paid |
| HR employees | PASS | CRUD |
| Library | PARTIAL | Issue/return only; no book/copy management UI |
| Transport | PARTIAL | Allocations only; fleet tables have no UI |
| Messaging | PASS | Staff inbox + parent messages; tenant-checked recipients |
| Announcements | PASS | School-admin create/list |
| Notifications | PASS (broadcast read-state note) | Paginated |
| Parent portal | PASS | Children, attendance, grades, fees, leave, messages |
| Super Admin schools | PASS | List/show/suspend/reactivate with platform gate |
| School settings | MISSING | No settings controller/route |
| Subscription management | MISSING | Only school suspend/reactivate |
| Reports / exports | MISSING | No reporting module |
| Emergency alerts | SCHEMA ONLY | Model/migration only |
| API surface | MISSING | No API routes |

## Cross-application observations

- The root app is currently the **more functionally complete** product; the Laravel app is
  a well-tested subset. Any statement that Laravel is the finished "primary ERP" is
  inaccurate at this revision.
- Where both implement a module (students, fees, grades, attendance, leave, tasks,
  messaging, payroll), the Laravel version tends to have cleaner framework separation,
  while the root app has broader module coverage.
