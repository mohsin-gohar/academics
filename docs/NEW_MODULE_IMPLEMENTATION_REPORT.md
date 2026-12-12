# New Module Implementation Report

Branch: `feature/complete-school-erp-roles-modules`
Base: `integration/production-hardening-20261201` @ `99533f9`

## Files added

| Area | Files |
|---|---|
| Migration | `database/migrations/0015_enterprise_roles_and_modules.sql` |
| Dashboards | `dashboard/principal.php`, `dashboard/accountant.php`, `dashboard/hr-manager.php`, `dashboard/librarian.php`, `dashboard/transport-manager.php` |
| Principal | `principal/index.php` |
| Accountant | `accountant/index.php` |
| HR | `hr/index.php`, `hr/leave.php`, `hr/payroll.php` |
| Library | `library/index.php` |
| Transport | `transport/index.php` |
| Tests | `tests/EnterpriseRolesTest.php` |

## Files modified

| File | Change |
|---|---|
| `includes/functions.php` | Specialist role helpers (`isPrincipal()` … `isTransportManager()`), `hasAnyRole()`, `requireAnyRole()`, `permission_matrix()`, `can()`, `requirePermission()`, `isFinanceRole()`, `isHrRole()`; `isStaff()` and `isSchoolManagement()` extended; `enforceSession()` accepts the five new roles and keeps them school-scoped |
| `includes/tenant.php` | New roles added to `tenant_scoped_roles()`, `tenant_role_label()`, and `tenant_home_for_role()` routing |
| `includes/sidebar.php` | Role-aware dashboard link + "Workspaces" navigation |
| `tests/fixtures.php` | Five fixture users for the new roles (isolated test DB only) |
| `tests/run_tests.php` | Registers `EnterpriseRolesTest` |
| `tests/test_all_pages.php` | Five new roles + 12 new pages in the page-role matrix |
| `tests/HardeningTest.php` | Fixture probe uses the live DB port rather than hardcoded 3306 |
| `storage/build_deploy_zip.php` | Safe packaging: secrets/tests/node_modules/scratch/caches excluded, output outside the project with backup, post-build manifest and secret scan |
| `README.md`, `docs/PRODUCTION_DEPLOYMENT_GUIDE.md`, `docs/FINAL_DEPLOYMENT_CHECKLIST.md`, `INFINITYFREE_DEPLOYMENT_GUIDE.md` | Placeholder credentials sanitized |

## Design decisions

- **Central permission engine.** Pages call `can('fees.manage')` etc. instead of comparing role strings. The matrix lives in one function so audits are trivial; unknown roles fail closed.
- **Backward compatibility.** The legacy `admin` role and broad `isStaff()` semantics are preserved; new roles extend rather than replace them.
- **Tenant scoping.** Every new table has `school_id INT NOT NULL`; every write validates ownership (user/student/route belongs to the signed-in school) before inserting.
- **Transactions & locking.**
  - Library issue: `SELECT … FOR UPDATE` on the copy; one active issue per copy enforced in-app.
  - Transport allocation: route row locked, seat count checked inside the transaction.
  - Payments: existing `recordPayment()` with `FOR UPDATE` on the invoice.
  - Payroll: period processing in a transaction with a unique key on (period, user).
- **Payroll integrity.** A payslip can only be paid after approval and with a non-empty payment reference.
- **Lost/damaged library copies** are permanently unavailable (`lost`/`damaged` status is never returned to `available`).

## Verification evidence

| Check | Result |
|---|---|
| PHP lint (all `.php`) | 202 files, 0 failures |
| Automated suite | 212/212 passed |
| Web routes | 7/7 passed |
| Page-role HTTP checks | 288/288 passed (8 roles) |
| Cross-role authorization | 30/30 passed |
| End-to-end workflows (library/transport/payroll) | 22/22 passed |
| Fresh DB migration | 15/15 applied on empty database |
