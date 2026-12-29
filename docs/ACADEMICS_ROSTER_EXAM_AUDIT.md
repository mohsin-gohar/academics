# Class roster and examination workflows — December 24, 2026

85 isolated SQLite tests passed, 472 assertions, no failures/errors/skips. Historical 57 PHPUnit metadata deprecations. PHP lint, routes, Blade cache, Vite build exited zero. No real student or production data.

- Additive class membership history, one current membership per student, school-scoped class and section checks, capacity guard and idempotent transfers. Old memberships preserved. Class/section deletion and reparenting blocked when history exists; student deletion blocked for existing academic and operational history.
- School-local subject creation and activation/deactivation; no deleting records.
- Scheduling snapshots currently active class members into pending result rows. New enrolments/transfers do not silently alter an existing examination's roster. Matching schedule retry is idempotent. Legacy examinations without roster snapshots are not edited through the new desk.
- Principal/school administrator can schedule and save measured draft marks or explicit absence; no entry before exam date, no above-max marks, never calculate rank or grade using an unapproved policy. School administrator alone publishes an entire completed roster under an exam row lock; drafts remain private, and published records cannot be edited through this desk. Students/linked parents see scoped schedule and publication but not private draft scores. Audited state changes. 
- Synthetic regression evidence: cross-school/role refusal, capacity, transfer history, no duplicate exam or roster mutation, withheld missing results, real zero, absent, no draft grade leak, publish, published immutability. 
- Remaining: cancellation/rescheduling and explicit correction workflow with historical audit; staff/student/parent onboarding and invitation lifecycle, reports/export, full browser acceptance, real MySQL migration/concurrency/restore, production deployment and legacy migration. No inferred institutional grading policy.

No production deployment or main merge. 
