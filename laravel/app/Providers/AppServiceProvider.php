<?php

namespace App\Providers;

use App\Models\User;
use App\Services\MalwareScan\ClamAvScanner;
use App\Services\MalwareScan\NoScanner;
use App\Services\MalwareScan\Scanner;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Malware scanning for uploads. Disabled by default: nothing is ever
        // claimed to be scanned unless a scanner actually ran.
        $this->app->bind(Scanner::class, function ($app) {
            $config = $app['config']->get('security.malware_scan', []);

            if ((bool) ($config['enabled'] ?? false) && ($config['driver'] ?? 'clamav') === 'clamav') {
                return new ClamAvScanner(
                    (string) ($config['host'] ?? '127.0.0.1'),
                    (int) ($config['port'] ?? 3310),
                    (float) ($config['timeout_seconds'] ?? 10.0),
                    (int) ($config['max_chunk_bytes'] ?? 1048576),
                );
            }

            return new NoScanner();
        });
    }

    public function boot(): void
    {
        // Account-agnostic rate limits for the password flows. The forgot
        // password limiter keys on IP + normalized email and on the bare IP,
        // independent of whether the address exists, so a nonexistent email
        // is throttled exactly like an existing one (no enumeration oracle
        // via rate-limit behaviour).
        RateLimiter::for('password-email', function (Request $request) {
            $input = $request->input('email');
            $email = is_string($input) ? mb_strtolower(trim($input)) : '';

            return [
                Limit::perMinute(5)->by('password-email:' . $request->ip() . '|' . $email),
                Limit::perMinute(20)->by('password-email-ip:' . $request->ip()),
            ];
        });

        // Token redemption attempts: hashed tokens are 256-bit, but this cap
        // closes the redemption endpoint to brute-force tooling regardless.
        RateLimiter::for('password-reset', function (Request $request) {
            return [
                Limit::perMinute(10)->by('password-reset:' . $request->ip()),
            ];
        });

        // Public school registration: mirrors the root application's cap
        // (6 attempts per hour per IP) so the global email-uniqueness check
        // cannot be probed at speed to enumerate registered addresses.
        RateLimiter::for('register', function (Request $request) {
            $input = $request->input('admin_email');
            $email = is_string($input) ? mb_strtolower(trim($input)) : '';

            return [
                Limit::perHour(6)->by('register-ip:' . $request->ip()),
                Limit::perHour(10)->by('register-email:' . $email),
            ];
        });

        $matrix = $this->permissionMatrix();

        // Aggregate all roles allowed for each permission so multi-role gates work properly.
        $rolesByPermission = [];
        foreach ($matrix as $role => $permissions) {
            foreach ($permissions as $permission) {
                $rolesByPermission[$permission][] = $role;
            }
        }

        foreach ($rolesByPermission as $permission => $allowedRoles) {
            $uniqueRoles = array_values(array_unique($allowedRoles));
            Gate::define($permission, fn (User $user) =>
                $user->isSuperAdmin() || in_array($user->role, $uniqueRoles, true)
            );
        }

        if (! isset($rolesByPermission['*'])) {
            Gate::define('*', fn (User $user) => $user->isSuperAdmin());
        }

        Gate::define('view-own', fn (User $user, $model) =>
            optional($model)->user_id === $user->id || $user->isSuperAdmin()
        );
    }

    protected function permissionMatrix(): array
    {
        $schoolAll = [
            'school.manage',
            'academic.manage',
            'courses.manage',
            'manage courses',
            'students.manage',
            'teachers.manage',
            'attendance.manage',
            'exams.manage',
            'grades.enter',
            'fees.manage',
            'payments.record',
            'expenses.manage',
            'expenses.approve',
            'leave.approve',
            'hr.manage',
            'payroll.manage',
            'library.manage',
            'transport.manage',
            'reports.view',
            'announcements.manage',
        ];

        return [
            'super_admin' => array_merge(['*', 'platform.manage'], $schoolAll),
            'school_admin' => $schoolAll,
            'admin' => $schoolAll,
            'principal' => [
                'academic.manage',
                'courses.manage',
                'manage courses',
                'students.manage',
                'teachers.manage',
                'attendance.manage',
                'exams.manage',
                'grades.enter',
                'expenses.manage',
                'expenses.approve',
                'leave.approve',
                'reports.view',
                'announcements.manage',
            ],
            'accountant' => [
                'fees.manage',
                'payments.record',
                'expenses.manage',
                'reports.view',
            ],
            'hr_manager' => [
                'hr.manage',
                'payroll.manage',
                'leave.approve',
                'teachers.manage',
                'reports.view',
            ],
            'librarian' => [
                'library.manage',
                'reports.view',
            ],
            'transport_manager' => [
                'transport.manage',
                'reports.view',
            ],
            'teacher' => [
                'courses.manage',
                'manage courses',
                'attendance.manage',
                'grades.enter',
                'reports.view',
            ],
            'student' => [],
            'parent' => [],
        ];
    }
}
