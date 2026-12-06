# Repository Baseline — Phase 0

**Date**: 2026-12-06
**Phase**: 0 — Repository Discovery and Safe Baseline
**Integration branch created**: `repair/academics-final-integration-2026` from `dcbe0b5`

---

## 1. Repository Identity

| Item | Value |
|------|-------|
| Remote name | `origin` |
| Fetch URL | `https://github.com/mohsin-gohar/academics.git` |
| Push URL | `https://github.com/mohsin-gohar/academics.git` |
| GitHub repo ID | `1437208385` |
| Owner | `mohsin-gohar` |
| Default branch | `main` |
| Visibility | public |
| Primary local clone | `F:/Xampp/htdocs/student-task-manager` |
| Secondary local clone | `F:/tmp/academics-urgent-20261204` |
| `gh` CLI | NOT installed — GitHub REST API used via read-only web fetch |

`git fetch --all --prune` completed successfully (2026-12-06). No working code was discarded.

---

## 2. Exact Branch and SHA Inventory

| Ref | SHA (full) | Notes |
|-----|-----------|-------|
| `main` (local) | `8bb6233b4b3410a7b9f8cc2e4139580a70981819` | Matches remote |
| `origin/main` | `8bb6233b4b3410a7b9f8cc2e4139580a70981819` | Remote HEAD |
| `repair/production-completion-2026` (local) | `dcbe0b5351fba9ae4fa15f88baa6c218321147bc` | Matches remote |
| `origin/repair/production-completion-2026` | `dcbe0b5351fba9ae4fa15f88baa6c218321147bc` | PR #2 head |
| `origin/repair/enterprise-hardening-20261127` | `82b11a165bb97a4365edbc66588dceeaf7790250` | PR #4 head; **no local branch exists** |
| `repair/test-integrity-20261202` (local, primary clone) | `f9b490a2d8ad802ef0de9b7e2d248b2270301b51` | **12 commits behind** remote |
| `origin/repair/test-integrity-20261202` | `aea4a4fa2695e00763d3fd442059c2ee5a430862` | PentAGI work stream head |
| `F:/tmp/academics-urgent-20261204` HEAD | `aea4a4fa2695e00763d3fd442059c2ee5a430862` | Up to date with remote |
| `audit/production-repair-20261126` (local) | `8bb6233b4b3410a7b9f8cc2e4139580a70981819` | Same as main |
| `enterprise/academics-production-hardening` (local) | `e089f27` | Separate local hardening branch |
| `integration/production-hardening-20261201` (local) | `97c72ac` | Matches remote |

**Merge base** of the two repair branches: `e86bad8d593c49f5ef63d1e7f5dcc2bc94ee902d`

---

## 3. PR Inspection (GitHub REST API, read-only)

### PR #2 — "Production hardening: tenant-safe leave, admin safeguards, migrations and CI"
- State: `open`, `draft: true`
- Head: `repair/production-completion-2026` @ `dcbe0b5`
- Base: `main` @ `8bb6233`
- `mergeable: true`, `mergeable_state: unstable`
- Commits: 306 | Changed files: 70 | +3948 / −523
- Body limitation (owner-authored): "changes have been source-reviewed but have not yet been executed against PHP/MySQL in this environment… Browser QA and full role-based workflows remain outstanding."

### PR #4 — "Security repair: invite links, live sessions, no public maintenance scripts"
- State: `open`, `draft: false`
- Head: `repair/enterprise-hardening-20261127` @ `82b11a1`
- Base: `main` @ `8bb6233`
- `mergeable: true`, `mergeable_state: clean`
- Commits: 339 | Changed files: 101 | +4822 / −948
- Body documents multiple successful GitHub Actions runs (runs #288, #300, #313) and 135/135 tests.
- **Documentation discrepancy**: PR body states HEAD `929336c`, but the actual API head is `82b11a1` (two newer rate-limit hardening commits `0f1ecbc`, `82b11a1` were added after that text).

---

## 4. CI Status (GitHub Actions check-runs)

Legacy commit-status API returned `state: pending`, `total_count: 0` for both heads — the repository uses check-runs, not legacy statuses.

| PR | Head | Check run | Conclusion | Run |
|----|------|-----------|------------|-----|
| #2 | `dcbe0b5` | Quality checks (PHP lint + tests) | **FAILURE** (2 annotations) | [46582216724](https://github.com/mohsin-gohar/academics/actions/runs/46582216724) |
| #2 | `dcbe0b5` | 🚀 Auto Deploy to InfinityFree via FTP | skipped | same run |
| #4 | `82b11a1` | Quality checks (PHP lint + tests) | **SUCCESS** (0 annotations) | [46019427877](https://github.com/mohsin-gohar/academics/actions/runs/46019427877) |
| #4 | `82b11a1` | 🚀 Auto Deploy to InfinityFree via FTP | skipped | same run |

**PR #2 failure detail** (job `142419320910`):
- Steps 1–12 all passed (checkout, PHP setup, MySQL, migrations, legacy upgrade, PHP lint, automated tests, portal smoke).
- **Step 13 failed**: `Verify authenticated browser smoke flows (five roles)`.
- Annotation: `Process completed with exit code 1` at workflow line 82.
- Also a warning: `actions/checkout@v4` targets deprecated Node 20.

**Baseline risk flagged**: The prompt pack directs using `production-completion-2026` as the integration baseline, but that branch's own CI is red at the authenticated browser smoke step. The hardening branch is green. This is documented rather than silently overriding the owner's instruction.

---

## 5. Working Tree State (at Phase 0 start, primary clone)

```
On branch repair/test-integrity-20261202
Your branch is behind 'origin/repair/test-integrity-20261202' by 12 commits, and can be fast-forwarded.
Untracked files:
        query
nothing added to commit but untracked files present
```

- `query` content: single line `MySQL` — scratch note, preserved, not deleted.
- No tracked files were modified in the primary clone at Phase 0 start.

**Ignored files present (inventoried, not touched):**
`.claude/`, `.env`, `.idea/`, `.rnd`, `assets/css/style.css.broken-20261028`, `assets/css/style.css.new`, `config/db_test.php`, `database/backups/`, `node_modules/`, `scratch/`, `storage/.cache_key`, `storage/admissions/1/`, `storage/cache/`, `storage/qa_crawl.log`, `test-results/`.

- `.env` exists and is ignored — credentials must never be read into reports or committed.
- Tracked file count: **275**.

---

## 6. Secondary Clone and PentAGI Discovery

`F:/tmp/academics-urgent-20261204` is a separate clone at `aea4a4f` (up to date with remote `repair/test-integrity-20261202`). Its state:

- Modified tracked files: `docs/FINAL_DATABASE_AUDIT.md`, `docs/FINAL_SECURITY_AUDIT.md`, `full_test_output.txt`, `includes/functions.php`
- ~130 untracked files including the Entire PentAGI integration:
  - `includes/pentagi_client.php`
  - `includes/pentagi_mfa.php`
  - `includes/pentagi_service.php`
  - `includes/pentagi_target_authorization.php`
  - `database/migrations/0024_pentagi_targets_table.sql` … `0030_pentagi_mfa_secrets_table.sql`
  - `super-admin/pentagi_dashboard.php`
  - `tests/PentagiTargetAuthorizationTest.php`
  - Multiple PentAGI evidence documents under `docs/`

**Critical finding**: `git ls-tree -r --name-only` on `origin/repair/production-completion-2026`, `origin/repair/test-integrity-20261202`, and `origin/repair/enterprise-hardening-20261127` returned **no PentAGI files on any remote branch**. The frozen PentAGI integration exists only as untracked files in the secondary clone. It must be explicitly carried into the integration plan; otherwise it will be lost.

---

## 7. 12 Commits Unique to Remote `test-integrity-20261202`

`aea4a4f` Harden refunds and expand exam scheduling
`3900db1` feat: add idempotent auditable payment refunds
`0feee6b` docs: record verified P0 repairs and remaining ERP gaps
`a62e334` feat: add exam schedule view and room collision checks
`e35cbea` test: verify teacher attendance assignment enforcement
`9689f75` fix: restrict teacher attendance to assigned classes
`63672cf` test: cover class-based gradebook and teacher mark scope
`f289ab1` test: retain duplicate enrollment feedback contract
`c1ac369` fix: scope gradebook by teacher assignments and class enrollments
`79b13b2` fix: match exact legacy missing-index migration statement
`78136ad` fix: correct enrollment register template boundaries
`63ca764` fix: preserve enrollment history and scope academic register

These are substantive ERP correctness fixes and are **not** present on either repair branch used for reconciliation.

---

## 8. Acceptance Criteria Check

| Criterion | Status |
|-----------|--------|
| Exact branch and SHA info documented | PASS |
| No working code lost | PASS — `query` preserved, secondary clone untouched |
| No changes made directly to main | PASS — `main` at `8bb6233`, unchanged |
| New integration branch created safely | PASS — `repair/academics-final-integration-2026` @ `dcbe0b5` |

---

**Phase 0 status: COMPLETE — with two flagged blockers for owner decision (red CI baseline; PentAGI integration not committed on any remote branch).**
