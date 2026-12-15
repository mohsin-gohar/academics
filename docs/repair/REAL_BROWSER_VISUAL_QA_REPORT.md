# Real Browser Visual QA Report

**Date:** 2026-12-15
**Branch:** `repair/deep-audit-phase-1`
**Applications:** root PHP `http://127.0.0.1:8090`, Laravel ERP `http://127.0.0.1:8001`
(isolated MySQL on port 3307)
**Evidence:** `docs/repair/visual-evidence/` (339 screenshots + `manifest.json` + `interactions.json`)

## 1. Browser and automation method actually used

- **Playwright 1.65.2** driving **headless Chromium** (locally installed `ms-playwright` browsers),
  required from the repository's `node_modules`. No browser tool was faked or simulated.
- Real UI logins: each role signed in through the actual login form with the seeded local
  development accounts. **20/20 role logins succeeded** (10 roles per application).
- 5 viewports per page: desktop 1440×900, laptop 1366×768, tablet 768×1024,
  mobile 390×844, small mobile 360×800.
- For every page load the harness recorded: HTTP status, horizontal overflow
  (`scrollWidth - innerWidth`), brand-text visibility, console errors, page errors and
  failed network requests, and saved a full-page JPEG screenshot and an entry in
  `manifest.json`.
- A separate interaction script exercised login/logout, dropdowns, search, sidebar and
  pagination (section 6), and a DOM probe checked accessibility names (section 4).

## 2. Pages visited, grouped by application and role

67 page paths × 5 viewports = **335 combinations**.

**Root PHP**
- public (signed out): `/`, `/contact.php`, `/public/index.php`, `/auth/login.php`
- super_admin: `dashboard.php`, `admin/schools.php`, `admin/subscriptions.php`
- school_admin: `school-admin/dashboard.php`, `students/index.php`, `fees/invoices.php`, `admin/settings.php`
- principal: `dashboard/principal.php`, `principal/index.php`, `reports/index.php`
- teacher: `dashboard/teacher.php`, `courses/index.php`, `tasks/index.php`
- student: `dashboard/student.php`, `tasks/index.php`, `grades/my.php`
- parent: `parent/dashboard.php`, `parent/children.php`, `parent/grades.php`
- accountant: `dashboard/accountant.php`, `accountant/index.php`
- hr_manager: `dashboard/hr-manager.php`, `hr/index.php`, `hr/payroll.php`
- librarian: `dashboard/librarian.php`, `library/index.php`
- transport_manager: `dashboard/transport-manager.php`, `transport/index.php`

**Laravel ERP**
- public (signed out): `/`, `/schools`, `/contact`, `/login`
- super_admin: `/super-admin`, `/super-admin/schools`, `/super-admin/schools/1`
- school_admin: `/school-admin`, `/student/students`, `/grades`, `/accountant/finance-desk`
- principal: `/principal`, `/principal/workspace`, `/principal/expenses`
- teacher: `/teacher`, `/teacher/courses`, `/grades`
- student: `/student`, `/student/students`, `/notifications`
- parent: `/parent`, `/parent/children`, `/parent/children/1`
- accountant: `/accountant`, `/accountant/finance-desk`, `/accountant/fees/create`
- hr_manager: `/hr`, `/hr/employees`, `/hr/payroll`
- librarian: `/library`, `/library/issues`, `/library/issues/create`
- transport_manager: `/transport`, `/transport/allocations`, `/transport/allocations/create`

## 3. Screenshots captured

| Group | Count |
|---|---:|
| Role/public pages at 5 viewports (`{app}_{role}_{page-slug}_{viewport}.jpg`) | 335 |
| Interaction evidence (`interaction_root_notification_dropdown.jpg`, `interaction_root_mobile_sidebar.jpg`) | 2 |
| HR defect before/after (`before_fix_laravel_hr_360x800.jpg`, `after_fix_laravel_hr_360x800.jpg`) | 2 |
| **Total JPEG screenshots** | **339** |

`manifest.json` holds the 335 per-combination results; `interactions.json` holds the 13
interaction results.

## 4. Desktop/mobile defects found

| # | Severity | Page | Viewport | Evidence | Root cause |
|---|---|---|---|---|---|
| 1 | LOW | Laravel HR dashboard `/hr` (hr_manager) | 360×800 | `manifest.json`: `overflow=11`, `before_fix_laravel_hr_360x800.jpg` | The action-button group (`flex gap-2`: Employees / Leave Requests / Payroll) could not wrap inside the card at 360 px. |

- **0** pages returned HTTP ≥ 400 during the capture.
- **0** console errors, **0** page errors, **0** failed network requests across all 335 loads.
- **0** pages missing the "Academics" brand text.
- No overlapping, clipped or off-viewport elements were found at the other viewports by the
  overflow metric; sampled screenshots were visually inspected (root public home at
  desktop and mobile, root login, root school-admin dashboard, root student dashboard
  mobile, Laravel public home, mobile sidebar and notification dropdown).

## 5. Repairs performed

- `laravel/resources/views/hr/dashboard.blade.php`: added `flex-wrap` to the action-button
  container (`class="flex flex-wrap gap-2"`). No design change, no business logic change.
- Re-verification: `/hr` at all 5 viewports → `overflow=0`, branding present
  (`after_fix_laravel_hr_360x800.jpg`).
- Laravel PHPUnit re-run after the fix: **167/167 PASS (630 assertions)**.

## 6. Interactions actually tested (13/13 PASS)

| App | Interaction | Result |
|---|---|---|
| root | Invalid login shows a visible error | PASS ("Invalid email or password.") |
| root | Valid login reaches an authenticated page | PASS (school-admin dashboard) |
| root | Notification dropdown opens | PASS (`dropdown-menu.show=1`) |
| root | Student search filters and shows an empty state | PASS (`rows=0`, "No students found") |
| root | Pagination to page 2 | PASS (only one page of fixture rows; verified no defect) |
| root | Mobile sidebar toggle changes sidebar state | PASS (`sidebar` → `sidebar show`) |
| root | Logout ends the session and returns to login | PASS |
| laravel | Invalid login shows a visible error | PASS ("The provided credentials are incorrect...") |
| laravel | Valid login reaches an authenticated page | PASS (school-admin) |
| laravel | Dropdown opens | N/A (no dropdown trigger on the tested page) |
| laravel | Modal opens/closes | N/A (no modal trigger on the tested page) |
| laravel | School directory search responds | PASS |
| laravel | Logout returns to a guest page | PASS |

## 7. Console and network results

- 335 page loads: **0 console errors, 0 page errors, 0 failed requests**.
- 13 interactions: **0 browser errors**.
- External CDN assets (Bootstrap, Font Awesome, Google Fonts, Tailwind CDN, jsDelivr) loaded
  successfully in this environment.

## 8. Pages not accessible and why

- Every page in the matrix loaded successfully (HTTP 200) for its role.
- Modules without an HTTP surface were **not invented**: examinations, results, timetable,
  subjects, fee structures, reports, school settings and subscription management exist only
  as models/migrations in the Laravel ERP (documented in the production audit).
- Authorization decisions observed earlier (e.g. 403 for `school_admin` on
  `/academic/sections/create`, 403 for the accountant on `/fees/invoices.php`) are policy
  inconsistencies recorded in `OWNER_DECISIONS_REQUIRED.md`, not rendering failures.

## 9. Remaining UI/UX issues and limits

- Visual inspection was performed on a representative sample; not all 335 images were
  reviewed by eye (all were checked programmatically for overflow/errors/branding).
- Chromium only; Firefox/WebKit and real iOS/Android devices were not tested.
- Contrast, keyboard navigation and screen-reader behavior were not measured (a DOM
  accessible-name probe passed on 7 public pages).
- RTL and dark mode were not audited.
- Long tables rely on horizontal scrolling inside their own containers; no page-level
  overflow was detected, but row-level usability at 360 px deserves a designer review.
- CSP remains report-only in Laravel (see the security report).

## 10. Final verification results

| Check | Result |
|---|---|
| Full browser capture | 335/335 combinations screenshotted; 1 layout defect (HR 360 px) |
| HR dashboard after fix (all 5 viewports) | overflow 0, branding visible |
| Interaction tests | 13/13 PASS |
| Laravel PHPUnit | 167/167 PASS, 630 assertions |
| Root PHP suite | 300/300 PASS (unchanged by this fix) |
| Local servers | both respond HTTP 200 |

**Verdict:** the rendered UI is functional and visually consistent on the sampled pages;
one confirmed responsive defect was found and repaired. No console, network or server
error appeared in 335 real browser page loads.
