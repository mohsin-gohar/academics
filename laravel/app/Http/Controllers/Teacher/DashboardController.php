<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Attendance;
use App\Models\Course;
use App\Services\MalwareScan\Scanner;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = Auth::user();

        if ($user->role !== 'teacher') {
            abort(403, 'You do not have permission to access the Teacher dashboard.');
        }

        $schoolId = $user->school_id;

        // Courses taught by this teacher, strictly within their own school.
        $courses = Course::where('school_id', $schoolId)
            ->where('instructor_id', $user->id)
            ->with('students')
            ->get();

        // Attendance summary per student enrolled in the teacher's courses.
        // One grouped aggregate instead of three count() queries per student.
        $attendanceSummary = [];
        $studentNames = [];
        foreach ($courses as $course) {
            foreach ($course->students as $student) {
                $attendanceSummary[$student->id] = ['present' => 0, 'absent' => 0, 'total' => 0];
                $studentNames[$student->id] = $student->full_name;
            }
        }

        if ($attendanceSummary !== []) {
            $attendanceCounts = Attendance::where('school_id', $schoolId)
                ->whereIn('student_id', array_keys($attendanceSummary))
                ->selectRaw("student_id, SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) AS present")
                ->selectRaw("SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) AS absent")
                ->selectRaw('COUNT(*) AS total')
                ->groupBy('student_id')
                ->get();

            foreach ($attendanceCounts as $row) {
                $attendanceSummary[$row->student_id] = [
                    'present' => (int) $row->present,
                    'absent' => (int) $row->absent,
                    'total' => (int) $row->total,
                ];
            }
        }

        // Recent assignments created by this teacher.
        $assignments = Assignment::where('school_id', $schoolId)
            ->where('created_by', $user->id)
            ->latest()
            ->take(5)
            ->get();

        return view('teacher.dashboard', compact('user', 'schoolId', 'courses', 'attendanceSummary', 'studentNames', 'assignments'));
    }

    public function takeAttendance(Request $request): \Illuminate\Http\RedirectResponse
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        // Authorization: the canonical attendance gate. Without this, the
        // generic `role` route middleware would admit every staff role
        // (accountant, librarian, ...) to record attendance.
        Gate::authorize('attendance.manage', $user);

        $validated = $request->validate([
            'course_id' => [
                'required',
                \Illuminate\Validation\Rule::exists('courses', 'id')->where(fn ($q) => $q->where('school_id', $schoolId)),
            ],
            'student_id' => [
                'required',
                \Illuminate\Validation\Rule::exists('students', 'id')->where(fn ($q) => $q->where('school_id', $schoolId)),
            ],
            'status' => ['required', 'in:present,absent,late,excused'],
            'date' => ['required', 'date'],
        ]);

        $this->assertOwnsCourse((int) $validated['course_id']);

        // Attendance is unique per school/student/date by schema.
        $existing = Attendance::where('school_id', $schoolId)
            ->where('student_id', $validated['student_id'])
            ->where('attendance_date', $validated['date'])
            ->first();

        if ($existing) {
            $existing->update(['status' => $validated['status'], 'marked_by' => $user->id]);
        } else {
            Attendance::create([
                'school_id' => $schoolId,
                'student_id' => $validated['student_id'],
                'attendance_date' => $validated['date'],
                'status' => $validated['status'],
                'marked_by' => $user->id,
            ]);
        }

        return back()->with('success', 'Attendance recorded successfully.');
    }

    public function assignmentCreate(Request $request): \Illuminate\Http\RedirectResponse
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        // Authorization: assignments are course-management actions; the
        // canonical `courses.manage` gate keeps non-academic staff roles out.
        Gate::authorize('courses.manage', $user);

        $validated = $request->validate([
            'course_id' => [
                'required',
                \Illuminate\Validation\Rule::exists('courses', 'id')->where(fn ($q) => $q->where('school_id', $schoolId)),
            ],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'due_date' => ['required', 'date'],
            'max_score' => ['required', 'numeric', 'min:0.01'],
        ]);

        $this->assertOwnsCourse((int) $validated['course_id']);

        Assignment::create([
            'school_id' => $schoolId,
            'course_id' => $validated['course_id'],
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'due_date' => $validated['due_date'],
            'max_score' => $validated['max_score'],
            'created_by' => $user->id,
        ]);

        return back()->with('success', 'Assignment created successfully.');
    }

    public function assignmentSubmit(Request $request): \Illuminate\Http\RedirectResponse
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        // Authorization: recording submissions mutates course work; same gate.
        Gate::authorize('courses.manage', $user);

        $validated = $request->validate([
            'assignment_id' => [
                'required',
                \Illuminate\Validation\Rule::exists('assignments', 'id')->where(fn ($q) => $q->where('school_id', $schoolId)),
            ],
            'student_id' => [
                'required',
                \Illuminate\Validation\Rule::exists('students', 'id')->where(fn ($q) => $q->where('school_id', $schoolId)),
            ],
            'score' => ['nullable', 'numeric', 'min:0'],
            'submission_file' => ['nullable', 'file', 'max:10000', 'mimes:pdf,doc,docx,txt,zip'],
        ]);

        $assignment = Assignment::where('school_id', $schoolId)
            ->where('id', $validated['assignment_id'])
            ->firstOrFail();

        // A teacher may only record submissions for their own courses.
        $this->assertOwnsCourse((int) $assignment->course_id);

        $filePath = null;
        if ($request->hasFile('submission_file')) {
            // Malware gate: runs before the file is accepted into storage.
            $this->scanUpload($request->file('submission_file'));

            // Private disk: files are never publicly served.
            $filePath = $request->file('submission_file')->store('assignment-submissions', 'local');
        }

        $submission = $assignment->submissions()
            ->where('student_id', $validated['student_id'])
            ->first();

        if ($submission) {
            $submission->update([
                'score' => $validated['score'] ?? null,
                'submitted_at' => now(),
                'submission_file' => $filePath ?? $submission->submission_file,
            ]);
        } else {
            $assignment->submissions()->create([
                'school_id' => $schoolId,
                'student_id' => $validated['student_id'],
                'score' => $validated['score'] ?? null,
                'submitted_at' => now(),
                'submission_file' => $filePath,
            ]);
        }

        return back()->with('success', 'Assignment submission recorded successfully.');
    }

    /**
     * Scan an uploaded file for malware before it is accepted.
     *
     * An infected file is rejected outright. When no scanning engine is
     * reachable, behaviour depends on configuration: with
     * security.malware_scan.required set the upload fails safe (rejected);
     * otherwise it is accepted but logged as NOT scanned. A file is never
     * treated as scanned unless a scanner actually executed.
     */
    private function scanUpload(UploadedFile $file): void
    {
        $result = app(Scanner::class)->scan($file->getRealPath());

        if ($result->scanned && $result->isClean()) {
            return;
        }

        if ($result->scanned) {
            Log::warning('Malware detected in upload; file rejected.', [
                'signature' => $result->signature,
                'original_name' => $file->getClientOriginalName(),
                'user_id' => Auth::id(),
            ]);

            throw ValidationException::withMessages([
                'submission_file' => 'The uploaded file was rejected: malware was detected.',
            ]);
        }

        // No verdict: the scanner could not run. Fail safe when scanning is
        // mandatory, otherwise accept but record that the file is unscanned.
        if ((bool) config('security.malware_scan.required', false)) {
            Log::error('Upload rejected: malware scanning is required but no scanner is available.', [
                'original_name' => $file->getClientOriginalName(),
                'user_id' => Auth::id(),
            ]);

            throw ValidationException::withMessages([
                'submission_file' => 'The file could not be scanned for malware, so the upload was rejected. Please try again later.',
            ]);
        }

        Log::warning('Upload accepted WITHOUT malware scan: no scanner is available.', [
            'original_name' => $file->getClientOriginalName(),
            'user_id' => Auth::id(),
        ]);
    }

    /**
     * Ensure the acting user may manage the given course. Teachers are limited
     * to courses they instruct; administrative roles may manage their school.
     */
    private function assertOwnsCourse(int $courseId): void
    {
        $user = Auth::user();

        $query = Course::where('id', $courseId)->where('school_id', $user->school_id);

        if ($user->role === 'teacher') {
            $query->where('instructor_id', $user->id);
        }

        $query->firstOrFail();
    }
}
