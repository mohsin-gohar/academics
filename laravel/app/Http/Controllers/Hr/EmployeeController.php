<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Designation;
use App\Models\EmployeeProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function __invoke(Request $request): View
    {
        abort_unless(in_array(Auth::user()->role, ['super_admin', 'school_admin', 'admin', 'principal', 'hr_manager'], true), 403);
        $user = Auth::user();
        $schoolId = $user->school_id;

        $employees = EmployeeProfile::where('school_id', $schoolId)
            ->with(['user', 'department', 'designation'])
            ->orderByDesc('id')
            ->paginate(25);

        return view('hr.employees', compact('user', 'employees'));
    }

    public function create(): View
    {
        $user = Auth::user();
        $schoolId = $user->school_id;

        $this->authorize('hr.manage');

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

        $this->authorize('hr.manage');

        $data = $request->validate([
            'user_id' => ['required', Rule::exists('users', 'id')->where(fn ($q) => $q->where('school_id', $schoolId))],
            'employee_number' => ['nullable', 'string', 'max:50'],
            'employee_id' => ['nullable', 'string', 'max:50'],
            'department_id' => ['nullable', Rule::exists('departments', 'id')->where(fn ($q) => $q->where('school_id', $schoolId))],
            'designation_id' => ['nullable', Rule::exists('designations', 'id')->where(fn ($q) => $q->where('school_id', $schoolId))],
            'employment_type' => ['nullable', 'in:full_time,part_time,contract,intern'],
            'date_joined' => ['nullable', 'date'],
            'date_of_joining' => ['nullable', 'date'],
            'status' => ['nullable', 'in:active,on_leave,resigned,terminated'],
        ]);

        $targetUser = User::where('school_id', $schoolId)->where('id', $data['user_id'])->firstOrFail();
        $empNo = $data['employee_number'] ?? $data['employee_id'] ?? ('EMP-' . $schoolId . '-' . $targetUser->id);

        EmployeeProfile::updateOrCreate(
            ['user_id' => $targetUser->id],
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

        $this->authorize('hr.manage');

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

        $this->authorize('hr.manage');

        $employee = EmployeeProfile::where('school_id', $schoolId)->where('id', $id)->firstOrFail();

        $data = $request->validate([
            'employee_number' => ['nullable', 'string', 'max:50'],
            'employee_id' => ['nullable', 'string', 'max:50'],
            'department_id' => ['nullable', Rule::exists('departments', 'id')->where(fn ($q) => $q->where('school_id', $schoolId))],
            'designation_id' => ['nullable', Rule::exists('designations', 'id')->where(fn ($q) => $q->where('school_id', $schoolId))],
            'employment_type' => ['nullable', 'in:full_time,part_time,contract,intern'],
            'date_joined' => ['nullable', 'date'],
            'date_of_joining' => ['nullable', 'date'],
            'status' => ['nullable', 'in:active,on_leave,resigned,terminated'],
        ]);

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

        $this->authorize('hr.manage');

        $employee = EmployeeProfile::where('school_id', $user->school_id)->where('id', $id)->firstOrFail();
        $employee->delete();

        return back()->with('success', 'Employee record deleted successfully.');
    }
}
