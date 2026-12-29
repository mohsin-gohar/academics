<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        \Illuminate\Support\Facades\View::composer('components.app-layout', function ($view) {
            $user = auth()->user();
            $view->with('campusAlertBanner', $user && $user->school_id
                ? \App\Models\EmergencyAlert::visibleTo($user)->latest('id')->limit(3)->get() : collect());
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
