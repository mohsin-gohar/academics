<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CoursesController extends Controller
{
    public function index(): View
    {
        return $this->__invoke();
    }

    public function show(string $id): View
    {
        return $this->edit($id);
    }

    public function __invoke(): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $filters = validator(request()->query(), [
            'q' => 'nullable|string|max:100',
            'status' => 'nullable|in:Active,Inactive,Archived',
        ])->validate();
        $q = trim($filters['q'] ?? '');
        $status = $filters['status'] ?? '';
        $courses = Course::where('school_id', $schoolId)->when($user->isTeacher(), fn ($query) => $query->where('instructor_id', $user->id))
            ->with(['instructor' => fn ($query) => $query->where('school_id', $schoolId)])
            ->withCount(['enrollments as active_enrollments_count' => fn ($query) => $query->where('school_id', $schoolId)->active()])
            ->when($q !== '', function ($query) use ($q) {
                $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q).'%';
                $query->where(fn ($query) => $query->whereRaw("course_name LIKE ? ESCAPE '!'", [$term])
                    ->orWhereRaw("course_code LIKE ? ESCAPE '!'", [$term]));
            })
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->orderBy('course_name')->orderBy('id')->paginate(25)
            ->appends(array_filter(['q' => $q, 'status' => $status], fn ($value) => $value !== ''));

        return view('teacher.courses.index', compact('user', 'courses', 'q', 'status'));
    }

    public function create(): View
    {
        $user = Auth::user();

        // Authorization: only teachers can access course creation
        Gate::authorize('manage courses', $user);

        return view('teacher.courses.create', compact('user'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        // Authorization: only teachers can create courses
        Gate::authorize('manage courses', $user);

        $request->validate([
            'course_code' => ['required', 'string', 'max:20', Rule::unique('courses', 'course_code')->where('school_id', $schoolId)],
            'course_name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'credits' => ['required', 'integer', 'min:1'],
            'instructor_id' => ['nullable', 'exists:users,id'],
            'schedule' => ['nullable', 'string', 'max:100'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'capacity' => ['required', 'integer', 'min:1'],
            'status' => ['required', 'in:Active,Inactive,Archived'],
        ]);

        // Verify instructor belongs to the same school
        $instructorId = $request->instructor_id;
        if ($user->isTeacher()) {
            abort_unless(! $instructorId || (int) $instructorId === $user->id, 403);
            $instructorId = $user->id;
        }
        if ($instructorId) {
            abort_unless(User::whereKey($instructorId)->where('school_id', $schoolId)->where('role', 'teacher')->where('is_active', true)->exists(), 403);
        }

        $course = Course::create([
            'school_id' => $schoolId,
            'course_code' => $request->course_code,
            'course_name' => $request->course_name,
            'description' => $request->description,
            'credits' => $request->credits,
            'instructor_id' => $instructorId,
            'schedule' => $request->schedule,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'capacity' => $request->capacity,
            'status' => $request->status,
            'created_by' => $user->id,
        ]);

        return back()->with('success', 'Course created successfully.');
    }

    public function edit(string $id): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $course = Course::where('school_id', $schoolId)->when($user->isTeacher(), fn ($q) => $q->where('instructor_id', $user->id))
            ->where('id', $id)
            ->with('instructor')
            ->firstOrFail();

        // Authorization: only teacher who created the course or staff can edit
        Gate::authorize('manage courses', $user);

        return view('teacher.courses.edit', compact('user', 'course'));
    }

    public function update(Request $request, string $id)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $course = Course::where('school_id', $schoolId)->when($user->isTeacher(), fn ($q) => $q->where('instructor_id', $user->id))
            ->where('id', $id)
            ->firstOrFail();

        // Authorization: only teacher who created the course or staff can update
        Gate::authorize('manage courses', $user);

        $request->validate([
            'course_code' => ['required', 'string', 'max:20', Rule::unique('courses', 'course_code')->where('school_id', $schoolId)->ignore($course->id)],
            'course_name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'credits' => ['required', 'integer', 'min:1'],
            'instructor_id' => ['nullable', 'exists:users,id'],
            'schedule' => ['nullable', 'string', 'max:100'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'capacity' => ['required', 'integer', 'min:1'],
            'status' => ['required', 'in:Active,Inactive,Archived'],
        ]);

        // Verify instructor belongs to the same school
        $instructorId = $request->instructor_id;
        if ($user->isTeacher()) {
            abort_unless(! $instructorId || (int) $instructorId === $user->id, 403);
            $instructorId = $user->id;
        }
        if ($instructorId) {
            abort_unless(User::whereKey($instructorId)->where('school_id', $schoolId)->where('role', 'teacher')->where('is_active', true)->exists(), 403);
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($course, $user, $schoolId, $request, $instructorId) {
            \App\Models\School::whereKey($schoolId)->lockForUpdate()->firstOrFail();
            $course = Course::where('school_id', $schoolId)->when($user->isTeacher(), fn ($q) => $q->where('instructor_id', $user->id))->lockForUpdate()->findOrFail($course->id);
            if ((int) $request->capacity < $course->enrollments()->where('school_id', $schoolId)->active()->count()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['capacity' => 'Capacity cannot be smaller than the number of active enrollments.']);
            }
            if ($course->timetables()->active()->exists() && (
                (int) $course->instructor_id !== (int) $instructorId || $course->status !== $request->status
                || $course->start_date?->format('Y-m-d') !== $request->start_date
                || $course->end_date?->format('Y-m-d') !== $request->end_date)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['course' => 'Cancel active timetable slots before changing the course instructor, dates or status.']);
            }
            $course->update([
                'course_code' => $request->course_code,
                'course_name' => $request->course_name,
                'description' => $request->description,
                'credits' => $request->credits,
                'instructor_id' => $instructorId,
                'schedule' => $request->schedule,
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'capacity' => $request->capacity,
                'status' => $request->status,
            ]);
        });
        return back()->with('success', 'Course updated successfully.');
    }

    public function destroy(string $id)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $course = Course::where('school_id', $schoolId)->when($user->isTeacher(), fn ($q) => $q->where('instructor_id', $user->id))
            ->where('id', $id)
            ->firstOrFail();

        return \Illuminate\Support\Facades\DB::transaction(function () use ($course, $user, $schoolId) {
            \App\Models\School::whereKey($schoolId)->lockForUpdate()->firstOrFail();
            $course = Course::where('school_id', $schoolId)->when($user->isTeacher(), fn ($q) => $q->where('instructor_id', $user->id))->lockForUpdate()->findOrFail($course->id);
            if ($course->timetables()->exists() || $course->enrollments()->exists() || $course->assessments()->exists() || \App\Models\Task::where('course_id', $course->id)->exists()
                || \App\Models\CourseTopic::where('course_id', $course->id)->exists()
                || \App\Models\CourseLearningResource::where('course_id', $course->id)->exists()) {
                return back()->withErrors(['course' => 'The course has academic history. Archive it instead of deleting it.']);
            }
            $course->delete();

            return back()->with('success', 'Course deleted successfully.');
        });
    }
}