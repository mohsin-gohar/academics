# Academic workflows repair, 24 December 2026

Verified Laravel candidate: 83 tests, 409 assertions, no failures, errors or skips; 57 historical PHPUnit metadata deprecations. PHP syntax, route list, Blade cache and Vite build all exited zero. SQLite synthetic fixtures only.

- School admin/principal enrollment UI and scoped writes; capacity enforced under course-row transaction, duplicate current enrollment is idempotent, closed history cannot be overwritten. Capacity zero is the existing unspecified-capacity convention; no new class-grade policy inferred.
- Teacher assigns non-graded completion tasks to enrolled students with active linked student accounts; teacher sees actual completion. Student can complete own tasks, timestamps persist on retry, no marks created. Same-school and student identity checks protect all operations.
- Student/linked parent record displays actual score and max score and individual normalized percentages (18.5/20 = 92.5%, real zero = 0%, missing = not graded); no unsupported weighting or average. Previously unscoped grade rows no longer leak unpublished examinations; only completed, published, same-school examination results are visible. Exam publishing UI remains to be built; historical grade points lack a documented conversion policy and are not used to fabricate exam scores.
- Regression fixtures cover foreign school and role attempts, capacity, close history, marks and parent linkage, unpublished result, and task completion.

Remaining: class/section membership, subject administration and controlled examination/result recording and publication; school/role provisioning, reports/export and browser QA, real MySQL concurrency and migration/restore, legacy app and deployment verification. No production data, live deploy, main merge or external messages.
