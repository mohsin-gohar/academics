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

        DB::transaction(function () use ($request, $user, $schoolId) {
            // Create associated user with randomly generated temporary password
            $tempPassword = Str::random(16);

            $createdUser = $user->school->users()->create([
                'full_name' => $request->full_name,
                'email' => $request->email,
                'role' => 'student',
                'password' => bcrypt($tempPassword),
                'is_active' => 1,
            ]);

            // Create student record with school-scoped student number
            $count = Student::where('school_id', $schoolId)->count();
            $studentNumber = 'STU-' . date('Y') . '-' . str_pad($count + 1, 3, '0', STR_PAD_LEFT);

            $student = Student::create([
                'user_id' => $createdUser->id,
                'student_number' => $studentNumber,
                'full_name' => $request->full_name,
                'email' => $request->email,
                'phone' => $request->phone ?? '',
                'date_of_birth' => $request->date_of_birth,
                'gender' => $request->gender,
                'address' => $request->address,
                'enrollment_date' => $request->enrollment_date,
                'status' => $request->status,
                'school_id' => $schoolId,
            ]);
        });

        return back()->with('success', 'Student created successfully.');
    }

    public function edit(string $id): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $student = Student::where('school_id', $schoolId)
            ->where('id', $id)
            ->with('user')
            ->firstOrFail();

        return view('student.students.edit', compact('user', 'student'));
    }

    public function update(Request $request, string $id)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $student = Student::where('school_id', $schoolId)
            ->where('id', $id)
            ->firstOrFail();

        $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', "unique:users,email,{$student->user_id}"],
            'phone' => ['nullable', 'string', 'max:20'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'in:Male,Female,Other'],
            'address' => ['nullable', 'string'],
            'enrollment_date' => ['nullable', 'date'],
            'status' => ['required', 'in:Active,Inactive'],
        ]);

        $studentUser = $student->user;
        if ($studentUser) {
            $studentUser->update([
                'full_name' => $request->full_name,
                'email' => $request->email,
            ]);
        }

        $student->update([
            'full_name' => $request->full_name,
            'email' => $request->email,
            'phone' => $request->phone,
            'date_of_birth' => $request->date_of_birth,
            'gender' => $request->gender,
            'address' => $request->address,
            'enrollment_date' => $request->enrollment_date,
            'status' => $request->status,
        ]);

        return back()->with('success', 'Student updated successfully.');
    }

    public function destroy(string $id)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $student = Student::where('school_id', $schoolId)
            ->where('id', $id)
            ->firstOrFail();

        // Delete associated user
        $student->user->delete();

        $student->delete();

        return back()->with('success', 'Student deleted successfully.');
    }
}