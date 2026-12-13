<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\Course;
use App\Models\Attendance;
use App\Models\Assignment;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = Auth::user();

        if ($user->role !== 'teacher') {
            abort(403, 'You do not have permission to access the Teacher dashboard.');
        }

        $schoolId = $user->school_id;

        // Get assigned courses
        $courses = Course::where('school_id', $schoolId)
            ->where('instructor_id', $user->id)
            ->orWhereHas('instructor', function ($query) use ($user) {
                $query->where('school_id', $schoolId)->where('user_id', $user->id);
            })
            ->with('students')
            ->get();

        // Get student attendance summary
        $attendanceSummary = [];
        foreach ($courses as $course) {
            foreach ($course->students as $student) {
                $attendance = Attendance::where('school_id', $schoolId)
                    ->where('student_id', $student->id)
                    ->count();
                $attendanceSummary[$student->id] = [
                    'present' => Attendance::where('school_id', $schoolId)
                        ->where('student_id', $student->id)
                        ->where('status', 'Present')
                        ->count(),
                    'absent' => Attendance::where('school_id', $schoolId)
                        ->where('student_id', $student->id)
                        ->where('status', 'Absent')
                        ->count(),
                    'total' => $attendance,
                ];
            }
        }

        // Get recent assignments
        $assignments = Assignment::where('school_id', $schoolId)
            ->where('created_by', $user->id)
            ->latest()
            ->take(5)
            ->get();

        return view('teacher.dashboard', compact('user', 'courses', 'attendanceSummary', 'assignments'));
    }

    public function takeAttendance(Request $request): \Illuminate\Http\RedirectResponse
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $request->validate([
            'course_id' => ['required', 'exists:courses,id'],
            'student_id' => ['required', 'exists:students,user_id'],
            'status' => ['required', 'in:Present,Absent'],
            'date' => ['required', 'date'],
        ]);

        // Check if attendance already exists for this student/course/date
        $existing = Attendance::where('school_id', $schoolId)
            ->where('course_id', $request->course_id)
            ->where('student_id', $request->student_id)
            ->where('date', $request->date)
            ->first();

        if ($existing) {
            $existing->update(['status' => $request->status]);
        } else {
            Attendance::create([
                'school_id' => $schoolId,
                'course_id' => $request->course_id,
                'student_id' => $request->student_id,
                'teacher_id' => $user->id,
                'date' => $request->date,
                'status' => $request->status,
            ]);
        }

        return back()->with('success', 'Attendance recorded successfully.');
    }

    public function assignmentCreate(Request $request): \Illuminate\Http\RedirectResponse
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $request->validate([
            'course_id' => ['required', 'exists:courses,id'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'due_date' => ['required', 'date'],
            'max_score' => ['required', 'numeric', 'min:0.01'],
        ]);

        Assignment::create([
            'school_id' => $schoolId,
            'course_id' => $request->course_id,
            'title' => $request->title,
            'description' => $request->description,
            'due_date' => $request->due_date,
            'max_score' => $request->max_score,
            'created_by' => $user->id,
        ]);

        return back()->with('success', 'Assignment created successfully.');
    }

    public function assignmentSubmit(Request $request): \Illuminate\Http\RedirectResponse
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $request->validate([
            'assignment_id' => ['required', 'exists:assignments,id'],
            'student_id' => ['required', 'exists:students,user_id'],
            'score' => ['nullable', 'numeric', 'min:0'],
            'submission_file' => ['nullable', 'file', 'max:10000'],
        ]);

        $assignment = Assignment::where('school_id', $schoolId)
            ->where('id', $request->assignment_id)
            ->firstOrFail();

        // Check if submission already exists
        $submission = $assignment->submissions()
            ->where('student_id', $request->student_id)
            ->first();

        if ($submission) {
            $submission->update(['score' => $request->score, 'submitted_at' => now()]);
        } else {
            $submission = $assignment->submissions()->create([
                'school_id' => $schoolId,
                'assignment_id' => $request->assignment_id,
                'student_id' => $request->student_id,
                'score' => $request->score,
                'submitted_at' => now(),
            ]);
        }

        return back()->with('success', 'Assignment submission recorded successfully.');
    }
}