# Branch Comparison — Phase 0

**Date**: 2026-12-06
**Compared refs**: `origin/repair/production-completion-2026` (`dcbe0b5`) vs `origin/repair/enterprise-hardening-20261127` (`82b11a1`)
**Merge base**: `e86bad8d593c49f5ef63d1e7f5dcc2bc94ee902d`

`git log --oneline --left-right <A>...<B>` count confirmed: **7 commits unique to production-completion** and **40 commits unique to enterprise-hardening**, exactly matching the counts supplied in the owner's prompt pack.

---

## 1. Commits Unique to `repair/production-completion-2026` (7)

| # | SHA | Subject |
|---|-----|---------|
| 1 | `dcbe0b5` | Document CSP and canonical sitemap domain verification gaps |
| 2 | `264d5aa` | Correct completion report to reflect verified scope and remaining release gates |
| 3 | `20b5d72` | Run authenticated role smoke tests in GitHub Actions |
| 4 | `dd02511` | Make browser smoke tests fail honestly and use real CI fixture roles |
| 5 | `ac533e3` | audit verification: add project discovery docs, expense schema inspection, seed safety test, and test suite outputs |
| 6 | `a5cbb30` | Fix: add CSP header, create sitemap.xml, fix browser_smoke.php infra bugs, commit final report; all smoke tests pass for 4 roles |
| 7 | `bf437e7` | Fix: add CSP header, create sitemap.xml, fix browser_smoke.php infrastructure bugs (COOKIEJAR→manual cookies, session regen capture, logout POST, permission expectations); all smoke tests pass for 4 roles |

**Theme**: CI/browser-smoke honesty, CSP header, sitemap, audit documentation. Note that despite these commits, the branch head CI is red at the five-role smoke step.

---

## 2. Commits Unique to `repair/enterprise-hardening-20261127` (40)

| # | SHA | Subject |
|---|-----|---------|
| 1 | `82b11a1` | Serialize rate-limit checks to close concurrent bypass |
| 2 | `0f1ecbc` | Harden rate limiting against concurrent requests and DB errors |
| 3 | `929336c` | test(users): cover parent-student deletion protection |
| 4 | `33871cd` | fix(users): preserve parent-student links on account deletion |
| 5 | `cca534e` | fix(students): handle linked-account update failures safely |
| 6 | `58b819d` | test(users): assert cascade-only foreign-key protection |
| 7 | `955d9a4` | fix(users): only block destructive cascade relationships |
| 8 | `568588c` | test(users): guard deletion against cascading foreign-key loss |
| 9 | `16b7f6b` | fix(users): prevent cascading deletion of linked school records |
| 10 | `1d9dc85` | test(students): cover withdrawn lifecycle status |
| 11 | `e74bc25` | fix(students): allow withdrawn status in student records |
| 12 | `e8c9a77` | fix(deploy): include protected migration runner and versioned migrations |
| 13 | `e133910` | test(auth): cover student and teacher session revocation |
| 14 | `9c0b3a7` | fix(auth): revoke student sessions when account status changes |
| 15 | `f5a816a` | fix(auth): revoke teacher sessions when account status changes |
| 16 | `af89bf9` | fix(test): avoid variable interpolation in regression assertion |
| 17 | `28df7da` | test(auth): cover session revocation in account edit flow |
| 18 | `45b226a` | fix(auth): revoke sessions when editing account activation |
| 19 | `2c3844d` | docs(deploy): document all current migrations accurately |
| 20 | `89f4139` | fix(db): keep applied initial migration immutable |
| 21 | `b56399e` | chore: remove obsolete database diagnostic script |
| 22 | `aaad545` | chore: remove obsolete database diagnostic script |
| 23 | `7e9f6cf` | chore: remove obsolete database diagnostic script |
| 24 | `f382fa8` | test(auth): cover session revocation on account status changes |
| 25 | `36c227f` | fix(auth): revoke sessions when user status changes |
| 26 | `7eef7ab` | chore(security): remove unsafe ad-hoc database scripts |
| 27 | `7cfaec3` | chore(security): remove unsafe ad-hoc database scripts |
| 28 | `f5ea0d4` | chore(security): remove unsafe ad-hoc database scripts |
| 29 | `a814282` | test(auth): cover fail-closed session validation |
| 30 | `2cf744e` | fix(auth): fail closed when live session cannot be validated |
| 31 | `dbc217a` | ci: move checkout action off deprecated Node 20 runtime |
| 32 | `6776713` | fix: expense form page rejected GET with 405 |
| 33 | `ff6ef58` | fix: portable migrations, broken expense approval, and deploy hardening |
| 34 | `52e5bc4` | test: do not treat the search box text as a tenant leak |
| 35 | `3e2de9b` | fix: restore platform user admin and search callable |
| 36 | `00b3ff6` | fix: stop cross-school operational reads and writes |
| 37 | `b1817c9` | test: run payment attempts in two processes |
| 38 | `8a8b8f9` | fix: keep school data inside the signed-in school |
| 39 | `fcd9390` | fix: force the legacy localhost admin to change password |
| 40 | `301087b` | fix: stop exposing new-account passwords and tighten live sessions |

**Theme**: Tenant isolation, session revocation, rate limiting, cascade-safe deletion, migration portability, deploy hardening, security regression tests.

---

## 3. Merge Conflict Dry-Run

```
git merge-tree --write-tree dcbe0b5 82b11a1
→ tree 85df501fb66b73d8774c72f838894820ef0c1b55
→ CONFLICT (content): Merge conflict in .github/workflows/deploy.yml
```

**Exactly one conflicting file**: `.github/workflows/deploy.yml`. All other changes across the 47 unique commits merge cleanly.

The contradiction to resolve in that file:
- production-completion side adds authenticated role smoke tests to CI (`20b5d72`) and restricts FTP deploy to pushes on main.
- hardening side upgrades `actions/checkout@v5` (`dbc217a`) and includes the protected migration runner + versioned migrations in deploy (`e8c9a77`).

Both must be preserved: keep the quality-check job with the five-role smoke step, keep deploy restricted to main pushes, use `actions/checkout@v5`, and keep the protected migration artifacts.

---

## 4. Security Improvements Available Only on PR #4

- Parent leave lists join `parent_student.student_id` → `students.user_id` (fixes the student-id-vs-user-id bug).
- Operational pages no longer return all schools' rows when the signed-in user has no school.
- Writes include `school_id` in SQL predicates (students, courses, events, tasks, enrollments, expenses).
- Grade remarks and payment notes capped at 500 chars.
- User-admin list no longer `SELECT *` (password hashes excluded).
- Fail-closed `enforceSession()` when PDO handle unavailable.
- Session revocation via `session_version` on activation/role/status changes (toggle + edit, teacher + student).
- Withdrawn student lifecycle status support.
- Cascade-safe user deletion preserving parent-student links.
- `config/db.php` no longer guesses credentials or writes DB password outside local/test.
- Expired/cancelled/past_due subscriptions refused.
- `rate_limits` table + `rate_limit_exceeded()` throttling for registration/contact.
- `tests/fixtures.php` fail-closed guard (`APP_ENV=test` + allowlisted DB + loopback host).
- Deploy excludes `.env*`, legacy schema dumps, demo seed SQL.

## 5. Fixes Available Only on PR #2

- CSP header and `sitemap.xml`.
- Authenticated role smoke tests wired into GitHub Actions with real fixture roles.
- Browser smoke infrastructure repair (cookie handling, session regen capture, logout POST, permission expectations).
- Honest completion-report scoping and audit verification docs.
- Seed safety and expense-schema inspection evidence.

---

## 6. Not Covered By Either Repair Branch

- **PentAGI integration** — absent from all remote branches; untracked only in `F:/tmp/academics-urgent-20261204`.
- **12 commits on `test-integrity-20261202`** — refunds idempotency, exam scheduling/room collision, teacher attendance scoping, gradebook scoping, enrollment history fixes.

---

**Phase 0 comparison status: COMPLETE. Phase 1 integration to proceed with single-conflict resolution and explicit documentation of the out-of-branch work.**
