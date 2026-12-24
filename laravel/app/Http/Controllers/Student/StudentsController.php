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

        $students = Student::where('school_id', $schoolId)
            ->with('user')
            ->orderBy('full_name')
            ->get();

        return view('student.students.index', compact('user', 'students'));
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

        return view('student.students.create', compact('user', 'roles'));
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
        ]);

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
                    $studentNumber = $this->generateStudentNumber($schoolId);

                    Student::create([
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
                    ]);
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
            ->with('user')
            ->first();
        abort_unless($student, 403);

        return view('student.students.edit', compact('user', 'student'));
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
        ]);

        DB::transaction(function () use ($validated, $student) {
            \App\Models\School::whereKey($student->school_id)->lockForUpdate()->firstOrFail();
            $studentUser = $student->user;
            if ($studentUser) {
                abort_unless($studentUser->school_id == $student->school_id && $studentUser->role === 'student', 409, 'Student account linkage requires reconciliation.');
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
            if (\App\Models\ClassMembership::where('student_id', $student->id)->exists()
                || \App\Models\Result::where('student_id', $student->id)->exists()
                || $student->enrollments()->exists() || $student->marks()->exists() || $student->grades()->exists()
                || $student->attendances()->exists() || $student->invoices()->exists() || $student->transportAllocations()->exists()
                || ($student->user_id && ($student->leaveRequests()->exists() || \App\Models\ClerkIdentityLink::where('user_id', $student->user_id)->exists()))) {
                throw \Illuminate\Validation\ValidationException::withMessages(['student' => 'Student has school records. Change the status to inactive rather than deleting history.']);
            }
            // Delete associated user if one exists (avoid null dereference).
            if ($student->user) {
                abort_unless($student->user->school_id == $student->school_id && $student->user->role === 'student', 409, 'Student account linkage requires reconciliation.');
                $student->user->delete();
            }

            $student->delete();
        });

        return redirect()->route('student.students.index')->with('success', 'Student deleted successfully.');
    }

    /**
     * Generate a school-scoped student number based on the current count.
     */
    private function generateStudentNumber(string $schoolId): string
    {
        $prefix = 'STU-' . date('Y') . '-';
        $last = Student::where('school_id', $schoolId)->where('student_number', 'like', $prefix.'%')
            ->pluck('student_number')->map(fn ($number) => (int) substr($number, strlen($prefix)))->max() ?? 0;
        return $prefix . str_pad($last + 1, 3, '0', STR_PAD_LEFT);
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
