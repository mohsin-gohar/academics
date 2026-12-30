<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StudentsController extends Controller
{
    public function index(Request $request): View
    {
        return $this->__invoke($request);
    }

    public function show(string $id): View
    {
        return $this->edit($id);
    }

    public function __invoke(Request $request): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;
        $filters = validator(request()->query(), [
            'q' => 'nullable|string|max:100',
            'status' => 'nullable|in:Active,Inactive,Graduated,Suspended',
            'program_id' => 'nullable|integer|min:1',
        ])->validate();
        $q = trim($filters['q'] ?? '');
        $status = $filters['status'] ?? '';
        $programId = isset($filters['program_id']) ? (int) $filters['program_id'] : null;
        $students = Student::where('school_id', $schoolId)
            ->with(['program' => fn ($query) => $query->where('school_id', $schoolId)])
            ->when($q !== '', function ($query) use ($q) {
                $term = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q).'%';
                $query->where(fn ($inner) => $inner->whereRaw("full_name LIKE ? ESCAPE '!'", [$term])
                    ->orWhereRaw("student_number LIKE ? ESCAPE '!'", [$term])
                    ->orWhereRaw("email LIKE ? ESCAPE '!'", [$term]));
            })
            ->when(in_array($status, ['Active', 'Inactive', 'Graduated', 'Suspended'], true), fn ($query) => $query->where('status', $status))
            ->when($programId, fn ($query) => $query->where('program_id', $programId))
            ->orderBy('full_name')->orderBy('id')
            ->paginate(25)
            ->appends(array_filter(['q' => $q, 'status' => $status, 'program_id' => $programId], fn ($value) => $value !== '' && $value !== null));
        $programs = \App\Models\AcademicProgram::where('school_id', $schoolId)->orderBy('program_name')->get();

        return view('student.students.index', compact('user', 'students', 'programs', 'q', 'status', 'programId'));
    }

    public function exportCsv(Request $request)
    {
        $user = Auth::user();
        abort_unless($user && $user->school_id && $user->isStaff(), 403);
        $schoolId = $user->school_id;
        $safe = static fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'".$v : (string) $v;

        $students = Student::where('school_id', $schoolId)->with(['program', 'currentTerm'])->orderBy('full_name')->get();
        \App\Models\ActivityLog::create(['user_id' => $user->id, 'action' => 'students_exported_csv', 'entity_type' => 'Student', 'description' => 'Exported '.$students->count().' students']);

        return response()->streamDownload(function () use ($students, $safe) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Student Number', 'Full Name', 'Email', 'Phone', 'Program', 'Term', 'Enrollment Date', 'Status']);
            foreach ($students as $st) {
                fputcsv($out, [
                    $safe($st->student_number),
                    $safe($st->full_name),
                    $safe($st->email),
                    $safe($st->phone),
                    $safe($st->program?->program_name ?? ''),
                    $safe($st->currentTerm?->name ?? ''),
                    $safe($st->enrollment_date?->format('Y-m-d') ?? ''),
                    $safe($st->status),
                ]);
            }
            fclose($out);
        }, 'students-roster.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function create(): View
    {
        $user = Auth::user();

        // Authorization: only staff roles can create students
        if (! $user->isStaff()) {
            abort(403, 'Unauthorized action.');
        }

        $roles = User::where('school_id', $user->school_id)
            ->whereNotIn('role', ['student', 'parent'])
            ->get();
        $programs = \App\Models\AcademicProgram::where('school_id', $user->school_id)->active()->orderBy('program_name')->get();
        $terms = \App\Models\AcademicTerm::where('school_id', $user->school_id)->orderByDesc('is_current')->orderByDesc('start_date')->get();

        return view('student.students.create', compact('user', 'roles', 'programs', 'terms'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        // Authorization: only staff roles can create students
        if (! $user->isStaff()) {
            abort(403, 'Unauthorized action.');
        }

        $request->merge(['email'=>is_string($request->email)?Str::lower(trim($request->email)):$request->email]);
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:150', 'unique:users,email', 'unique:students,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'in:Male,Female,Other,Prefer not to say'],
            'address' => ['nullable', 'string'],
            'enrollment_date' => ['required', 'date'],
            'status' => ['required', 'in:Active,Inactive,Graduated,Suspended'],
            'program_id' => ['nullable', 'integer'],
            'current_term_id' => ['nullable', 'integer'],
        ]);

        if (! empty($validated['program_id'])) {
            \App\Models\AcademicProgram::where('school_id', $schoolId)->findOrFail($validated['program_id']);
        }
        if (! empty($validated['current_term_id'])) {
            \App\Models\AcademicTerm::where('school_id', $schoolId)->findOrFail($validated['current_term_id']);
        }

        // Never trust submitted school_id: always use the authenticated user's school.
        $maxAttempts = 5;
        $attempt = 0;

        while ($attempt < $maxAttempts) {
            $attempt++;

            try {
                DB::transaction(function () use ($user, $schoolId, $validated) {
                    \App\Models\School::whereKey($schoolId)->lockForUpdate()->firstOrFail();
                    $createdUser = \App\Services\SchoolAccountProvisioner::create($schoolId, $validated['full_name'], $validated['email'], 'student');
                    if ($validated['status'] !== 'Active') $createdUser->update(['is_active'=>false]);

                    // Generate a school-scoped student number. The unique index on
                    // students.student_number protects against duplicates; if a
                    // concurrent request collides, the outer loop retries.
                    $studentNumber = \App\Services\StudentNumber::next($schoolId);

                    $student = Student::create([
                        'user_id' => $createdUser->id,
                        'student_number' => $studentNumber,
                        'full_name' => $validated['full_name'],
                        'email' => $validated['email'],
                        'phone' => $validated['phone'] ?? '',
                        'date_of_birth' => $validated['date_of_birth'] ?? null,
                        'gender' => $validated['gender'] ?? null,
                        'address' => $validated['address'] ?? null,
                        'enrollment_date' => $validated['enrollment_date'],
                        'status' => $validated['status'],
                        'school_id' => $schoolId,
                        'program_id' => $validated['program_id'] ?? null,
                        'current_term_id' => $validated['current_term_id'] ?? null,
                    ]);
                    \App\Models\ActivityLog::create(['user_id' => $user->id, 'action' => 'student_created', 'entity_type' => 'Student', 'entity_id' => $student->id, 'description' => $student->student_number]);
                });

                return redirect()->route('student.students.index')->with('success', 'Student created successfully. Active students can set their own password using Forgot Password.');
            } catch (\Illuminate\Database\QueryException $e) {
                // Unique constraint violation on student_number: regenerate and retry.
                if ($this->isStudentNumberConflict($e) && $attempt < $maxAttempts) {
                    continue;
                }

                throw $e;
            }
        }

        return back()->withErrors(['student_number' => 'Could not generate a unique student number. Please try again.']);
    }

    public function edit(string $id): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        // Authorization: only staff roles can edit students
        if (! $user->isStaff()) {
            abort(403, 'Unauthorized action.');
        }

        $student = Student::where('school_id', $schoolId)
            ->where('id', $id)
            ->first();
        abort_unless($student, 403);
        $programs = \App\Models\AcademicProgram::where('school_id', $schoolId)->active()->orderBy('program_name')->get();
        $terms = \App\Models\AcademicTerm::where('school_id', $schoolId)->orderByDesc('is_current')->orderByDesc('start_date')->get();

        return view('student.students.edit', compact('user', 'student', 'programs', 'terms'));
    }

    public function update(Request $request, string $id)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        // Authorization: only staff roles can update students
        if (! $user->isStaff()) {
            abort(403, 'Unauthorized action.');
        }

        $student = Student::where('school_id', $schoolId)
            ->where('id', $id)
            ->with('user')
            ->first();
        abort_unless($student, 403);

        $request->merge(['email'=>is_string($request->email)?Str::lower(trim($request->email)):$request->email]);
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:150', \Illuminate\Validation\Rule::unique('users','email')->ignore($student->user_id), \Illuminate\Validation\Rule::unique('students','email')->ignore($student->id)],
            'phone' => ['nullable', 'string', 'max:20'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'in:Male,Female,Other,Prefer not to say'],
            'address' => ['nullable', 'string'],
            'enrollment_date' => ['nullable', 'date'],
            'status' => ['required', 'in:Active,Inactive,Graduated,Suspended'],
            'program_id' => ['nullable', 'integer'],
            'current_term_id' => ['nullable', 'integer'],
        ]);

        if (! empty($validated['program_id'])) {
            \App\Models\AcademicProgram::where('school_id', $schoolId)->findOrFail($validated['program_id']);
        }
        if (! empty($validated['current_term_id'])) {
            \App\Models\AcademicTerm::where('school_id', $schoolId)->findOrFail($validated['current_term_id']);
        }

        DB::transaction(function () use ($validated, $student) {
            \App\Models\School::whereKey($student->school_id)->lockForUpdate()->firstOrFail();
            $studentUser = $student->user;
            if ($studentUser) {
                abort_unless($studentUser->school_id == $student->school_id && $studentUser->role === 'student'
                    && ! Student::where('user_id', $studentUser->id)->whereKeyNot($student->id)->exists(), 409, 'Student account linkage requires reconciliation.');
                $updates = ['full_name' => $validated['full_name'], 'email' => $validated['email']];
                if ($studentUser->email !== $validated['email'] || $validated['status'] !== 'Active') {
                    \Illuminate\Support\Facades\Password::broker()->deleteToken($studentUser);
                    $updates += ['session_version'=>Str::random(20), 'remember_token'=>null];
                    if ($studentUser->email !== $validated['email']) $updates['email_verified_at'] = null;
                    if ($validated['status'] !== 'Active') $updates['is_active'] = false;
                }
                $studentUser->forceFill($updates)->save();
            }

            $student->update([
                'full_name' => $validated['full_name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'date_of_birth' => $validated['date_of_birth'] ?? null,
                'gender' => $validated['gender'] ?? null,
                'address' => $validated['address'] ?? null,
                'enrollment_date' => $validated['enrollment_date'] ?? null,
                'status' => $validated['status'],
                'program_id' => array_key_exists('program_id', $validated) ? ($validated['program_id'] ?: null) : $student->program_id,
                'current_term_id' => array_key_exists('current_term_id', $validated) ? ($validated['current_term_id'] ?: null) : $student->current_term_id,
            ]);
        });

        return redirect()->route('student.students.index')->with('success', 'Student updated successfully.');
    }

    public function destroy(string $id)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        // Authorization: only staff roles can delete students
        if (! $user->isStaff()) {
            abort(403, 'Unauthorized action.');
        }

        $student = Student::where('school_id', $schoolId)
            ->where('id', $id)
            ->firstOrFail();

        DB::transaction(function () use ($student) {
            \App\Models\School::whereKey($student->school_id)->lockForUpdate()->firstOrFail();
            $student = Student::where('school_id', $student->school_id)->lockForUpdate()->findOrFail($student->id);
            $studentUser = $student->user_id ? User::whereKey($student->user_id)->lockForUpdate()->first() : null;
            if ($studentUser) {
                abort_unless($studentUser->school_id == $student->school_id && $studentUser->role === 'student'
                    && ! Student::where('user_id', $studentUser->id)->whereKeyNot($student->id)->exists(), 409, 'Student account linkage requires reconciliation.');
            }
            if (\App\Models\AssessmentTextSubmission::where('student_id', $student->id)->exists()
                || \App\Models\AdmissionApplication::where('student_id', $student->id)->exists()
                || \App\Models\ClassMembership::where('student_id', $student->id)->exists()
                || \App\Models\Result::where('student_id', $student->id)->exists()
                || \App\Models\CourseAttendance::where('student_id', $student->id)->exists()
                || \App\Models\StudentCertificate::where('student_id', $student->id)->exists()
                || \App\Models\CampusActivityBooking::where('student_id', $student->id)->exists()
                || \App\Models\RecognitionAward::where('student_id', $student->id)->exists()
                || \App\Models\CareerApplication::where('student_id', $student->id)->exists()
                || \App\Models\CareerProfile::where('student_id', $student->id)->exists()
                || \App\Models\StudentSupportRequest::where('student_id', $student->id)->exists()
                || \App\Models\Task::where('student_id', $student->id)->exists()
                || \App\Models\ParentStudent::where('student_id', $student->id)->exists()
                || $student->enrollments()->exists() || $student->marks()->exists() || $student->grades()->exists()
                || $student->attendances()->exists() || $student->invoices()->exists() || $student->transportAllocations()->exists()
                || $student->parentStudent()->exists()
                || \App\Models\Task::where('student_id', $student->id)->exists()
                || \App\Models\CampusActivityBooking::where('student_id', $student->id)->exists()
                || \App\Models\RecognitionAward::where('student_id', $student->id)->exists()
                || \App\Models\CareerProfile::where('student_id', $student->id)->exists()
                || \App\Models\CareerApplication::where('student_id', $student->id)->exists()
                || \App\Models\StudentSupportRequest::where('student_id', $student->id)->exists()
                || ($studentUser && ($student->leaveRequests()->exists() || $studentUser->libraryIssues()->exists()
                    || $studentUser->sentMessages()->exists() || $studentUser->receivedMessages()->exists()
                    || \App\Models\Task::where('user_id', $studentUser->id)->exists()
                    || \App\Models\ClerkIdentityLink::where('user_id', $studentUser->id)->exists()))) {
                throw \Illuminate\Validation\ValidationException::withMessages(['student' => 'Student has school records. Change the status to inactive rather than deleting history.']);
            }
            // Delete associated user if one exists (avoid null dereference).
            if ($studentUser) {
                \Illuminate\Support\Facades\Password::broker()->deleteToken($studentUser);
                $studentUser->delete();
            }

            $student->delete();
        });

        return redirect()->route('student.students.index')->with('success', 'Student deleted successfully.');
    }

    /**
     * Determine whether a QueryException is a student_number unique conflict.
     */
    private function isStudentNumberConflict(\Illuminate\Database\QueryException $e): bool
    {
        $message = $e->getMessage();
        $sqlState = $e->getCode();

        return $sqlState === '23000' && str_contains(strtolower($message), 'student_number');
    }
}
