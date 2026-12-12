# LIVE_WEBSITE_BUG LEDGER

**Live URL:** https://sturdy-seashell-dragonfly-19.hostingersite.com/
**Audit date:** 12 December 2026

## 1. Confirmed defects

| ID | Page / URL | Finding | Evidence | Severity | Root cause | Status |
|---|------------|---------|----------|----------|------------|--------|
| B1 | /login.php | Returns "404 NOT FOUND" | Direct navigation -> "404 NOT FOUND" | P2 | Missing legacy alias in laravel/routes/auth.php | FIXED |
| B2 | /reset-password (no token) | Returns generic 405 error page | Navigation -> 405 "Method Not Allowed" error page | P2 | Route /reset-password/{token} requires a token | FIXED (alias/redirect added) |
| B3 | /reset-password/invalidtoken | Renders the "Set New Password" form even though the token is invalid | DOM text showed "Set New Password / Email / New Password / Confirm New Password" | P2 | ResetPasswordController::create never validated the token; the live reset flow uses the custom password_resets table (schema mismatch) | NOT FIXED |
| B4 | auth/reset_password.php (legacy) | `<?php echo $success; ?>` unescaped | Source line 81 | P1 (XSS) | Missing e()/htmlspecialchars() | FIXED |
| B5 | / (legacy public/index.php) | "No schools found" search input has no form/action | Source: bare input with no form | P3 | Missing form wrapper | FIXED |
| B6 | GET /logout | 405 Method Not Allowed | Navigation -> error page "The server returned a 405 Method Not Allowed" | P2 | Logout route is POST-only (secure by design) | NOT FIXED (no GET logout link exists in the UI) |
| B7 | /school.php, /schools.php, /profile.php, /search.php, /admin, /students, /teachers, /attendance, /timetable, /fees, /library, /transport, /messages, /reports, /settings | All return 404 | Direct navigation -> "404 NOT FOUND" | P2 | These are legacy PHP paths; no corresponding Laravel routes | NOT FIXED (documented; legacy compatibility aliases were only added for a subset) |
| B8 | Legacy PHP pages (e.g. admin/users.php:70, dashboard.php:398, includes/sidebar.php:4,148) | Unescaped echoes of DB-derived values ($total, KPI numbers, IDs in hrefs) | Source scan | P1/P2 (XSS / attribute injection) | Missing escaping | NOT FIXED (legacy app not the deployed surface) |
| B9 | Legacy PHP tables (students, fees, expenses, attendance, ...) | No responsive wrapper; horizontal overflow on narrow viewports | Source review (no table-responsive classes) | P2/P3 | CSS | NOT FIXED |
| B10 | Role/module workspaces (/dashboard, /profile, /principal/*, /teacher/*, /student/*, /parent/*, /hr/*, /library/*, /transport/*, /notifications, /super-admin, /school-admin, /accountant/*) | Cannot be browser-tested without credentials | All redirect to /login when unauthenticated | - | Auth gate works; runtime role checks BLOCKED | BLOCKED |
| B11 | Responsive breakpoints (1920/1366/768/390/360) | No horizontal overflow, usable tables/forms/modals | Viewport-resize tool unavailable in this environment | P3 | Tooling | NOT TESTED |
| B12 | Legacy unescaped echoes in includes/sidebar.php, courses/edit.php:137, attendance/mark.php:136,143 (IDs in name=/href= attributes) | Attribute injection | Source scan | P2 | Missing escaping | NOT FIXED (legacy) |

## 2. Verified working behavior (not bugs)

- / home page renders; nav links resolve.
- /schools search filters correctly (?q=Beaconcrest -> 1 card; ?q=zzqqxx -> 0).
- /events upcoming/past and type filters respond via query params.
- /login empty submit blocked by native validation; invalid credentials show an error alert.
- All authenticated routes redirect unauthenticated visitors to /login.
- CSRF tokens present on Laravel Blade forms and legacy PHP forms.
- All CDN assets (Bootstrap, Font Awesome, Google Fonts) load with HTTP 200.
- No console errors or failed network requests on any tested page.

## 3. Summary

- Confirmed defects: 5 (B1-B5) - all FIXED except B3 (see statuses).
- Unfixed source-level risks: B3, B6, B7, B8, B9, B12 (legacy PHP surface).
- Not testable: B10, B11.
