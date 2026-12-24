# Academics release checklist for Hostinger shared hosting

## Identify the active application

- [ ] Verify hPanel domain mapping, resolved document root and the active index.php bootstrap privately. Legacy bookmarks such as /login.php also exist in Laravel. A URL alone cannot identify the application.
- [ ] The repository's docs/HOSTINGER_DEPLOYED.md records an earlier Laravel release with public_html pointing to its public directory. Recheck before switching. Disable any conflicting automatic Git deployment.
- [ ] If legacy PHP is active, keep its release and database intact. Prepare Laravel separately. Map school IDs, user roles, credentials, students, invoice and payment totals, uploads and old URLs in a private staging copy. Reconcile counts and money per school. Freeze writes for the final delta. Switch only after sign-off and a recovery rehearsal.

## Build a private release

- [ ] Match web and CLI PHP 8.2+ on a supported patch. Check ctype, curl, DOM, fileinfo, filter, hash, mbstring, OpenSSL, PCRE, PDO MySQL, session, tokenizer, XML and any extensions required by the lockfile. Confirm InnoDB, utf8mb4 and rewrite support.
- [ ] Build in a clean, reviewed checkout under laravel/ with Node 20+, npm ci and npm run build. Include public/build and its manifest. Run composer audit --locked. From repository root verify the exact staged file set with php scripts/deploy_manifest.php laravel --package-dir=DIR --verify before adding private dependencies or configuration.
- [ ] In the private Laravel release run composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction and composer check-platform-reqs --no-dev. Preserve composer.lock. Exclude tests, scratch data, SQL exports, legacy code and local environment files.
- [ ] Point the domain or supported public_html symlink directly at the private release's public/ including .htaccess. If unavailable, place only public/ contents in public_html, adjust index.php maintenance, vendor and bootstrap paths to the private app and bind Laravel's public path to the same directory. Verify asset paths. Keep storage, vendor, app, database, logs, backups and configuration outside all web roots.
- [ ] Reuse the site's private .env and exact APP_KEY with owner-only access. Check APP_ENV=production, APP_DEBUG=false, HTTPS APP_URL, SESSION_SECURE_COOKIE=true, appropriate cookie domain, trusted proxies and persistent session/cache settings. Verify Hostinger's exact DB host, port, database and least-privilege user privately. Confirm FEE_CURRENCY (default PKR, labels only). Verify EMAIL_ENABLED and authenticated SMTP before offering recovery. Confirm the scan service is reachable before enabling mandatory ClamAV scanning. Never expose clamd publicly.
- [ ] Grant PHP write access only where needed in storage and bootstrap/cache. Preserve uploads and sessions across releases. Only link deliberately public assets. Keep student submissions private.

## Database and switch gates

- [ ] Take encrypted backups of database, uploads, configuration and previous release. Test restore separately. Compare the live schema and migrations ledger read-only against the release, including password_reset_tokens, users.session_version and the school/request unique key on payments. Stop on missing history, schema drift or unknown target. Never import legacy SQL into the Laravel database.
- [ ] Only after reconciliation, staging rehearsal, backup verification and explicit production authorization, apply individually reviewed forward-only pending changes under a controlled write freeze. Never refresh, reseed or roll back the production database.
- [ ] Build configuration, route and view caches in the release with the final environment. Verify HTTPS, private file denial, static assets, role dashboards, cross-school denial, session expiry, SMTP and upload policy on staging. Check the scheduler and queue requirements for this release before installing any cron task.
- [ ] Switch the web root atomically and monitor errors privately. If checks fail, stop writes and switch back only when the prior code supports the current schema. Otherwise keep maintenance mode and reconcile writes with the recovery owner before a forward repair or separately authorized restore.
