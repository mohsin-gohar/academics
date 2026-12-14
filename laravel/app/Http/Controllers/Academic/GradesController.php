<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\StudentMark;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Assessment and marks-entry workflow (staff only).
 *
 * Mirrors the root PHP application's grades module: staff create
 * assessments against a course, then enter marks for the students
 * enrolled in that course. Every query is school-scoped; teachers are
 * additionally restricted to courses they instruct. Marks are validated
 * server-side against the assessment maximum and saved transactionally
 * with an upsert on the (assessment, student) unique pair.
 */
class GradesController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $assessments = Assessment::where('school_id', $schoolId)
            ->with(['course:id,course_code,course_name,instructor_id'])
            ->withCount('marks')
            ->orderByDesc('created_at')
            ->get();

        if ($user->role === 'teacher') {
            $assessments = $assessments->filter(
                fn ($a) => (int) optional($a->course)->instructor_id === (int) $user->id
            )->values();
        }

        return view('academic.grades.index', compact('user', 'assessments'));
    }

    public function create(): View
    {
        $user = Auth::user();

        return view('academic.grades.create', [
            'user' => $user,
            'courses' => $this->accessibleCourses($user),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $validated = $request->validate([
            'course_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:255'],
            'assessment_type' => ['required', 'in:exam,quiz,assignment,project,other'],
            'max_marks' => ['required', 'numeric', 'gt:0', 'max:1000'],
            'weight' => ['required', 'numeric', 'gt:0', 'max:100'],
            'due_date' => ['nullable', 'date'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $course = Course::where('school_id', $schoolId)->find($validated['course_id']);
        if (! $course) {
            return back()->withErrors(['course_id' => 'Course not found in your school.'])->withInput();
        }

        if ($user->role === 'teacher' && (int) $course->instructor_id !== (int) $user->id) {
            abort(403, 'You can only create assessments for courses you instruct.');
        }

        $assessment = Assessment::create([
            'school_id' => $schoolId,
            'course_id' => $course->id,
            'title' => $validated['title'],
            'assessment_type' => $validated['assessment_type'],
            'max_marks' => $validated['max_marks'],
            'weight' => $validated['weight'],
            'due_date' => $validated['due_date'] ?? null,
            'description' => $validated['description'] ?? null,
            'created_by' => $user->id,
        ]);

        return redirect()
            ->route('academic.grades.enter', $assessment->id)
            ->with('success', 'Assessment created. You can now enter marks.');
    }

    public function enter(string $id): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $assessment = Assessment::where('school_id', $schoolId)
            ->with('course:id,course_code,course_name,instructor_id')
            ->findOrFail($id);

        if ($user->role === 'teacher' && (int) optional($assessment->course)->instructor_id !== (int) $user->id) {
            abort(403, 'You can only enter marks for courses you instruct.');
        }

        $students = Enrollment::query()
            ->where('enrollments.course_id', $assessment->course_id)
            ->where('enrollments.status', 'Enrolled')
            ->where('enrollments.school_id', $schoolId)
            ->join('students', 'students.id', '=', 'enrollments.student_id')
            ->where('students.school_id', $schoolId)
            ->orderBy('students.full_name')
            ->get([
                'students.id',
                'students.full_name',
                'students.student_number',
                'students.status as student_status',
            ]);

        $existing = StudentMark::where('assessment_id', $assessment->id)
            ->whereIn('student_id', $students->pluck('id'))
            ->get()
            ->keyBy('student_id');

        return view('academic.grades.enter', compact('user', 'assessment', 'students', 'existing'));
    }

    public function saveMarks(Request $request, string $id): RedirectResponse
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $assessment = Assessment::where('school_id', $schoolId)
            ->with('course:id,course_code,course_name,instructor_id')
            ->findOrFail($id);

        if ($user->role === 'teacher' && (int) optional($assessment->course)->instructor_id !== (int) $user->id) {
            abort(403, 'You can only enter marks for courses you instruct.');
        }

        $marksInput = (array) $request->input('marks', []);
        $remarksInput = (array) $request->input('remarks', []);
        $maxMarks = (float) $assessment->max_marks;

        $enrolledIds = Enrollment::query()
            ->where('course_id', $assessment->course_id)
            ->where('status', 'Enrolled')
            ->where('school_id', $schoolId)
            ->pluck('student_id')
            ->flip();

        $errors = [];
        $toSave = [];

        foreach ($marksInput as $studentId => $raw) {
            $studentId = (int) $studentId;
            $raw = trim((string) $raw);

            if ($raw === '') {
                continue;
            }

            if (! $enrolledIds->has($studentId)) {
                $errors[] = "Student #{$studentId} is not enrolled in this course.";
                continue;
            }

            if (! is_numeric($raw) || (float) $raw < 0 || (float) $raw > $maxMarks) {
                $errors[] = "Marks for student #{$studentId} must be between 0 and {$maxMarks}.";
                continue;
            }

            $remarks = trim((string) ($remarksInput[$studentId] ?? ''));
            $toSave[$studentId] = [
                'marks_obtained' => round((float) $raw, 2),
                'remarks' => $remarks !== '' ? $remarks : null,
            ];
        }

        if ($errors !== []) {
            return back()->withErrors(['marks' => $errors])->withInput();
        }

        $now = now();
        DB::transaction(function () use ($toSave, $assessment, $user, $now) {
            foreach ($toSave as $studentId => $data) {
                StudentMark::updateOrCreate(
                    ['assessment_id' => $assessment->id, 'student_id' => $studentId],
                    array_merge($data, [
                        'school_id' => $assessment->school_id,
                        'graded_by' => $user->id,
                        'graded_at' => $now,
                    ])
                );
            }
        });

        $saved = count($toSave);

        return redirect()
            ->route('academic.grades.enter', $assessment->id)
            ->with('success', "Saved {$saved} mark" . ($saved === 1 ? '' : 's') . ' for "' . $assessment->title . '".');
    }

    private function accessibleCourses($user)
    {
        $query = Course::where('school_id', $user->school_id)->orderBy('course_name');

        if ($user->role === 'teacher') {
            $query->where('instructor_id', $user->id);
        }

        return $query->get(['id', 'course_code', 'course_name']);
    }
}
