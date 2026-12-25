<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\{Assessment, Attendance, Enrollment, Invoice, SchoolEvent, Student, StudentMark, Task};
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $school = $user->school_id;
        abort_unless($user->role === 'student' && $school, 403);
        $student = Student::where('school_id', $school)->where('user_id', $user->id)->first();
        $events = SchoolEvent::where('school_id', $school)->whereIn('status', ['Upcoming','Ongoing'])
            ->where('event_date', '>=', today()->toDateString())->orderBy('event_date')->limit(5)->get();
        $tasks = Task::where('school_id', $school)->where(function ($query) use ($user, $student) {
            $query->where('user_id', $user->id);
            if ($student) {
                $query->orWhere('student_id', $student->id);
            }
        });
        $pending = (clone $tasks)->where('status', '!=', 'Completed')->count();
        $tasks = $tasks->orderByRaw("CASE WHEN status = 'Completed' THEN 1 ELSE 0 END")
            ->orderBy('due_date')->latest('id')->limit(6)->get();

        $attendance = $scores = $invoices = $upcoming = collect();
        $rate = $average = $balance = null;
        $total = $present = 0;
        if ($student) {
            $id = $student->id;
            $days = Attendance::where('school_id', $school)->where('student_id', $id);
            $total = (clone $days)->count();
            $present = (clone $days)->whereIn('status', ['present', 'late'])->count();
            $rate = $total ? round(100 * $present / $total) : null;
            $attendance = $days->latest('attendance_date')->limit(7)->get();
            $marks = StudentMark::where('student_marks.school_id', $school)->where('student_id', $id)
                ->join('assessments as a', 'a.id', '=', 'student_marks.assessment_id')
                ->where('a.school_id', $school)->where('a.max_marks', '>', 0)->whereNotNull('marks_obtained');
            $summary = (clone $marks)->selectRaw('SUM(marks_obtained) as earned, SUM(a.max_marks) as possible')->first();
            $average = $summary->possible > 0 ? round(100 * $summary->earned / $summary->possible, 1) : null;
            $scores = $marks->latest('student_marks.id')->limit(8)->get(['a.title','a.max_marks','marks_obtained']);
            $courses = Enrollment::where('school_id', $school)->where('student_id', $id)
                ->where('status', 'Enrolled')->select('course_id');
            $upcoming = Assessment::where('school_id', $school)->whereIn('course_id', $courses)
                ->where('due_date', '>=', today()->toDateString())->orderBy('due_date')->limit(6)->get();
            $balance = Invoice::outstanding($school, [$id]);
            $invoices = Invoice::where('school_id', $school)->where('student_id', $id)
                ->where('status', '!=', 'cancelled')
                ->withSum(['payments' => fn ($q) => $q->where('school_id', $school)], 'amount')
                ->latest('id')->limit(8)->get();
        }

        return view('student.dashboard', compact('user', 'student', 'events', 'tasks', 'pending',
            'attendance', 'total', 'present', 'rate', 'average', 'scores', 'balance', 'invoices', 'upcoming'));
    }
}
