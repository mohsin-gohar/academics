# Academics recovery rehearsal and production release gate

## Scope

This is an isolated SQLite recovery rehearsal, not a production backup system or an authorization to deploy. The legacy root PHP app and `laravel/` are separate runtimes with overlapping but incompatible schemas. Do not run Laravel migrations against a legacy or mixed database. Use a separately provisioned verified Laravel database, review the source-to-destination mapping on a private copy, reconcile counts, money, relationships and file ownership, and get authorization before switching the live document root.

## Disposable recovery rehearsal

Only synthetic, file-backed SQLite under local/testing/staging is supported. Never use a real student's records for this rehearsal. Generate a dedicated random 32-byte key (base64-prefixed) in a private configuration store independent of APP_KEY, not in Git, logs or chat. The configuration supports cached Laravel config. Use a separate SQLite test file that has been migrated and seeded with synthetic data.

```bash
php artisan academics:sqlite-backup qa-release --disposable
php artisan academics:sqlite-verify qa-release --disposable
php artisan academics:sqlite-restore qa-release qa-restore --disposable
```

The backup uses SQLite VACUUM INTO for a consistent snapshot and libsodium authenticated secretstream with a required final record. Rehearsal archives and restore files go only under `storage/app/private/academics-recovery` with restrictive permissions. Verification authenticates the entire stream and checks SQLite integrity plus Laravel schema markers. Restore publishes a new private file only; it cannot overwrite an existing file or change the configured database. Commands fail closed on production, non-SQLite, wrong key, corrupt/truncated archives and unsafe names. Clean up synthetic files after use. Temporary plaintext is restricted to the private directory during the process and removed on normal exit/failure; after an abrupt termination inspect and remove stale private .recovery-* files before another rehearsal. Do not expose this directory or sync it to shared storage. Never replace regular, tested production MySQL backups with this tool.

## Verified candidate evidence

- Exact starting Git revision: 30275d35ed284641818c8f9846b133b1b5c6a9ed.
- Fresh local PHP 8.4.27 SQLite suite: 93 tests, 641 assertions, 0 failures/errors/skips (57 historical PHPUnit metadata deprecations). Vite build, route list, view cache, and 148 PHP lint checks passed.
- Fresh migrated file-backed synthetic database: backup, authentication, restoration and content/count reconciliation for all 67 SQLite tables (includes SQLite internal sequence table; 66 application/framework tables), 78 rows including two students and one invoice. Existing-target retry refused. Regression suite checks multi-chunk payload exact bytes, permissions, wrong key and truncated archive, path refusal, production refusal and mixed-schema preflight.
- No real records, credentials, production files or live services touched. Prior browser acceptance at the starting revision is independent evidence, not a fresh browser run.

## Release acceptance still open

1. Real MySQL/MariaDB staging migrations, simultaneous financial transactions, encrypted database and private document backups, restoration/reconciliation on a new disposable database, and rollback rehearsal. SQLite does not establish these.
2. Legacy root-to-Laravel mapping and verified migration from a private authorized copy. Never overwrite live schema or run destructive migration commands.
3. Actual SMTP reset delivery; hosting configuration and exact-version build asset deployment; role/browser and responsive acceptance on approved staging, then live smoke tests only after authorization.
4. Before production use the primary deployment checklist, confirm all migration ledger entries, cookie settings, the built Vite manifest/assets, and protected storage. Preflight is a read-only diagnostic; it is not a replacement for actual deployment acceptance.
