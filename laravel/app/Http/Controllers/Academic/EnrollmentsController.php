<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\{Course, Enrollment, School, Student};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EnrollmentsController extends Controller
{
    private function school(): int
    {
        $user = auth()->user();
        abort_unless($user->school_id && in_array($user->role, ['school_admin', 'admin', 'principal'], true), 403);
        return $user->school_id;
    }

    public function index()
    {
        $school = $this->school();
        $courses = Course::where('school_id', $school)->active()->orderBy('course_name')->get();
        $students = Student::where('school_id', $school)->active()->orderBy('full_name')->get();
        $enrollments = Enrollment::where('school_id', $school)
            ->whereHas('student', fn ($q) => $q->where('school_id', $school))
            ->whereHas('course', fn ($q) => $q->where('school_id', $school))
            ->with(['student','course'])->latest('id')->paginate(30);
        return view('academic.enrollments.index', compact('courses', 'students', 'enrollments'));
    }

    public function store(Request $request)
    {
        $school = $this->school();
        $data = $request->validate(['course_id' => 'required|integer', 'student_id' => 'required|integer', 'enrollment_date' => 'required|date_format:Y-m-d|before_or_equal:today']);
        DB::transaction(function () use ($school, $data) {
            School::whereKey($school)->lockForUpdate()->firstOrFail();
            $course = Course::where('school_id', $school)->active()->lockForUpdate()->findOrFail($data['course_id']);
            $student = Student::where('school_id', $school)->active()->findOrFail($data['student_id']);
            $existing = Enrollment::where('course_id', $course->id)->where('student_id', $student->id)->first();
            if ($existing) {
                if ($existing->school_id == $school && $existing->status === 'Enrolled') return;
                throw ValidationException::withMessages(['student_id' => 'An enrollment history exists. Do not overwrite it.']);
            }
            if ($course->capacity > 0 && $course->enrollments()->where('school_id', $school)->active()->count() >= $course->capacity) {
                throw ValidationException::withMessages(['course_id' => 'Course capacity reached.']);
            }
            app(\App\Services\TimetableConflicts::class)->checkEnrollment($course, $student->id);
            Enrollment::create($data + ['school_id' => $school, 'status' => 'Enrolled']);
        });
        return back()->with('success', 'Enrollment recorded.');
    }

    public function close(Request $request, int $id)
    {
        $school = $this->school();
        $data = $request->validate(['status' => 'required|in:Completed,Dropped,Withdrawn']);
        DB::transaction(function () use ($school, $data, $id) {
            School::whereKey($school)->lockForUpdate()->firstOrFail();
            $enrollment = Enrollment::where('school_id', $school)->findOrFail($id);
            Course::where('school_id', $school)->lockForUpdate()->findOrFail($enrollment->course_id);
            Student::where('school_id', $school)->findOrFail($enrollment->student_id);
            if (! Enrollment::whereKey($id)->where('school_id', $school)->active()->update($data)) {
                throw ValidationException::withMessages(['status' => 'Only active enrollments may be closed.']);
            }
        });
        return back()->with('success', 'Enrollment closed; history retained.');
    }
}
