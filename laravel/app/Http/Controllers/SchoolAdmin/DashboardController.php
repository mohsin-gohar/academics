<?php

namespace App\Http\Controllers\SchoolAdmin;

use App\Http\Controllers\Controller;
use App\Models\{Attendance, SchoolEvent, Student, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = Auth::user();

        if (! in_array($user->role, ['school_admin', 'admin'], true)) {
            abort(403, 'You do not have permission to access the School Admin dashboard.');
        }

        $sid = $user->school_id;
        $school = $user->school;
        $studentCount = Student::where('school_id', $sid)->where('status', 'Active')->count();
        $teacherCount = User::where('school_id', $sid)->where('role', 'teacher')->where('is_active', 1)->count();
        $staffCount = User::where('school_id', $sid)->whereNotIn('role', ['student', 'parent', 'super_admin'])->where('is_active', 1)->count();
        $attTotal = Attendance::where('school_id', $sid)->whereDate('attendance_date', now()->toDateString())->count();
        $attPresent = Attendance::where('school_id', $sid)->whereDate('attendance_date', now()->toDateString())->whereIn('status', ['present', 'late'])->count();
        $attRate = $attTotal > 0 ? round(($attPresent / $attTotal) * 100).'%' : '—';
        $recentStudents = Student::where('school_id', $sid)->latest('id')->limit(6)->get();
        $upcomingEvents = SchoolEvent::where('school_id', $sid)->whereDate('event_date', '>=', now()->toDateString())->where('status', '!=', 'Cancelled')->orderBy('event_date')->limit(5)->get();

        $insights = app(\App\Services\DashboardInsights::class)->forUser($user);

        return view('school-admin.dashboard', compact(
            'user',
            'school',
            'insights',
            'studentCount',
            'teacherCount',
            'staffCount',
            'attRate',
            'recentStudents',
            'upcomingEvents'
        ));
    }
}
