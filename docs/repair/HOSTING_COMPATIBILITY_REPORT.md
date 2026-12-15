# Hosting Compatibility Report

**Date:** 2026-12-15
**Scope:** root PHP application and Laravel ERP, evaluated for Hostinger/shared hosting
versus VPS-only requirements. No account was available; no deployment was performed.

## 1. Requirement matrix

| Requirement | Root PHP | Laravel ERP | Verified here | Shared hosting | VPS |
|---|---|---|---|---|---|
| PHP 8.2+ | Required | Required | ✅ 8.2.12 locally | Usually selectable | Yes |
| `pdo_mysql` | Required | Required | ✅ | Standard | Yes |
| `mbstring`, `openssl`, `curl`, `json`, `fileinfo` | Required | Required | ✅ | Standard | Yes |
| MySQL/MariaDB | Required | Required | ✅ isolated MySQL | Yes | Yes |
| Apache/LiteSpeed + `.htaccess` + `mod_rewrite` | Required | Required (public/.htaccess) | Config present, not executed | Usually yes (owner must confirm) | Yes |
| Separate document root for `laravel/public` | N/A | Required | ⚠️ hPanel setting | Possible on many plans; must confirm | Yes |
| Composer | Not required | Optional (vendor can ship in artifact) | ✅ local | SSH often unavailable | Yes |
| Node.js | Not required | Build-time only (assets can be built in CI) | ✅ local | Often unavailable | Yes |
| SSH/CLI | Optional (migrations via phpMyAdmin) | Optional (migrations via terminal/phpMyAdmin) | Not verified | Plan-dependent | Yes |
| Cron | Not required | Not required (no jobs/scheduler) | ✅ source review | N/A | N/A |
| Redis | Not used | Not used | ✅ | N/A | N/A |
| Queue workers | Not used | Not used | ✅ | N/A | N/A |
| Docker | Not required | Not required | ✅ | N/A | Optional |
| SSL certificate | Required | Required | ⚠️ owner enables | Free Let's Encrypt often available | Yes |
| Malware scanning | Not implemented | Not implemented (upload path) | ❌ ClamAV absent | Needs host support or external scan | Could install ClamAV |

## 2. Application separation

- Root deploy manifest: 194 files, excludes `laravel/` (verified, exit 0).
- Laravel deploy manifest: 242 files, only `laravel/` paths (verified, exit 0).
- Root FTP workflow excludes `**/laravel/**`; Laravel has its own artifact workflow
  (`.github/workflows/laravel-package.yml`, no upload).
- Both applications keep separate `.env`, sessions, auth and databases.

## 3. Frontend build

- `laravel/package-lock.json` now exists; `npm ci` and `npm run build` were executed
  successfully (Vite 6, 62 modules, manifest emitted).
- `laravel/public/build` is gitignored: assets must be built in CI and shipped in the
  Laravel artifact, or built on the host. Hostinger plans without Node require the artifact.
- `public/hot` is excluded from deployment (no dev hot-reload dependency).

## 4. Blockers for shared hosting

| Severity | Blocker | Evidence | Reason |
|---|---|---|---|
| HIGH (owner) | Document root must point to `laravel/public` | `docs/production/HOSTINGER_DEPLOYMENT.md`; Laravel `.htaccess` | If the host cannot set a document root, the Laravel app must live in a subdirectory with its own root or a VPS is required |
| MEDIUM (owner) | No verified Node on host | `public/build` gitignored | Build assets in CI and upload the artifact |
| MEDIUM (owner) | No verified SSH/Composer | composer.lock exists | Upload `vendor/` from the artifact if SSH is unavailable |
| MEDIUM (owner) | No ClamAV | upload path | Use an external scanner or disable uploads |
| LOW (owner) | Cron not needed | no jobs in `app/Jobs` | Nothing to schedule |

## 5. VPS-only items

None strictly required. A VPS becomes necessary only if the owner wants ClamAV,
custom PHP extensions, a non-Apache web server, always-on workers, or full control over
document roots. The current code runs on a standard PHP 8.2 + MySQL + Apache shared plan.

## 6. Conclusion

**Shared hosting (Hostinger) is technically compatible with conditions:** PHP 8.2+,
MySQL, `.htaccess`, document root control for `laravel/public`, prebuilt Vite assets and a
shipped `vendor/`. No Redis, queue, cron or Docker is required. Every hosting-specific row
still needs owner verification on the real plan; nothing is deployed.
