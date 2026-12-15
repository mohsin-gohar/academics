# 22 — Accessibility and Code Quality

## Accessibility (source-level only)

| Check | Status | Evidence |
|---|---|---|
| Form labels | PARTIAL PASS | Inspected pages pair inputs with `<label for>`/wrapping labels; some admin tables use icon-only buttons with `title`/`aria-label` (e.g. header bell, theme toggle) |
| Semantic HTML | PARTIAL | Bootstrap-based structure with headings, tables, nav; no automated audit |
| Keyboard navigation | NOT TESTED | Requires browser |
| Focus visible | PARTIAL | Laravel public layout defines `:focus-visible`; root relies on Bootstrap defaults |
| Color contrast | NOT MEASURED | No contrast tooling run |
| Screen-reader semantics | PARTIAL | Icon-only controls often have `aria-label`/`title`; not audited page-by-page |
| Accessible validation | PARTIAL | Server-side errors rendered as alert divs; field-level `aria-invalid`/`aria-describedby` not consistently present |
| Responsive layouts | NOT TESTED | No browser execution |

No axe/Lighthouse/WAVE scan was possible. Accessibility is therefore **PARTIALLY VERIFIED
by inspection, NOT TESTED by tooling**.

## Code quality

| Observation | Assessment |
|---|---|
| Consistent prepared statements and `e()` escaping | Strength |
| Central permission matrix + tenant helpers | Strength |
| Laravel controllers small and focused, form requests for input | Strength |
| `includes/functions.php` is 1,671+ lines with mixed concerns (auth, email, grades, fees, rate limits, sessions) | Maintainability debt (LOW/MEDIUM) |
| Duplicate legacy shims (`parents/` → `parent/`, `dashboard/` vs `dashboard.php`) | Duplication (LOW) |
| Documentation sprawl and contradictory reports (98 markdown files) | Maintainability/trust debt (MEDIUM for handover) |
| Stale marker file and outdated checkpoints (27 migrations, 30 tables, 3e17448) | Documentation accuracy (MEDIUM) |
| Unbounded queries, no queue usage | Performance debt (report 15) |
| No static analyzer (PHPStan/Psalm), no linter config beyond `php -l` | Quality gap (LOW) |
| Unused/dead code: Lasr schema-only models, duplicate dashboards | LOW |
| Naming consistency | Good overall (`snake_case` PHP, PSR-4 Laravel) |

## Recommendations

1. Add PHPStan (or Psalm) at a modest level and ESLint/Stylelint if frontend work continues.
2. Split `includes/functions.php` into domain files (auth, mail, finance, grades, session).
3. Run axe/Lighthouse in CI once Playwright is working.
4. Delete or archive stale root reports and keep one canonical status document.
