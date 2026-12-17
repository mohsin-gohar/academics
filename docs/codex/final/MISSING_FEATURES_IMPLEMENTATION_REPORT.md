# Missing features implementation report

Features implemented or completed this session (all committed):

## 1. Subjects module (Laravel ERP) — new

- `routes/web.php`: `/academic/subjects` CRUD, read-only for teachers,
  write restricted to school_admin/admin/principal.
- `app/Http/Controllers/Academic/SubjectsController.php` (85 lines),
  `app/Http/Requests/Academic/SaveSubjectRequest.php`,
  `resources/views/academic/subjects/{index,form}.blade.php`.
- Tenant-safe: subject codes unique per school; cross-school ids 403/404.
- Sidebar link added to the teacher/admin layout.
- Tests: `AcademicSubjectsTest` (2 cases); browser workflow executed live:
  create → edit/retire → status filter → duplicate code rejected.

## 2. Defense-in-depth tenant scoping (Laravel ERP) — completed from WIP

- `app/Models/Concerns/BelongsToSchool.php`: global query scope + ownership
  guarded saves/deletes + `findForAuthorization` (added this session) so the
  explicit 403 cross-tenant contract survives the global scope.
- `EnforceSession` binds `tenant.school_id` per request (super admins
  unbound); TestCase unbinds between tests.
- Applied to 47 models. New `TenantIsolationDefenseInDepthTest` passes.

## 3. Demo account hygiene (Laravel ERP)

- `DatabaseSeeder` refuses to run outside local/testing and without a
  `DEMO_SEED_PASSWORD` of at least 20 chars (verified live: RuntimeException
  fired). Hardcoded demo passwords removed from source.

## 4. Deployment package correctness (Laravel ERP)

- `scripts/deploy_manifest.php` now stages the exact file set (256 sources +
  Vite `public/build` outputs referenced by the manifest) and verifies the
  packaged artifact after composer installs production deps inside it.
- `.github/workflows/laravel-package.yml` rewritten accordingly; the
  rsync-based staging that missed generated assets was replaced.

## 5. Fresh-install migration fix (root app)

- `database/migrate_multi_school.php` now supplies the schema-required
  `owner_name`; previously the fresh-install chain crashed with
  "Field 'owner_name' doesn't have a default value". Verified end-to-end on
  a clean disposable database.

## 6. UI fix

- ERP super-admin dashboard toolbar wraps at 360px (2px overflow → 0px,
  re-measured with a headed-browser probe).

## Deliberately not invented (owner decisions, per instructions)

Pricing/billing, payment gateways, grading formulas, passing marks,
promotion rules, retention periods. Policy-neutral configuration surfaces
exist; values are not fabricated.
