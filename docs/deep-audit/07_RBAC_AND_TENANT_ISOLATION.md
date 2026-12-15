# 07 — RBAC and Tenant Isolation

## Roles implemented

Both apps: `super_admin`, `school_admin`, `admin`, `principal`, `accountant`,
`hr_manager`, `librarian`, `transport_manager`, `teacher`, `student`, `parent`.

## Permission model

| App | Mechanism | Central matrix |
|---|---|---|
| Root | Role helpers (`isAdmin`, `isStaff`, …), `can()/requirePermission()`, page-level `require*` | `permission_matrix()` in `includes/functions.php` |
| Laravel | Gates from role→permission matrix, `role` middleware (staff allowlist), `role.only:<roles>` | `AppServiceProvider::permissionMatrix()` |

Both fail closed for unknown roles (`RoleMiddleware` rejects unrecognized role strings;
root `enforceSession` rejects roles outside its allowlist).

## Tenant isolation design

- Root: `currentSchoolId()` from the validated session; `school_scope()` returns `1=0`
  when there is no school; `require_record_school()` for single records; every inspected
  operational query binds `school_id`. Platform `super_admin` is the only unbounded role,
  and the security regression suite asserts platform admins do **not** get unscoped
  operational rows.
- Laravel: explicit `where('school_id', $user->school_id)` in controllers, tenant-aware
  `Rule::exists`, `scopedStudent()` helpers that return 403 on cross-tenant IDs, and
  `EnforceSession` refreshing the school from the database on every request.
- No global Eloquent tenant scope/trait exists (documented as deferred defense-in-depth).
  Isolation therefore depends on every query being written correctly.

## Executed isolation evidence

Root `security_invite_regression.php` (55/55) includes:
- record access does not exempt platform admins,
- search does not dump every school when school id is missing,
- parent leave matches the child user, not the student primary key,
- task fetch is not unscoped for platform admins,
- user list does not select password hashes,
- platform admin without a school gets no operational rows,
- another school is not accessible / the signed-in school is,
- platform admin cannot open another school record by id.

Root suite also runs `TenantIsolationTest` and `ExpandedTenantIsolationTest`
(11 sensitive modules) → part of the 264 passing tests.

Laravel `TenantIsolationTest`, `RbacTest`, `AuthorizationHardeningTest`,
`DashboardAllowlistTest`, `StudentEmailScopingTest` → part of the 155 passing tests.

## Endpoint matrix (representative, from source inspection)

| Endpoint / area | Actor | Tenant control | Result |
|---|---|---|---|
| `tasks/update_status.php` (root) | student/teacher/admin | task school vs session school, ownership | PASS |
| `ajax/fetch_tasks.php` | all | role scope + `school_id` | PASS |
| `fees/pay.php` | finance | invoice `school_id` + locked transaction | PASS |
| `admin/messages.php` | admin/super | school-scoped update/read for non-super | PASS |
| `super-admin/school.php` | super only | platform role, no tenant bypass for operations | PASS |
| `messages/chat.php` | all | explicit `chat_can_message()` same-school / platform rule | PASS |
| Laravel `/student/students/{id}` | all auth | `scopedStudent` 403 cross-tenant, parent/student ownership | PASS |
| Laravel `/parent/children/{id}` | parent | `whereHas(parentStudent, parent_id)` + school | PASS |
| Laravel `/accountant/payment` | finance roles | invoice `school_id` + `lockForUpdate` | PASS |
| Laravel `/super-admin/schools/{id}` | super | `role.only` + `platform.manage` gate | PASS (explicit platform exception) |
| Laravel `/library/issues/{id}` | library roles | `school_id` scope on find | PASS |
| Laravel `/transport/allocations/{id}` | transport roles | `school_id` on every find + tenant `Rule::exists` | PASS |

## Residual risks

- **MEDIUM (defense-in-depth):** one missed `where('school_id')` in a future controller would
  cross tenants. A global scope or repository layer is recommended.
- **LOW:** some models (`ParentStudent` lookups, payment sums by `invoice_id`) query by
  foreign key without `school_id`; the parent record is already tenant-verified, so no leak
  was found, but the pattern is fragile.
- **LOW:** background jobs have no tenant context to test because no queued jobs exist.

## Verdict

Tenant isolation is **VERIFIED for the implemented surfaces** (source + automated tests).
It is not architecturally enforced; it is correctly applied by discipline.
