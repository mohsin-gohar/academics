# Scalability and performance report

## Measured this session (single workstation, disposable MySQL 8.4)

| Measurement | Value |
| --- | --- |
| Root app public page, first byte | 0.77s (HTTP 200) |
| ERP login page, first byte | 1.88s (HTTP 200) |
| Laravel feature suite (208 tests, in-memory SQLite) | 95s |
| Root suite (300 tests, MySQL) | 48.2s |
| Vite production bundle | app.js 60.15 kB (22.6 kB gzip), app.css 50.9 kB (9.4 kB gzip) |

## Structural performance work in place (verified by read, not re-benchmarked)

- Pagination on the fastest-growing tables (notifications paginate(25);
  students, subjects lists paginate) — verified by tests asserting
  deterministic pagination.
- Eager loading used in dashboard/workspace controllers (grep-verified for
  the controllers touched this session).
- Composite/tenant indexes exist from the migration chain
  (e.g. `idx_users_school`, `idx_students_school`, school-scoped unique
  constraints) — schema verified on the fresh-install run.
- Production asset build succeeds; CSP nonces per request; no inline script
  bundles.

## Honest limits

- No synthetic large-dataset load test was executed this session. The
  prior phase's load evidence remains in
  `docs/deep-audit/15_PERFORMANCE_AND_SCALABILITY.md`; the current HEAD
  adds an ORM-level tenant scope (one indexed `WHERE school_id = ?`
  predicate per query), which is expected to be index-served, but no new
  benchmark proves a concurrency ceiling. Do not quote a concurrent-user
  number from this report.
- Recommended next measurement (owner-scheduled): seeded 100k-student
  dataset + representative dashboard/report routes with EXPLAIN capture on
  the disposable server.
