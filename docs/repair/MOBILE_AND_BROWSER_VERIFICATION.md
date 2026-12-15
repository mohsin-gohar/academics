# Mobile and Browser Verification

**Date:** 2026-12-15
**Tool:** Playwright 1.65.2 driving headless Chromium (installed locally)
**Targets:** root app `http://127.0.0.1:8090`, Laravel ERP `http://127.0.0.1:8001`
(both on isolated MySQL, port 3307)

## Method

- Logged in through the real UI for each application (root: `schooladmin@sch001.com`;
  Laravel: `admin@beaconcrest.edu.pk`). Both logins succeeded.
- 23 pages per application area × 3 viewports = **69 page/viewport combinations**:
  - desktop 1440×900, tablet 768×1024, mobile 390×844.
  - root pages: `/`, `/contact.php`, `/public/index.php`, `/dashboard.php`,
    `/students/index.php`, `/tasks/index.php`, `/fees/invoices.php`,
    `/attendance/index.php`, `/grades/index.php`, `/messages/received.php`.
  - Laravel pages: `/`, `/schools`, `/contact`, `/dashboard`, `/school-admin`,
    `/student/students`, `/grades`, `/tasks`, `/messaging`, `/accountant/finance-desk`,
    `/hr/payroll`, `/library/issues`, `/transport/allocations`.
- Per combination: HTTP status, horizontal overflow
  (`scrollWidth - innerWidth`), brand text visibility, console errors, page errors and
  failed network requests.

## Results

### First run (before layout fixes)

| Metric | Result |
|---|---|
| Combinations checked | 69 |
| Pages with HTTP ≥ 400 | 0 |
| Console errors | 0 |
| Page errors | 0 |
| Failed network requests | 0 |
| Branding missing | 0 |
| **Horizontal overflow** | **2** |

| App | Page | Viewport | Overflow |
|---|---|---|---:|
| root | `/` | mobile 390 | 12 px |
| root | `/contact.php` | mobile 390 | 24 px |

### Root causes and fixes

| Severity | Page | Root cause | Fix |
|---|---|---|---|
| LOW | `/` | Bootstrap `g-5` rows use a 3 rem gutter (−24 px margins) while the container has 12 px padding → 12 px overflow at xs. | `index.php`: four rows changed from `g-5` to `g-3 g-lg-5` (desktop gutter preserved). |
| LOW | `/contact.php` | The public-nav link group (`d-flex gap-3`, 5 links) could not shrink or wrap at 390 px. | `contact.php`: added `flex-wrap justify-content-end`; `public-premium.css` mobile rules reduce nav link padding/gap. |

### Post-fix verification

- Targeted overflow check at 390 px: `/` and `/contact.php` both report
  `documentElement.scrollWidth = 390` (= viewport).
- Full re-run of all 69 combinations: **0 problems**, 0 console errors, 0 page errors,
  0 failed network requests, branding present everywhere.

## Accessibility probe

A DOM probe on 7 public pages at 390 px checked `lang`, image `alt`, form-field
accessible names, nameless buttons/links and duplicate IDs.

| Finding | Severity | Pages | Fix | Result |
|---|---|---|---|---|
| Contact/search inputs had no accessible name | LOW | root `/`, `/contact.php`, `/auth/login.php`, `/public/index.php` | Added `aria-label`; added `for`/`id` on login labels and `aria-label` on the password toggle | Re-probe: all pages OK |
| Icon-only nav/event links had no accessible name | LOW | `/public/index.php` | Added descriptive `aria-label` | Re-probe OK |
| Hidden honeypot flagged as unlabeled | INFO | Laravel `/contact` | Not a defect: `aria-hidden="true"`, `tabindex="-1"`, `d-none` | Excluded from the probe as intentionally hidden |

After fixes: **7/7 probed pages OK** (`lang` present, no unlabeled visible fields, no
nameless controls, no duplicate IDs).

## Limitations

- Chromium only (no Firefox/WebKit), headless, no real devices.
- Checks are programmatic (overflow, console, network, branding, a11y names); a
  pixel-level visual review was not performed.
- Authenticated Laravel pages were tested as `school_admin`; other roles were verified by
  HTTP crawl in the previous phase, not by the browser audit.
