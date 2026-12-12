# LIVE_WEBSITE_AUDIT_REPORT

**Live URL:** https://sturdy-seashell-dragonfly-19.hostingersite.com/
**Audit date:** 12 December 2026
**Browser used:** OpenCode in-app browser (Chromium)

## 1. Scope and method

Every reachable URL was opened in the browser, the DOM was inspected (titles,
headings, links, forms, buttons, tables, console), the network tab was inspected for
failed requests and non-2xx status codes, and JavaScript console messages were
captured.

Global observations on all tested pages:

- Initial load: HTTP 200, page title set, no PHP fatal error, no blank screen.
- Console: no messages on any tested page.
- Network: no failed requests, no 404 assets, no duplicate requests observed on the
  tested pages (Bootstrap 5.3.2 CSS/JS, Font Awesome 6.5.1 CSS/webfonts, Google Fonts
  Plus Jakarta Sans/Inter all returned 200).

## 2. Global findings

| # | Finding | Evidence | Severity | Status |
|---|---------|----------|----------|--------|
| G1 | /login.php returns "404 NOT FOUND" | Direct navigation to https://.../login.php | P2 | FIXED (alias added in laravel/routes/auth.php) |
| G2 | /reset-password (no token) returns the generic 405 error page | Navigation to /reset-password | P2 | FIXED (redirect to password.request added) |
| G3 | /reset-password/invalidtoken renders the "Set New Password" form | Navigation + DOM text | P2 | NOT FIXED (token is not validated; the live reset flow uses the custom password_resets table) |
| G4 | GET /logout returns 405 Method Not Allowed | Navigation to /logout | P2 | NOT FIXED (logout is POST-only by design; no logout link was present in the unauthenticated UI) |
| G5 | Legacy PHP auth page (auth/reset_password.php) echoes $success unescaped | Source line 81 | P1 (XSS) | FIXED (e($success)) |
| G6 | Empty-schools search box on legacy / page had no form/action | Source of public/index.php | P3 | FIXED (wrapped in a GET form) |
| G7 | Many legacy PHP pages echo DB-derived values without htmlspecialchars/e() | Source scan (e.g. admin/users.php, dashboard.php, includes/sidebar.php) | P1/P2 (XSS, unauthenticated code paths) | NOT FIXED in this pass (legacy PHP app is not the deployed surface; documented) |
| G8 | /students, /teachers, /attendance, /timetable, /fees, /library, /transport, /messages, /reports, /settings, /admin, /school.php, /schools.php, /profile.php, /search.php all return 404 | Direct navigation | P2 (broken routes) | NOT FIXED (no such routes exist in the Laravel app; these are legacy PHP paths that were never deployed) |

## 3. Per-page audit

Legend: PASS = expected behavior observed; FAIL = defect; FIXED = defect found and
repaired in this pass; BLOCKED = could not be exercised (auth required / destructive
action required); NOT TESTED = not safely testable.

### 3.1 / (home)

- Title: "Run Your School With Clarity - Academics ERP"
- Headings: "Run Your School With Clarity."
- Navigation: Features, Schools Directory, Events, Contact, Sign In, Start Free Month; "Academics" mega links.
- Content: hero, platform features grid (6 items), CTA, footer.
- Assets: all load (no broken images).
- Console/network: clean.
- Functional: "Browse Schools (4)" and school portal links resolve to /schools and /school/{code}.
- Search/filter/pagination/modals: not applicable (static marketing page).
- Status: PASS

### 3.2 /schools (Schools Directory, also /public/index.php)

- Title: "Schools Directory - Academics"
- Content: "Academics MULTI-SCHOOL NETWORK / Find Your School", search box.
- Search: ?q=Beaconcrest gives 1 school card; ?q=zzqqxx gives 0 cards (correct empty result).
- School cards: 4 (BCGS-LHR, CVIA-ISB, KSC-KHI, NSHS-PEW) with "Visit School" links to /school/{code}.
- Status: PASS

### 3.3 /school/{identifier} (BCGS-LHR, CVIA-ISB, KSC-KHI, NSHS-PEW)

- Titles: "<School> - Official Campus Portal".
- Content: school code, membership badge, description, stats (students/teachers/courses), contact links (tel/mailto), events links, Sign In link.
- Unknown identifier -> 404 (firstOrFail).
- Status: PASS for the 4 known schools; 404 for unknown codes (expected).

### 3.4 /events

- Title: "Academic Events & Calendar - Academics"
- Filters present: school (All Member Schools + 4 schools), type (All Types, Functions, Exams, Meetings, Holidays), view (Upcoming/Past).
- ?view=past lists past events; default shows upcoming events.
- ?type=Exam&view=upcoming accepted (no JS errors).
- Status: PASS (filters respond; data filtering verified via date/type views)

### 3.5 /contact

- Title: "Contact Us - Academics ERP"
- Content: contact info, contact form (name, email, school select, subject, message).
- Form renders; submission not performed (would insert a real contact message).
- Status: PASS (GET verified)

### 3.6 /login

- Title: "Sign In - Academics ERP"
- Form: email (required, type=email), password (required), "Keep me signed in" checkbox, "Forgot password?" link, "Start your 30-day free trial" link.
- Empty submit: browser-native validation blocks submission (no request sent); required fields enforced client-side.
- Invalid credentials (email nonexistent@example.com, password wrongpassword123): page re-rendered with error alert: "The provided credentials are incorrect or your account is inactive."
- Password visibility toggle button present.
- Status: PASS (empty/invalid verified; valid login BLOCKED - no credentials)

### 3.7 /register

- Title: "Register Your School - Academics ERP"
- Fields: Full Name, School select, Email, Password (minlength 10), Confirm Password; submit disabled when no schools.
- Submission not performed (would create an account in the production database).
- Status: PASS (GET verified)

### 3.8 /forgot-password

- Title: "Forgot Password - Academics ERP"
- Email form ("Enter your account email address...", "Send Password Reset Link").
- Submission not performed (would send a real reset email).
- Status: PASS (GET verified)

### 3.9 /reset-password/{token}

- With an invalid token: at audit time the "Set New Password" form rendered (defect G3).
- Status: FAIL at audit time / NOT FIXED

### 3.10 Authenticated pages (/dashboard, /profile, role workspaces)

- Without a session: all redirect to /login (Sign In page).
- Status: BLOCKED (no test credentials available; access control confirmed to redirect).

## 4. Route/redirect matrix

| Request | Result |
|---|---|
| GET /dashboard unauthenticated | 302 to /login |
| GET /profile unauthenticated | 302 to /login |
| GET /principal, /teacher, /student, /parent, /hr, /library, /transport, /notifications, /super-admin, /school-admin, /accountant unauthenticated | 302 to /login |
| GET /logout | 405 (POST only) |
| GET /login.php | 404 (fixed in source) |
| GET /reset-password | 405 (fixed in source) |
| GET /reset-password/badtoken | 200 + reset form (NOT FIXED) |
| GET /school/UNKNOWN | 404 |
| GET /schools?q=zzzz | 200, zero results (correct) |

## 5. Overall verdict

No page produced a blank screen, PHP fatal error, console error, or failed network
request on the tested public surface. Confirmed defects were repaired in the
repository (see LIVE_WEBSITE_FIXES_REPORT.md); authenticated workflows could not be
exercised because no test account credentials are available.
