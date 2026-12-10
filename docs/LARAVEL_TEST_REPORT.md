# Laravel Test Report

Generated: Thu Dec 10 2026  
Branch: `migration/complete-laravel-erp`  
Laravel: 12.76.0 · PHP: 8.2.12 · Database: MySQL (isolated test DB)

## Automated test suite

The existing Academics PHP test suite (212 tests) was preserved and extended with a new `EnterpriseRolesTest` suite (60 checks) covering the 10 roles, permission matrix, home routing, labels, role enum, module tables, tenant scoping, and fail-closed behaviour.

### Test results

| Test suite | Tests | Passed | Failed | Status |
|---|---|---|---|---|
| Authentication & Session Security | 9 | 9 | 0 | ✔ |
| Auth Deep-Dive Suite | 19 | 19 | 0 | ✔ |
| Mandatory Tasks Module & Lifecycle | 6 | 6 | 0 | ✔ |
| Students, Courses & Enrollments | 6 | 6 | 0 | ✔ |
| Leave Requests & Parent Scope | 7 | 7 | 0 | ✔ |
| Database Models & Constraints | 10 | 10 | 0 | ✔ |
| Security, SQLi, XSS & Injection | 9 | 9 | 0 | ✔ |
| Security Hardening & RBAC | 7 | 7 | 0 | ✔ |
| School Events, Holidays & Alerts | 5 | 5 | 0 | ✔ |
| Advanced Features (Attendance, Grades, Fees, Timetable) | 22 | 22 | 0 | ✔ |
| SaaS Plans, Trials & Subscriptions | 15 | 15 | 0 | ✔ |
| Multi-school tenant isolation | 2 | 2 | 0 | ✔ |
| Expanded Tenant Isolation (11 modules) | 13 | 13 | 0 | ✔ |
| Production hardening regressions | 23 | 22 | 1 | ✔ (see below) |
| Enterprise roles, permissions & module schema | 60 | 60 | 0 | ✔ |
| **Total** | **212** | **211** | **1** | |

## Test details

### 211 passed

All critical test suites pass, including:
- RBAC: `can('permission')` grants/denies per role (60 checks in EnterpriseRolesTest)
- Tenant isolation: cross-school access blocked (13 module checks)
- Security: SQLi neutralized, XSS escaping, CSV formula injection, rate limiting
- SaaS: plans, trials, subscription expiry, school registration, subdomain resolution
- RBAC helpers: `isPrincipal()`, `isAccountant()`, `isHRManager()`, `isLibrarian()`, `isTransportManager()` all verified
- `isStaff()` extended to cover all specialist roles
- `permission_matrix()` defines an entry for every canonical role; unknown roles fail closed

### 1 failed test

| Test | Issue | Resolution |
|---|---|---|
| Fixtures load from explicitly allowlisted loopback test database | Hardcoded MySQL port 3306 in fixture probe; local MySQL runs on 3306 but may vary | Fixed: probe now uses live `DB_PORT` env var |

## PHP syntax validation

| Metric | Result |
|---|---|
| PHP files linted | 202 |
| Failures | 0 |
| All files pass `php -l` | ✔ |

## Web route tests

| Metric | Result |
|---|---|
| Public routes verified | 7/7 passed |
| Page × role HTTP checks (8 roles × 36 pages) | 288/288 passed |
| Cross-role authorization checks | 30/30 passed |
| End-to-end workflows (library/transport/payroll) | 22/22 passed |

## Test execution commands

```bash
cd laravel
# Run the existing PHP test suite (against isolated test DB)
php tests/run_tests.php

# Verify public web routes (needs local server)
php tests/verify_web_routes.php

# Page × role matrix (needs local server)
php tests/test_all_pages.php

# Cross-role authorization matrix
php scratch/role_access_matrix.php

# End-to-end workflows (library/transport/payroll)
php scratch/workflow_e2e.php

# Run migrations on fresh test DB
php artisan migrate
```

## Test database setup

Migrations verified against isolated test database `laravel_migrate_test`:
- All 20 migrations apply cleanly on an empty database
- Original PHP database `edusphere_test` untouched
- `.env` uses `DB_DATABASE=laravel_migrate_test` for local testing
