# Live browser QA report

Date: 2026-12-17. Mode: **headed** Chrome (real visible browser window on
the local machine), Playwright-core, evidence in the session temp dir
`browser-evidence-2/` (122 screenshots + per-role JSON).

## Environment

- Root PHP app: `http://127.0.0.1:8090` (PHP built-in server + router script)
- Laravel ERP: `http://127.0.0.1:8001` (`php artisan serve --no-reload`)
- Disposable MySQL 8.4.9 on 127.0.0.1:3307 (XAMPP untouched)
- QA accounts: per-role seeded accounts, non-published password
  (`qa-accounts.json` + `qa-settings.json` in the session temp dir)

## Results

| Check | Root app | Laravel ERP |
| --- | --- | --- |
| Role logins (10 roles) | 10/10 OK | 10/10 OK |
| Probed pages | 23, all HTTP 200 | 23, all HTTP 200 |
| Console errors | 0 | 0 |
| Failed network requests | 0 | 0 |
| Viewport overflow (6 sizes each) | 0 cases | 1 case → fixed, re-verified 0 |

## Viewports

1920x1080, 1440x900, 1366x768, 768x1024, 390x844, 360x800 — screenshot per
role per viewport. The single overflow case (ERP super-admin dashboard,
360px, 2px from a non-wrapping toolbar) was fixed with `flex-wrap` and
re-measured at 0px (`erp-super_admin-360x800-fixed.png`).

## Functional workflows executed

- Login + landing per role (20 sessions).
- ERP Subjects CRUD as school admin: create → edit → retire → filter by
  status → duplicate code rejected (validation error), with focus-state
  probe after Tab (outline present).
- Screenshots visually inspected: dashboards, tables, forms render with
  consistent layout, no placeholder content, no debug output.

## Keyboard / accessibility probes

- Tab focus moves with a visible outline (probed on the subjects screen).
- Labels present on form controls used by the workflow (`aria-hidden` icons
  are decorative; labeled inputs: Subject code/name/Credits/Status).

## Limitations (disclosed)

- Real-device (phone/tablet hardware) testing: not performed.
- Screen-reader (NVDA/JAWS) testing: not performed.
- The headed browser ran on this machine; the owner can reproduce with:
  `node <tempdir>/browser-qa.cjs` with the env vars documented in
  `docs/codex/MASTER_EXECUTION_CHECKPOINT.md`.
