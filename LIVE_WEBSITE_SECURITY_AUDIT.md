# LIVE_WEBSITE_SECURITY_AUDIT

**Live URL:** https://sturdy-seashell-dragonfly-19.hostingersite.com/
**Audit date:** 12 December 2026
**Method:** Browser-based live inspection + source-code review of the repository
(the repository contains both the Laravel app that is deployed and a large legacy
PHP application that shares the domain via compatibility aliases).

## 1. Scope and safety rules

- No production data was modified: no registration, login with real credentials,
  contact submission, password reset, payment, message, or any CRUD action was executed.
- No destructive exploitation was attempted against the live site.
- Test accounts/credentials were not available, so authenticated flows and IDOR/role
  bypass tests are BLOCKED, not passed.

## 2. Checklist results

| # | Check | Expected | Actual | Severity | Status |
|---|-------|----------|--------|----------|--------|
| S1 | Authentication gate on protected routes | /dashboard, /profile, role workspaces redirect to /login | Confirmed: unauthenticated GET of /dashboard, /profile, /principal, /teacher, /student, /parent, /hr, /library, /transport, /notifications, /super-admin, /school-admin, /accountant all redirected to the Sign In page | - | PASS (gate works) |
| S2 | Legacy route alias /login.php | Should behave like /login | Returned "404 NOT FOUND" | P2 | FIXED (alias added in laravel/routes/auth.php) |
| S3 | Legacy route alias /reset-password (no token) | Should redirect to password request | Returned 405 generic error | P2 | FIXED (redirect added) |
| S4 | Reset password page with invalid token | Should not render the set-password form | Rendered "Set New Password" form for /reset-password/invalidtoken | P2 | NOT FIXED (token is not validated; the live reset flow uses the custom password_resets table) |
| S5 | XSS in legacy auth/reset_password.php | $success must be escaped | `<?php echo $success; ?>` unescaped | P1 | FIXED (e($success)) |
| S6 | XSS in legacy pages (unescaped echoes of DB-derived values) | All echoed values must be escaped | Many instances, e.g. admin/users.php:70 (echo $total), dashboard.php:398/406/415 (KPI numbers), includes/sidebar.php:4,148 (IDs in hrefs) | P1/P2 | NOT FIXED in this pass (legacy PHP app is not the deployed surface; bulk-escaping campaign recommended) |
| S7 | CSRF on Laravel Blade forms | @csrf required | @csrf present in login/register/forgot/reset blade forms | - | PASS (source inspection) |
| S8 | CSRF on legacy PHP forms | hidden csrf_token + server-side validateCsrfToken() | Present across legacy forms (e.g. profile.php:123, fees/create.php:83) | - | PASS (source inspection) |
| S9 | SQL injection in live (Laravel) path | Query builder / Eloquent only | PublicSiteController uses Eloquent query builder; search uses bound like parameters | - | PASS (source inspection) |
| S10 | SQL injection in legacy path | Prepared statements / bound params | public/index.php uses PDO prepared statements with $params; spot checks found no concatenation into SQL | - | PASS (spot check) |
| S11 | Unescaped output in URLs/attributes (legacy) | IDs and codes must be escaped | e.g. includes/sidebar.php:148 (?id=<?php echo $myStuId; ?>), courses/edit.php:137 (?id=<?php echo $id; ?>) | P2 | NOT FIXED (legacy) |
| S12 | Broken access control (role bypass) | Role middleware on role-scoped routes | role middleware alias registered; routes wrapped in Route::middleware(['role']) | - | PASS (source; runtime BLOCKED) |
| S13 | Cross-school data exposure | Queries must scope by school | Public controllers scope by school id/code; school portal uses firstOrFail + isAccessible() check | - | PASS (source review) |
| S14 | IDOR | Resource access must check ownership | Cannot verify at runtime (no credentials) | P1 (unverifiable) | BLOCKED |
| S15 | Unsafe file uploads | No unrestricted upload endpoints found in live routes | None found in Laravel routes; legacy upload endpoints not deployed | - | PASS (source scan) |
| S16 | Session security | Secure session start, regeneration on login, token rotation | startSecureSession(), $request->session()->regenerate() in LoginController::store; EnforceSession middleware registered | - | PASS (source review) |
| S17 | Password handling | Hash::make() / password_hash() | Laravel uses Hash::make(); legacy uses password_hash() (spot check) | - | PASS (source review) |
| S18 | Sensitive data exposure | No secrets in responses | No .env values found in live HTML; CDN/asset URLs only | - | PASS (live inspection) |
| S19 | Insecure redirects | header('Location: ...') with relative path | Auth redirects use relative ../dashboard.php / route redirects | - | PASS (spot check) |
| S20 | Logout via GET | Should not destroy session via GET | GET /logout -> 405 (logout is POST-only) | - | PASS (secure by HTTP verb) |

## 3. Security defects found and fixed in this pass

1. P1 - Unescaped output in auth/reset_password.php (XSS). `<?php echo $success; ?>`
   now uses `e($success)`.
2. P2 - Missing legacy alias /login.php. Added to laravel/routes/auth.php.
3. P2 - /reset-password without token returned a 405 error page. Added a redirect
   to the password request page.
4. P3 - Dead search box on the legacy home page. The "No schools found" search
   input now has a form (GET to index.php).

## 4. Outstanding security recommendations (not fixed in this pass)

- Escaping all remaining legacy PHP echoes (bulk htmlspecialchars()/e() migration).
- Runtime verification of role-based access control and IDOR with real test accounts.
- Runtime verification of session expiration and remember-me behavior.
- Review of legacy file-upload endpoints (not deployed).
