<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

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

        $courses = Course::where('school_id', $schoolId)
            ->with('instructor')
            ->orderBy('course_name')
            ->get();

        return view('teacher.courses.index', compact('user', 'courses'));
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
            'course_code' => [
                'required', 'string', 'max:50',
                \Illuminate\Validation\Rule::unique('courses', 'course_code')
                    ->where(fn ($q) => $q->where('school_id', $schoolId)),
            ],
            'course_name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'credits' => ['required', 'integer', 'min:1'],
            'instructor_id' => [
                'nullable',
                \Illuminate\Validation\Rule::exists('users', 'id')
                    ->where(fn ($q) => $q->where('school_id', $schoolId)),
            ],
            'schedule' => ['nullable', 'string', 'max:100'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'capacity' => ['required', 'integer', 'min:1'],
            'status' => ['required', 'in:Active,Inactive'],
        ]);

        // Verify instructor belongs to the same school (defense in depth; the
        // scoped exists rule above already rejects cross-school ids during
        // validation). Null $schoolId (platform admin without a school) can
        // never assign an instructor.
        $instructorId = $request->input('instructor_id');
        if ($instructorId !== null && $instructorId !== '') {
            $instructor = User::where('school_id', $schoolId)->where('id', $instructorId)->first();
            if (! $instructor) {
                abort(403, 'Instructor does not belong to your school.');
            }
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

        $course = Course::where('school_id', $schoolId)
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

        $course = Course::where('school_id', $schoolId)
            ->where('id', $id)
            ->firstOrFail();

        // Authorization: only teacher who created the course or staff can update
        Gate::authorize('manage courses', $user);

        $request->validate([
            'course_code' => [
                'required', 'string', 'max:50',
                \Illuminate\Validation\Rule::unique('courses', 'course_code')
                    ->where(fn ($q) => $q->where('school_id', $schoolId))
                    ->ignore($course->id),
            ],
            'course_name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'credits' => ['required', 'integer', 'min:1'],
            'instructor_id' => [
                'nullable',
                \Illuminate\Validation\Rule::exists('users', 'id')
                    ->where(fn ($q) => $q->where('school_id', $schoolId)),
            ],
            'schedule' => ['nullable', 'string', 'max:100'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'capacity' => ['required', 'integer', 'min:1'],
            'status' => ['required', 'in:Active,Inactive'],
        ]);

        // Verify instructor belongs to the same school (defense in depth; the
        // scoped exists rule above already rejects cross-school ids during
        // validation). Null $schoolId (platform admin without a school) can
        // never assign an instructor.
        $instructorId = $request->input('instructor_id');
        if ($instructorId !== null && $instructorId !== '') {
            $instructor = User::where('school_id', $schoolId)->where('id', $instructorId)->first();
            if (! $instructor) {
                abort(403, 'Instructor does not belong to your school.');
            }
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

        return back()->with('success', 'Course updated successfully.');
    }

    public function destroy(string $id)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        \Illuminate\Support\Facades\Gate::authorize('manage courses', $user);

        $course = Course::where('school_id', $schoolId)
            ->where('id', $id)
            ->firstOrFail();

        $course->delete();

        return back()->with('success', 'Course deleted successfully.');
    }
}