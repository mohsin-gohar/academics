<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Designation;
use App\Models\EmployeeProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EmployeeController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $employees = EmployeeProfile::where('school_id', $schoolId)
            ->with(['user', 'department', 'designation'])
            ->orderByDesc('id')
            ->get();

        return view('hr.employees', compact('user', 'employees'));
    }

    public function create(): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $roles = User::where('school_id', $schoolId)
            ->whereNotIn('role', ['student', 'parent'])
            ->orderBy('full_name')
            ->get();
        $departments = Department::where('school_id', $schoolId)->orderBy('name')->get();
        $designations = Designation::where('school_id', $schoolId)->orderBy('title')->get();

        return view('hr.employees.create', compact('user', 'roles', 'departments', 'designations'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $data = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'employee_number' => ['nullable', 'string', 'max:50'],
            'employee_id' => ['nullable', 'string', 'max:50'],
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')->where('school_id', $schoolId)],
            'designation_id' => ['nullable', 'integer', Rule::exists('designations', 'id')->where('school_id', $schoolId)],
            'employment_type' => ['nullable', 'in:full_time,part_time,contract,intern'],
            'date_joined' => ['nullable', 'date'],
            'date_of_joining' => ['nullable', 'date'],
            'status' => ['nullable', 'in:active,on_leave,resigned,terminated'],
        ]);

        $targetUser = User::where('school_id', $schoolId)->whereNotIn('role', ['student', 'parent', 'super_admin'])->where('id', $data['user_id'])->firstOrFail();
        $empNo = $data['employee_number'] ?? $data['employee_id'] ?? ('EMP-' . $schoolId . '-' . $targetUser->id);

        $this->validateDepartmentDesignation($schoolId, $data['department_id'] ?? null, $data['designation_id'] ?? null);
        $existing = EmployeeProfile::where('user_id', $targetUser->id)->first();
        abort_if($existing && (int) $existing->school_id !== (int) $schoolId, 409, 'Employee profile needs data reconciliation.');
        EmployeeProfile::updateOrCreate(
            ['school_id' => $schoolId, 'user_id' => $targetUser->id],
            [
                'school_id' => $schoolId,
                'department_id' => $data['department_id'] ?? null,
                'designation_id' => $data['designation_id'] ?? null,
                'employee_number' => $empNo,
                'employment_type' => $data['employment_type'] ?? 'full_time',
                'date_joined' => $data['date_joined'] ?? $data['date_of_joining'] ?? now()->toDateString(),
                'status' => $data['status'] ?? 'active',
            ]
        );

        return redirect()->route('hr.employees')->with('success', 'Employee record saved successfully.');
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
            ->orderBy('full_name')
            ->get();

        $departments = Department::where('school_id', $schoolId)->orderBy('name')->get();
        $designations = Designation::where('school_id', $schoolId)->orderBy('title')->get();

        return view('hr.employees.edit', compact('user', 'employee', 'roles', 'departments', 'designations'));
    }

    public function update(Request $request, string $id)
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $employee = EmployeeProfile::where('school_id', $schoolId)->where('id', $id)->firstOrFail();

        $data = $request->validate([
            'employee_number' => ['nullable', 'string', 'max:50'],
            'employee_id' => ['nullable', 'string', 'max:50'],
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')->where('school_id', $schoolId)],
            'designation_id' => ['nullable', 'integer', Rule::exists('designations', 'id')->where('school_id', $schoolId)],
            'employment_type' => ['nullable', 'in:full_time,part_time,contract,intern'],
            'date_joined' => ['nullable', 'date'],
            'date_of_joining' => ['nullable', 'date'],
            'status' => ['nullable', 'in:active,on_leave,resigned,terminated'],
        ]);

        $this->validateDepartmentDesignation($schoolId, $data['department_id'] ?? $employee->department_id, $data['designation_id'] ?? $employee->designation_id);
        $employee->update([
            'department_id' => $data['department_id'] ?? $employee->department_id,
            'designation_id' => $data['designation_id'] ?? $employee->designation_id,
            'employee_number' => $data['employee_number'] ?? $data['employee_id'] ?? $employee->employee_number,
            'employment_type' => $data['employment_type'] ?? $employee->employment_type,
            'date_joined' => $data['date_joined'] ?? $data['date_of_joining'] ?? $employee->date_joined,
            'status' => $data['status'] ?? $employee->status,
        ]);

        return redirect()->route('hr.employees')->with('success', 'Employee record updated successfully.');
    }

    public function destroy(string $id)
    {
        $user = Auth::user();
        $employee = EmployeeProfile::where('school_id', $user->school_id)->where('id', $id)->firstOrFail();
        $employee->update(['status' => 'terminated']);

        return back()->with('success', 'Employee record marked terminated; payroll history retained.');
    }
    private function validateDepartmentDesignation(int $schoolId, ?int $departmentId, ?int $designationId): void
    {
        if ($designationId) {
            $designation = Designation::where('school_id', $schoolId)->findOrFail($designationId);
            if ($designation->department_id && (int) $designation->department_id !== (int) $departmentId) {
                throw ValidationException::withMessages(['designation_id' => 'Choose a designation from the selected department.']);
            }
        }
    }
}
