# Multi-tenant verification report

## Mechanism (current HEAD)

1. **Per-request binding**: `EnforceSession` middleware sets
   `tenant.school_id` (null for super admins) and restores the previous
   binding in a `finally` block.
2. **Read isolation**: `BelongsToSchool` global scope on 47 models filters
   every query to the bound tenant; unbound contexts (guests, super admins,
   console) are not filtered, matching the previous explicit-scoping
   behavior.
3. **Write isolation**: `saving`/`deleting` hooks reject records whose
   `school_id` does not match the bound tenant (AuthorizationException);
   new records inherit the tenant.
4. **Explicit authorization preserved**: resolvers and form-request
   `authorize()` steps use `findForAuthorization()` (unscoped find) so
   cross-tenant IDs answer the documented **403** and missing IDs answer
   **404** — verified by `AcademicClassesTest`,
   `AcademicSectionsTest`, `StudentCrudTest`, `TenantIsolationTest`.

## Executed evidence

- `TenantIsolationDefenseInDepthTest`: new-record auto-tenant, IDOR attempts
  forbidden with foreign row untouched, own-school rows accessible — pass.
- `TenantIsolationTest` + `ExpandedTenantIsolationTest` (root app): pass
  (300-test suite).
- Browser QA: each of the 20 role sessions only saw its own school's data on
  every probed page; zero cross-school content observed in screenshots.
- `StudentEmailScopingTest` proves profile emails may duplicate across
  schools while logins stay globally unique — the two-school count
  assertion required an explicit `withoutGlobalScope('tenantSchool')`,
  demonstrating the scope is active on ordinary reads.

## Residual risk (documented, not hidden)

- Raw query-builder or DB::select call sites bypass Eloquent scopes by
  design; the deep-audit greps for these were re-run on changed files only.
- Super admins intentionally bypass tenant scoping (platform oversight);
  this is by design and covered by role middleware.
