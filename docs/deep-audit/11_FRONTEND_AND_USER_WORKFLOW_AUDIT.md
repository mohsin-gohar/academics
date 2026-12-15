# 11 — Frontend and User Workflow Audit

## Surface inventory

- Root app: ~150 user-facing pages across public site, auth, dashboards, and 25+ modules,
  using Bootstrap 5 CDN, Font Awesome, Google Fonts, a custom design system
  (`assets/css/style.css`, `edustudy-theme.css`, `public-premium.css`) and vanilla JS
  (`assets/js/app.js`, `tasks.js`, `script.js`).
- Laravel ERP: 74 Blade templates under `resources/views` with Vite/Tailwind 4 tooling.
- Public website: root `index.php`, `contact.php`, `public_events.php`, `public/index.php`,
  `public/school.php`, `public/school_events.php`; Laravel equivalents in
  `PublicSiteController` + `resources/views/public`.

## What was verified

| Check | Status |
|---|---|
| Forms carry CSRF fields / headers | VERIFIED on inspected pages and AJAX endpoints |
| Server-side validation and error display | VERIFIED on inspected flows |
| Output escaping on inspected pages | VERIFIED (`e()` usage, Blade autoescape, no raw `{!! !!}`) |
| Loading/empty states | PARTIAL (empty-state markup exists in search/tasks; not audited page-by-page) |
| Responsive layout | NOT TESTED (no browser execution in this audit) |
| Broken links/images | NOT TESTED |
| Console errors / failed network requests | NOT TESTED |
| Nonfunctional buttons / fake statistics | PARTIALLY VERIFIED: dashboards query real aggregates (e.g. `dashboard.php` counts from DB); no fake-stat placeholder found in inspected dashboards |
| Duplicate API requests | NOT TESTED |
| Frontend permissions vs backend | Backend re-checks; UI hides links by role in `sidebar.php` (inspected) |

## Workflows traced in code

- Login → role dashboard → logout (root `login_process.php` → `tenant_home_for_role` → header/nav → POST logout with CSRF). PASS except auto-login (report 04).
- Task list → AJAX search/filter/status update (root); ownership and tenant enforced server-side. PASS.
- Fee invoice → payment → balance update (root and Laravel). PASS.
- Parent portal → child selection → attendance/grades/fees (Laravel) with parent-child checks. PASS.
- Student pages → own profile only (Laravel). PASS.

## Not executed and why

The Playwright suite (`tests/e2e/roles.spec.js`, 6 roles) and root `tests/browser_smoke.php` require a running PHP server, seeded DB and a browser. Neither Playwright nor a browser was executed in this audit, so no claim of visual/DOM correctness is made. CI is configured to run them (`.github/workflows/deploy.yml`), but CI was not executed here either.

## Confirmed frontend issues

| Severity | Issue |
|---|---|
| MEDIUM | Laravel Vite build output is gitignored and no lockfile is committed; a fresh deployment cannot run the documented `npm ci && npm run build` without first generating a lockfile. |
| LOW | `auth/reset_password.php` success text contains an HTML link but is escaped, so it renders as literal markup. |
| LOW | Role dashboards exist twice (`dashboard.php` and `dashboard/<role>.php`), which risks divergent UI/behavior. |
| LOW | Finance desk (Laravel) loads all open invoices with no pagination. |

## Verdict

Frontend code quality is reasonable and escaping is consistent, but **frontend behavior is NOT TESTED** in this audit beyond source review. Responsive/console/visual claims remain unverified until the Playwright/smoke suites are executed.
