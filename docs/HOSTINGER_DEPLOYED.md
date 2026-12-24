# Academics deployed to Hostinger

Live: https://sturdy-seashell-dragonfly-19.hostingersite.com/

Deployment was explicitly authorized for this domain. Airy and all other websites were untouched. Email delivery is disabled (`EMAIL_ENABLED=false`, `MAIL_MAILER=array`); the login page hides the recovery link and the recovery endpoint displays an unavailable notice without generating tokens or notifications. Email addresses remain account identifiers.

## Release and preservation

- Private application: `domains/sturdy-seashell-dragonfly-19.hostingersite.com/academics_release_20261220/laravel`.
- `public_html` now points to that release's public/ directory. No full application tree is exposed as the web root.
- Previous public root retained as `public_html_before_codex_20261220`; original private laravel_app remains intact. Existing application storage is shared to preserve uploads.
- Private file/database backup: `private-backups/codex-20261220-185900/` beneath this domain directory; file archive and SQL dump completed before database changes. Contents never printed or copied into Git. Database backup used transaction-safe mysqldump; PHP proc_open is disabled on this host, so backup execution used SSH shell tools.
- Existing APP_KEY and database configuration were preserved. Server-side comparison confirmed the key unchanged. No password resets, demo seeds, fresh/refresh commands or migration rollbacks ran.
- Live entry point previously served the root legacy PHP application. An isolated attempt to load its connection config returned its generic database-unavailable page; no credential values were exposed. The existing private Laravel installation had a working connection and 25 applied migrations, and its schema was inspected before the update.

## Database changes

Six reviewed forward migrations applied: academic modules; messaging/assignments; must_change_password/session version; reset token table; school-scoped student email uniqueness; payment request IDs. Before applying them, inspected actual table/column/index metadata, migration history and dry-run SQL.

The live database contained 99 NULL session versions. Fixed the migration locally to backfill NULL before applying NOT NULL; added a regression test. Existing numeric versions remain unchanged. Final server checks: 99 users remain, zero NULL versions, request_id column exists, zero pending migrations.

## Verification

- Production environment, APP_DEBUG=false, email disabled, original APP_KEY unchanged.
- Production config, route and Blade caches generated successfully.
- HTTPS: `/`, `/login`, `/forgot-password` return 200; authenticated `/dashboard` redirects unauthenticated callers with 302.
- Built CSS and JavaScript return 200; login references the local build.
- `/.env` and `/storage/logs/laravel.log` return 403; `/vendor/autoload.php` returns 404.
- Browser visibly renders “Sign In — Academics ERP” at the confirmed live domain without an email recovery link.
- Final local suite after deployment-specific changes: 225 tests, 838 assertions, zero failures, three live-ClamAV skips. New migration/email-off regressions: 2 tests, 8 assertions pass. Prior live-engine integration evidence and controlled signature limitations remain documented in PRODUCTION_HANDOFF.md.
- No production user was impersonated, no real payment/test student was created and no authenticated production CRUD/finance session was exercised. Existing credentials remain unchanged for the owner's login verification.

## Recovery and subsequent releases

Keep the private backup and previous public root. Recovery requires reviewing application/schema compatibility; do not automatically reverse the migrations. No destructive rollback has been executed. The prior Git deployment pointed at main/public_html; future Git deployments must be reviewed against this private-release layout to avoid overwriting the current release.

Source changes remain local/uncommitted. `.hostinger/site.json` records the confirmed target without passwords or keys. Temporary server inspection scripts and temporary database credential option files were removed after verification. The pre-existing Hostinger SSH identity was used; no new SSH access was added and the unused locally generated temporary key pair was removed.
