<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\{ActivityLog, Department, Designation, EmployeeProfile, School, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    private function school(): int
    {
        $user = auth()->user();
        abort_unless($user->school_id && $user->can('hr.manage'), 403);
        return $user->school_id;
    }

    private function profiles(int $school)
    {
        return EmployeeProfile::where('school_id', $school)->whereHas('user', fn ($q) =>
            $q->where('school_id', $school)->whereNotIn('role', ['student', 'parent', 'super_admin']));
    }

    public function __invoke(Request $request): View
    {
        $school = $this->school();
        $employees = $this->profiles($school)->with([
            'user' => fn ($q) => $q->where('school_id', $school),
            'department' => fn ($q) => $q->where('school_id', $school),
            'designation' => fn ($q) => $q->where('school_id', $school),
        ])->orderByDesc('id')->paginate(25);
        return view('hr.employees', ['user' => $request->user(), 'employees' => $employees]);
    }

    public function create(): View
    {
        $school = $this->school();
        $roles = User::where('school_id', $school)->where('is_active', true)
            ->whereNotIn('role', ['student', 'parent', 'super_admin'])->whereDoesntHave('employeeProfile')
            ->orderBy('full_name')->get();
        $departments = Department::where('school_id', $school)->active()->orderBy('name')->get();
        $designations = $this->activeDesignations($school)->orderBy('title')->get();
        return view('hr.employees.create', compact('roles', 'departments', 'designations'));
    }

    public function edit(string $id): View
    {
        $school = $this->school();
        $employee = $this->profiles($school)->with('user')->findOrFail($id);
        // Keep already assigned archived rows visible for historical editing,
        // but don't include them as new assignment options.
        $departments = Department::where('school_id', $school)->where(fn ($q) => $q->active()->orWhere('id', $employee->department_id))
            ->orderBy('name')->get();
        $designations = Designation::where('school_id', $school)
            ->where(fn ($q) => $q->where(function ($q) use ($school) {
                $q->active()->where(fn ($q) => $q->whereNull('department_id')->orWhereHas('department', fn ($q) => $q->where('school_id', $school)->active()));
            })->orWhere('id', $employee->designation_id))->orderBy('title')->get();
        return view('hr.employees.edit', compact('employee', 'departments', 'designations'));
    }

    private function activeDesignations(int $school)
    {
        return Designation::where('school_id', $school)->active()
            ->where(fn ($q) => $q->whereNull('department_id')->orWhereHas('department', fn ($q) => $q->where('school_id', $school)->active()));
    }

    private function data(Request $request, bool $create): array
    {
        $school = $this->school();
        $rules = [
            'employee_number' => 'nullable|string|max:50',
            'employee_id' => 'nullable|string|max:50',
            'department_id' => ['nullable','integer', \Illuminate\Validation\Rule::exists('departments','id')->where('school_id',$school)],
            'designation_id' => ['nullable','integer', \Illuminate\Validation\Rule::exists('designations','id')->where('school_id',$school)],
            'employment_type' => 'nullable|in:full_time,part_time,contract,intern',
            'date_joined' => 'nullable|date_format:Y-m-d',
            'date_of_joining' => 'nullable|date_format:Y-m-d',
            'contract_end' => 'nullable|date_format:Y-m-d',
            'status' => 'nullable|in:active,on_leave,resigned,terminated',
        ];
        if ($create) {
            $rules['user_id'] = 'required|integer';
        }
        return $request->validate($rules);
    }

    public function store(Request $request)
    {
        $school = $this->school();
        $data = $this->data($request, true);
        DB::transaction(function () use ($request, $school, $data) {
            $this->lockSchool($request, $school);
            $target = User::where('school_id', $school)->whereNotIn('role', ['student', 'parent', 'super_admin'])
                ->where('is_active', true)->lockForUpdate()->findOrFail($data['user_id']);
            if (EmployeeProfile::where('user_id', $target->id)->exists()) {
                throw ValidationException::withMessages(['user_id' => 'This staff account already has a profile. Open the existing record to edit it.']);
            }
            $values = $this->values($data, null, $school, $target->id);
            $this->validateAssignments($school, $values, null);
            $this->uniqueNumber($school, $values['employee_number'], null);
            $employee = EmployeeProfile::create($values + ['school_id' => $school, 'user_id' => $target->id]);
            $this->audit($request, $employee, 'created');
        });
        return redirect()->route('hr.employees')->with('success', 'Employee record created.');
    }

    public function update(Request $request, string $id)
    {
        $school = $this->school();
        $data = $this->data($request, false);
        DB::transaction(function () use ($request, $school, $id, $data) {
            $this->lockSchool($request, $school);
            $employee = $this->profiles($school)->lockForUpdate()->findOrFail($id);
            $values = $this->values($data, $employee, $school, $employee->user_id);
            $this->validateAssignments($school, $values, $employee);
            $this->uniqueNumber($school, $values['employee_number'], $employee->id);
            $employee->update($values);
            $this->audit($request, $employee, 'updated');
        });
        return redirect()->route('hr.employees')->with('success', 'Employee record updated.');
    }

    public function destroy(Request $request, string $id)
    {
        $school = $this->school();
        DB::transaction(function () use ($request, $school, $id) {
            $this->lockSchool($request, $school);
            $employee = $this->profiles($school)->lockForUpdate()->findOrFail($id);
            if ($employee->status !== 'terminated') {
                $employee->update(['status' => 'terminated']);
                $this->audit($request, $employee, 'terminated');
            }
        });
        return back()->with('success', 'Employee record marked terminated; payroll history retained. Account access is managed separately.');
    }

    private function values(array $data, ?EmployeeProfile $existing, int $school, int $userId): array
    {
        $number = trim($data['employee_number'] ?? $data['employee_id'] ?? $existing?->employee_number ?? "EMP-$school-$userId");
        if ($number === '') {
            throw ValidationException::withMessages(['employee_number' => 'Employee number cannot be blank.']);
        }
        $joined = $data['date_joined'] ?? $data['date_of_joining'] ?? $existing?->date_joined?->format('Y-m-d') ?? today()->toDateString();
        $end = array_key_exists('contract_end', $data) ? $data['contract_end'] : $existing?->contract_end?->format('Y-m-d');
        if ($end && $end < $joined) {
            throw ValidationException::withMessages(['contract_end' => 'Contract end cannot precede date joined.']);
        }
        return [
            'employee_number' => $number, 'employment_type' => $data['employment_type'] ?? $existing?->employment_type ?? 'full_time',
            'department_id' => array_key_exists('department_id', $data) ? ($data['department_id'] === null ? null : (int) $data['department_id']) : $existing?->department_id,
            'designation_id' => array_key_exists('designation_id', $data) ? ($data['designation_id'] === null ? null : (int) $data['designation_id']) : $existing?->designation_id,
            'date_joined' => $joined, 'contract_end' => $end, 'status' => $data['status'] ?? $existing?->status ?? 'active',
        ];
    }

    private function validateAssignments(int $school, array $data, ?EmployeeProfile $existing): void
    {
        $dept = $data['department_id'] === null ? null : Department::where('school_id', $school)->findOrFail($data['department_id']);
        if ($dept && ! $dept->is_active && $existing?->department_id !== $dept->id) {
            throw ValidationException::withMessages(['department_id' => 'Choose an active department.']);
        }
        $des = $data['designation_id'] === null ? null : Designation::where('school_id', $school)->findOrFail($data['designation_id']);
        if ($des) {
            if (! $des->is_active && $existing?->designation_id !== $des->id) {
                throw ValidationException::withMessages(['designation_id' => 'Choose an active designation.']);
            }
            if ($des->department_id !== null && $des->department_id !== $dept?->id) {
                throw ValidationException::withMessages(['designation_id' => 'Choose a designation from the selected department.']);
            }
        }
    }

    private function uniqueNumber(int $school, string $number, ?int $id): void
    {
        $values = EmployeeProfile::where('school_id', $school)->when($id, fn ($q) => $q->whereKeyNot($id))->pluck('employee_number');
        if ($values->contains(fn ($value) => mb_strtolower(trim($value)) === mb_strtolower($number))) {
            throw ValidationException::withMessages(['employee_number' => 'Employee number already exists in this school.']);
        }
    }

    private function lockSchool(Request $request, int $school): void
    {
        $campus = School::whereKey($school)->lockForUpdate()->firstOrFail();
        abort_unless($campus->isAccessible() && User::whereKey($request->user()->id)->where('school_id', $school)
            ->where('role', $request->user()->role)->where('is_active', true)->exists(), 403);
    }

    private function audit(Request $request, EmployeeProfile $employee, string $verb): void
    {
        ActivityLog::create(['user_id' => $request->user()->id, 'action' => 'hr.employee.'.$verb,
            'entity_type' => 'employee_profile', 'entity_id' => $employee->id, 'description' => 'Employee profile lifecycle updated.']);
    }
}
