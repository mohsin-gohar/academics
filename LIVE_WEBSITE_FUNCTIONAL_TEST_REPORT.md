# LIVE_WEBSITE_FUNCTIONAL_TEST_REPORT

**Live URL:** https://sturdy-seashell-dragonfly-19.hostingersite.com/
**Audit date:** 12 December 2026
**Browser used:** OpenCode in-app browser (Chromium)

## 1. How tests were run

- Navigation-based tests: open URL, read DOM (titles, headings, links, form fields,
  buttons, tables, console, network).
- Form tests that could not cause side effects were limited to client-side checks
  (required attributes, disabled states, option lists) and to negative submissions
  (invalid credentials, unknown search term, invalid reset token).
- No registration, login with real credentials, contact submission, password reset
  submission, payment, message send, or any destructive action was performed, because
  these would write to the production database/email.

## 2. Authentication flow tests

| # | Test | Expected | Actual | Severity | Status |
|---|------|----------|--------|----------|--------|
| A1 | GET /login | Login page renders with email/password/remember form | 200, "Sign In - Academics ERP", form present | - | PASS |
| A2 | Submit login form with empty fields | Browser validation message for required fields | Native validation blocked submission; no request sent | P3 | PASS (client-side) |
| A3 | Login with unknown email + wrong password | Error message, no session created | Page re-rendered with alert: "The provided credentials are incorrect or your account is inactive." | P2 (correct behavior) | PASS |
| A4 | "Forgot password?" link on login | Navigates to password request page | /forgot-password loaded | - | PASS |
| A5 | "Keep me signed in" checkbox | Present on login form (blade view) | Present (name="remember") | - | PASS |
| A6 | Password visibility toggle | Toggles input type | Button present; toggle JS not exercised | P3 | PASS (control present) |
| A7 | GET /register | Registration page renders | 200, "Register Your School - Academics ERP" | - | PASS |
| A8 | Submit registration form | Would create account | NOT TESTED (production DB write prohibited) | - | NOT TESTED |
| A9 | GET /forgot-password | Password request page renders | 200, "Forgot Password - Academics ERP" | - | PASS |
| A10 | Submit forgot-password form | Would send reset email | NOT TESTED (production email) | - | NOT TESTED |
| A11 | GET /reset-password/badtoken | Should not show reset form for invalid token | Showed "Set New Password" form (defect, NOT FIXED) | P2 | NOT FIXED |
| A12 | GET /reset-password | Should redirect to password request | 405 generic error (defect, FIXED in source) | P2 | FIXED (redirect added) |
| A13 | GET /logout | Logout (or redirect) | 405 Method Not Allowed | P2 | NOT FIXED (POST-only by design) |
| A14 | Logout via POST | Destroys session | NOT TESTED (no session) | - | NOT TESTED |
| A15 | Unauthorized access: GET /dashboard unauthenticated | Redirect to login | 302 to /login (Sign In page) | - | PASS |
| A16 | Unauthorized access: all role workspaces unauthenticated | Redirect to login | All 302 to /login | - | PASS |
| A17 | CSRF protection | Laravel forms must include CSRF token | @csrf in login/register blade forms; hidden csrf_token in legacy auth forms | - | PASS (source inspection) |
| A18 | Session expiration | Redirect to login after expiry | NOT TESTED (no session to expire) | - | NOT TESTED |

## 3. Public module functional tests (read-only)

| # | Module | Test | Expected | Actual | Status |
|---|--------|------|----------|--------|--------|
| M1 | Home / | Page load, title, headings, nav links | Renders "Run Your School With Clarity." + nav | PASS | PASS |
| M2 | Schools /schools | Search ?q=Beaconcrest | 1 school card | 1 card (Beaconcrest) | PASS |
| M3 | Schools /schools | Search ?q=zzqqxx | 0 cards / empty state | 0 cards | PASS |
| M4 | School portal /school/BCGS-LHR | Load portal | Title "<School> - Official Campus Portal", contact links | PASS | PASS |
| M5 | School portal /school/UNKNOWN | Unknown code | 404 | 404 | PASS |
| M6 | Events /events | Default view = upcoming | Future events listed | PASS | PASS |
| M7 | Events /events?view=past | Past events listed | Past events listed | PASS | PASS |
| M8 | Events /events?type=Exam&view=upcoming | Type filter applied | No JS errors | PASS | PASS |
| M9 | Contact /contact | Form fields present (name, email, school, subject, message) | 5 fields + submit | PASS | PASS |
| M10 | Contact submit | Would insert contact message | NOT TESTED (production DB) | - | NOT TESTED |

## 4. Role-by-role audit

No test account credentials are available in this environment. All role workspaces
redirect unauthenticated users to /login, which confirms the authentication gate but
not role-specific permissions. Role tests are therefore BLOCKED, not passed.

## 5. Backend module tests

All backend modules (Dashboard, Students, Teachers, Parents, Classes, Sections,
Subjects, Courses, Attendance, Timetable, Examinations, Grades, Results, Fees,
Payments, Expenses, Payroll, Leave, Messages, Notifications, Reports, Settings,
User management, Academic sessions, Library, Transport, Documents) are behind the
auth middleware. Without credentials they all redirect to /login. BLOCKED.

## 6. Record of untested (prohibited) actions

- Registration submission
- Login with real credentials
- Forgot password submission (real email)
- Password reset submission (real token)
- Contact form submission (real message row)
- Any CRUD action, payment, message send, attendance change
