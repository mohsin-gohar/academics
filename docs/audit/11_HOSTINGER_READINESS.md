# 11 — Hostinger Production Readiness

**Deploy-target reality check (confirmed from repo):** CI currently FTP-deploys the root app to **InfinityFree** on push to `main`. The audit brief says Hostinger. The repo also carries unused `vercel.json` + `Dockerfile.vercel` and a `Caddyfile` — three coexisting deployment stories, one wired. This mismatch must be resolved before any production deploy.

## Application A — Root PHP app on Hostinger shared hosting

| Requirement | Status | Evidence / note |
|---|---|---|
| PHP 8.2 | Verify plan | CI pins 8.2; app uses `^`-free plain PHP — confirm Hostinger PHP version selector offers 8.2+ |
| Extensions: pdo_mysql, mbstring, openssl, curl, json | Near-certain | Same set CI already uses; standard on Hostinger |
| MySQL / MariaDB | OK | MariaDB 10.x on Hostinger matches the dev MariaDB 10.4; migration chain proven clean + legacy-upgrade path proven in CI |
| Apache + `.htaccess` | OK, **critical** | The app **depends** on `.htaccess` (security blocks for `config/`, `includes/`, `scratch/`, `*.sql|*.log|*.md`). Hostinger honors `.htaccess` (AllowOverride on). The `*.txt` gap (S2) must be fixed in the file itself first |
| Document root | OK | App is root-relative (`index.php` at webroot) — deploy to `public_html/` directly |
| Composer | Not required | Zero composer dependencies in the root app |
| Node build | Not required | Static assets only |
| Sessions | OK | DB-backed session handler (no `session.save_path` dependence); shared-hosting friendly |
| Email (SMTP) | Needs credentials | Password-reset + contact use SMTP env vars; Hostinger provides SMTP accounts — **account-dependent, verify** |
| HTTPS | Needs account config | HSTS header already conditional on HTTPS arrival (`.htaccess:20-23`) — enable SSL + force HTTPS in hPanel |
| Cron (if used) | Verify | No scheduler found in the root app; nothing required today |
| Backups / rollback | **Missing** | No backup process documented anywhere; FTP deploy has no rollback. Use Hostinger daily backups + tag releases before deploy |

**Blockers for Application A:** fix S2 (webroot `*.txt` credential disclosure) and R3/R5 (config/scratch exposure) *before* first deploy — on Hostinger the `.htaccess` will be honored, but the files themselves should not exist in a production tree.

## Application B — Laravel ERP on Hostinger shared hosting

| Requirement | Status | Evidence / note |
|---|---|---|
| PHP 8.2 + Laravel 12 requirements | Verify plan | Laravel 12 needs PHP ≥8.2; extension list documented in `laravel/deployment/DEPLOYMENT_CHECKLIST.md` |
| Document root | Needs hPanel change | Must point to `laravel/public/` (or deploy the app so `public/` is the webroot). Checklist documents this |
| SSH + Composer | **Verify plan** | `vendor/` is gitignored; production install requires SSH + Composer on the server, or a build-and-upload artifact. On lower shared tiers SSH may be absent — decide: SSH deploy vs local `composer install --no-dev` + upload |
| `.env` handling | Ready | `.env.production` template exists with `APP_DEBUG=false`; `APP_KEY` must be generated; `.htaccess` (root) blocks `laravel/` internals and Laravel's own `public/.htaccess` handles rewrites |
| Storage permissions | Documented | `storage/` + `bootstrap/cache/` 775 per checklist |
| Migrations | Ready | `php artisan migrate --force` in checklist; tests prove schema on SQLite — **run once against MySQL before go-live** (SQLite/MySQL divergence, e.g. the payment-locking behavior, is exactly the class of bug that hides until MySQL) |
| Queue / Redis / Docker | Not required | No jobs, no Redis, no daemons — good fit for shared hosting |
| Scheduler (cron) | Not required today | `routes/console.php` is a framework stub; no scheduled work exists |
| Vite build assets | Verify | `public/build` manifest must be produced locally (`npm run build`) and uploaded if no Node on server |
| HTTPS + secure cookies | Needs config | Set `SESSION_SECURE_COOKIE=true` in production env (currently unset — L-series finding) |
| CI | **Missing entirely** | No workflow lints, tests, or deploys the Laravel app |

**Blockers for Application B:** every HIGH from `04` (broken reset, cross-role attendance access, session revocation), the payment lock placement (S11), and creating a CI job for it.

## Explicitly account-dependent (cannot be confirmed from the repo)

Hostinger plan tier (PHP version options, SSH availability, cron), MySQL credentials, SMTP account, domain/SSL setup, backup retention. Nothing in either app requires Redis, Docker, persistent workers, or custom daemons — the only genuinely plan-sensitive item is SSH/Composer for Laravel.
