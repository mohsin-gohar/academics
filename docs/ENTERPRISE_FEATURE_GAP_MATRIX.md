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
| Enrollment access scoping | Implemented (core roles) | Management can manage; teachers see assigned classes, students see their own enrollment and parents see linked children on the academic enrollment register |
| Class and student promotion | Implemented (core flow verified) | Bulk promotion preserves the source enrollment as transferred, inserts a new active destination enrollment, and checks school/year/class scope and destination capacity; advanced promotion rules/reporting remain future work |
| Student transfer/withdrawal workflows | Implemented (Phase 4.1) | `students/lifecycle.php` + `includes/admissions.php`: transfer, withdraw, re-admit with preserved enrollment rows and lifecycle/audit events; tenant-scoped |
| Complete academic history | Partial | Enrollment history and lifecycle timeline preserved; transcript/report-card history remains future work |

## Admissions and Student Information

| Feature | Status | Notes |
|---|---|---|
| Admission enquiries/applications | Implemented (Phase 4.1) | Staff application create/submit (`admissions/create.php`) and public application form (`admissions/apply_public.php`) with CSRF, validation, school scoping, reference/admission numbers |
| Application review/approval | Implemented (Phase 4.1) | Review workflow (`admissions/review.php`): submit/under_review/waitlist/reject/withdraw/accept with audit trail, rejection reason, capacity checks, idempotent acceptance |
| Document upload/verification | Partial (Phase 4.1) | Secure upload + authorized download (`admissions/document.php`) with MIME/extension/size validation and school-scoped storage; per-document verification workflow not yet implemented |
| Student registration and enrolment | Implemented | students/create.php, auth/register.php verified (browser CRUD: student create -> DB verify id 39); admission acceptance creates/links student + enrollment |
| Guardian and emergency contacts | Partial | Guardian links created/linked during admission acceptance and manageable from lifecycle page; emergency contact fields remain partial |
| Student profiles and lifecycle | Implemented (Phase 4.1) | Profile, guardian link/change, transfer, withdraw, re-admit, admission-number display, enrollment/lifecycle history on `students/show.php` and `students/lifecycle.php` |
| Bulk CSV/XLSX imports | Missing | Not found |
| Student ID / certificate generation | Missing | Not found |

## Attendance and Examination

| Feature | Status | Notes |
|---|---|---|
| Daily attendance + alerts | Partial | Teacher rosters and writes are now restricted to currently assigned classes; school-wide management flow remains, while alerts/absence escalation are still partial |
| Class/section attendance | Implemented (teacher scope) | Teacher attendance roster, mark endpoint and reporting are scoped to active class assignments; broader attendance timetable and operational alerts remain partial |
| Attendance summaries/absence reports | Partial | Existing summaries/CSV reporting remain; teacher reports now include only assigned classes for the selected date range |
| Exam scheduling | Partial | Assessment date/time/room fields now have a school-scoped schedule page and same-room/same-start-time conflict prevention; invigilators, duration, full timetable rules and broader E2E coverage remain missing |
| Exam types/grading scales/assessment rules | Partial | assessments table exists; workflow thin |
| Marks entry and moderation | Partial | Class-based NULL-course enrollments are included when class/subject mapping exists; mark entry is teacher-assignment scoped. Moderation, corrections and approval/republication workflow remain missing |
| Report cards and transcripts | Partial (Phase 5 slice) | `grades/report_card.php` provides per-student course-wise report card, overall weighted average, letter grade, grading scale, print view; RBAC/tenant checks enforced; transcript history/generation workflow still missing. |
| Promotion and result publishing | Partial | Core promotion history is preserved and assessment publishing is management-only; full result approval and republication workflow remains incomplete |

## Fees and Finance

| Feature | Status | Notes |
|---|---|---|
| Fee plans and student-specific assignments | Partial | fees_invoices exists; plans thin |
| Invoices, instalments, partial payments | Partial | Invoice and transactional partial-payment foundation exists; scheduled installment plans and due-date collection workflow remain incomplete |
| Discounts/scholarships/concessions | Missing | Not found |
| Receipts and outstanding balances | Partial | Partial |
| Refund/cancellation controls | Missing | Not found |
| Finance summaries and audit trails | Partial | Basic fee summaries/CSV exist and finance detail/receipt access is restricted; full ledger, adjustments, refunds and reconciliation remain incomplete |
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
- Enterprise-grade gaps remaining after Phase 4.1: exam/gradebook/transcript engine depth, finance engine (fees plans, instalments, refunds), HR/payroll, library/transport/inventory, full document verification workflow, alumni, API, MFA, richer exports/imports.
- Existing QA status: full browser audit 1425 checks -> 1316 PASS / 109 FAIL (remaining = expected design/harness); security audit 55 checks, 47 PASS, 8 flagged-as-harness-expectations.
