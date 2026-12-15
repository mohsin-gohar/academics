# 18 — Backup and Disaster Recovery

## What exists

- `docs/production/BACKUP_AND_RECOVERY.md`: strategy table (separate backups for
  `edusphere_standalone` and `edusphere_erp`), retention policy, and a restoration checklist.
- `docs/production/HOSTINGER_DEPLOYMENT.md`: mentions Hostinger backups.
- No backup script, cron job, GitHub Action, or restore test exists in the repository.

## Verified problems

| Severity | Finding |
|---|---|
| MEDIUM | The documented backup commands are wrong: they use `mysqld ... > backup.sql` instead of `mysqldump ...` (lines 17 and 23 of the document). Following the guide would not produce a backup. |
| MEDIUM | No automated/verified backup exists. Documentation is not evidence of a backup. |
| MEDIUM | No restore has ever been tested in an isolated environment (per repository evidence). |
| LOW | No backup encryption or off-site storage procedure beyond "manual, off-site" text. |
| LOW | File backups: only prose ("storage/, config/"); no list of Laravel `storage/app` uploads, no `.env` escrow procedure. |

## Readiness matrix

| Item | Documented | Implemented | Verified |
|---|---|---|---|
| Database backup | Yes (incorrect command) | No | No |
| File backup | Partial | No | No |
| Configuration backup | Yes (manual `.env`) | No | No |
| Retention | Yes | No | No |
| Restore procedure | Yes | No | No |
| Rollback | Yes (deployment doc) | No | No |
| Recovery test | No | No | No |

## Recommended correction

1. Fix the commands: `mysqldump --single-transaction --routines --triggers -h … -P … -u … DB > backup.sql`.
2. Add a nightly cron script for both databases + `laravel/storage/app` + `.env` escrow.
3. Encrypt and copy off-site; define retention (30/7 days as documented).
4. Perform a restore into an isolated database and record the result in this document.

## Verdict

Backup and recovery readiness: **NOT READY (documented but not implemented; documented command is incorrect)**.
