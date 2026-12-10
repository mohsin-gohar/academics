# Laravel Architecture — Academics ERP

Generated: Thu Dec 10 2026  
Source: Plain PHP MVC (`F:\Xampp\htdocs\student-task-manager`)  
Target: Laravel 12.x, PHP 8.2+, MySQL 8+/MariaDB 10.4+, Blade, Vite  
Layout: Laravel scaffolded in `laravel/` subdirectory; original PHP app preserved
at repo root as reference (non-destructive per safety rules).

---

## Directory layout decision

The original PHP application is preserved untouched at the repository root so it
remains a reference and can be diffed against the Laravel port. The Laravel
application lives in `laravel/`:

```
student-task-manager/                 (original PHP ERP — reference)
├── app/ (original PHP)
├── includes/
├── auth/
├── database/
├── docs/
└── laravel/                          (NEW — Laravel 12.x)
    ├── app/
    │   ├── Http/
    │   │   ├── Controllers/
    │   │   ├── Middleware/
    │   │   └── Requests/ (Form Requests)
    │   ├── Models/ (Eloquent)
    │   ├── Policies/ (authorization policies)
    │   ├── Services/ (business logic)
    │   ├── Jobs/, Events/, Listeners/, Notifications/
    │   └── Providers/
    ├── bootstrap/
    ├── config/
    ├── database/
    │   ├── migrations/  (Laravel migrations mirroring PHP schema)
    │   └── seeders/
    ├── public/          (document root for deployment)
    ├── resources/
    │   ├── views/       (Blade)
    │   ├── css/ & js/   (Vite, Bootstrap 5)
    │   └── lang/
    ├── routes/
    │   ├── web.php
    │   ├── auth.php
    │   ├── super-admin.php
    │   ├── school-admin.php
    │   ├── principal.php
    │   ├── accountant.php
    │   ├── hr.php
    │   ├── librarian.php
    │   ├── transport.php
    │   ├── teacher.php
    │   ├── student.php
    │   └── parent.php
    ├── tests/
    ├── vite.config.js
    └── .env.example
```

Document root for production: `laravel/public`.

---

## Mapping: PHP → Laravel

| PHP layer | Laravel equivalent |
|---|---|
| `includes/functions.php` helpers | `app/Http/Requests/`, `app/Services/`, `app/Helpers.php` (autoloaded), Blade `@can()` |
| `includes/tenant.php` school scope | Tenant middleware + `tenant()` scope on Eloquent models (global scope) |
| `includes/saas.php` plans/trials | `app/Models/School.php` + `app/Services/SaasService.php` |
| `config/db.php` PDO | `config/database.php` + `.env` |
| Plain PHP `requireAuth()` | `auth` middleware + custom role middleware |
| `permission_matrix()` / `can()` | `app/Policies/` + `Gate::define()` |
| PDO prepared statements | Eloquent ORM + query builder (parameterized by default) |
| `e()` XSS escaping | Blade `{{ }}` (auto-escapes) + `{!! !!}` only where explicitly needed |
| CSRF `validateCsrfToken()` | Laravel `@csrf` / `VerifyCsrfToken` middleware |
| Sessions (`startSecureSession`) | Laravel session + `session_regenerate_id` on login |
| `config/db.php` self-healing | Laravel DB connection + migration runner (`php artisan migrate`) |
| `.htaccess` security | Laravel `public/` + web server config (Apache/Nginx) |

---

## Tenant isolation architecture (critical)

Every tenant-owned Eloquent model uses a global scope that appends
`school_id = ?` from the authenticated user's session, so **no query can leak
across tenants**. Policies additionally verify `record->school_id ===
auth()->user()->school_id` before authorizing reads/writes.

- `SuperAdmin` — no school scope (platform-wide).
- All other roles — `school_id` required; `auth()->user()->school_id` used for
  scoping.

---

## Role & permission architecture (10 roles)

| Role | Guard | Scope |
|---|---|---|
| super_admin | platform | all schools |
| school_admin / admin | school | own school |
| principal | school | own school |
| accountant | school | own school |
| hr_manager | school | own school |
| librarian | school | own school |
| transport_manager | school | own school |
| teacher | school | own school + assigned classes |
| student | school | own records |
| parent | school | linked children only |

Authorization via Laravel Policies (`UserPolicy`, `SchoolPolicy`,
`InvoicePolicy`, `PayrollPolicy`, `LibraryPolicy`, `TransportPolicy`, etc.)
registered in `AuthServiceProvider`, enforced with `authorize()` / `@can` /
`can()` in controllers and Blade.

---

## Frontend architecture

- Blade layouts + components (`components/layouts/app.blade.php`,
  `components/nav/sidebar.blade.php`, `components/nav/navbar.blade.php`,
  `components/dashboard/card.blade.php`, `components/table/...`).
- Bootstrap 5 via Vite.
- Role-specific sidebar: only authorized links rendered (convenience; server
  policies enforce real access).
- All forms POST with CSRF token; all state-changing endpoints authorized
  server-side.

---

## Background jobs / notifications

- In-app notifications via `notifications` table + `Notification` model.
- Email notifications only when `MAIL_*` env configured (documented optional).
- No SMS/WhatsApp/GPS unless actual integration exists (documented limitation).

---

## Testing architecture

- PHPUnit (Laravel default).
- `tests/Feature/` — HTTP feature tests per role & module.
- `tests/Unit/` — policy & service unit tests.
- `tests/TenantIsolationTest.php` — cross-tenant access prevention.
- Seeders provide deterministic test users for all 10 roles (isolated test DB
  only; never production).

---

## Security posture

- SQL injection: Eloquent/query builder parameterization (no raw string concat).
- XSS: Blade auto-escaping; `e()` equivalent only where raw output required.
- CSRF: Laravel `VerifyCsrfToken` on all state-changing routes.
- SQLi/XSS/CSV formula injection: ported from PHP helpers where needed.
- File uploads: MIME + extension validation, storage outside `public/`, signed
  temporary URLs for downloads.
- Rate limiting: Laravel `RateLimiter` on login/password-reset.
- Secrets: `.env` excluded from git; `.env.example` placeholders only.
