<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $matrix = $this->permissionMatrix();

        foreach ($matrix as $role => $permissions) {
            foreach ($permissions as $permission) {
                Gate::define($permission, fn (User $user) => $user->hasRole($role));
            }
        }

        // Super admin holds every permission.
        Gate::define('*', fn (User $user) => $user->isSuperAdmin());

        // Convenience: a user may always view their own record.
        Gate::define('view-own', fn (User $user, $model) =>
            optional($model)->user_id === $user->id || $user->isSuperAdmin());
    }

    /**
     * Centralized permission matrix — single source of truth for authorization.
     * Mirrors the legacy permission_matrix() helper.
     *
     * @return array<string, list<string>>
     */
    protected function permissionMatrix(): array
    {
        $schoolAll = [
            'school.manage',
            'academic.manage',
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
                'students.manage',
                'teachers.manage',
                'attendance.manage',
                'exams.manage',
                'grades.enter',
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
                'attendance.manage',
                'grades.enter',
                'reports.view',
            ],
            'student' => [],
            'parent' => [],
        ];
    }
}
