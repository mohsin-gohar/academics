# Academics Laravel browser acceptance — December 24, 2026

Actual local headless Chromium + Playwright with a fresh SQLite QA database and synthetic accounts. Baseline: 11 accounts signed in but one principal link returned 403 and 122 JavaScript errors (“tailwind is not defined”) when external CDNs were blocked. Mobile sidebar depended on external CSS. Fixed unauthorized link without weakening permission, built Bootstrap/Tailwind, icon fonts and fonts locally with Vite, removed unverified support address/hours, added parent navigation and keyboard/accessible sidebar controls. Latest Chromium verification used no external requests.

| Account | Dashboard | Internal link visits | Result |
|---|---|---:|---|
| super_admin | /super-admin | 10 | PASS |
| school_admin | /school-admin | 27 | PASS |
| admin | /school-admin | 27 | PASS |
| principal | /principal | 13 | PASS |
| accountant | /accountant | 8 | PASS |
| hr_manager | /hr | 7 | PASS |
| librarian | /library | 6 | PASS |
| transport_manager | /transport | 6 | PASS |
| teacher | /teacher | 6 | PASS |
| student | /student | 4 | PASS |
| parent | /parent | 12 | PASS |

Total: **126/126 link visits pass; 11/11 login accounts pass (10 dashboards plus admin alias)**. No JavaScript page errors, no external requests, no desktop overflow on visited pages. Eight public/guest routes return 200: /, /schools, /school/QA-A, /events, /contact, /register, /login, /forgot-password. Three 360px viewport role checks (school admin, student, parent): no horizontal overflow, sidebar opens/closes. Three actual selected actions pass: CSV download, student task completion without changing score, linked-parent 92.5% assessment visibility. Browser screenshots were visually inspected for school-admin desktop and mobile. No actual production login/data, emails or submissions. Not exhaustive button-by-button workflows, real phone/iOS browser or production testing.

Local PHP full suite: **91/91, 615 assertions, 57 historical metadata deprecations**, no failures/errors/skips. Local build, route listing, view cache and lint pass; npm audit zero vulnerabilities. UI production deployment must package built Vite assets. Browser QA scripts require intentional disposable QA database and separate output directory.

Still pending: real MySQL concurrency and migration/backup/restore, legacy-root compatibility, host deployment and real SMTP. Further workflow coverage required for detailed role actions, exam correction/cancellation, and institutional policies. Main/production untouched.
