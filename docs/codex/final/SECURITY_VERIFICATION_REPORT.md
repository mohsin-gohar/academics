# Security verification report

All 10 previously reported findings were re-verified against current HEAD
(`149f03c`) on 2026-12-17. Each entry states the mechanism, the evidence,
and whether it is closed.

| # | Finding | Status | Evidence |
| --- | --- | --- | --- |
| 1 | CSP report-only / unsafe-inline | CLOSED (enforced; documented style-src exception) | `config/security.php` default `CSP_ENFORCE=true`; `CspHeaderTest` green |
| 2 | Forgot-password enumeration | CLOSED | `ForgotPasswordEnumerationTest` green; controller reviewed |
| 3 | Shared broadcast notification read state | CLOSED | `Notification::forRecipient`/`markAsRead`; `NotificationIsolationTest` green |
| 4 | Payroll / payment concurrency, duplicate payments | CLOSED | `DB::transaction` + `lockForUpdate` in `PayrollController` and `FinanceDeskController`; root two-process concurrency test 4/4; `PayrollWorkflowTest`, `FinancePaymentsTest` green |
| 5 | `Result` model examination FK mismatch | CLOSED | Explicit `exam_id` foreign key with explanatory comment in `app/Models/Result.php:39` |
| 6 | Upload malware scanning | CLOSED (fail-safe design, no scanner available here) | `ClamAvScanner` + `NoScanner`; `security.malware_scan.required` fails uploads closed; `MalwareScanUploadTest` green. Honest limit: no ClamAV endpoint existed in this environment, so no scan execution is claimed; uploads are logged as NOT scanned when unconfigured. The ERP's only user-upload path is assignment submissions; the root app has zero upload handlers (grep evidence). |
| 7 | Trusted proxy configuration | CLOSED | `TrustProxies` middleware reads `config/security.php`; default empty = forwarded headers never trusted |
| 8 | Demo credentials | CLOSED | Seeder refuses non-local env / short `DEMO_SEED_PASSWORD` (verified live); `create_demo_accounts.php` allowlist-gated |
| 9 | Automatic XAMPP MySQL startup | CLOSED | `config/db.php` guess-list removed; single configured endpoint; test DB allowlist enforced |
| 10 | Tenant isolation defense-in-depth | CLOSED (this session) | `BelongsToSchool` on 47 models + per-request binding + `TenantIsolationDefenseInDepthTest` (3/3) + full suite green |

## Additional verification

- `php -l`: 596 files clean.
- Deploy manifest verify: no private files (`.env`, database dumps, docs,
  tests) in either app's package.
- `.htaccess` private-file denial rules covered by 11 automated checks.
- Sessions: database driver, http-only, same-site lax documented and
  configured in `laravel/.env.example`; session-version invalidation covered
  by root `DeepAuditRepairTest` (9 checks).

## Not claimed

- No penetration test, no external security scan, no ClamAV execution.
- API surface: the ERP exposes versioned JSON only where explicitly routed;
  no public API documentation was added this session (see
  API_VERIFICATION_REPORT.md for the honest state).
