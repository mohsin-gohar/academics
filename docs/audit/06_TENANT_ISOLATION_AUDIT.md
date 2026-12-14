# 06 — Multi-Tenant Isolation Audit (Laravel ERP + root app spot-check)

**Overall: 87/100 — no cross-tenant read/write path found.** 0 CRITICAL, 1 HIGH (session invalidation, security-adjacent), 4 MEDIUM, 7 LOW.

## Tenant model

- Laravel: tenant = `Auth::user()->school_id`, re-fetched from DB every request by `EnforceSession` (deactivation, role change, and school suspension all force logout). No controller reads tenant from the request. `super_admin` has `school_id` forced to NULL (`User.php:142-145`).
- Root: tenant = `$_SESSION['school_id']`, set only from the DB user row at login — not user-controlled.
- **No global Eloquent scopes exist** (grep-verified: 0 `booted`/`GlobalScope` across 50 models). All isolation is explicit per-controller. Correct today; fragile as a convention. Recommend a `BelongsToSchool` trait (global scope + `creating` hook) with explicit opt-outs.

## IDOR matrix (every resource action, server-side scoping)

| Route base | Scoped actions | Evidence pattern |
|---|---|---|
| `student/students` | index/show/edit/update/destroy | `where('school_id',…)` + `scopedStudent()` 403 on cross-tenant; student/parent self-only narrowing |
| `teacher/courses` | all | scoped `where('school_id',…)->where('id',…)`; store forces `school_id` |
| teacher attendance/assignments | all three POSTs | school-scoped `Rule::exists` + course-ownership assert (but see S5 — role scope gap) |
| `academic/classes`, `academic/sections` | all | scoped lookups + `UpdateClassRequest::authorize()` 403 pre-validation + school-scoped uniques |
| `principal/expenses` | all CRUD + approve/reject | every query `where('school_id',…)` |
| `accountant/finance-desk`, fees, payments | all | school-scoped invoice/student lookups |
| `hr/employees`, leave, payroll | all | scoped `exists` rules + `where('school_id',…)` |
| `library/issues` | all incl. return | scoped lookups; `copy_id`/`member_user_id` school-scoped exists |
| `transport/allocations` | all | scoped exists for `student_id`/`route_id`/`stop_id` |
| `school-admin/announcements` | all | `school_id` forced; recipient fan-out scoped |
| `notifications` | index/mark-read/mark-all | `user_id` (or global NULL) + `school_id` scoping |
| `parent/*` (children, attendance, grades, fees, leave, messages) | all | `whereHas('parentStudent', parent_id)` + `school_id` double constraint |
| `profile` | update | operates on `Auth::user()` only |

**Unscoped actions: 0.** Cross-tenant IDs return explicit 403 (probing detection) or 404 (`firstOrFail`), never data.

## Create/update isolation

All creates force `school_id` server-side; every related-ID (`class_id`, `student_id`, `copy_id`, `invoice_id`, `user_id`, …) is validated with a school-scoped `Rule::exists`. Residual risks: L3 (instructor precedence bug), S5 (role scope), super_admin NULL-tenant writes (L3 can produce a NULL-school course).

## Platform-admin boundary

- super_admin passes every school gate (blanket `||` in the gate matrix) but its NULL `school_id` matches no tenant rows — the boundary currently holds **by accident of NULL semantics**, not by design. No platform-management routes exist at all (only a dashboard), so nothing is exposed — but SaaS operations (suspend/reactivate a school, manage plans) are impossible in-app.
- Root: `platform.manage` permission tested; `record access does not exempt platform admins` passes in the root suite.

## Exports / jobs / files

No export/report generation endpoints exist in Laravel (nothing to leak). No `app/Jobs` or `app/Notifications` classes exist; queue is sync; scheduled tasks are a framework stub. Uploads go to the private local disk with no download route — no cross-tenant file exposure path found.

## Root app spot-check

Tenant include (`includes/tenant.php:24-29`) reads `$_SESSION['school_id']` only; setters confirmed DB-sourced at login; registration cross-checks POSTed `school_id`; `ExpandedTenantIsolationTest` (root suite) passes 214/214 collectively.
