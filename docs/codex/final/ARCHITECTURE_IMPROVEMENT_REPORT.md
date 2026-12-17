# Architecture improvement report

## What changed this session

### Tenant architecture (Laravel ERP)

Before: each query site had to remember `where('school_id', ...)`; the deep
audit repeatedly found forgotten sites. After: `BelongsToSchool` concern on
47 models provides a global scope + write guards, bound per request by
`EnforceSession`. Explicit authorization paths use
`Model::findForAuthorization()` so the documented status contract
(404 missing / 403 cross-tenant) stays testable. This is defense-in-depth:
policies and explicit checks remain the first layer.

### Notification read-state (Laravel ERP)

Per-recipient read state centralized in `Notification::forRecipient()` and
`Notification::markAsRead()`; the controller no longer re-implements
ownership rules per branch.

### Deployment pipeline

The Laravel package process is now: manifest list → stage exact files →
composer install --no-dev inside the package → verify packaged artifact.
This fixes the historical gap where generated Vite assets and Composer
dependencies were not guaranteed to be in the artifact (the CI workflow now
mirrors the verified sequence).

### Root app database bootstrap

`config/db.php` no longer guesses candidate endpoints/passwords in local
dev; it connects to exactly the configured endpoint. Test runs target
allowlisted disposable databases only (`FIXTURE_DB_ALLOWLIST`).

## Principles applied, not new abstractions

No new services, interfaces, or patterns were introduced beyond the tenant
concern; SOLID/DRY gains came from removing duplicated authorization logic,
not adding layers. No rewrite of either application occurred.

## Regression safety

Laravel 208/208, root 300/300 after the changes; the 8 initially failing
tests were fixed by correcting source (5 sites), a broken factory, and two
tests whose assertions contradicted the implemented 403 contract (documented
in the test files).
