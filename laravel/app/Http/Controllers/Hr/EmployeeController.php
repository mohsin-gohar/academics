<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\EmployeeProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $employees = EmployeeProfile::where('school_id', $schoolId)
            ->with('user')
            ->orderBy('full_name')
            ->get();

        return view('hr.employees', compact('user', 'employees'));
    }

    public function create(): View
    {
        $user = Auth::user();
        $roles = User::where('school_id', $user->school_id)
            ->whereNotIn('role', ['student', 'parent'])
            ->get();

        return view('hr.employees.create', compact('user', 'roles'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'employee_id' => ['required', 'string', 'max:50', 'unique:employee_profiles,employee_id'],
            'full_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:150', "unique:users,email,{$request->user_id}"],
            'phone' => ['nullable', 'string', 'max:20'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'designation_id' => ['nullable', 'exists:designations,id'],
            'date_of_joining' => ['required', 'date'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'in:Male,Female,Other'],
            'address' => ['nullable', 'string'],
            'emergency_contact' => ['nullable', 'string', 'max:15'],
            'emergency_phone' => ['nullable', 'string', 'max:15'],
            'position' => ['nullable', 'string', '100'],
            'salary' => ['nullable', 'numeric', 'min:0'],
        ]);

        // Ensure the user has role 'staff' or appropriate role
        $user = User::find($request->user_id);
        if (!$user) {
            return back()->with('error', 'User not found.');
        }

        // Set role to 'staff' if not already
        if (!in_array($user->role, ['staff', 'hr_manager', 'principal', 'teacher'])) {
            $user->role = 'staff';
            $user->save();
        }

        $employee = EmployeeProfile::create([
            'school_id' => $schoolId,
            'user_id' => $request->user_id,
            'employee_id' => $request->employee_id,
            'full_name' => $request->full_name,
            'email' => $request->email,
            'phone' => $request->phone,
            'department_id' => $request->department_id,
            'designation_id' => $request->designation_id,
            'date_of_joining' => $request->date_of_joining,
            'date_of_birth' => $request->date_of_birth,
            'gender' => $request->gender,
            'address' => $request->address,
            'emergency_contact' => $request->emergency_contact,
            'emergency_phone' => $request->emergency_phone,
            'position' => $request->position,
            'created_by' => $user->id,
        ]);

        return back()->with('success', 'Employee record created successfully.');
    }

    public function edit(string $id): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $employee = EmployeeProfile::where('school_id', $schoolId)
            ->where('id', $id)
            ->with(['user', 'department', 'designation'])
            ->firstOrFail();

        $roles = User::where('school_id', $schoolId)
            ->whereNotIn('role', ['student', 'parent'])
            ->get();

        $departments = \App\Models\Department::where('school_id', $schoolId)->get();
        $designations = \App\Models\Designation::where('school_id', $schoolId)->get();

        return view('hr.employees.edit', compact('user', 'employee', 'roles', 'departments', 'designations'));
    }

    public function update(Request $request, string $id)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $employee = EmployeeProfile::where('school_id', $schoolId)
            ->where('id', $id)
            ->firstOrFail();

        $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'employee_id' => ['required', 'string', 'max:50', "unique:employee_profiles,employee_id,{$employee->id}"],
            'full_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', "max:150,unique:users,{$employee->user_id}"],
            'phone' => ['nullable', 'string', 'max:20'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'designation_id' => ['nullable', 'exists:designations,id'],
            'date_of_joining' => ['required', 'date'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'in:Male,Female,Other'],
            'address' => ['nullable', 'string'],
            'emergency_contact' => ['nullable', 'string', 'max:15'],
            'emergency_phone' => ['nullable', 'string', 'max:15'],
            'position' => ['nullable', 'string', '100'],
        ]);

        $user = User::find($request->user_id);
        if (!$user) {
            return back()->with('error', 'User not found.');
        }

        $employee->update([
            'user_id' => $request->user_id,
            'employee_id' => $request->employee_id,
            'full_name' => $request->full_name,
            'email' => $request->email,
            'phone' => $request->phone,
            'department_id' => $request->department_id,
            'designation_id' => $request->designation_id,
            'date_of_joining' => $request->date_of_joining,
            'date_of_birth' => $request->date_of_birth,
            'gender' => $request->gender,
            'address' => $request->address,
            'emergency_contact' => $request->emergency_contact,
            'emergency_phone' => $request->emergency_phone,
            'position' => $request->position,
        ]);

        return back()->with('success', 'Employee record updated successfully.');
    }

    public function destroy(string $id)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $employee = EmployeeProfile::where('school_id', $schoolId)
            ->where('id', $id)
            ->firstOrFail();

        // Don't delete the associated user, just the employee profile
        $employee->delete();

        return back()->with('success', 'Employee record deleted successfully.');
    }
}