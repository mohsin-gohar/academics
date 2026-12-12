# Role-Based Test Report

All commands were executed on this machine against the isolated test database
(`edusphere_test`, APP_ENV=test) and a local PHP built-in server.

## 1. Automated PHP suite

```
php tests/run_tests.php
```

| Metric | Result |
|---|---|
| Total tests | 212 |
| Passed | 212 |
| Failed | 0 |
| Duration | ~21 s |

Includes the new `EnterpriseRolesTest` suite (60 checks): role helpers, `isStaff()` coverage, the full `can()` matrix per role, home routing, labels, role enum, module tables, tenant scoping and fail-closed behaviour.

Previous recorded baseline was 157 tests; the suite on this branch now runs 212.

## 2. PHP syntax validation

All `.php` files (excluding node_modules/vendor): **202 files linted, 0 failures.**

## 3. Public web routes

```
php tests/verify_web_routes.php
```

7/7 passed (`index.php`, `public_events.php`, `auth/login.php`, `auth/register.php`, `dashboard.php` → 302, `errors/403.php`, `errors/404.php`).

## 4. Page × role HTTP matrix

```
php tests/test_all_pages.php
```

8 roles (admin, teacher, student, principal, accountant, hr_manager, librarian, transport_manager) × 36 pages = **288 checks, 0 errors**. Each page returns 200/expected-status or a deliberate 403/302 denial; no 500 responses.

## 5. Cross-role authorization matrix

Every specialist was logged in and requested all five workspaces:

| Check | Result |
|---|---|
| Own dashboard + workspace reachable (200) | 10/10 |
| Other specialists' workspaces denied (302/403) | 20/20 |
| **Total** | **30/30 passed** |

## 6. End-to-end workflows (HTTP + DB assertions)

| Workflow | Checks | Result |
|---|---|---|
| Library: add book → copies → issue → double-issue blocked → return (fine on late) → lost is permanent | 8 | ✔ all |
| Transport: driver → vehicle (cap 1) → route → 2 allocations accepted only 1 (capacity) | 5 | ✔ all |
| Payroll: structure → period → process → correct gross/tax/net → pay blocked before approval → approval → pay blocked without reference → paid with reference | 9 | ✔ all |
| **Total** | **22/22** | ✔ |

## 7. Browser QA status

HTTP-level role testing is complete (above). **Full visual browser QA (Playwright) was NOT performed** in this run; `node_modules` exists but the browser test suite was not executed. This remains pending and is listed in the final readiness report.

## Exact commands

```powershell
php tests/run_tests.php
php tests/verify_web_routes.php          # with $env:ACADEMICS_BASE
php tests/test_all_pages.php            # with $env:APP_BASE_URL
php scratch/role_access_matrix.php      # with $env:APP_BASE_URL
php scratch/workflow_e2e.php            # with $env:APP_BASE_URL
```
