<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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

    public function __invoke(): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $query = Student::where('school_id', $schoolId)->with('user');

        // Students and parents must never enumerate the whole school roster.
        if ($user->isStudent()) {
            $query->where('user_id', $user->id);
        } elseif ($user->isParent()) {
            $query->whereHas('parentStudent', function ($q) use ($user) {
                $q->where('parent_id', $user->id);
            });
        }

        $students = $query->orderBy('full_name')->get();

        return view('student.students.index', compact('user', 'students'));
    }

    public function show(string $id): View
    {
        $user = Auth::user();
        $student = $this->scopedStudent($id);

        // Students may only view their own profile; parents only their children.
        if ($user->isStudent() && (int) $student->user_id !== (int) $user->id) {
            abort(403, 'You may only view your own profile.');
        }
        if ($user->isParent() && ! $student->parentStudent()->where('parent_id', $user->id)->exists()) {
            abort(403, 'You may only view your own children.');
        }

        if (! $user->isStaff() && ! $user->isStudent() && ! $user->isParent()) {
            abort(403, 'Unauthorized action.');
        }

        $student->load('user');
        $roles = User::where('school_id', $user->school_id)
            ->whereNotIn('role', ['student', 'parent'])
            ->get();

        return view('student.students.edit', compact('user', 'student', 'roles'));
    }

    public function create(): View
    {
        $user = Auth::user();

        // Authorization: the canonical students.manage gate.
        \Illuminate\Support\Facades\Gate::authorize('students.manage', $user);

        $roles = User::where('school_id', $user->school_id)
            ->whereNotIn('role', ['student', 'parent'])
            ->get();

        return view('student.students.create', compact('user', 'roles'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        // Authorization: the canonical students.manage gate.
        \Illuminate\Support\Facades\Gate::authorize('students.manage', $user);

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            // users.email global uniqueness is handled by resolveLoginEmail();
            // the student profile email is only unique within the school (B12).
            'email' => [
                'required', 'string', 'email', 'max:255',
                Rule::unique('students', 'email')->where(fn ($q) => $q->where('school_id', $schoolId)),
            ],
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

                    // Login email must be globally unique; if the provided email
                    // is already used by another login, derive a unique one. The
                    // student profile email keeps the provided value (B12).
                    $createdUser = $user->school->users()->create([
                        'full_name' => $validated['full_name'],
                        'email' => $this->resolveLoginEmail($validated['email']),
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
        $student = $this->scopedStudent($id);

        // Authorization: only staff roles can edit students
        if (! $user->isStaff()) {
            abort(403, 'Unauthorized action.');
        }

        $student->load('user');

        return view('student.students.edit', compact('user', 'student'));
    }

    public function update(Request $request, string $id)
    {
        $user = Auth::user();

        // Authorization: the canonical students.manage gate.
        \Illuminate\Support\Facades\Gate::authorize('students.manage', $user);

        $student = $this->scopedStudent($id);

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'string', 'email', 'max:255',
                // users.email is managed by resolveLoginEmail(): the provided
                // address may legitimately belong to another school's login.
                Rule::unique('students', 'email')
                    ->ignore($student->id)
                    ->where(fn ($q) => $q->where('school_id', $student->school_id)),
            ],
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
                    'email' => $this->resolveLoginEmail($validated['email'], $studentUser->id),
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

        // Authorization: the canonical students.manage gate.
        \Illuminate\Support\Facades\Gate::authorize('students.manage', $user);

        $student = $this->scopedStudent($id);

        DB::transaction(function () use ($student) {
            // Delete associated user if one exists (avoid null dereference).
            if ($student->user) {
                $student->user->delete();
            }

            $student->delete();
        });

        return redirect()->route('student.students.index')->with('success', 'Student deleted successfully.');
    }

    /**
     * Resolve a student for the current tenant (404 missing, 403 cross-tenant).
     */
    private function scopedStudent(string $id): Student
    {
        $user = Auth::user();
        $student = Student::findForAuthorization($id);

        if (! $student) {
            abort(404);
        }

        if ((int) $student->school_id !== (int) $user->school_id) {
            abort(403, 'You do not have permission to access this student.');
        }

        return $student;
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
     * Return the provided email if it is free as a login identity; otherwise
     * derive a unique login email. Used because users.email is globally unique
     * while student profile emails are school-scoped (audit B12).
     */
    private function resolveLoginEmail(string $email, ?int $ignoreUserId = null): string
    {
        $taken = User::where('email', $email);
        if ($ignoreUserId !== null) {
            $taken->where('id', '!=', $ignoreUserId);
        }
        if (! $taken->exists()) {
            return $email;
        }

        do {
            $candidate = Str::slug(str_replace('@', '.', $email)) . '.' . Str::lower(Str::random(6)) . '@students.local';
        } while (User::where('email', $candidate)->exists());

        return $candidate;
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
