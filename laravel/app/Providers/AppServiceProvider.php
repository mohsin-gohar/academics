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
            $school = $user?->school;
            $view->with('campusAlertBanner', $user && $user->school_id
                ? \App\Models\EmergencyAlert::visibleTo($user)->latest('id')->limit(3)->get() : collect());
            $view->with('institutionLabels', \App\Services\InstitutionProfile::labels($school));
            $view->with('institutionTypeLabel', \App\Services\InstitutionProfile::typeLabel($school));
            $sid = $user?->school_id;
            $view->with('careerEnabled', $sid ? (bool) \Illuminate\Support\Facades\DB::table('campus_career_settings')->where('school_id', $sid)->value('enabled') : false);
            $view->with('recognitionEnabled', $sid ? (bool) \Illuminate\Support\Facades\DB::table('recognition_settings')->where('school_id', $sid)->value('enabled') : false);
            $view->with('unreadMessagesCount', ($user && $sid) ? \App\Models\Message::where('school_id', $sid)->where('receiver_id', $user->id)->where('read_status', false)->count() : 0);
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
                $user->is_active && ($user->isSuperAdmin() || in_array($user->role, $uniqueRoles, true))
            );
        }

        if (! isset($rolesByPermission['*'])) {
            Gate::define('*', fn (User $user) => $user->is_active && $user->isSuperAdmin());
        }

        Gate::define('view-own', fn (User $user, $model) =>
            $user->is_active && ($user->isSuperAdmin() || (optional($model)->user_id === $user->id && (! isset($model->school_id) || (int) $model->school_id === (int) $user->school_id)))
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
