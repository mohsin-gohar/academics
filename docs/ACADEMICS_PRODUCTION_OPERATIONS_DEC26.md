# Academics production operations verification — December 26, 2026

## Verified on isolated Hostinger staging (previous bridge candidate)

- PHP CLI 8.3.38 with PDO MySQL; MariaDB 12.3.4.
- All 40 migration PHP files ran, 72 tables created, zero pending. The earlier 41-migration count was incorrect.
- Five CLI HTTP-kernel routes returned 200 (`/`, `/schools`, `/events`, `/login`, `/up`). This was not a public deployment or an authenticated production browser test.
- The 127-test MariaDB run returned 16 connection errors and one SQLite-only recovery failure. All 16 connection-error cases passed in fresh focused runs, yielding 126 distinct successful tests across runs. The SQLite-only encrypted recovery helper correctly failed closed on a host without sodium or hard-link support. A single all-green hosted suite is not established.
- The historical migration bridge passed on a separate prefixed invented-record fixture, including receipt UUID/decimal preservation, campus-scoped student numbers, repeat execution, forward-only rollback guard and fixture cleanup. No real backup or school records were used. Production migration and rollback are not verified.

## New private operations patch

- The production preflight rejects non-delivery mail transports, including named aliases, nested failover/round-robin log or array destinations, missing transports, and circular definitions. This structural check never sends mail or reveals credentials. A controlled mailbox receipt and password recovery/sign-in remain required for deployment.
- The preflight also checks the configured database queue's table on the reviewed default database, and refuses an unreviewed separate queue database. Current code has no application background jobs requiring a permanently running worker; enabling one on hosting is a separate operational decision.
- Laravel's scheduler now registers one hourly, overlap-protected native job, `auth:clear-resets`, for expired password-reset tokens only. It never prunes school, student, financial, or audit records. A test proves that a fresh token is preserved. The cron entry must point to the reviewed active application only after an authorized release; no live cron is modified by this patch.
- Local full suite passed 132 tests / 1,220 assertions on SQLite, including five new tests. The code-only patch was checksum-verified and applied to the private synthetic Hostinger test copy; all five focused tests passed (25 assertions) on PHP 8.3.38 with disposable in-memory SQLite. The hourly schedule was visible in `schedule:list`. The previous live public-root symlink remained unchanged. This new patch was not tested against production data or live SMTP.

## Remaining release conditions

The temporary Hostinger hostname is not an owned Cloudflare DNS zone. The separate Academics Clerk development instance has restricted signup plus authenticator/backup-code MFA, but no verified production domain or secure provider connection. Do not reuse credentials or DNS from another project. Actual production upgrade remains untested because the owner declined upload of the private production backup; do not transfer that backup or infer that synthetic testing verifies an existing production schema. Actual SMTP inbox receipt, production cron/worker execution, Clerk/Cloudflare configuration and authenticated live smoke tests remain separate gates.
