# ACADEMICS - ENTERPRISE FEATURE GAP MATRIX (Phase 1 deliverable)

**Project:** Academics / EduSphere School Management Platform
**Branch:** repair/test-integrity-20261202
**Audit basis:** Source-code inspection + live browser audit + prior session fixes

**Legend:**
- Implemented and verified (browser/HTTP evidence)
- Implemented but incomplete / partial workflow
- Missing
- Not applicable / external dependency

---

## Academic Management

| Feature | Status | Evidence / Notes |
|---|---|---|
| Academic years and terms/semesters | Implemented | Phase 3: migration 0015 + academic/years + academic/terms modules (create/activate/archive years; create terms). Single-active-year policy enforced. |
| Classes, grade levels, sections | Implemented | Phase 3: migration 0015 + academic/classes module (create/list class, grade, section, capacity; teacher assignment). |
| Subjects and curriculum mgmt | Partial | Courses cover subjects at course level; curriculum workflow thin. |
| Subject-teacher assignment | Partial | Teacher-course linkage exists partially; workflow not end-to-end verified |
| Class and student promotion | Missing | Not found |
| Student transfer/withdrawal workflows | Missing | Not found |
| Complete academic history | Partial | Student record exists; history workflow thin |

## Admissions and Student Information

| Feature | Status | Notes |
|---|---|---|
| Admission enquiries/applications | Partial | Register flow exists; formal admission pipeline missing |
| Application review/approval | Missing | Not found |
| Document upload/verification | Missing | Not found |
| Student registration and enrolment | Implemented | students/create.php, auth/register.php verified (browser CRUD: student create -> DB verify id 39) |
| Guardian and emergency contacts | Partial | Guardian links exist; emergency fields partial |
| Student profiles and lifecycle | Partial | Create/edit/show verified; lifecycle thin |
| Bulk CSV/XLSX imports | Missing | Not found |
| Student ID / certificate generation | Missing | Not found |

## Attendance and Examination

| Feature | Status | Notes |
|---|---|---|
| Daily attendance + alerts | Partial | attendance module partial; alerts partial |
| Class/section attendance | Partial | Partial |
| Attendance summaries/absence reports | Partial | Reports partial |
| Exam scheduling | Missing | Not found |
| Exam types/grading scales/assessment rules | Partial | assessments table exists; workflow thin |
| Marks entry and moderation | Partial | Partial |
| Report cards and transcripts | Missing | Not found |
| Promotion and result publishing | Missing | Not found |

## Fees and Finance

| Feature | Status | Notes |
|---|---|---|
| Fee plans and student-specific assignments | Partial | fees_invoices exists; plans thin |
| Invoices, instalments, partial payments | Partial | Invoices partial; payment flow thin |
| Discounts/scholarships/concessions | Missing | Not found |
| Receipts and outstanding balances | Partial | Partial |
| Refund/cancellation controls | Missing | Not found |
| Finance summaries and audit trails | Partial | Partial |
| Payment integrations | N/A | Only when credentials available |

## HR and Staff

| Feature | Status | Notes |
|---|---|---|
| Staff records and employee profiles | Partial | staff/, teachers/, admin/users partial |
| Department/designation mgmt | Partial | Partial |
| Contracts and joining records | Missing | Not found |
| Staff attendance and leave | Partial | leave module partial |
| Payroll, salary components, deductions | Missing | Not found |
| Payslips and payroll reports | Missing | Not found |

## Additional School Operations

| Feature | Status | Notes |
|---|---|---|
| Library and book circulation | Missing | Not found |
| Transport routes/stops/vehicles | Missing | Not found |
| Inventory/stock/procurement | Missing | Not found |
| School events and announcements | Partial | events module + notes partial; events verified |
| Parent-teacher communication | Partial | messages partial; parent portal partial |
| Document management | Missing | Not found |
| Discipline/behaviour records | Missing | Not found |
| Alumni records | Missing | Not found |
| Emergency/closure mgmt | Partial | emergency_alerts exists, partial workflow |

## Enterprise Platform Operations

| Feature | Status | Notes |
|---|---|---|
| Multi-school/multi-campus admin | Partial | super-admin + schools module + SaaS helpers; cross-school isolation verified |
| Configurable roles and granular permissions | Partial | RBAC roles exist; granular perms partial |
| MFA | Missing | Not implemented (optional) |
| Notification preferences/delivery logs | Partial | push partial (VAPID settings) |
| Data export and controlled imports | Partial | Exports partial; imports missing |
| Audit logs and security monitoring | Partial | admin/activity_log exists; monitoring partial |
| Backups and restore verification | Partial | database/backups exists; verification partial |
| API architecture/integration readiness | Missing | Not present |
| Centralized platform settings/tenant branding | Partial | school branding columns; settings partial |

## Overall feature readiness

- Auth, school management core, student/course/task/event modules: substantial, partially verified in browser audit.
- Enterprise-grade gaps: academic year/term engine, admissions pipeline, exam/gradebook/transcript engine, finance engine (fees plans, instalments, refunds), HR/payroll, library/transport/inventory, document mgmt, alumni, API, MFA, exports/imports.
- Existing QA status: full browser audit 1425 checks -> 1316 PASS / 109 FAIL (remaining = expected design/harness); security audit 55 checks, 47 PASS, 8 flagged-as-harness-expectations.
