# Payroll, library catalog and transport setup — 2026-12-24

Parent release candidate e07b2f93f9a775e96bc0e2b567378c3dc68c5417; separate Laravel branch, no live production records or migrations executed.

## Payroll implementation
- HR or school administrator can configure approved monthly salary components and explicit configured tax percentage for eligible active school staff. No legal tax-rate lookup, automatic statutory deductions, overtime or arbitrary proration calculation.
- Monthly periods are checked against existing date ranges. Full-month salary snapshots generate only once, with all eligible staff configured; incomplete/missing or partial-month employee configuration fails closed. Values calculated in minor units, bounded, and stored as immutable historical draft amounts; later salary edits do not change drafts.
- School administrator explicitly approves drafts and records an already-made offline payment with a required receipt reference. No funds are transferred. Paid receipt replay is safe; conflicting paid reference is rejected. Period becomes paid only after all approved item receipts are recorded. Operations audited with existing activity log.
- Existing payroll model relationship points to actual period_id, totals reflect paid receipts only.

## Library and transport setup
- Actual book catalog create/search/edit with optional school-local author/category, individual unique physical copy registration, condition change guarded against active loans. Existing loans history preserved; foreign book/copy writes denied.
- Driver and vehicle registration, route creation, assignment updates, sequential pickup stops, and existing active route/session capacity guard on vehicle reassignment. All referenced records restricted to school tenant. Permit an unassigned planning route, not an active student allocation with no available vehicle. License/insurance dates informational, not certification; fleet-wide route schedule/license compliance not automated.
- Sidebar links added for existing authorized roles. Corrected LibraryBook copy and TransportRoute stop/allocation inverse FK names.

## Evidence
80/80 Laravel SQLite tests, 356 assertions, zero failures/errors/skips, 57 historical PHPUnit annotation deprecations. Four new payroll/setup regression cases test missing salary, same-month duplicates, partial-month rejection, configured percentage and immutable snapshot, separation of approval, payment retry and cross-school denial; catalog register/edit/copy/active issue guard, transport foreign driver/vehicle, duplicate stops and insufficient-capacity reassignment. PHP lint, route listing, Blade cache and Vite build all exit 0. Dependencies unchanged from prior clean audits.

## Release boundaries
No actual financial disbursement, tax advice, production DB, or live changes. MySQL locking/concurrency and multi-role browser acceptance remain NOT TESTED. Next remaining scope: exam/result publishing and assessment grade accuracy, student enrollment/task workflows, branch onboarding/provisioning, HR/fleet/catalog update lifecycle, accessibility, legacy-root/MySQL upgrade and deployment verification. This is not commercial release certification.
