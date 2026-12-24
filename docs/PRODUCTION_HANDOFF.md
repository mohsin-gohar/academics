# Academics — local production preparation

**Deployment subsequently authorized and completed: [HOSTINGER_DEPLOYED.md](HOSTINGER_DEPLOYED.md). The deferred-deployment statements below describe the earlier preparation stage.**

Scope agreed with owner: prepare locally now; live email testing is not required; deploy to Hostinger only on a later explicit instruction. Earlier reports' live-host/mail blockers are deferred deployment checks, not pending local permission requests.

## Prepared release

- Archive: `scratch/academics-production-review.zip`.
- Expanded package: `scratch/academics-production-review/laravel/`.
- Built from the current working tree, including preserved user edits. No commit, push or deployment was performed.
- Contains the locked production Composer installation (77 packages), compiled frontend assets, public/.htaccess and `2026_12_20_000001_add_payment_request_id.php`.
- Excludes .env, development tests, node_modules, private databases/logs and the legacy PHP application. Archive inspected for .htaccess/new migration inclusion and environment-file exclusion.
- `php scripts/deploy_manifest.php laravel --package-dir=scratch/academics-production-review --verify`: 6,526 files, PASS. Installed packages match the production lockfile and dev=false. Package Laravel boots at CLI; production platform requirements pass on local PHP 8.2.12.
- The new migration was marked Git intent-to-add so the Git-based manifest includes it; existing staged files were not changed. No commit was created.

## Verification

Prior evidence: SQLite and isolated MariaDB 10.4.32 each passed 223 tests/830 assertions (three live scanner skips); 126 browser checks passed including invoice/payment submission and widths 360,390,768,1366,1920. Local SMTP sink verified synthetic reset-email delivery. Composer/npm audits reported no advisories at the recorded checks.

The remaining scanner tests were then executed with a real portable ClamAV 1.4.3 daemon on 127.0.0.1:3310: **3 tests, 13 assertions, PASS**. This local daemon used a deliberately minimal EICAR-only test signature database. This verifies clean-file acceptance, EICAR rejection and scanner-unavailable rejection through the app. It does **not** verify current production antivirus definitions, coverage against other malware, or Hostinger scanner availability. The downloaded engine is a test fixture, not a recommended production installation or part of the release archive.

Final full SQLite suite with this live test daemon: **223 tests, 843 assertions, zero failures, zero skips**, exit 0. Test daemon is stopped after verification. Portable binaries, synthetic databases and signature data stay under protected scratch and are excluded from the production package.

## Later deployment — only when instructed

1. Confirm actual Hostinger account/domain, PHP/extensions and document root; inspect the existing live app and back up code/uploads/database. Review live schema and migration history before proposing any migration command. Legacy tables and Laravel migrations must be reconciled explicitly.
2. Put the application outside the public web root; expose only its public/ directory. If hPanel fixes public_html, adapt the public entry point to private paths after confirming the account directory layout. Never expose the full archive contents as public_html.
3. Supply a private production .env using the authoritative existing APP_KEY, reviewed Hostinger database settings, HTTPS APP_URL, APP_ENV=production, APP_DEBUG=false and secure session cookies. Do not regenerate an existing key, ship local credentials or cache an unconfigured environment.
4. Make storage and bootstrap/cache writable for the hosting user. Configure cache/session/queue/scheduler choices supported by that account. Email is deferred by owner; do not advertise live reset-email delivery until a provider is configured and tested.
5. If antivirus scanning is required, provision a supported engine with current production signatures and enable required scanning only after verifying connectivity. Test fixtures are not production definitions. Do not claim unscanned uploads were scanned.
6. Apply only reviewed forward changes after a restorable backup and staging rehearsal; never fresh/refresh/rollback/demo-seed the live database. Deploy code only with the matching new payment request_id column/constraint. Then build caches for the actual configured environment and smoke-test auth, tenant isolation, invoice/payment and private-file HTTP denial.

No live changes are authorized or performed by preparing this package. A locally verified package cannot establish the future host's configuration or database compatibility.
