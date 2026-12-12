# ACADEMIC MODULES - SCHEMA INVENTORY & DESIGN

**Audit date:** 12 December 2026
**Scope:** Existing schema inspection and design for the missing academic tables
(Classes, Sections, Subjects, Examinations, Grades, Results).

Note: the standalone PHP schema (`database.sql`, `database/schema.sql`) and the
Laravel migrations in `laravel/database/migrations/` were inspected. The tables
Classes, Sections, Subjects, Examinations, Grades and Results do NOT exist in any
of them. The existing `timetables` table already exists (see
`laravel/database/migrations/2026_12_10_000017_create_core_shared_tables.php`).

## 1. Existing tables relevant to the academic modules

| Table | Key columns (inferred from schema/migrations) | Used by |
|---|---|---|
| `schools` | id, school_code, school_name, is_active, status, trial_ends_at, ... | tenant isolation |
| `users` | id, full_name, email (unique), password, role, is_active, school_id | roles, tenant isolation |
| `students` | id, user_id, student_number, full_name, email, phone, date_of_birth, gender, address, enrollment_date, status, profile_image, school_id | student FK target |
| `courses` | id, school_id, course_code, course_name, description, credits, instructor_id, schedule, start_date, end_date, capacity, status, created_by | course/teacher FK targets |
| `enrollments` | id, school_id, student_id, course_id, enrollment_date, status, grade, notes | student enrollment |
| `attendance` | (student_id, date, status...) | attendance |
| `assessments` | (course_id, student_id, ...) | assessment |
| `student_marks` | (student_id, course_id/assessment, marks, ...) | marks |
| `timetables` | id, school_id, teacher_id, course_id, day_of_week, start_time, end_time, room, student_ids, status | timetable (exists) |
| `leave_requests`, `messages`, `settings`, `parent_student`, `school_events` | ... | HR/parent/messages/settings (existing modules) |

## 2. Design for the six new tables

The design below reuses the existing conventions (tenant via `school_id` FK,
soft status enums, `created_by` audit columns where the project does, timestamps).

### 2.1 `classes`
- id
- school_id FK schools (cascade)
- class_code (string 20, unique)
- class_name (string 150)
- description (text, nullable)
- capacity (unsigned int, default 0)
- room (string 100, nullable)
- status enum('Active','Inactive') default 'Active'
- created_by FK users (set null)
- timestamps

### 2.2 `sections`
- id
- class_id FK classes (cascade)
- section_code (string 20)
- section_name (string 100)
- capacity (unsigned int, nullable)
- room (string 100, nullable)
- schedule (text, nullable)
- timestamps
- unique (class_id, section_code)

### 2.3 `subjects`
- id
- school_id FK schools (cascade)
- subject_code (string 20, unique)
- subject_name (string 150)
- description (text, nullable)
- credits (unsigned int, default 1)
- status enum('Active','Inactive') default 'Active'
- created_by FK users (set null)
- timestamps

### 2.4 `examinations`
- id
- school_id FK schools (cascade)
- class_id FK classes (set null)
- subject_id FK subjects (set null)
- exam_date (date)
- title (string 200)
- max_marks (decimal 6,2)
- status enum('Scheduled','Completed','Cancelled') default 'Scheduled'
- created_by FK users (set null)
- timestamps

### 2.5 `grades`
- id
- school_id FK schools (cascade)
- student_id FK students (cascade)
- exam_id FK examinations (set null)
- subject_id FK subjects (set null)
- grade (string 10) e.g. 'A', 'B+', 'C'
- points (decimal 5,2, nullable) e.g. percentage
- remarks (text, nullable)
- timestamps
- unique (student_id, exam_id, subject_id)

### 2.6 `results`
- id
- school_id FK schools (cascade)
- student_id FK students (cascade)
- exam_id FK examinations (set null)
- total_marks (decimal 6,2, nullable)
- grade (string 10, nullable)
- rank (unsigned int, nullable)
- comments (text, nullable)
- published (boolean, default 0)
- timestamps

## 3. Migration

A single idempotent migration creates all six tables:
`laravel/database/migrations/2026_12_12_000001_create_academic_modules_tables.php`

## 4. Models

New Eloquent models in `laravel/app/Models/`:
- Class, Section, Subject, Examination, Grade, Result
(reuse existing models for School, User, Student, Course, Timetable, Enrollment, Assessment, StudentMark).

## 5. Relationships

- Class -> Sections (hasMany)
- Section -> Class (belongsTo)
- Subject -> Examinations (hasMany) / Exams (belongsTo)
- Examination -> Grades (hasMany), Results (hasMany)
- Grade -> Student, Exam, Subject
- Result -> Student, Exam

## 6. Authorization

All new controllers will be registered under the existing `auth` + `enforce.session`
middleware group in `laravel/routes/web.php`, with school scoping on every query
(`where('school_id', $user->school_id)` or route-model binding through the owning
school), plus the existing `role` middleware where a specific role is required.
