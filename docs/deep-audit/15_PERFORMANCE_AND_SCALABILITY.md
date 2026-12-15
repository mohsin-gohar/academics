# 15 — Performance and Scalability

## Code-level observations

| Area | Status | Evidence |
|---|---|---|
| Teacher dashboard N+1 | FIXED | Laravel `Teacher\DashboardController` uses grouped aggregate `selectRaw` over attendance instead of per-student queries (previous P1) |
| Notifications query size | FIXED (Laravel) | Paginated at 25 |
| Finance desk | UNBOUNDED | Laravel `FinanceDeskController::__invoke` loads all open invoices with `->get()` and eager-loaded payments/students; grows without limit |
| Root task list | PAGINATED | Server-side pagination and clamped LIMIT/OFFSET |
| Laravel student list | UNBOUNDED | `Student::...->get()` (full school roster) — acceptable for small schools, not for thousands |
| Library issue list | UNBOUNDED | `LibraryIssue::...->get()` |
| Indexes | PRESENT | `school_id` indexes and FKs in migrations; 159 constraint/index constructs |
| Full-text search | NOT IMPLEMENTED | `LIKE '%…%'` queries (leading wildcard cannot use an index) |
| Caching | MINIMAL | Laravel database cache; root has a DB-backed `TenantCache` for user metadata only |
| Queue | CONFIGURED, UNUSED | `QUEUE_CONNECTION=database`, no jobs |
| Scheduler | NOT USED | `routes/console.php` defines only the `inspire` command |
| Frontend assets | CDN + Vite | Vite build output is untracked; no bundle-size measurement was made |
| Image/font optimization | NOT MEASURED | Google Fonts and Font Awesome via CDN |
| Memory/API payload | NOT MEASURED | No profiling run |

## Core Web Vitals

**NOT MEASURED.** No browser/Lighthouse environment was available in this audit, so LCP,
INP, CLS and TTFB cannot be reported. No numbers are invented here.

## Scalability assessment (multi-school)

- Tenant-scoped queries with `school_id` indexes are the right foundation.
- The principal scaling risks are: unbounded list queries (finance, students, library),
  leading-wildcard search, no queueing for email/push (SMTP is sent synchronously in the
  root app), and one database for all tenants with no partitioning strategy.
- Sessions are database-backed in both apps; the root session handler uses MySQL
  `GET_LOCK` per session, which serializes concurrent requests of the same session but
  does not scale badly per se.
- No load test exists.

## Findings

| Severity | Finding |
|---|---|
| MEDIUM | Unbounded finance/student/library list queries (memory + latency grow with data). |
| MEDIUM | SMTP delivery is synchronous inside the request (root `sendAppEmail`); slow SMTP blocks page responses. |
| LOW | No full-text indexes for search. |
| LOW | No pagination/limits on several Laravel resource listings. |
| INFO | No Core Web Vitals evidence exists; performance claims in prior reports are unverified for the frontend. |

## Recommendation

Add pagination to finance/student/library listings, move email/push to queued jobs, add
full-text or prefix indexes for search, then measure with real data volumes.
