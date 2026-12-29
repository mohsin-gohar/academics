<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\Attendance;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\StudentMark;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = Auth::user();
        abort_unless($user->role === 'teacher' && $user->school_id, 403);
        $schoolId = $user->school_id;

        $courses = Course::where('school_id', $schoolId)
            ->where('instructor_id', $user->id)
            ->with(['enrollments' => fn ($q) => $q->where('school_id', $schoolId)->where('status', 'Enrolled')
                ->whereHas('student', fn ($s) => $s->where('school_id', $schoolId))->with('student')])
            ->orderBy('course_name')->get();

        $students = $courses->flatMap(fn ($c) => $c->enrollments->pluck('student'))->filter()->unique('id');
        $attendance = Attendance::where('school_id', $schoolId)->whereIn('student_id', $students->pluck('id'))
            ->selectRaw('student_id, status, count(*) as total')->groupBy('student_id', 'status')->get()->groupBy('student_id');
        $attendanceSummary = $students->map(fn ($student) => [
            'name' => $student->full_name,
            'present' => $attendance->get($student->id, collect())->where('status', 'present')->sum('total'),
            'absent' => $attendance->get($student->id, collect())->where('status', 'absent')->sum('total'),
            'total' => $attendance->get($student->id, collect())->sum('total'),
        ]);

        $assignments = Assessment::where('school_id', $schoolId)
            ->whereIn('course_id', $courses->pluck('id'))->where('assessment_type', 'assignment')
            ->latest()->get()->groupBy('course_id');

        $tasks = \App\Models\Task::where('school_id', $schoolId)->whereIn('course_id', $courses->pluck('id'))
            ->whereHas('student', fn ($q) => $q->where('school_id', $schoolId))
            ->with('student')->latest('id')->get()->groupBy('course_id');
        $insights = app(\App\Services\DashboardInsights::class)->forUser($user);
        return view('teacher.dashboard', compact('user', 'courses', 'attendanceSummary', 'assignments', 'tasks', 'insights'));
    }

    private function ownedCourse(int $id): Course
    {
        $user = Auth::user();
        abort_unless($user->role === 'teacher' && $user->school_id, 403);

        return Course::where('school_id', $user->school_id)->where('instructor_id', $user->id)->findOrFail($id);
    }

    private function enrolledStudent(Course $course, int $id): Student
    {
        abort_unless(Enrollment::where('school_id', $course->school_id)->where('course_id', $course->id)
            ->where('student_id', $id)->where('status', 'Enrolled')->exists(), 403);

        return Student::where('school_id', $course->school_id)->findOrFail($id);
    }

    public function takeAttendance(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'course_id' => ['required', 'integer'],
            'student_id' => ['required', 'integer'],
            'status' => ['required', 'in:present,absent,late,excused'],
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ]);
        $course = $this->ownedCourse($data['course_id']);
        $student = $this->enrolledStudent($course, $data['student_id']);

        // The existing schema records daily attendance, not per-course attendance.
        Attendance::upsert([[
            'school_id' => $course->school_id, 'student_id' => $student->id,
            'attendance_date' => $data['date'], 'status' => $data['status'], 'marked_by' => Auth::id(),
        ]], ['school_id', 'student_id', 'attendance_date'], ['status', 'marked_by']);

        return back()->with('success', 'Daily attendance recorded.');
    }

    public function taskCreate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'course_id' => 'required|integer', 'student_id' => 'required|integer',
            'title' => 'required|string|max:200', 'description' => 'nullable|string|max:5000',
            'priority' => 'required|in:Low,Medium,High,Urgent', 'due_date' => 'required|date_format:Y-m-d',
        ]);
        $course = $this->ownedCourse($data['course_id']);
        abort_unless($course->status === 'Active', 422);
        $student = $this->enrolledStudent($course, $data['student_id']);
        if (! $student->user_id || ! \App\Models\User::whereKey($student->user_id)->where('school_id', $course->school_id)->where('role', 'student')->where('is_active', true)->exists()) {
            throw ValidationException::withMessages(['student_id' => 'Student needs an active linked portal account.']);
        }
        \App\Models\Task::create($data + ['school_id' => $course->school_id, 'user_id' => $student->user_id, 'status' => 'Pending']);
        return back()->with('success', 'Task assigned. Completion does not award marks.');
    }

    public function assignmentCreate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'course_id' => ['required', 'integer'], 'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'], 'due_date' => ['required', 'date_format:Y-m-d'],
            'max_score' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:999999.99'],
        ]);
        $course = $this->ownedCourse($data['course_id']);
        Assessment::create([
            'school_id' => $course->school_id, 'course_id' => $course->id, 'title' => $data['title'],
            'assessment_type' => 'assignment', 'description' => $data['description'] ?? null,
            'due_date' => $data['due_date'], 'max_marks' => $data['max_score'], 'created_by' => Auth::id(),
        ]);

        return back()->with('success', 'Assignment created.');
    }

    public function assignmentSubmit(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'assignment_id' => ['required', 'integer'], 'student_id' => ['required', 'integer'],
            'score' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'submission_file' => ['prohibited'],
        ]);
        $user = Auth::user();
        $assessment = Assessment::where('school_id', $user->school_id)->where('assessment_type', 'assignment')
            ->findOrFail($data['assignment_id']);
        if ($assessment->accepts_text_submissions) {
            throw ValidationException::withMessages(['assignment_id' => 'Use the text assignment review desk to release grades for online work.']);
        }
        $course = $this->ownedCourse($assessment->course_id);
        $student = $this->enrolledStudent($course, $data['student_id']);
        if ((float) $data['score'] > (float) $assessment->max_marks) {
            throw ValidationException::withMessages(['score' => 'Score cannot exceed the maximum marks.']);
        }
        StudentMark::upsert([[
            'school_id' => $course->school_id, 'assessment_id' => $assessment->id, 'student_id' => $student->id,
            'marks_obtained' => $data['score'], 'graded_by' => $user->id, 'graded_at' => now(),
        ]], ['assessment_id', 'student_id'], ['marks_obtained', 'graded_by', 'graded_at']);

        return back()->with('success', 'Assignment grade recorded.');
    }
}
