# Academics ERP — dashboard upgrade and Acekor-inspired roadmap
Date: 2026-12-27. Private candidate only. No public deployment or GitHub publication.

## Evidence and scope
Acekor is the Aptech Learning Korangi student/staff portal. Its public homepage and sign-in screens advertised the feature sets below. Private dashboards require sign-in, and no authorized account was supplied; no private Acekor pages, credentials, source code or student records were accessed. This is an original Academics implementation, not a clone.

Sources: https://acekor.xyz/, https://acekor.xyz/student/sign-in, https://acekor.xyz/sign-in. Public claims are not end-to-end validation.

Verified Academics starting artifact: Academics-Live-Turnstile-Source-20261227.zip SHA256 29d71b784cdf6121093f692804e2abf37c4ecfc79f1611261396a2b6c8ad2e6a. The private candidate also merges the already verified SMTP and Turnstile form recovery patches. Those integrations are not newly activated on the live host.

## Phase 1: dashboard command centers
- Super Admin: campus-registration history, group count, trials and subscriptions expiring; no fictional subscription revenue.
- School Admin / Admin: admissions in review, enrolled this month, leave, expense approvals, current partial-payment-correct fee balance, last-week recorded attendance and role-appropriate links.
- Principal: actual pending approval rows and scoped action controls, faculty/student counts, recorded attendance and admission pipeline.
- Accountant: six-month recorded receipt chart, current and past-due balance net of payments, existing invoice dashboard totals corrected; offline payments remain the only supported methods.
- Teacher: current assigned courses/students, today’s timetable, overdue tasks, unreleased submissions and attendance trend for assigned learners.
- Student: active courses, own fee balance, completion tasks, scheduled classes and recorded-attendance streak, with no made-up course-completion or combined assessment percentage.
- Parent: linked children only, private attendance visualization, weekly absences and current fees; cross-campus relationship eager loads constrained.
- HR: expiring contracts, pending leave, payroll period status.
- Library: due/overdue loans and copy condition.
- Transport: insurance expiration, unassigned routes, active allocations by route; no false real-time GPS or route-capacity claim.

All 11 roles use 10 distinct dashboards. Charts are local accessible HTML progress elements, no external chart dependency. Days with no records are explicitly missing, not zero attendance. User records are scoped to the authorized campus/learner. No schema changes or additional credentials. Existing navigation, forms and modules retained.

## Phase 2 onward: feature gaps to implement separately
The following are public Acekor capabilities or relevant school-ERP recommendations, not claims about inaccessible private Acekor dashboards.

1. Admissions CRM (school and academy modes): inquiry/lead stages, assigned counselor, follow-ups, enrollment conversion, and pipeline reports. Build on existing Admissions Desk; avoid duplicate identities and orphaned records. Acceptance: only own campus; lead -> application -> enrollment, history retained and actual roster identity mapping checked.
2. Course/batch curriculum: program and batch definitions, syllabus topics, session log and actual completion numerator/denominator, learner view, instructor authorization, progress reports. Do not infer completion from elapsed time. Courses/classes remain functional.
3. Exam/resource/project workflows: secure optional prep resources, text project submissions and teacher rubric, moderation and publication. File uploads must use private storage, type/size checks and campus authorization; no SBTE-specific claims until institutional rules are documented. Optional certification track for academies.
4. Engagement: configurable badges, streak policy, optional school-internal leaderboard and monthly awards, audit of score decisions, anti-duplication. Do not expose minors’ names/results on public pages. Opt-in, private-by-default; no fake competition data.
5. Events and lab scheduling: capacity, eligibility, bookings/cancellations, conflict protection, optional waitlist, staff-managed schedules; no online payments.
6. Fees: printable voucher/challan and receipt, month-wise statements, aging and bank reconciliation using existing cash/bank/cheque records; no online fee-payment gateway. Campus identifier and generated-at timestamp on exports; historical outstanding snapshot separately specified.
7. Career & placement (optional institute/college capability): opted-in learner-owned resume/CV, role-restricted partner job postings, applications and placement status, never share child data or contact outside the service without consent. Keep school-mode modules unaffected.
8. Reporting and dashboards: role-specific targets (only if configurable data exists), drill-through, exact route/feature tests, tenant-isolated metrics, filters, exports and mobile UX.

Keep the temporary Hostinger URL, privacy safeguards, live demo records and existing group/branch isolation. Private validation before any explicitly approved cutover. SMTP real delivery, production Clerk and positive public Turnstile auth remain separate release gates.
