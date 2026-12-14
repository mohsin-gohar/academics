# Project Completion Checkpoint

**Branch:** `repair/wave-1` @ `a78c6e1` (based on audit branch `audit/production-readiness` @ `3682769`)
**Phase:** 1 — Critical production repairs (Wave 1 committed; B7/S11 next)
**Last updated:** Wave 1 committed + checkpoint created

## Completed

- Full production audit (13 reports in `docs/audit/`) — verdict READY FOR REPAIR PHASE.
- Wave 1: all 6 production blockers fixed, tested, committed (`a78c6e1`).
  - Laravel password reset (migrations + controller), session_version enforcement,
    attendance/assignment gates, instructor tenant check (+B8 course-code uniques),
    webroot debug files/credential scrub + CI guard, push SSRF validation.
  - Laravel suite 82/82; root suite 254/254; concurrency 4/4; invite regression 55/55.
- Root-app regression uses disposable MariaDB @ 127.0.0.1:3307 (temp datadir, DB
  `edusphere_audit`, FIXTURE_DB_ALLOWLIST). XAMPP MySQL data dir corrupted — never touch.
- Laravel tests run on in-memory SQLite (phpunit.xml).

## Outstanding (roadmap order)

- Wave 1 leftover: B7/S11 payment lock inside transaction + B9 overpayment validation error (Laravel `FinanceDeskController::storePayment`).
- Wave 2: B11 dashboard allowlist, B13 library double-issue, B12 students.email scoping, B10 login throttle, B14/S7 registration hardening, B15/B16/R5 dev surfaces.
- Wave 3: 14 super-admin management routes, 15 grade write path, 16 leave intake, 17 task module decision, 18 staff inbox.
- Wave 4: 19 Laravel CI job, 20 deploy-target resolution + artisan migrate in deploy, 21 prod env hygiene, 22 PHPUnit deprecations, 23 performance pass (P1 dashboard aggregate, P2 notifications pagination, finance EXPLAIN).
- Deferred (not defects): global tenant scopes trait, CSP rollout, B21 parent conditional scoping.

## Next exact tasks

1. Phase 1: read `laravel/app/Http/Controllers/FinanceDeskController.php` storePayment; move invoice fetch + `lockForUpdate` inside `DB::transaction`; convert overpayment to validation error; add concurrency + overpayment tests.
2. Wave 2 items in listed order, each with focused tests.
3. Wave 3 items (owner scope decision already given by master directive: implement per roadmap).

## Recommended commands

- Root: `export APP_ENV=test DB_HOST=127.0.0.1 DB_PORT=3307 DB_USER=root DB_PASS=root DB_NAME=edusphere_audit DB_NAME_TEST=edusphere_audit FIXTURE_DB_ALLOWLIST=edusphere_audit && php tests/run_tests.php`
- Laravel: `cd laravel && php vendor/bin/phpunit`
- Boot test DB (if instance gone): see `docs/repair/WAVE_1_REPAIR_REPORT.md` verification section.

## Test status

- Laravel: 82 tests / 199 assertions, OK (80 pre-existing PHPUnit deprecations).
- Root: 254/254 pass (incl. 40 push-SSRF tests).

## Blockers

- None. Push/deploy still require owner approval.
