<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\{Attendance, Student, Task};
use App\Services\StudentAcademicRecord;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private function student(): ?Student
    {
        $user = auth()->user();
        abort_unless($user->role === 'student' && $user->school_id, 403);
        // Ambiguous legacy account linkage must not pick an arbitrary student.
        $students = Student::where('school_id', $user->school_id)->where('user_id', $user->id)->limit(2)->get();
        abort_if($students->count() > 1, 409, 'Ask your school to resolve duplicate student linkage.');
        return $students->first();
    }

    private function tasks(?Student $student)
    {
        $user = auth()->user();
        return Task::where('school_id', $user->school_id)->where(function ($q) use ($student, $user) {
            $q->where(fn ($q) => $q->whereNull('student_id')->where('user_id', $user->id));
            if ($student) $q->orWhere('student_id', $student->id);
        });
    }

    public function __invoke(Request $request): View
    {
        $u = auth()->user();
        $st = $this->student();
        $attendance = $st ? Attendance::where('school_id', $u->school_id)->where('student_id', $st->id) : null;
        $total = $attendance?->count() ?? 0;
        $present = $attendance?->whereIn('status', ['present', 'late'])->count() ?? 0;
        $attPct = $total ? round($present / $total * 100).'%' : '—';
        $pendingTasks = $this->tasks($st)->whereIn('status', ['Pending','In Progress'])->count();
        $tasksList = $this->tasks($st)->latest('id')->paginate(20);
        $record = $st ? StudentAcademicRecord::forStudent($st) : ['assessments' => collect(), 'results' => collect()];
        $insights = app(\App\Services\DashboardInsights::class)->forUser($u);
        return view('student.dashboard', compact('u','st','attPct','pendingTasks','tasksList','record','insights'));
    }

    public function completeTask(int $id)
    {
        $task = $this->tasks($this->student())->findOrFail($id);
        $this->tasks($this->student())->whereKey($task->id)->whereIn('status', ['Pending','In Progress'])
            ->update(['status' => 'Completed', 'completed_at' => now()]);
        return back()->with('success', 'Task completion recorded. This does not record an assessment grade.');
    }
}
