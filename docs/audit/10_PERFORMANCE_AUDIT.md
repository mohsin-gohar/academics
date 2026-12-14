# 10 — Performance & Scalability Audit

**Method:** static analysis with source evidence. No load tests or benchmarks were run; nothing below is a measurement.

## Evidence-backed hot spots

| ID | Severity | Where | Issue | Fix |
|---|---|---|---|---|
| P1 | MEDIUM | `laravel/app/Http/Controllers/Teacher/DashboardController.php:30-45` | Attendance dashboard issues 3 `Attendance::where(...)->count()` queries per student per course (~480 queries at 40 students × 4 courses). | One grouped aggregate: `Attendance::whereIn('student_id',…)->selectRaw('student_id,status,COUNT(*) c')->groupBy('student_id','status')`. |
| P2 | MEDIUM | `laravel/.../NotificationsController.php:17-27` | Unbounded `->get()` on the notifications index; grows without limit per user. | Paginate. |
| P3 | LOW | `laravel/.../FinanceDeskController.php:19-34` | Finance desk loads **all** open invoices with `student` + `payments` relations, unpaginated. Works at one school's scale; revisit at thousands of open invoices. | Paginate or scope to overdue only. |
| P4 | LOW | root `ajax/fetch_tasks.php` | Server-side pagination clamped 5–50 — good. No equivalent clamp audit done on every root list page. | Spot-check remaining list pages. |

## Verified sound

- Laravel index pages consistently use `->with()` eager loading (verified across student/class/expense/invoice/library/transport controllers) — no N+1 on list pages found besides P1.
- Tenant-scoped indexes exist on the hot filter columns (`school_id` on users/students/invoices/payments; composite `unique(school_id, student_number)` doubles as an index).
- Sessions: root app uses DB-backed sessions with locks (fine at shared-hosting scale); Laravel defaults to file/database — no Redis dependency anywhere, good for shared hosting.
- Queue is sync and no jobs exist — no worker needed at current scope.

## Scaling ceilings (design-level, no invention)

- **Search LIKE '%…%'** on class/course/student search (`ClassesController.php:24-26` and root equivalents) — fine at thousands of rows, a full scan at millions. Acceptable for the target scale; note for later FULLTEXT indexes.
- **Announcement fan-out** chunks recipient inserts (good), but creates one notification row per recipient per announcement — the notifications table will be the fastest-growing table; P2 compounds it.
- **No caching layer** is used in either app beyond opcache. Not a problem now; configuration/session caching and `config:cache`/`route:cache` (already in the Laravel deployment checklist) matter at Hostinger scale.
- **No pagination ceiling audit** was done on root-app list pages beyond the tasks endpoint.

## Explicitly not done

No query-time instrumentation, no `EXPLAIN` analysis, no load test. The claims above are structural, not empirical.
