# LIVE_WEBSITE_REGRESSION_REPORT

**Live URL:** https://sturdy-seashell-dragonfly-19.hostingersite.com/
**Audit date:** 12 December 2026
**Method:** Re-open every publicly testable page after the source edits, re-run
syntax checks, and re-check console/network.

## 1. Automated checks executed

php -l public/index.php -> No syntax errors detected
php -l auth/reset_password.php -> No syntax errors detected
php -l laravel/routes/auth.php -> No syntax errors detected

## 2. Browser regression re-tests (public pages)

| # | Test | Expected | Actual | Status |
|---|------|----------|--------|--------|
| R1 | Open / | Home renders, title "Run Your School With Clarity - Academics ERP" | PASS | PASS |
| R2 | Open /schools | Directory renders, 4 school cards | PASS | PASS |
| R3 | Open /schools?q=Beaconcrest | 1 school card | PASS | PASS |
| R4 | Open /schools?q=zzqqxx | 0 cards (empty state) | PASS | PASS |
| R5 | Open /events | Upcoming events listed | PASS | PASS |
| R6 | Open /events?view=past | Past events listed | PASS | PASS |
| R7 | Open /login | Login form renders | PASS | PASS |
| R8 | Login with unknown credentials | Error alert shown, no session | PASS | PASS |
| R9 | Open /register | Registration page renders | PASS | PASS |
| R10 | Open /contact | Contact page + form render | PASS | PASS |
| R11 | Open /forgot-password | Password request page renders | PASS | PASS |
| R12 | Open /school/BCGS-LHR | School portal renders | PASS | PASS |
| R13 | Console errors on all re-tested pages | None | None | PASS |
| R14 | Failed network requests on all re-tested pages | None | None | PASS |

## 3. Not re-testable in this environment

- /login.php alias and /reset-password redirect (require deployment of the edited
  route file).
- /reset-password/badtoken -> 404 (not implemented; bug B3 remains open).
- Authenticated pages and role workspaces (no credentials).
- Responsive breakpoints (no viewport tooling).

## 4. Result

No regressions detected on the public surface. The source fixes are syntax-valid
and will take effect on the next deployment.
