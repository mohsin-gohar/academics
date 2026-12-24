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

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:150', 'unique:users,email'],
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
                    // Create associated user with randomly generated temporary password
                    $tempPassword = Str::random(16);

                    $createdUser = $user->school->users()->create([
                        'full_name' => $validated['full_name'],
                        'email' => $validated['email'],
                        'role' => 'student',
                        'password' => bcrypt($tempPassword),
                        'is_active' => 1,
                    ]);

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

                return redirect()->route('student.students.index')->with('success', 'Student created successfully.');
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

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:150', "unique:users,email,{$student->user_id}"],
            'phone' => ['nullable', 'string', 'max:20'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'in:Male,Female,Other,Prefer not to say'],
            'address' => ['nullable', 'string'],
            'enrollment_date' => ['nullable', 'date'],
            'status' => ['required', 'in:Active,Inactive,Graduated,Suspended'],
        ]);

        DB::transaction(function () use ($validated, $student) {
            $studentUser = $student->user;
            if ($studentUser) {
                $studentUser->update([
                    'full_name' => $validated['full_name'],
                    'email' => $validated['email'],
                ]);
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
                || $student->attendances()->exists() || $student->invoices()->exists() || $student->transportAllocations()->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['student' => 'Student has school records. Change the status to inactive rather than deleting history.']);
            }
            // Delete associated user if one exists (avoid null dereference).
            if ($student->user) {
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
        $count = Student::where('school_id', $schoolId)->count();

        return 'STU-' . date('Y') . '-' . str_pad($count + 1, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Determine whether a QueryException is a student_number unique conflict.
     */
    private function isStudentNumberConflict(\Illuminate\Database\QueryException $e): bool
    {
        $message = $e->getMessage();
        $sqlState = $e->getCode();

        return $sqlState === '23000'
            || str_contains($message, 'student_number')
            || str_contains($message, 'Duplicate entry');
    }
}
