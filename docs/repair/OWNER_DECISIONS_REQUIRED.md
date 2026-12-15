# Owner Decisions Required

These items cannot be resolved by engineering without the owner's business or
infrastructure decisions. No behavior was invented for them.

## Blocking before any production deployment

| # | Decision | Why it blocks |
|---|---|---|
| 1 | **Production domain** (`APP_DOMAIN`) | Sitemap, robots, `llms.txt`, canonical URLs and the deploy guard require it. Set it as a GitHub repository variable and in both `.env` files. |
| 2 | **Hosting target** (Hostinger vs current InfinityFree) | The CI deploy target, document-root and SSL instructions differ. |
| 3 | **Push/deploy approval** for `repair/deep-audit-phase-1` | Nothing has been pushed or deployed. |
| 4 | **Credential rotation** for historically exposed lab hashes | `seed.sql` hashes and the gated demo hashes in `config/db.php` must be considered compromised. |
| 5 | **Production DB/SMTP credentials and Laravel `APP_KEY`** | Required to run either app in production. |

## Cloudflare / analytics / privacy

| # | Decision | Current state |
|---|---|---|
| 6 | Activate Cloudflare (DNS/nameservers) | Documented only; not active. Trusted-proxy config must be implemented first. |
| 7 | Vercel Analytics on public pages | Cookieless, env-gated (`VERCEL=1`); no consent UI. |
| 8 | Privacy policy and data-retention periods (contact messages, activity logs, uploads) | No in-app policy; contact messages stored indefinitely. |
| 9 | Malware scanning for uploads (ClamAV or external) | Not implemented; one upload path exists (assignment submissions). |

## Laravel module scope (schema-only today)

Each module below has a model and migration but **no controller, route or view**. The
specifications require owner approval before implementation. A cross-tenant-safe design
is mandatory: every query scoped by `school_id`, every `Rule::exists` constrained to the
actor's school, and `findOrFail` preceded by a tenant scope.

### Examinations (`Examination`)
- **Existing schema:** `school_id`, `class_id`, `subject_id`, `exam_date`, `title`,
  `max_marks`, `status`, `created_by`; relations to school, creator, class, subject, grades.
- **Missing:** CRUD controller/routes/views/requests, marks entry, result generation.
- **Proposed roles:** school_admin/admin/principal manage; teacher enters marks for own classes/subjects; student/parent read published results only.
- **Owner decisions:** grading scheme, publication workflow, who may enter marks, exam types.

### Results (`Result`)
- **Existing schema:** `school_id`, `student_id`, `exam_id`, `total_marks`, `grade`, `rank`, `comments`, `published`.
- **Known defect:** `Result::examination()` does `belongsTo(Examination::class)` but the column is `exam_id`; Laravel looks for `examination_id`, so the relation is broken until fixed with an explicit foreign key.
- **Owner decisions:** calculation rules, rank policy (ties?), publish/withhold policy, report card format.

### Timetable (`Timetable`)
- **Existing schema:** `school_id`, `teacher_id`, `course_id`, `day_of_week`, `start_time`, `end_time`, `room`, `student_ids`, `status`.
- **Missing:** CRUD, conflict detection (teacher/room/section), student/parent views.
- **Owner decisions:** class vs course scheduling model, conflict rules, who edits, whether `student_ids` stays a JSON column.

### Subjects (`Subject`)
- **Existing schema:** `school_id`, `subject_code`, `subject_name`, `description`, `credits`, `status`, `created_by`.
- **Missing:** CRUD and links to classes/teachers.
- **Owner decisions:** whether subjects are school-level or class-level, code uniqueness rules.

### Fee structures (`FeeStructure`)
- **Existing schema:** `school_id`, `title`, `amount`, `frequency`, `description`, `is_active`, `created_by`; `invoices` relation.
- **Missing:** CRUD, assignment to students/classes, discounts, generation of invoices.
- **Owner decisions:** fee policy, frequencies, discounts/scholarships, whether invoices are generated per term, refund rules.

### Reports
- **Existing:** nothing (no model).
- **Owner decisions:** required reports (attendance, results, finance, enrolment), export formats (CSV/PDF), who may view them, and data-retention rules.

### School settings (`Setting`, `ApplicationSetting`)
- **Existing:** `Setting` is `key/value/category/updated_by` **without `school_id`** (platform-wide), `ApplicationSetting` is similar.
- **Owner decisions:** per-school settings schema (needs `school_id` or a JSON settings column), which settings are editable by school admins, and which are platform-only.

### Subscription management (`SchoolSubscription`)
- **Existing schema:** `school_id`, `plan`, `price`, `started_at`, `expires_at`, `status`; `isActive()` helper.
- **Missing:** controller/routes/views, billing process, integration with school status.
- **Owner decisions:** pricing and billing method (manual invoice vs gateway), who can change plans, trial→paid transition, refund policy, and whether expiry auto-suspends the school.

## RBAC / security policy inconsistencies observed (no change made)

| Area | Observation | Decision needed |
|---|---|---|
| Sections write access | `SectionsController::WRITE_ROLES` omits `school_admin` (classes allow it), so a school admin gets 403 on `/academic/sections/create`. | Should school admins manage sections? |
| Fees pages access | `fees/invoices.php`, `fees/report.php`, `fees/structures.php` use `requireSchoolManagement()`, while the permission matrix grants accountants `fees.manage`/`reports.view` (the accountant Finance Desk works). | Should accountants see the invoices list or only the Finance Desk? |
| CSP enforcement | Laravel sends CSP in report-only mode with `'unsafe-inline'`. | Approve nonce migration and `CSP_ENFORCE=true` after reports are clean. |

## Other product decisions

| # | Decision |
|---|---|
| 10 | Fee-structure module: is ad-hoc invoicing acceptable in Laravel? |
| 11 | Refunds/reversals and PDF receipts: in scope? |
| 12 | Laravel registration: send email verification (like root) or keep immediate login? |
| 13 | Laravel vs root feature parity: which is the canonical product going forward? |
| 14 | Should `public/build` be committed for hosts without Node, or is CI-built deployment mandatory? |
