# Academics private feature candidate — December 25

Base Git revision: `85894bfd12f81857b917e1fb02fe9a69fb9a622c`. This cloud source candidate includes the previously privately tested Clerk outage, schema-lineage and demo-seed safeguards. No private code was pushed to the public repo or deployed.

## Admissions desk

Campus school admins, admins and principals with the existing students.manage permission can record an internal application, review, accept/reject/withdraw, edit only before approval, filter status and enroll an accepted application exactly once. The new student's school and role are server-controlled; the existing account provisioner generates an undisclosed random password. No external invitation or payment is sent; password setup remains the existing reset workflow, and course/class/fee assignment remains in the separate desks. Student email conflicts are detected case-insensitively without disclosing another school's account. School and application rows are locked for the operation, audit messages omit applicant contact information, and admission-linked student records cannot be hard-deleted through student administration. No application file upload or public collection endpoint is added.

## Asset register

Campus school admins and admins can register and update coded assets, filter in-service/maintenance/retired status, open a single maintenance request, record completion and retire assets after all work is closed. Asset codes are normalized and unique within a school; recorded histories prevent changing the asset code, retirement preserves history, and explicit request completion is idempotent. Audit records include the operation, not sensitive free text. Asset inventory is operational only: no finance/payment side effect.

## Evidence and release boundary

- Laravel SQLite: 121 tests, 1,140 assertions (five new admission and asset tests, 82 assertions), zero errors/failures/skips; 57 existing PHPUnit metadata deprecations.
- Actual Chromium synthetic UI: six new checks, application enroll and student link, asset maintenance/retirement, no JavaScript errors or external requests.
- Vite production build passed; Clerk entry remains a separate large bundle loaded only on opt-in pages.
- Fresh isolated extract: 39 SQLite migrations, 10,427 SHA256-verified runtime files, seven public HTTP routes returned 200. A separate full browser regression passed 11 roles, 160 dashboard links, eight public pages, three mobile checks and three actions. The fresh production-dependency archive excludes actual environment secrets, runtime records, attachments, development packages and historical demo seeders. Deployment still requires exact-site access, verified MySQL/MariaDB and backup restore upgrade rehearsal, valid Clerk provider configuration, owned DNS, SMTP and actual live dashboard testing. No production-readiness claim.
