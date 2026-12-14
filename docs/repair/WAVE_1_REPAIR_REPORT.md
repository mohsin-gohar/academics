# Wave 1 Repair Report — Production Blockers

Branch: `repair/wave-1` (based on `audit/production-readiness` @ `3682769e2fb4c8b97019c50d1c10a31c80977ed0`)
Status: **All six Wave 1 issues implemented and verified.** No push, no deploy, no source files outside the repair scope were modified.

## Verification environment

- Local XAMPP MySQL data directory is corrupted (known from the audit) and was **not** touched.
- Root-app tests ran against a disposable MariaDB 10.4.32 instance initialized in a temp data directory, bound to `127.0.0.1:3307`, root/root, database `edusphere_audit` (fixture allowlist enforced by `FIXTURE_DB_ALLOWLIST`). The instance is discarded after the run.
- Laravel tests ran on in-memory SQLite per `phpunit.xml` (independent of MySQL).

---

## Issue 1 — Laravel password reset failure (HTTP 500)

**Root cause (two layers, both confirmed in source):**
1. `ResetPasswordController` writes `must_change_password`, but no migration ever created the column → SQL error on completed reset.
2. Discovered during repair: `config/auth.php` points the password broker at the standard `password_reset_tokens` table, while only a custom `password_resets` table existed → the broker failed before controller logic ran.

**Files changed**
- `laravel/database/migrations/2026_12_15_000001_add_must_change_password_and_session_version_default_to_users_table.php` (new) — adds `must_change_password` (boolean, default false), makes `session_version` non-null default `'0'`, backfills existing NULLs; `down()` reverses. Safe on fresh and existing databases.
- `laravel/database/migrations/2026_12_15_000002_create_password_reset_tokens_table.php` (new) — standard Laravel schema (email PK, token, created_at). Additive; existing-database safe.
- `laravel/app/Http/Controllers/Auth/ResetPasswordController.php` — sets `must_change_password => false` and performs an explicit NULL-safe `session_version` bump in `forceFill`.

**Tests** (`laravel/tests/Feature/Wave1SecurityHardeningTest.php`): reset completes without 500; login with the new password succeeds afterwards.

**Migration instructions:** `php artisan migrate` — both migrations are additive; no data loss paths.

---

## Issue 2 — `session_version` never enforced

**Root cause:** `session_version` was written to users but never compared to the session; stale sessions survived password resets.

**Solution:** server-side enforcement in `EnforceSession` middleware — after the role check, the session's stored `session_version` is compared against the fresh user record; a mismatch logs the user out and invalidates the session. Sessions with no stored version are grandfathered exactly once (initialized to the current version) so an upgrade does not lock out all active users. `LoginController` and `RegisterController` store the version after session regeneration; `ProfileController` bumps it on password change and refreshes the current session so the acting session survives. `User` model casts `must_change_password` to boolean.

**Files changed**
- `laravel/app/Http/Middleware/EnforceSession.php`
- `laravel/app/Http/Controllers/Auth/LoginController.php`
- `laravel/app/Http/Controllers/Auth/RegisterController.php`
- `laravel/app/Http/Controllers/ProfileController.php`
- `laravel/app/Models/User.php`

**Tests:** old session rejected after reset (redirect to login); new login not evicted; pre-version sessions grandfathered (teacher dashboard still reachable).

---

## Issue 3 — Attendance and assignment endpoints open to all staff

**Root cause:** `Teacher/DashboardController` relied on role middleware only; every staff role passed. The RBAC matrix in `AppServiceProvider` already defines the correct gates.

**Solution:** `Gate::authorize('attendance.manage')` on `takeAttendance`; `Gate::authorize('courses.manage')` on `assignmentCreate` and `assignmentSubmit`. Server-side; read vs write remain governed by the existing gate definitions (no permissions were broadened).

**Files changed**
- `laravel/app/Http/Controllers/Teacher/DashboardController.php`

**Tests:** 403 for accountant, hr_manager, librarian, transport_manager, parent, student on both endpoints; positive cases for teacher and principal (attendance) and teacher (assignment creation).

---

## Issue 4 — Instructor tenant check operator-precedence bug

**Root cause:** unparenthesized `where('school_id', ...)->orWhere('id', ...)`-style condition in `Teacher/CoursesController` allowed a school match to be bypassed. Additionally, both `course_code` uniqueness string rules were malformed (`unique:courses,course_code,NULL,school_id,...`) — audit finding B8 — causing 500s on instructor validation, which blocked the Issue 4 tests.

**Solution:** both store and update blocks now resolve instructors with a strictly scoped `User::where('school_id', $schoolId)->where('id', $instructorId)->first()` + 403 on miss; `instructor_id` validation uses school-scoped `Rule::exists`; both uniqueness rules rebuilt with `Rule::unique('courses','course_code')->where(school_id)` (`->ignore($course->id)` on update).

**Files changed**
- `laravel/app/Http/Controllers/Teacher/CoursesController.php`

**Tests:** cross-school instructor rejected; same-school instructor accepted; nonexistent instructor rejected.

---

## Issue 5 — Exposed debug output and seeded credentials

**Root cause:** three captured test/debug `.txt` files were tracked in the webroot; `.htaccess` FilesMatch did not block all `.txt`; plaintext lab passwords were printed in docs and seed comments.

**Solution**
- `git rm` of `full_test_output.txt`, `test_pages_output.txt`, `test_suite_output.txt` (staged in this branch).
- Root `.htaccess` FilesMatch now blocks `*.txt` with an exception for `robots.txt` (regex verified via PHP `preg_match`: blocks `full_test_output.txt`, allows `robots.txt`).
- `.gitignore` gained the three `*_test_output.txt` patterns and `config/db_test.php`.
- Plaintext lab credentials scrubbed from `README.md`, `PROJECT_FEATURES.md`, `PROJECT_PROMPT.md`, `database/seed.sql`, `AUDIT_COMPLETE_REPORT.md` (replaced with non-secret references; no passwords printed here).
- `.github/workflows/deploy.yml` gained a "Guard against sensitive artifacts" CI step (fails if the txt files are re-tracked or plaintext creds appear in `*.md`/`*.sql` outside `docs/`) and the three files were added to the FTP deploy excludes. Both guard simulations were executed and passed.

**Rotation recommendation:** the seeded bcrypt hashes were historically public in `seed.sql`; regenerate the seed hashes before any internet-facing deployment. No production credentials were changed.

---

## Issue 6 — Push subscription blind SSRF

**Root cause:** `push_save_subscription` accepted any endpoint URL and `push_send_to_school` curled it — no scheme, host, or address validation.

**Solution** (`includes/push.php`)
- `push_ip_is_public()`: rejects loopback, private, link-local, CGNAT (100.64/10), benchmarking (198.18/15), this-network (0/8), multicast, reserved ranges, documentation ranges, and IPv4-mapped IPv6 (recursing on the embedded address).
- `push_validate_endpoint()`: https-only, no credentials, port 443 only, no localhost/bare-host names; literal IPs validated directly; hostnames resolved (A + AAAA) with **every** address required public (no mixed-record bypass); returns the first validated IP for pinning.
- Save path rejects invalid endpoints (logged, nothing stored).
- Send path re-validates each stored endpoint at dispatch time, pins the connection with `CURLOPT_RESOLVE` (closing the validation→request DNS-rebinding window), disables redirects (`CURLOPT_FOLLOWLOCATION => false`, `CURLOPT_REDIR_PROTOCOLS => 0`), restricts `CURLOPT_PROTOCOLS` to HTTPS, and purges stored subscriptions that no longer validate.

**Tests** (`tests/PushSecurityTest.php`, registered as suite "Push subscription SSRF guards" in `tests/run_tests.php` — 40 tests): 12 policy rejections (http, ftp, javascript, credentials, wrong port, localhost, dotless host, malformed, over-length), 13 private IPv4 rejections (incl. `169.254.169.254`), 8 private IPv6 rejections (incl. `::ffff:` mapped), 2 public literal-IP acceptances, DNS-dependent public-host acceptance (gracefully skipped offline), and 4 DB-backed `push_save_subscription` integration cases (3 rejects verified absent from the table, 1 public accept verified present, cleaned up after). No outbound requests are made by the negative cases.

During verification, one validator ordering bug was caught and fixed: PHP's `parse_url` returns bracketed IPv6 hosts, so bracket-stripping and the literal-IP check had to precede the dotted-FQDN policy check.

---

## Test execution record (actual runs)

| Command | Result |
|---|---|
| `php -l` on all 10 changed Laravel files + `includes/push.php` + `tests/PushSecurityTest.php` + `tests/run_tests.php` | 0 errors |
| `php vendor/bin/phpunit tests/Feature/Wave1SecurityHardeningTest.php` (in `laravel/`) | 14 tests, 63 assertions, OK |
| `php vendor/bin/phpunit` (full Laravel suite) | **82 tests, 199 assertions, OK** (80 pre-existing PHPUnit deprecations, unchanged) |
| `APP_ENV=test … php database/migrate.php up` (disposable MariaDB 10.4.32 @ 127.0.0.1:3307, DB `edusphere_audit`) | 17/17 migrations applied |
| `php tests/run_tests.php` (same DB) | **254/254 pass** (214 pre-existing + 40 new SSRF tests) |
| `php tests/concurrency_payment_test.php` | 4/4 pass |
| `php tests/security_invite_regression.php` | 55/55 pass |
| `.htaccess` FilesMatch regex via PHP `preg_match` | blocks `full_test_output.txt`, allows `robots.txt` |
| CI guard simulations (txt re-track; cred scan) | both fail correctly / pass cleanly as designed |

## Remaining risks / notes

- **Roadmap item B7/S11 (payment `lockForUpdate` inside transaction, `FinanceDeskController::storePayment`) was NOT part of the six-issue Wave 1 scope and remains outstanding** — schedule it with Wave 2.
- Seeded bcrypt hashes were historically exposed; regenerate `database/seed.sql` hashes before internet-facing deploy (recommendation only; not changed).
- The two new Laravel migrations are additive and safe for fresh and existing databases; run `php artisan migrate` on deploy.
- Root-suite total grew from 214 to 254 because the SSRF suite is now part of `run_tests.php`.
- If the browser pushes against non-FQDN or http push services, those endpoints will now be rejected by design.

**Wave 1 verified: YES.** Awaiting review before any Wave 2 work, commit, or push.
