# 04 — Laravel ERP Audit

Platform: Laravel 12.77 (locked), PHP ^8.2, custom auth, no API routes (`routes/api.php` does not exist).
Scores: routes 75 · modules 45 · auth 80 · RBAC 70 · mass-assignment 95 · validation 70 · N+1 85 · error handling 75 → **overall 70/100**

## Module verdict table

| Module | Schema | Model | HTTP CRUD | Views | AuthZ/tenancy | Verdict |
|---|---|---|---|---|---|---|
| Students | ✅ | ✅ | ✅ full resource | ✅ | gates + scoped 403/404 | **COMPLETE** |
| Courses (+assignments, attendance) | ✅ | ✅ | ✅ resource + POSTs | ✅ | gaps L3/L4/M1/M5 | **PARTIAL** |
| Classes & Sections | ✅ | ✅ | ✅ full CRUD | ✅ | FormRequests + school-scoped uniques + tenant 403 | **COMPLETE** |
| Attendance | ✅ | ✅ | teacher POST only | ✅ | no enrollment check; staff-wide | **PARTIAL** |
| Assessments / Marks / Exams / Results | ✅ | ✅ | ❌ none | ❌ | `grades.enter` gate unused | **MISSING** (schema only) |
| Fees / Invoices / Payments | ✅ | ✅ | create + record | ✅ | `fees.manage` + tenant checks | **COMPLETE** (FeeStructure table unused) |
| Tasks | ✅ | ✅ | ❌ none | ❌ | — | **MISSING** (namesake feature) |
| Messaging | ✅ | ✅ | parent send/inbox only | ✅ parent | same-school + role checks | **PARTIAL** (no staff inbox) |
| Announcements | ✅ | ✅ | index/create/store | ✅ | role.only + chunked fan-out | **COMPLETE** |
| HR — Employees | ✅ | ✅ | ✅ full CRUD | ✅ | `hr.manage` + scoped exists | **COMPLETE** |
| HR — Payroll / Leave | ✅ | ✅ | payroll read-only (query lives in the Blade); no leave intake | ✅ | allowlist conflict M2 | **PARTIAL/STUB** |
| Library | ✅ | ✅ | issues CRUD only; no book/copy CRUD | ✅ | double-issue gap M4 | **PARTIAL** |
| Transport | ✅ | ✅ | allocations CRUD only; no fleet/route/stop CRUD | ✅ | scoped exists rules | **PARTIAL** |
| Subscriptions / Settings | ✅ | ✅ | ❌ none | ❌ | `School::isAccessible()` consumes status nobody can change | **STUB** |
| Super-admin | ✅ | ✅ | dashboard GET only | ✅ | controller 403 | **STUB** — no school suspend/manage, no plan management |
| Public site / contact | ✅ | — | ✅ | ✅ | public by design, validated | **COMPLETE** |

Route coverage: 0 routes point to missing controllers; 0 controller files unrouted; 1 dead method (`Teacher\CoursesController::__invoke`). The gap is the inverse: **~20 migrated models with zero HTTP surface**.

## Findings

| # | Severity | Where | Issue |
|---|---|---|---|
| L1 | **HIGH** | `app/Http/Controllers/Auth/ResetPasswordController.php:23-26` | `'must_change_password' => 0` written in the reset callback; **no migration creates this column** (grep-verified across `database/migrations`). Every completed password reset throws `SQLSTATE[42S22]` after consuming the token. Fix: add the column or drop the line. Test: full reset cycle → 302 to /login, not 500. |
| L2 | **HIGH** | `routes/web.php:98-105` + `Teacher/DashboardController.php:62-119` | `take-attendance`, `assignment-create`, `assignment-submit` sit behind generic `role` middleware (all 9 staff roles pass) and the controller has **no** `Gate::authorize`. Accountant/librarian can record attendance and create assignments. Fix: `Gate::authorize('attendance.manage')` etc. Test: accountant POST → 403. |
| L3 | **HIGH** | `Teacher/CoursesController.php:134-139` (also `:66-74`) | `if ($instructorId && ($instructor->school_id !== $schoolId ?? null))` — `??` binds looser than `!==`, so the `?? null` is dead and the guard reduces to a strict compare that works only by accident of PDO return types; `instructor_id` validation is also un-scoped to the school. Fix: scoped `User::where('school_id',$schoolId)->where('id',$instructorId)->first()` + 403 when null. |
| L4 | MEDIUM | `Teacher/CoursesController.php:57,123` | Malformed string-form `unique` rules (`unique:courses,course_code,NULL,school_id,{id}`) — 4th token is the id column, not a WHERE column; update form can flag an unchanged code as taken. Fix: `Rule::unique(...)->where(school_id)->ignore(...)`. Test: same code in two schools → both OK; update keeping own code → OK. |
| L5 | MEDIUM | `Accountant/FinanceDeskController.php:105-135` | `lockForUpdate()` executed **outside** the `DB::transaction` (autocommit releases the lock at statement end); in-transaction overpayment check reads an unlocked snapshot → two concurrent partial payments can both pass. The root app proves the pattern works when done correctly (`tests/concurrency_payment_test.php`). Fix: move the invoice fetch + lock inside the transaction. Test: two parallel partial payments → total ≤ amount. |
| L6 | MEDIUM | `FinanceDeskController.php:127-129` | Overpayment thrown as bare `\Exception` inside the transaction → HTTP 500 (debug page with `APP_DEBUG=true`) instead of a validation message. |
| L7 | MEDIUM | `Auth/LoginController.php:25-43` | Throttle keyed on email only → victim lockout DoS + per-IP-unthrottled credential stuffing. Fix: key `email|ip` + per-IP limiter. |
| L8 | MEDIUM | `EnforceSession.php` + `User.php:25,46` | `session_version` incremented on reset but never compared in any middleware → "invalidate other sessions" is a no-op (stolen sessions survive password reset). |
| L9 | MEDIUM | `routes/web.php:41-49,79-83,87-89` vs dashboard controllers | Route allowlists (accountant/library/transport/hr allow admin roles) conflict with controller checks (`if ($user->role !== 'accountant') abort(403)`) → school_admin/principal get 403 on four dashboards. Fail-closed, but wrong. |
| L10 | MEDIUM | `StudentsController.php:88,175-179`, `ProfileController.php:31` | `students.email` uniqueness is global, not school-scoped — two schools cannot share a parent's email for two students. `users.email` global is correct (login identifier); scope the `students.email` rule. |
| L11 | MEDIUM | `Library/LibraryIssuesController.php:63-88` | No double-issue guard in `store()` — availability filter exists only in the create form. Crafted POST issues one physical copy to two members. |
| L12 | LOW | `Teacher/DashboardController.php:30-45` | 3 queries per student per course on the attendance dashboard (~480 queries for 40×4). |
| L13 | LOW | `NotificationsController.php:17-44` | Unbounded `->get()`; `markAsRead` can mutate global (NULL-user) rows. |
| L14 | LOW | `StudentsController.php:43-65` | `show()` renders the **edit** view (with staff role list) to students/parents. No privilege gain (update is gated) but leaks UI + roles. |
| L15 | LOW | `Teacher/DashboardController.php:69-99` | Attendance allows future dates and never verifies student↔course enrollment. |
| L16 | LOW | `ParentController.php:222-244` | Parent leave page reads data nothing can create (no leave intake endpoint). |

## Verified positive controls

- All 51 models declare `$fillable`; no `$request->all()` into create/update anywhere.
- Zero `whereRaw`/`DB::raw`/`{!! !!}` in views; CSRF intact; no CSRF exemptions.
- Uploads: one path (assignment files), `mimes:pdf,doc,docx,txt,zip`, max 10MB, private disk, no public exposure.
- Index pages use `->with()` eager loading consistently; redirect intents safe.
- Dependencies clean (no debugbar/telescope; framework current).

## Not inspected

`vendor/`, `node_modules/`, compiled assets, full Blade DOM review, DatabaseSeeder (~650 lines, partially read), runtime artisan behavior.
