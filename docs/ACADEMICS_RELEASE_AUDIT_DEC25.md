# Academics release candidate audit — 25 December

## What was checked

The starting revision for this final operations batch was d8c20a84b8dac3f56c58c50b0eba9f58c303a713, which already contained the verified multi-campus, finance, payroll, library, transport, exams, enrollment, recovery, attendance, timetable, leave, communications and staged Clerk work.

The complete pre-report candidate inventory covers 643 files (640 text, 3 binary) and 81,963 text lines, including legacy root and Laravel source, tests, configuration and documentation. Every tracked baseline file was compared to its exact Git blob; the baseline initially matched 637/637. A line-level automated scan recorded flags with exact line references, then targeted manual review checked critical authorization, SQL, finance and ERP paths. This is not a representation that every line received individual manual sign-off, and pattern scanning does not establish absence of security defects. The inventory and scan evidence accompany the release report.

The scan flagged one intentionally unimplemented legacy down-migration message (fails closed; manual restore required), four static raw query expressions (tenant-scoped or a fixed false predicate), four local CLI/test process calls (not HTTP input execution), and one payment-provider mention in a negative test rejecting online payments. No direct SQL request interpolation or literal secret matched the specified patterns; this is not a comprehensive secret or security certification.

## Final batch fixes

- HR department and designation setup: school-scoped create/edit/archive/reactivate, duplicate names and codes rejected, department/designation linkage validated; no destructive deletion. Employee profiles preserve existing assignments, allow explicit clearing, enforce same-campus active staff and unique employee number, refuse duplicate profile overwrite and invalid contract end dates, retain history when terminated; account access remains separately managed. Audit records and accessible forms included.
- Legacy root CLI test safety: DB-free invite/tenant/source regression no longer attempts to start the application's DB-backed session. Invalid test database configuration and non-test runner mode fail before connecting. Test DB bootstrap requires explicit allowlist and loopback and does not try fallback guessed passwords. CLI DB failures are nonzero. The separate legacy database-dependent suite was not executed against live or guessed databases.
- Laravel mixed-schema preflight regression uses its own SQLite fixture, not DDL on a MySQL test transaction (MySQL implicitly commits DDL). No-deploy Laravel QA workflow now also installs locked JS dependencies, builds assets and audits JS. No deployment workflow changed or triggered.
- Main README now separates the legacy PHP runtime from current Laravel candidate and removes an unsupported 100% test-coverage claim. Older audit reports remain historical.

## Verified evidence

- Laravel SQLite: 107/107 tests, 991 assertions, 0 failures/errors/skips, 57 historic metadata deprecations.
- Legacy DB-free regression: 55/55 checks; isolated test-target refusal and non-test runner refusal each exit 1. Full legacy DB-backed suite NOT TESTED.
- Actual Chromium: 11 role logins, 155 internal links, 8 public pages, 3 mobile checks and 3 existing actions passed. Separate four HR workflow checks passed: department/designation actual forms, employee assignment, archived catalog retaining history/explicit assignment clear, and employee termination retaining records. Both latest browser suites had zero external requests or JavaScript errors.
- Full PHP syntax inspection: 479 files, no syntax failures or stderr warnings. Laravel route list, Blade cache and Vite build pass (separate Clerk page chunk size warning); Composer/npm dependency audits zero advisories.
- No online payment integration, actual payment, email, real employee/student records, production database migration or live deployment.

## Release gate — not yet fully live

The code candidate is ready for isolated staging, not an unconditional commercial release. The required next gates are actual MySQL/MariaDB migration and concurrent finance tests; private backup and restore on a new database; legacy-to-Laravel mapping/reconciliation if the live site uses that schema; exact Hostinger slot, deployed revision/build asset provenance, SMTP and approved demo role tests; actual dedicated Clerk instance sign-in/MFA/identity-link/logout verification; user-controlled Academics DNS and origin TLS for Cloudflare, then production Clerk DNS; and safe verified rollback before any live switch.

Existing temporary Hostinger site responded with the Academics public homepage but hPanel access was not established. The dedicated Clerk development instance is configured restricted signup and MFA; its code-path tests use real signed synthetic JWTs and mocked provider API calls, not actual provider login. Keep the existing ERP login working until actual staging succeeds. Do not modify unrelated Cloudflare/Clerk projects or assume a provider-owned temporary hostname can host managed DNS.
