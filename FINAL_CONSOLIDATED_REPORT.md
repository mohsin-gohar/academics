# Academics — Repository Verification Report

**Reviewed branch:** `repair/production-completion-2026`  
**Reviewed starting commit:** `bf437e79e73aa3badb65d418fef8145c9deb4562`  
**Review date:** 2026-12-01

## Executive verdict

**Not yet independently verified as production-ready.** The repository contains substantial implementation and automated tests, but the completion claim in the previous report was too strong. The browser smoke script had false-positive paths, its credentials did not match the deterministic CI fixtures, and this branch had no GitHub Actions status attached to the reported commit.

The smoke-test and CI wiring have now been corrected in follow-up commits. Those new changes still require a successful GitHub Actions run before they can be treated as verified.

## Repository and branch evidence

- Repository default branch: `main`.
- This repair branch is 304 commits ahead of `main` and 0 behind at the time of comparison.
- The separate `repair/enterprise-hardening-20261127` branch is not identical: it is 40 commits ahead and 5 commits behind this branch (the histories have diverged).
- The hardening branch is the head of PR #4. PR #4 is open and unmerged; its head is a different SHA. The two repair branches have diverged, so their changes must be reconciled deliberately rather than assuming either branch contains the other's complete work.
- No production merge, FTP deployment, or production database migration is evidenced by this report.

## Changes made during this verification

1. `tests/browser_smoke.php`
   - Uses the actual deterministic fixture accounts for super admin, school admin, teacher, student, and parent.
   - Uses the fixture student's own profile record for the student route check.
   - Reads its base URL from `ACADEMICS_BASE`, allowing CI to use the server's configured port.
   - Encodes login POST data with `http_build_query()`.
   - Requires a successful login redirect, session cookie, CSRF token, and successful HTTP responses; a failed role login now fails the test rather than being silently skipped while returning exit code 0.
   - Corrects its own description to say manual session-cookie extraction, not cookie-jar use.

2. `.github/workflows/deploy.yml`
   - Adds an authenticated five-role browser smoke step after the role-page smoke test.
   - The step uses the same local PHP server URL supplied through `ACADEMICS_BASE`.

## Verification evidence and limits

| Area | Evidence | Current conclusion |
|---|---|---|
| Automated application tests | Previous local report states 113/113 passed | Reported, not independently rerun in this review |
| PHP lint | Previous local report states clean | Reported, not independently rerun in this review |
| Authenticated browser smoke | Previous script reported four roles, but had false-positive login handling and fixture-account mismatches | Previous result is not reliable; corrected script is committed and awaits CI execution |
| CI on original commit `bf437e7` | No commit status or associated workflow run returned | Not verified on GitHub Actions |
| CI on follow-up commits | Workflow now includes the browser smoke test | Awaiting a run |
| Visual/browser viewport QA | No Playwright/Selenium run in this branch's latest report | Not verified |
| Super-admin QA | Fixture credentials are available and smoke coverage has been added | Awaiting CI execution |
| Separate `admin` role QA | No distinct deterministic admin fixture is currently defined | Not covered by the five-role smoke test |
| Tenant isolation | Existing automated tests and previous PR evidence | Needs confirmation against the final integrated branch and CI |
| SMTP delivery | No production mailbox credentials or delivery proof | Not verified |
| HTTPS/DNS/hosting | No live-host evidence | Not verified |
| FTP deployment | Workflow deploys only on a push to `main`; no successful deploy evidence supplied | Not verified |
| Production database migration | No backup, migration log, or production DB verification supplied | Not performed / not verified |

## Important scope distinction

An HTTP status-code smoke test is not a full browser UI test. A 200 response does not prove that the correct user's data was rendered, that all controls work, or that layouts are responsive. Likewise, a passing test suite on a local machine is not equivalent to a successful CI run against the exact branch head.

The previous report also described the test as using cURL cookie jars, but the checked-in implementation uses manually extracted session cookies. That wording has been corrected here. The new sitemap hardcodes `https://www.academics.app`; the production canonical hostname and DNS/HTTPS ownership have not been independently verified.

## Deployment gate

Do not label this branch production-ready until all of the following are evidenced on the final selected branch:

1. GitHub Actions passes on the exact final commit, including fresh and legacy database migrations, automated tests, PHP lint, role-page smoke tests, and the authenticated five-role smoke test.
2. The final selected branch incorporates or deliberately reconciles the five commits that are present only on the diverged hardening branch.
3. A real browser E2E run verifies critical workflows and responsive layouts.
4. Production environment variables and secrets are configured without committing credentials.
5. SMTP delivery is tested with a real mailbox.
6. A production database backup and restore procedure is proven before migrations.
7. Confirm that `https://www.academics.app` is the real canonical domain or replace it in `sitemap.xml`; then verify DNS, TLS, sitemap access, FTP deployment, and post-deploy health checks on the actual host.
8. A provisioned super-admin account is tested through a secure, documented bootstrap flow; no default password is exposed.

**Current status: code changes and test corrections are committed; final CI, branch reconciliation, and live production checks remain outstanding.**
