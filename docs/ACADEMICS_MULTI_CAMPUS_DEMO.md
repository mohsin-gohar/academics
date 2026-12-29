# Multi-campus customer demo: Academics ERP

## Setup for a school chain

1. Platform Super Admin creates or onboards each approved campus as a separate school. Each campus retains its own administrator, student records, subjects, fee records and access.
2. Open **School Groups & Branches**, create the school's group with a unique code, and link each approved school.
3. Select the authorized active school administrator and grant **group summary access**. That administrator sees linked campuses, accessible campuses and visible active student counts. Restricted campus counts are not included in a normal manager's total.
4. Campus staff continue their daily workflows in their own tenant. Summary access is not account switching, central finance, or general cross-campus record access.
5. Revoke the grant when responsibility changes. The old signed-in manager loses access on the next request.

## Verified browser acceptance

Starting source: 3bf40e9dde39ec25a4fa5c07ba4f2bf8a4f8a294. The follow-up adds the aggregate cards and tests.

Fresh disposable SQLite fixture with three fictional campuses and separate platform/admin A/admin B/admin C sessions. Actual Chromium exercised eight acceptance checks: group creation and two links via forms; no access before grant; A gets 1+2=3 active student aggregate and no C data; A/B ordinary student lists remain separate; direct other-campus editing denied; B/C ungranted overview denied; revocation immediately removes manager access; five persisted audit records and no remaining grant. All nine observed local CSS/JS/font requests were HTTP 200, no external requests or JavaScript errors. The screenshot is a synthetic demo, not a live customer deployment.

Fresh PHP suite: 94 tests, 647 assertions, zero failures/errors/skips (57 historic metadata deprecations). Vite build and changed PHP lint pass. Real MySQL concurrency, production SMTP, legacy migration, real-device and live deployment acceptance still open.

## Release bundle

Build from the exact release SHA via npm ci and npm run build, preserve the manifest and every emitted asset with the PHP release, and record SHA-256 digests. This test used a fresh checkout, installed locked dependencies, built assets locally and served the actual assets while blocking all external browser traffic; no claim of hosted package deployment. Use the main deployment checklist and review a clean isolated installation of the final deployment artifact before live changes.
