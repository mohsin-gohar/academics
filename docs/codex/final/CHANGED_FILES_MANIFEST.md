# Changed files manifest

## Commit `0e2385d` — recovered WIP + this session's fixes (75 files, +1941/−263)

New files:
- `laravel/app/Models/Concerns/BelongsToSchool.php` (tenant concern incl. `findForAuthorization`)
- `laravel/app/Http/Controllers/Academic/SubjectsController.php`
- `laravel/app/Http/Requests/Academic/SaveSubjectRequest.php`
- `laravel/resources/views/academic/subjects/index.blade.php`, `form.blade.php`
- `laravel/tests/Feature/AcademicSubjectsTest.php`
- `laravel/tests/Feature/TenantIsolationDefenseInDepthTest.php`
- `docs/codex/MASTER_SOURCE_FILE_INVENTORY.md`

Modified (highlights):
- 47 `laravel/app/Models/*.php` — trait applied
- `laravel/app/Http/Middleware/EnforceSession.php` — tenant binding
- `laravel/app/Http/Controllers/Notifications/NotificationsController.php` — centralization
- `laravel/app/Http/Controllers/Academic/ClassesController.php`, `SectionsController.php`, `laravel/app/Http/Controllers/Student/StudentsController.php`, `laravel/app/Http/Requests/Academic/UpdateClassRequest.php`, `UpdateSectionRequest.php` — `findForAuthorization`
- `laravel/database/factories/UserFactory.php` — `full_name` fix
- `laravel/database/seeders/DatabaseSeeder.php` — demo-password guard
- `laravel/config/app.php`, `.env.example` — `DEMO_SEED_PASSWORD`, CSP default
- `laravel/routes/web.php`, `resources/views/components/app-layout.blade.php` — subjects routes/link
- `laravel/tests/Feature/StudentEmailScopingTest.php` — scope-aware assertions
- `laravel/tests/TestCase.php` — tenant unbind between tests
- `scripts/deploy_manifest.php` — stage/package/verify modes + Vite assets
- `.github/workflows/laravel-package.yml` — staged package + prod deps + verify
- `config/db.php`, `database/create_demo_accounts.php`, `README.md` — endpoint policy, demo-account docs

## Commit `149f03c` — fresh-install + UI fixes (2 files)

- `database/migrate_multi_school.php` — `owner_name` supplied (fresh-install crash fix)
- `laravel/resources/views/super-admin/dashboard.blade.php` — `flex-wrap` (360px overflow)

## Uncommitted at report time

- `docs/codex/MASTER_EXECUTION_CHECKPOINT.md` + the 18 files in
  `docs/codex/final/` (documentation only; committed after this report).

No existing user files were deleted. Historical audit reports are preserved
untouched.
