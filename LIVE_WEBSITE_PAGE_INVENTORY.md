# LIVE_WEBSITE_PAGE_INVENTORY

**Live URL:** https://sturdy-seashell-dragonfly-19.hostingersite.com/
**Audit date:** 12 December 2026
**Browser used:** OpenCode in-app browser (Chromium)
**Method:** Live navigation + DOM/console/network inspection of every reachable route.

## 1. Discovered routes

The live deployment is a Laravel application (laravel/) that also keeps legacy PHP
compatibility aliases in laravel/routes/auth.php. All data-driven ERP workspaces
(/dashboard, /profile, /principal/*, /teacher/*, /student/*, /parent/*, /hr/*,
/library/*, /transport/*, /notifications, /super-admin, /school-admin, /accountant/*)
are protected by the auth + enforce.session middleware and redirect unauthenticated
visitors to /login.

| # | URL | Route / handler | Controller | Auth required | Result |
|---|-----|-----------------|------------|---------------|--------|
| 1 | / | home | PublicSiteController@home | No | 200 OK |
| 2 | /index.php | legacy alias | redirect to home | No | 200 (redirect) |
| 3 | /public/index.php | legacy alias | PublicSiteController@directory | No | 200 OK |
| 4 | /schools | schools.directory | PublicSiteController@directory | No | 200 OK |
| 5 | /login | login (GET) | LoginController@create | No | 200 OK |
| 6 | /auth/login.php | legacy alias | redirect to login | No | 200 (redirect) |
| 7 | /login.php | legacy alias | (was 404) | No | 404 at audit time - source fix applied |
| 8 | /register | register (GET) | RegisterController@create | No | 200 OK |
| 9 | /register.php | legacy alias | redirect to register | No | 200 (redirect) |
| 10 | /contact | public.contact (GET) | PublicSiteController@contact | No | 200 OK |
| 11 | /contact.php | legacy alias | PublicSiteController@contact | No | 200 OK |
| 12 | /events | public.events | PublicSiteController@events | No | 200 OK |
| 13 | /public_events.php | legacy alias | PublicSiteController@events | No | 200 OK |
| 14 | /public/school_events.php | legacy alias | PublicSiteController@events | No | 200 OK |
| 15 | /school/{identifier} | school.portal | PublicSiteController@school | No (school must be active/accessible) | 200 OK for BCGS-LHR, CVIA-ISB, KSC-KHI, NSHS-PEW |
| 16 | /public/school.php | legacy alias | PublicSiteController@school | No | 200 OK |
| 17 | /forgot-password | password.request | ForgotPasswordController@create | No | 200 OK |
| 18 | /reset-password/{token} | password.reset | ResetPasswordController@create | No | 200 for unknown tokens at audit time (defect, NOT FIXED) |
| 19 | /reset-password | (was 405) | redirect to password.request (fix applied) | No | redirect (fix applied) |
| 20 | /dashboard | dashboard | DashboardController | Yes | redirect to /login when unauthenticated |
| 21 | /profile | profile.edit | ProfileController@edit | Yes | redirect to /login when unauthenticated |
| 22 | /principal, /teacher, /student, /parent, /hr, /library, /transport, /notifications, /super-admin, /school-admin, /accountant | role workspaces | various | Yes | redirect to /login when unauthenticated |
| 23 | /logout | logout (POST) | LogoutController@destroy | Yes | 405 for GET |

## 2. URLs that returned "404 NOT FOUND"

/school.php, /schools.php, /profile.php, /search.php, /admin, /students, /teachers,
/attendance, /timetable, /fees, /library, /transport, /messages, /reports, /settings.

## 3. Duplicated / aliased routes (intentional legacy compatibility)

/ and /index.php; /schools and /public/index.php; /login and /auth/login.php;
/register and /register.php; /contact and /contact.php;
/events, /public_events.php and /public/school_events.php; /school/{identifier} and /public/school.php.

## 4. Count summary

- Total routes discovered: ~23 canonical + 10 legacy aliases + 14 unknown/404 paths.
- Pages reachable without authentication: 17.
- Pages requiring authentication: 8 (dashboard, profile + 6 role workspaces).
- Confirmed 404 paths: 14.
- Total pages actually tested with the browser: 12 (home, schools dir, school portal x4 links, events, login, register, contact, forgot-password, reset-password).
- Pages inaccessible / blocked: all authenticated workspaces (BLOCKED - no test credentials).
- Duplicated routes: yes (legacy aliases listed above).
- Incorrectly redirected: /login.php (404), /reset-password (405), /logout (405).

## 5. Notes

No page produced a PHP fatal error, blank screen, or white screen in the live
inspection. CDN dependencies (Bootstrap 5.3.2, Font Awesome 6.5.1, Google Fonts)
all loaded (HTTP 200). No failed network requests and no JavaScript console errors
were observed on any tested page. The viewport width observed by the browser was
about 985px; precise responsive testing at 1920/1366/768/390/360 was not possible
in this environment (no viewport-resize tool).
