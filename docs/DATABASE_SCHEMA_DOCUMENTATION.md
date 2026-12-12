# Database Schema Documentation

Migration `0015_enterprise_roles_and_modules.sql` extends the canonical schema
(tracked in `schema_migrations`). All tables are InnoDB / utf8mb4 and every
tenant-owned table carries `school_id INT NOT NULL` with a foreign key to
`schools(id) ON DELETE CASCADE`.

## users.role

```
ENUM('super_admin','school_admin','admin',
     'principal','accountant','hr_manager','librarian','transport_manager',
     'teacher','student','parent') NULL DEFAULT 'student'
```

## HR

| Table | Key columns | Constraints |
|---|---|---|
| `departments` | id, school_id, name, code | UNIQUE (school_id, name); FK school |
| `designations` | id, school_id, department_id, title | UNIQUE (school_id, title); FK department SET NULL |
| `employee_profiles` | id, school_id, user_id, department_id, designation_id, employee_number, employment_type, date_joined, contract_end, status | UNIQUE (school_id, employee_number), UNIQUE (user_id); FK user CASCADE |
| `salary_structures` | id, school_id, user_id, basic_salary, housing_allowance, transport_allowance, other_allowance, tax_rate, is_active | UNIQUE (school_id, user_id) |
| `payroll_periods` | id, school_id, period_label, start_date, end_date, status, created_by | UNIQUE (school_id, start_date, end_date) |
| `payroll_items` | id, school_id, period_id, user_id, gross_salary, deductions, tax_amount, net_salary, status, paid_at, payment_reference | UNIQUE (period_id, user_id); FK period CASCADE, user CASCADE |

`employee_profiles.status`: `active | on_leave | resigned | terminated`.
`payroll_items.status`: `draft | approved | paid`.

## Library

| Table | Key columns | Constraints |
|---|---|---|
| `library_categories` | id, school_id, name | UNIQUE (school_id, name) |
| `library_authors` | id, school_id, name | UNIQUE (school_id, name) |
| `library_books` | id, school_id, category_id, author_id, title, isbn, publisher, published_year | FK category/author SET NULL; index isbn |
| `library_copies` | id, school_id, book_id, copy_code, status | UNIQUE (school_id, copy_code); FK book CASCADE |
| `library_issues` | id, school_id, copy_id, member_user_id, issued_by, issued_at, due_date, returned_at, status, fine_amount, fine_paid | indexes (school), (member), (copy_id, status); FK copy/member CASCADE |

`library_copies.status`: `available | issued | lost | damaged` (lost/damaged are permanent).
`library_issues.status`: `active | returned | lost`.

## Transport

| Table | Key columns | Constraints |
|---|---|---|
| `transport_drivers` | id, school_id, user_id, full_name, phone, license_no, license_expiry, status | UNIQUE (school_id, license_no) |
| `transport_vehicles` | id, school_id, registration_no, model, capacity, driver_id, status, insurance_expiry | UNIQUE (school_id, registration_no); FK driver SET NULL |
| `transport_routes` | id, school_id, route_name, start_point, end_point, vehicle_id, driver_id, fee_amount | UNIQUE (school_id, route_name); FK vehicle/driver SET NULL |
| `transport_stops` | id, school_id, route_id, stop_name, pickup_time, sequence_no | FK route CASCADE |
| `transport_allocations` | id, school_id, student_id, route_id, stop_id, academic_session, status | UNIQUE (student_id, academic_session); FK student/route CASCADE, stop SET NULL |
| `transport_fuel_records` | id, school_id, vehicle_id, fuel_date, liters, cost, odometer | FK vehicle CASCADE |
| `transport_maintenance` | id, school_id, vehicle_id, maintenance_date, description, cost, status | FK vehicle CASCADE |

## Application invariants enforced in code (not only schema)

- One active library issue per copy (row lock during issue).
- Unavailable copies cannot be issued; lost/damaged never return to available.
- Route allocations cannot exceed the assigned vehicle's capacity (locked check).
- A vehicle or driver serves at most one route.
- Payroll can only be marked paid after approval and with a payment reference.
- Every read/write in the new modules is filtered by the session's `school_id`.

## Installation

```bash
php database/migrate.php up        # apply pending migrations
php database/migrate.php status    # show applied/pending
php database/migrate.php verify    # checksum verification
```

Fresh-install verification: all 15 migrations apply cleanly on an empty
database (executed on the isolated test instance).
