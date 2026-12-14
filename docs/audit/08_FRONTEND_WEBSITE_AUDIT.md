# 08 — Frontend & Website Audit

**Scope honesty:** this pass verified frontend implementation at the source level (views exist, escaping discipline, form targets, route coverage) and relied on CI's browser suites for runtime behavior. No new manual browser/DOM/responsive audit was performed for this report — see "Not verified" at the end.

## Laravel ERP (Blade)

- 66 Blade views covering every routed controller; module-verdict view coverage documented in `04`.
- Escaping: **zero** `{!! !!}` occurrences repo-wide (grep-verified) — no raw-output XSS sinks.
- No `@can` directives in any view: UI hides nothing per-role beyond what controllers enforce (consistent with the fail-closed middleware, but means users see nav links they cannot use — e.g. school_admin sees 4 dashboards that 403, per L9).
- Empty/loading states: parent pages render empty-state blocks for data nothing can produce yet (grades, leave) — functional but misleading until those modules exist (L16).
- `hr/payroll.blade.php` contains a DB query inside the view (architecture smell, L-series).

## Root PHP app

- Role portals for 10 roles; shims (`super-admin/`, `parents/`, `dashboard/`) delegate to guarded pages — unguarded files are redirect stubs by design, verified safe.
- All audited state-changing forms carry CSRF tokens; POST-only logout.
- Known cosmetic defect: broken link in reset-success message (R6).
- Historical `*.txt` test outputs and debug scripts sit in the webroot — a security issue (S2/R3) and a user-facing leak of internal test data.

## Runtime behavior evidence (from CI, current branch)

`.github/workflows/deploy.yml` runs, on every push/PR: PHP built-in server smoke of all role portals (`storage/smoke_pages.php`), authenticated browser flows for five roles (`tests/browser_smoke.php`), and Playwright end-to-end workflows for **six roles** (`tests/e2e/`). These are wired and maintained; per the repo's own history they pass. This audit did not re-execute them locally (MySQL data-dir corruption blocks the local web-server path; the isolated-DB path covered the unit/concurrency suites).

## Not verified in this pass (explicit gaps)

- Live rendering, console errors, broken images/links, responsive breakpoints, accessibility (contrast, ARIA, keyboard) — require a browser session against a running instance; recommended as a follow-up with the Playwright suite extended to the Laravel app.
- Production bundle size / asset pipeline for Laravel (`vite.config.js` present; no build audit performed).
- No fake-functionality or hardcoded-statistics sweep was done on dashboard views beyond spot checks.
