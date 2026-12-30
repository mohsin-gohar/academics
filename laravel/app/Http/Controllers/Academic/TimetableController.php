<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\{ActivityLog, Course, Enrollment, School, Student, Timetable, User};
use App\Services\TimetableConflicts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TimetableController extends Controller
{
    private function manager(Request $request): void
    {
        abort_unless($request->user()->school_id && $request->user()->hasAnyRole(['school_admin', 'admin', 'principal']), 403);
    }

    public function index(Request $request, TimetableConflicts $conflicts)
    {
        $user = $request->user();
        abort_unless($user->school_id && $user->hasAnyRole(['school_admin', 'admin', 'principal', 'teacher', 'student', 'parent']), 403);
        $school = $user->school_id;
        $manage = $user->hasAnyRole(['school_admin', 'admin', 'principal']);
        $children = collect();
        $selected = null;
        $courses = collect();
        if ($manage) {
            $courses = Course::where('school_id', $school)->active()
                ->whereHas('instructor', fn ($q) => $q->where('school_id', $school)->where('role', 'teacher')->where('is_active', true))
                ->with('instructor')->orderBy('course_name')->get();
            // Managers see cancelled history as well; never show cross-school
            // relation data from malformed legacy rows.
            $query = Timetable::where('school_id', $school)
                ->whereHas('course', fn ($q) => $q->where('school_id', $school))
                ->whereHas('teacher', fn ($q) => $q->where('school_id', $school))
                ->with('course', 'teacher');
        } else {
            $query = $conflicts->current($school);
            if ($user->isTeacher()) {
                $query->where('teacher_id', $user->id)->whereHas('course', fn ($q) => $q->where('instructor_id', $user->id));
            } else {
                $students = Student::where('school_id', $school)->active();
                if ($user->isParent()) {
                    $children = (clone $students)->whereHas('parentStudent', fn ($q) => $q->where('school_id', $school)->where('parent_id', $user->id))->orderBy('full_name')->get();
                    $id = $request->filled('student') ? $request->integer('student') : $children->first()?->id;
                    $selected = $id === null ? null : $children->firstWhere('id', $id);
                    abort_if($id !== null && ! $selected, 404);
                } else {
                    $selected = $students->where('user_id', $user->id)->first();
                }
                $courseIds = $selected ? Enrollment::where('school_id', $school)->where('student_id', $selected->id)->active()->pluck('course_id') : [];
                $query->whereIn('course_id', $courseIds);
            }
        }
        $slots = $query->orderBy('start_time')->orderBy('id')->get()->groupBy('day_of_week');
        return view('academic.timetable', compact('slots', 'manage', 'courses', 'children', 'selected'));
    }

    public function store(Request $request, TimetableConflicts $conflicts)
    {
        $this->manager($request);
        $data = $request->validate([
            'course_id' => 'required|integer',
            'day_of_week' => ['required', Rule::in(Timetable::DAYS)],
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'room' => 'nullable|string|max:100',
        ]);
        $school = $request->user()->school_id;
        DB::transaction(function () use ($request, $conflicts, $data, $school) {
            School::whereKey($school)->lockForUpdate()->firstOrFail();
            $course = Course::where('school_id', $school)->active()->lockForUpdate()->findOrFail($data['course_id']);
            abort_unless($course->start_date && $course->end_date && $course->start_date <= $course->end_date, 422, 'Course needs a valid date range.');
            abort_unless(User::whereKey($course->instructor_id)->where('school_id', $school)->where('role', 'teacher')->where('is_active', true)->exists(), 422, 'Course must have an active local teacher.');
            $data['room'] = isset($data['room']) ? trim($data['room']) : null;
            $conflicts->checkNew($course, $data);
            $slot = Timetable::create($data + ['school_id' => $school, 'teacher_id' => $course->instructor_id, 'status' => 'Active',
                'effective_from' => $course->start_date, 'effective_until' => $course->end_date]);
            $this->audit($request, $slot, 'timetable.created');
        });
        return back()->with('success', 'Weekly timetable slot created.');
    }

    public function cancel(Request $request, int $id)
    {
        $this->manager($request);
        $school = $request->user()->school_id;
        DB::transaction(function () use ($request, $id, $school) {
            School::whereKey($school)->lockForUpdate()->firstOrFail();
            $slot = Timetable::where('school_id', $school)->lockForUpdate()->findOrFail($id);
            if ($slot->status === 'Active') {
                $slot->update(['status' => 'Cancelled']);
                $this->audit($request, $slot, 'timetable.cancelled');
            }
        });
        return back()->with('success', 'Timetable slot cancelled; history retained.');
    }

    private function audit(Request $request, Timetable $slot, string $action): void
    {
        ActivityLog::create(['user_id' => $request->user()->id, 'action' => $action,
            'entity_type' => 'timetable', 'entity_id' => $slot->id, 'description' => 'Timetable workflow updated.']);
    }
}
