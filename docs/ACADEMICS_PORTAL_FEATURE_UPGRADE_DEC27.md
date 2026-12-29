# Academics ERP — authenticated portal feature upgrade, 27 December 2026

**Private candidate, not deployed.** The user's requirement is functional dashboard depth, not cloning Acekor's branding or public website.

## Evidence and public site preservation
Acekor's public DCE Portal (https://acekor.xyz/) advertises admissions/leads/counselling, fees/vouchers and bank/accounts, course/batch progress, exams/preparation, projects, attendance, HR/payroll, awards/quests/league, events/workshops/lab slots, jobs/CV/placement, dashboard reporting and targets. Its private student/staff dashboards require an authorized account; no credentials were available and no private dashboard was accessed, copied or bypassed. The official Korangi center independently shows current batches, workshops, awards and placement events (https://aptech-education.com.pk/centre/korangi-road/), but not the Acekor private screens.

Original Academics public Blade views, PublicSiteController and legacy root code were SHA256-compared with the verified Dec 27 live source (268 paths unchanged); public branding, content, public contact workflow, pages, and URL retained. All new routes require authentication. Prior private dashboard, SMTP-policy and Turnstile-recovery patches are included without enabling external providers.

## Delivered functional additions
| Module | Actual workflow | Constraints |
|---|---|---|
| Admission counselling / leads | Manual campus enquiry, explicitly convert a campus contact inquiry to follow-up, staff assignment, due date/status/private notes/history, due/unassigned dashboard counts, link existing or create a single submitted Admissions Desk application | No automatic conversion or enrollment, no external replies, no platform inquiry copying |
| Course curriculum | Staff add ordered topics, record actual delivery exactly once, archive unused planned topics, staff/learner/linked-parent progress | Only enrolled active courses, no invented completion, approved instructors and scoped staff |
| Exam prep / project guide | Publish/archive plain text course resources and exam prep material; text-only project assessment with existing locked hand-in and grade release | No file uploads, no official SBTE integration or certification claim |
| Campus activities / lab slots | Staff schedule internal workshops/events/lab sessions with timezone, resource overlap check and capacity; student reserve/cancel; staff roster & cancel session | School locks serialize capacity; no overlapping learner booking, no public page or payment |
| Fee statements & printable vouchers/receipts | Student own monthly statement, staff campus ledger, parent linked child printable voucher; receipt date/method and correct partial-payment balances | Cash/bank/cheque recorded offline, no online gateway, documents private/no-store |
| Recognition | Staff create badges, monthly quests, single-winner monthly award; verified points once per month, revocation with retained history; learner sees own points and optional private rank | Recognition and rank disabled by default for ordinary schools, no public leaderboard, no other learner identity exposed to students |
| Optional career/placement | Campus admin enables for eligible adult learners, self-owned CV with print view, staff internal jobs/internships, explicit internal CV snapshot/application, review/shortlist/place/reject/withdraw | Disabled by default, active learner must have age 18+ profile, no external messages or employer data transmission, withdrawn snapshot hidden from staff UI |
| Student services & attendance | Requester-private school support tickets (complaints/feedback/class transfer requests), scoped staff decisions, monthly recorded attendance detail | No automatic transfer, no external replies, student/guardian tickets separately private, missing attendance not absence |
| Campus targets | Configure prospective monthly enrollment / recorded attendance rate / offline collection targets; actuals from campus data; read access per role | No fabricated goals or historic redefinition, no fee information for principal role without permission |

Existing role dashboards, multi-campus architecture, grades/exams, assignments, HR, library, transport, student, parent, announcements and assets remain intact. These are independently implemented equivalents to the publicly observable product capabilities. The hidden Acekor features, exact SBTE/eProject institutional rules, employer integrations and advanced external bank statement reconciliation are not claimed.

## Verification and release requirements
The candidate adds eight non-destructive new feature migrations; actual upgrade on Hostinger/MariaDB needs an isolated synthetic migration test before any proposed live cutover. No real database, SMTP credentials, Clerk activation, public deployment or GitHub publication in this candidate.

Unit/feature test suite covers tenant isolation, role restrictions, duplicate/idempotent conversion, explicit linked applicant identity, seat and timetable conflicts, printable document access controls, project grading and resource scope, private recognition/award deduplication and revocation, adult-only optional internal career applications, and target accuracy. Browser acceptance scripts contain synthetic fixture data only. Real positive public Turnstile sign-in, Gmail delivery and production Clerk remain separate gates.

## Scope clarification from prior user conversation
A prior Academics conversation contains user-provided student screenshots summarized by the prior assistant (original image bytes not available in retrieved context). It additionally identifies private support/complaints, batch transfer requests, attendance calendar, learner profile, and explicit preference not to force CV/placement or rankings into normal school mode. Accordingly this candidate defaults optional adult career and optional recognition/rank to disabled, with explicit campus admin opt-in only. No Acekor private account was accessed.

## Final verification evidence
- Laravel: 163/163 tests passed, 1,708 assertions, 57 PHPUnit deprecation notices. Vite production build passed.
- Synthetic local Chromium: 15 functional scenarios passed, 6 student mobile pages, no JS errors or external traffic.
- Dashboard contract: 11 roles, 52 exact quick-action destinations, 3 mobile previews, no errors or external calls.
- New migration set: 8 additive migrations, 49 migration files total. No new live MariaDB migration or deployment performed.
