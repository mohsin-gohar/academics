# Academics campus communication and notification assurance

## Verified issues and repairs

- The legacy root has a school closure/emergency notice workflow, but Laravel previously had an unscoped and unused `emergency_alerts` table. The additive migration adds nullable school/audience/creator/revocation metadata. Existing unassigned rows remain hidden; no guessed school mapping or default global broadcast.
- School admins and principals can publish confirmed in-app notices for their own campus and explicit all-campus / student / parent / staff audience. Effective and last-visible dates are mandatory (application timezone displayed). Future and expired notices are excluded from the active banner. Revocation immediately removes visibility on subsequent requests and keeps manager history and audit records. Exact repeat publishing is idempotent; no actual email/SMS/push, guaranteed emergency delivery, or automatic cancellation of classes is claimed.
- Existing personal notifications allowed a same-school user to mark another person's notification as read (missing recipient constraint), and the UI used GET links for POST routes, including a “Mark Unread” link that actually pointed to read. Now all list and state changes use both recipient and current school, with unassigned legacy tenant records hidden until reviewed; platform null-school notifications remain scoped to their individual platform recipient. POST/CSRF read, unread and read-all forms work, with read timestamps and pagination. No cross-tenant or other-recipient state change.

## Fresh candidate verification

Starting exact SHA: 68d8c71962db2482237527872fc95296523ba95c. Fresh local SQLite suite: **100 tests, 812 assertions**, zero failures/errors/skips; 57 historical PHPUnit metadata deprecations. Vite build, 191 PHP lint checks, route list and view cache pass.

Actual Chromium: four synthetic communication workflow checks pass (admin publishes a parent-only notice, parent sees banner/student does not, personal inbox read/unread/read-all without changing another user's inbox, revocation disappears in the existing parent session). Fresh general browser suite: 11 role accounts, 152 internal links, 8 public pages, 3 mobile checks and 3 existing actions pass. Both final suites had zero external requests or browser page errors. The first targeted browser harness run had an ambiguous form locator; corrected the harness to match the exact audience label and reran successfully on a new fixture.

No real school data, communications, production migration or deployment. MySQL/SMTP/legacy mapping/live/physical-device checks remain open. The separate legacy document schema has no safe Laravel-equivalent upload/release policy yet; do not import real documents or expose unscanned files without a reviewed private storage/scanner and retention design.
