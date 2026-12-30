<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = Auth::user();

        if (! $user->isSuperAdmin()) {
            abort(403, 'You do not have permission to access the Super Admin dashboard.');
        }

        $schoolsList = \App\Models\School::withCount([
            'students as active_students_count' => fn ($q) => $q->where('status', 'Active'),
            'users as teachers_count' => fn ($q) => $q->where('role', 'teacher')->where('is_active', 1),
        ])->orderBy('school_name')->get();
        $totalSchools = $schoolsList->count();
        $activeSchools = $schoolsList->filter(fn ($school) => $school->isAccessible())->count();
        $totalStudents = \App\Models\Student::where('status', 'Active')->count();
        $activeSubs = \Illuminate\Support\Facades\Schema::hasTable('school_subscriptions')
            ? \App\Models\SchoolSubscription::currentlyActive()->count()
            : 0;

        $insights = app(\App\Services\DashboardInsights::class)->forUser($user);
        return view('super-admin.dashboard', compact('user', 'insights', 'schoolsList', 'totalSchools', 'activeSchools', 'totalStudents', 'activeSubs'));
    }
}
