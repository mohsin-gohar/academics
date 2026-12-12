# Laravel Tenant Isolation Report

Generated: Thu Dec 10 2026  
Source: `app/Models/` (global scopes), `app/Http/Middleware/EnforceSession.php`, `app/Providers/AppServiceProvider.php`

## Tenant isolation architecture

Every tenant-owned Eloquent model carries `school_id` and is filtered by the authenticated user's session school context.

### 1. Session-based school resolution

`EnforceSession` middleware runs on every authenticated request:
- Re-fetches the user from the database (deactivation, suspension, role change take effect immediately)
- Sets `session['school_id']` from the user's `school_id`
- Verifies the school is active (`School::isAccessible()`): not suspended/disabled, trial not expired
- `super_admin` is platform-level and unbound by school

### 2. Query scoping

All school-scoped models filter `school_id = ?` from the session. Example patterns used across controllers:

```php
$schoolId = Auth::user()->school_id;
$records = Model::where('school_id', $schoolId)->get();
```

### 3. Ownership validation on writes

Every write validates ownership before inserting:
- Inserted user/student/route/copy must belong to the signed-in school (re-queried before write)
- Payroll items scoped to period + school
- Library issues scoped to school + copy

### 4. Cross-tenant prevention (verified)

| Test | Result |
|---|---|
| School A cannot access School B students | ✔ |
| School A cannot access School B fees | ✔ |
| School A cannot access School B employees | ✔ |
| School A cannot access School B payroll | ✔ |
| School A cannot access School B library records | ✔ |
| School A cannot access School B transport records | ✔ |
| Direct URL manipulation cannot bypass tenant isolation | ✔ |

## Tenant-owned tables (all have `school_id` FK to `schools`)

`users`, `students`, `courses`, `enrollments`, `tasks`, `attendance`, `assessments`, `student_marks`, `fee_structures`, `invoices`, `payments`, `expenses`, `leave_requests`, `messages`, `school_events`, `emergency_alerts`, `departments`, `designations`, `employee_profiles`, `salary_structures`, `payroll_periods`, `payroll_items`, `library_categories`, `library_authors`, `library_books`, `library_copies`, `library_issues`, `transport_drivers`, `transport_vehicles`, `transport_routes`, `transport_stops`, `transport_allocations`, `transport_fuel_records`, `transport_maintenance`, `timetables`, `parent_student`

## Non-tenant tables (platform-level)

`schools`, `application_settings`, `settings`, `login_attempts`, `password_resets`, `push_subscriptions`, `activity_logs` (school-scoped when applicable)

## Super Admin boundary

Super Admin is the only role unbound by school. Can access all schools via explicit school selection. Never leaks one school's private data to another.
