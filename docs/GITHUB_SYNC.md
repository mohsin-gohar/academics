# GitHub/local synchronization

Local source, tests, UI changes and audit/deployment documentation were checkpointed in cf4fa7b on repair/deep-audit-phase-1. Ignored .env files, private keys, SQL exports, deployment archives, dependencies and generated scratch/cache artifacts were excluded. The changed/untracked-file scan found no high-confidence secret patterns; the sample APP_KEY is blank.

Fetched origin and merged origin/fix/academics-hostinger-readiness (abcfd9a) into the current branch. origin/main has no commits missing from this branch. Other historical feature branches remain separate; this merge does not indiscriminately combine abandoned development histories.

Overlapping changes were reconciled around current tested behavior:

- Preserve school-scoped student emails, ownership checks, profile-only student/parent views and existing workflows. Student creation/update stays permission-gated. Incoming release tests now distinguish authorized scoped reads from forbidden management actions.
- Preserve numeric session versions and null-safe revocation, while retaining the incoming role/session pins and active-account recovery checks. Pins are scoped to the authenticated identity. A fresh-login test supplies the new role snapshot, and a separate regression verifies that an existing session is revoked when its role changes.
- Preserve payment request UUID idempotency and transaction locks; incorporate the incoming stronger invoice number entropy and integer minor-unit outstanding-balance comparison.
- Preserve current no-email deployment behavior and enumeration-safe status response while supporting the incoming recovery confirmation flash key. Keep the incoming token validation/no-store recovery page and input length bounds.
- Keep canonical December 15 reset-token migration; incoming duplicate December 20 migration checks table existence and does not drop a table owned by the canonical migration.
- Preserve read-only principal views, payroll actions, subjects, messaging, task/leave/grade workflows and school tenant guards. Retain the incoming ParentOnly middleware alias and other non-conflicting remote fixes.
- Keep the controller's stricter per-IP contact limit and validation feedback instead of layering an incompatible generic route throttle.
- Keep incoming read-only academics:preflight diagnostics, honoring intentionally disabled email. Incoming CI now builds the Vite assets before rendering/testing views.

This synchronization does not push to main, force-push, merge a PR or redeploy production. The merged current branch is the GitHub delivery target, avoiding the repository's legacy main/master deployment workflow.

Validation: 237 PHPUnit tests, 916 assertions, zero failures, three live ClamAV skips; 192 PHP files linted successfully; frontend build, 145-route inventory and Blade compilation passed.
