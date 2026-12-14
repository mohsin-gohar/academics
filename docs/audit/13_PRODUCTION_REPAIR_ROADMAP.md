# 13 — Production Repair Roadmap

Ordered by risk ÷ effort. Each item lists the verifying test that must pass before it is considered done.

> **Repair status (Wave 1, branch `repair/wave-1`):** items 1–5 below are FIXED and verified — see `docs/repair/WAVE_1_REPAIR_REPORT.md`. Note: the user-approved Wave 1 scope replaced item 6 (payment lock, B7/S11) with the instructor tenant-check fix (Issue 4); **B7/S11 remains OUTSTANDING** and should be scheduled with Wave 2.

## Wave 1 — Production blockers (do first)

1. **Laravel password reset (B1/S3)** — ✅ FIXED. `must_change_password` migration added; broker's missing `password_reset_tokens` table created; reset controller hardened. Verified by `laravel/tests/Feature/Wave1SecurityHardeningTest.php` and the full Laravel suite (82/82).
2. **Webroot disclosure (B2/S2)** — ✅ FIXED. Debug `.txt` files removed; `.htaccess` blocks `*.txt` (robots.txt excepted); plaintext lab credentials scrubbed from docs/seed; CI guard step added to `deploy.yml`; credential rotation still recommended before internet-facing deploy.
3. **Push SSRF (B3/S1)** — ✅ FIXED. `push_validate_endpoint()` + `push_ip_is_public()` in `includes/push.php`; save and send paths validated, IP-pinned (`CURLOPT_RESOLVE`), redirects disabled, HTTPS-only; 40-test regression suite added to `tests/run_tests.php` (root suite 254/254).
4. **Session revocation (B4/S4)** — ✅ FIXED. `EnforceSession` compares session `session_version` to the fresh user; set at login/registration; bumped on password change. Old sessions verified rejected, new login verified unaffected.
5. **Cross-role attendance/assignment writes (B5/S5)** — ✅ FIXED. `Gate::authorize('attendance.manage')` / `'courses.manage'` enforced server-side in `Teacher/DashboardController`; negative tests added for six roles.
6. **Payment lock inside transaction (B7/S11)** — ⬜ NOT FIXED (not in approved Wave 1 scope). Move the invoice fetch + `lockForUpdate` inside `DB::transaction` in `FinanceDeskController::storePayment`; convert the bare-exception overpayment path to a validation error (B9).

## Wave 2 — Authorization & data correctness

7. **Instructor tenant guard (B6/S9)** — scoped lookup replaces the precedence-broken compare; scope `instructor_id` exists-rule per school; fix the malformed course-code unique rules (B8).
   *Verify:* same course code in two schools both succeed; update keeping own code succeeds; cross-school instructor_id → 403.
8. **Dashboard allowlist conflict (B11)** — align the four dashboard controller role checks with their `role.only` route lists.
   *Verify:* school_admin gets 200 on `/accountant`, `/library`, `/transport`, `/hr`.
9. **Library double-issue (B13)** — active-issue check (with lock) in `store`.
   *Verify:* issuing copy twice → second POST rejected.
10. **`students.email` school-scoping (B12)** — scope the `students.email` unique rule per school (keep `users.email` global).
    *Verify:* same email as two students in different schools succeeds.
11. **Login throttle by email+IP (B10)** — add IP component + per-IP limiter; generic lockout message.
    *Verify:* distributed-attempt test in `AuthTest`.
12. **Registration hardening (B14/S7)** — per-IP rate limit via `rate_limit_exceeded()` on school registration; email verification before `is_active=1` (or invite-only onboarding).
    *Verify:* 6 registrations/hour from one IP → blocked; unverified admin cannot log in.
13. **Remove web-exposed dev surfaces (B15/B16/R5)** — delete or CLI-gate `config/db_test.php`; delete `scratch/` probes from any deploy artifact.
    *Verify:* `php -S` + request → 404.

## Wave 3 — Platform completeness (choose scope deliberately)

14. **Super-admin management routes (STUB)** — school list/suspend/reactivate, subscription plan view, gated on `platform.manage`. Without this, tenant lifecycle is unmanageable and `School::isAccessible()` is dead policy.
15. **Grade/assessment write path** — even a minimal "teacher enters marks → parent sees grades" closes the largest visible fake-feature (parent grades page reads data nothing can create).
16. **Leave intake** — one endpoint for employees/parents to create leave requests (the approval side already exists).
17. **Task module decision** — implement HTTP surface or formally drop it from scope (it is the repo's namesake).
18. **Messaging staff inbox** — mirror the parent inbox for staff roles.

## Wave 4 — Pipeline & hosting

19. **Add Laravel CI job** — mirror the root job: lint, `composer validate`, PHPUnit (SQLite), migration run against MySQL service, then deploy.
20. **Resolve the deploy-target triangle** — Hostinger vs InfinityFree vs Vercel configs; keep exactly one; replace FTP secrets accordingly; add `composer install --no-dev` + `artisan migrate --force` + config/route/view cache to the deploy path for Laravel.
21. **Production env hygiene** — `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true` in the Hostinger env; `*.txt`/`scratch/` exclusions in the deploy excludes; document backup + rollback (Hostinger snapshots + git tag per release).
22. **PHPUnit deprecations (66)** — upgrade offending test patterns before the next PHPUnit major.
23. **Performance pass** — P1 (dashboard aggregate query), P2 (notifications pagination), then an `EXPLAIN` review of the finance-desk query at realistic row counts.

## Explicitly deferred (not defects)

- Global tenant scopes / `BelongsToSchool` trait (defense-in-depth; recommended when the next developer touches models).
- CSP rollout (requires inline-script migration).
- Parent-side conditional scoping hardening (B21) — unreachable today, cheap to fold into any parent-page work.

## Sequencing rule

Nothing from Wave 3 should start before Waves 1–2 are merged and their verifying tests green. Wave 4 items 19–20 can proceed in parallel with Wave 2 (pipeline work touches no application logic).
