<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\{ActivityLog, Course, CourseAttendance, Enrollment, ParentStudent, Student};
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CourseAttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user && $user->school_id, 403);
        $schoolId = (int) $user->school_id;

        if (in_array($user->role, ['student', 'parent'], true)) {
            $studentIds = $user->role === 'student'
                ? Student::where('school_id', $schoolId)->where('user_id', $user->id)->pluck('id')->all()
                : ParentStudent::where('school_id', $schoolId)->where('parent_id', $user->id)->pluck('student_id')->all();

            $records = CourseAttendance::where('school_id', $schoolId)
                ->whereIn('student_id', $studentIds ?: [-1])
                ->with(['course' => fn ($q) => $q->where('school_id', $schoolId), 'student' => fn ($q) => $q->where('school_id', $schoolId)])
                ->orderByDesc('session_date')
                ->orderByDesc('id')
                ->paginate(30);

            $summary = CourseAttendance::where('school_id', $schoolId)
                ->whereIn('student_id', $studentIds ?: [-1])
                ->selectRaw("course_id, student_id, COUNT(*) as total, SUM(CASE WHEN status IN ('present','late') THEN 1 ELSE 0 END) as attended")
                ->groupBy('course_id', 'student_id')
                ->with(['course' => fn ($q) => $q->where('school_id', $schoolId), 'student' => fn ($q) => $q->where('school_id', $schoolId)])
                ->get();

            return view('academic.course-attendance', [
                'canMark' => false,
                'courses' => collect(),
                'selectedCourse' => null,
                'roster' => collect(),
                'existing' => collect(),
                'sessionDate' => today()->toDateString(),
                'sessionLabel' => 'Regular Session',
                'records' => $records,
                'summary' => $summary,
            ]);
        }

        abort_unless(in_array($user->role, ['school_admin', 'admin', 'principal', 'teacher'], true), 403);

        $coursesQuery = Course::where('school_id', $schoolId)->active()->orderBy('course_name');
        if ($user->role === 'teacher') {
            $coursesQuery->where('instructor_id', $user->id);
        }
        $courses = $coursesQuery->get();

        $selectedCourseId = $request->integer('course_id') ?: ($courses->first()?->id);
        $selectedCourse = $selectedCourseId ? $courses->firstWhere('id', $selectedCourseId) : null;
        if ($request->filled('course_id') && ! $selectedCourse) {
            abort(403);
        }

        $sessionDate = $request->validate(['session_date' => ['nullable', 'date_format:Y-m-d']])['session_date'] ?? today()->toDateString();
        $sessionLabel = trim((string) $request->query('session_label', 'Regular Session')) ?: 'Regular Session';

        $roster = collect();
        $existing = collect();
        $records = collect();

        if ($selectedCourse) {
            $roster = Enrollment::where('school_id', $schoolId)
                ->where('course_id', $selectedCourse->id)
                ->where('status', 'Enrolled')
                ->whereHas('student', fn ($q) => $q->where('school_id', $schoolId)->active())
                ->with('student')
                ->get()
                ->pluck('student')
                ->filter()
                ->sortBy('full_name')
                ->values();

            $existing = CourseAttendance::where('school_id', $schoolId)
                ->where('course_id', $selectedCourse->id)
                ->whereDate('session_date', $sessionDate)
                ->where('session_label', $sessionLabel)
                ->get()
                ->keyBy('student_id');

            $records = CourseAttendance::where('school_id', $schoolId)
                ->where('course_id', $selectedCourse->id)
                ->with('student')
                ->orderByDesc('session_date')
                ->orderByDesc('id')
                ->paginate(30)
                ->withQueryString();
        }

        return view('academic.course-attendance', [
            'canMark' => true,
            'courses' => $courses,
            'selectedCourse' => $selectedCourse,
            'roster' => $roster,
            'existing' => $existing,
            'sessionDate' => $sessionDate,
            'sessionLabel' => $sessionLabel,
            'records' => $records,
            'summary' => collect(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && $user->school_id && in_array($user->role, ['school_admin', 'admin', 'principal', 'teacher'], true), 403);
        $schoolId = (int) $user->school_id;

        $data = $request->validate([
            'course_id' => ['required', 'integer'],
            'session_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'session_label' => ['nullable', 'string', 'max:60'],
            'entries' => ['required', 'array', 'min:1'],
            'entries.*.status' => ['required', Rule::in(CourseAttendance::STATUSES)],
            'entries.*.remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $courseQuery = Course::where('school_id', $schoolId)->active()->whereKey($data['course_id']);
        if ($user->role === 'teacher') {
            $courseQuery->where('instructor_id', $user->id);
        }
        $course = $courseQuery->firstOrFail();

        $sessionLabel = trim((string) ($data['session_label'] ?? '')) ?: 'Regular Session';
        $enrolledIds = Enrollment::where('school_id', $schoolId)
            ->where('course_id', $course->id)
            ->where('status', 'Enrolled')
            ->whereHas('student', fn ($q) => $q->where('school_id', $schoolId)->active())
            ->pluck('student_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $saved = 0;
        DB::transaction(function () use ($schoolId, $course, $data, $sessionLabel, $enrolledIds, $user, &$saved) {
            foreach ($data['entries'] as $studentId => $entry) {
                $sid = (int) $studentId;
                abort_unless(in_array($sid, $enrolledIds, true), 403, 'Student is not currently enrolled in this course.');

                CourseAttendance::updateOrCreate(
                    [
                        'school_id' => $schoolId,
                        'course_id' => $course->id,
                        'student_id' => $sid,
                        'session_date' => $data['session_date'],
                        'session_label' => $sessionLabel,
                    ],
                    [
                        'status' => $entry['status'],
                        'remarks' => $entry['remarks'] ?? null,
                        'marked_by' => $user->id,
                    ]
                );
                $saved++;
            }

            ActivityLog::create([
                'user_id' => $user->id,
                'action' => 'course_attendance_recorded',
                'entity_type' => 'Course',
                'entity_id' => $course->id,
                'description' => "{$data['session_date']} ({$sessionLabel}): {$saved} entries",
            ]);
        });

        return back()->with('success', "Saved {$saved} lecture/course attendance entries.");
    }
}
