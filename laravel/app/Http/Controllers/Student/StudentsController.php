<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;

class StudentsController extends Controller
{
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
        return view('student.students.create', compact('user'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'in:Male,Female,Other'],
            'address' => ['nullable', 'string'],
            'enrollment_date' => ['nullable', 'date'],
            'status' => ['required', 'in:Active,Inactive'],
        ]);

        // Create associated user first
        $createdUser = $user->school->users()->create([
            'name' => $request->full_name,
            'email' => $request->email,
            'role' => 'student',
            'password' => bcrypt('Student@123'),
        ]);

        // Create student record
        $student = Student::create([
            'user_id' => $createdUser->id,
            'student_number' => 'STU-' . now()->year . '-' . str_pad(Student::where('school_id', $schoolId)->count() + 1, 4, '0', STR_PAD_LEFT),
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

        $user = $student->user;
        $user->update([
            'name' => $request->full_name,
            'email' => $request->email,
        ]);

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