# Complete Module & Feature Matrix

Reflects the actual code on branch `feature/complete-school-erp-roles-modules`.

Legend: ✔ implemented · ◐ partial · – not implemented

## New modules (this work)

| Module | Entry pages | Features implemented | Status |
|---|---|---|---|
| Principal | `principal/index.php`, `dashboard/principal.php` | Oversight KPIs, leave approvals (approve/reject), expense approvals, teaching-staff roster, permission-gated decisions | ✔ |
| Accountant | `accountant/index.php`, `dashboard/accountant.php` | Finance KPIs (invoiced/collected/outstanding/today/month), open-invoice list with balances, inline payment recording via transactional `recordPayment()` (cash/bank/cheque only), expense links | ✔ |
| HR | `hr/index.php`, `hr/leave.php`, `hr/payroll.php`, `dashboard/hr-manager.php` | Departments, designations, employee onboarding & status, leave approvals, salary structures, payroll periods, transactional payroll processing, payslip approval, payment-with-reference rule, payslip totals | ✔ |
| Library | `library/index.php`, `dashboard/librarian.php` | Book catalogue (authors/categories), copies, issue/return, overdue detection & fines, fine payment, lost/damaged permanent unavailability | ✔ |
| Transport | `transport/index.php`, `dashboard/transport-manager.php` | Drivers, vehicles (capacity), routes, stops, student allocation with locked seat-capacity enforcement, vehicle/driver conflict prevention, allocation removal | ✔ |

## Advanced sub-features of the new modules

| Feature | Status | Notes |
|---|---|---|
| Library reservations | – | No reservations table/UI yet |
| Library renewals | – | Return + re-issue is the current flow |
| Transport fuel & maintenance UI | – | Tables (`transport_fuel_records`, `transport_maintenance`) exist; no screens yet |
| Transport fee invoicing | – | Route `fee_amount` stored; no automatic invoice generation |
| HR performance reviews | – | Not implemented |
| Employee documents / contracts | – | Not implemented (profile tracks contract end date) |
| Payroll PDF payslips | – | On-screen payslips; no PDF export |
| CSV/PDF report exports | ◐ | Existing `reports/export_csv.php` covers reports; module-specific exports pending |

## Pre-existing modules (verified, not replaced)

| Module | Entry | Verified by |
|---|---|---|
| Authentication & sessions | `auth/*` | AuthTest, test_auth (19 checks) |
| Dashboard | `dashboard.php` | HTTP role checks |
| Students & courses | `students/`, `courses/` | StudentsCoursesTest, HTTP checks |
| Tasks | `tasks/` | TasksTest |
| Attendance / grades / fees / timetable | `attendance/`, `grades/`, `fees/`, `schedule/` | test_features |
| Fees & payments | `fees/`, `student-fees.php`, `parent-fees.php` | test_features, HTTP checks |
| Expenses | `expenses/` | HardeningTest |
| Leave | `leave/` | LeaveTest |
| Events & alerts | `events/`, `admin/` | EventsAlertsTest |
| Parent portal | `parent/`, `parents/` | LeaveTest, HTTP checks |
| Super Admin SaaS | `super-admin/`, `admin/` | SaasTest |
| Multi-tenancy | `includes/tenant.php` | TenantIsolationTest, ExpandedTenantIsolationTest |
| Reports | `reports/` | HTTP checks |
| Messages | `messages/` | test_features |
| Notifications | `includes/functions.php` (`notifyUser`) | code review |

## Navigation

- Role-aware dashboard link via `tenant_home_for_role()`.
- "Workspaces" sidebar section shows Principal / Finance / HR / Library / Transport entries to the matching specialist role and to school management.
- Sidebar links are convenience only; access is enforced by `requireAnyRole()` / `requirePermission()` on each page.
