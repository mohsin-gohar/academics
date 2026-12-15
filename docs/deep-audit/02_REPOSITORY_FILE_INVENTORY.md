# 02 — Repository File Inventory

**Revision:** `69389c6` on `repair/wave-1`, working tree clean at audit start.

## Totals by category (tracked files only)

| Category | Files | Notes / known problems |
|---|---:|---|
| PHP — root app + shared tooling | 188 | Includes root app pages, includes, migrations runner, tests, dev scripts |
| PHP — Laravel `laravel/` | 248 | App, routes, config, database, tests, public entry points |
| Blade templates | 74 | No `{!! !!}` raw-output usage found |
| JavaScript | 11 | root `assets/js`, `sw.js`, Laravel Vite entry points |
| CSS | 4 | Root design system + public theme |
| SQL | 21 | 18 root ordered migrations + schema + seed + legacy dump (root), Laravel migrations are PHP |
| Markdown documentation | 98 | Heavy duplication/sprawl of historical reports at repository root and `docs/` |
| GitHub Actions workflows | 2 | `deploy.yml` (root), `laravel.yml` |
| Configuration/meta | 33 | `.env.example` ×2, `.htaccess` ×2, `.gitignore` ×many, JSON/YAML/XML/TXT assets |
| **Total tracked** | **609** | |

## Directory distribution (tracked)

| Area | Files |
|---|---:|
| `laravel/` | 280 |
| `docs/` | 64 |
| repository root | 54 |
| `tests/` | 28 |
| `database/` | 26 |
| `includes/` | 14 |
| `admin/` | 11 |
| `assets/`, `auth/`, `dashboard/` | 9 each |
| `parents/`, `super-admin/`, `parent/`, `courses/` | 7 each |
| `fees/`, `tasks/` | 6 each |
| `students/`, `grades/`, `storage/`, `ajax/` | 5 each |
| `attendance/`, `events/` | 4 each |
| `teachers/`, `expenses/`, `errors/`, `public/`, `messages/`, `leave/`, `hr/` | 3 each |
| `config/`, `notes/`, `reports/`, `schedule/` | 2 each |
| `transport/`, `library/`, `accountant/`, `principal/`, `staff/`, `school-admin/` | 1 each |

## Excluded from routine source review

| Path | Reason |
|---|---|
| `vendor/`, `laravel/vendor/` | Third-party Composer dependencies (not tracked) |
| `node_modules/`, `laravel/node_modules/` | Third-party npm dependencies (not tracked) |
| `storage/` runtime caches/logs, `laravel/storage/` | Generated runtime artifacts (partly gitignored) |
| `laravel/bootstrap/cache/*.php` | Generated package/service caches |
| `.git/`, `.idea/`, `.vscode/`, `.bob/` | Tooling/metadata, not application source |

## Hygiene findings

- **VERIFIED PASS** No `.env`, private key, credential or token file is tracked. Only
  `.env.example` files are committed (`git ls-files` secret scan).
- **VERIFIED PASS** No test-output `.txt` artifacts are tracked; the CI workflow has a
  guard for them.
- **VERIFIED PASS** No `node_modules` or `vendor` content is tracked.
- **LOW** Repository-root documentation sprawl: 30+ standalone `.md` reports
  (`AUDIT_*`, `FINAL_*`, `LIVE_WEBSITE_*`, `PHASE_2_*`, …) plus 64 docs under `docs/`.
  Several contradict each other and none is marked canonical.
- **LOW** `IMPLEMENTATION_COMPLETE_MARKER` is stale: it references branch
  `fix/final-deployment-readiness` and HEAD `99533f9`, which are not the current state.
- **INFO** `.rnd` is an untracked, git-ignored local binary file (not part of the
  repository); it should not be deployed.
- **LOW** `README.md` mixes marketing claims with technical facts and states "100%
  test coverage" / "101 passing tests"; the executed suite is 264 root tests and
  155 Laravel tests.

## Duplicate/abandoned surfaces

- `parents/` pages are thin shims that forward to `parent/` implementations; they are
  intentionally kept for URL compatibility but are dead weight otherwise.
- `dashboard/` contains role dashboards while `dashboard.php` is a second role-aware
  dashboard; both exist and are reachable.
- Laravel models/migrations exist for modules with no controller or route (report 05).
