<?php

namespace App\Http\Controllers\Hr;

use App\Http\Controllers\Controller;
use App\Models\{ActivityLog, Department, Designation, School, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrganizationController extends Controller
{
    private function school(Request $request): int
    {
        abort_unless($request->user()->school_id && $request->user()->can('hr.manage'), 403);
        return $request->user()->school_id;
    }

    public function index(Request $request)
    {
        $school = $this->school($request);
        $departments = Department::where('school_id', $school)->orderBy('name')->paginate(20, ['*'], 'departments_page')->withQueryString();
        $designations = Designation::where('school_id', $school)
            ->with(['department' => fn ($q) => $q->where('school_id', $school)])
            ->orderBy('title')->paginate(20, ['*'], 'designations_page')->withQueryString();
        $activeDepartments = Department::where('school_id', $school)->active()->orderBy('name')->get();
        return view('hr.organization', compact('departments', 'designations', 'activeDepartments'));
    }

    public function department(Request $request, ?int $id = null)
    {
        $school = $this->school($request);
        $data = $request->validate(['name' => 'required|string|max:100', 'code' => 'nullable|string|max:20', 'description' => 'nullable|string|max:255']);
        $data['name'] = trim($data['name']);
        $data['code'] = isset($data['code']) ? trim($data['code']) : null;
        DB::transaction(function () use ($request, $school, $data, $id) {
            $this->lock($request, $school);
            $department = $id ? Department::where('school_id', $school)->findOrFail($id) : new Department(['school_id' => $school]);
            $this->unique(Department::where('school_id', $school), $id, 'name', $data['name']);
            if ($data['code']) {
                $this->unique(Department::where('school_id', $school), $id, 'code', $data['code']);
            }
            if (trim($data['name']) === '') {
                throw ValidationException::withMessages(['name' => 'Department name is required.']);
            }
            $department->fill($data)->save();
            $this->audit($request, 'department', $department->id, $id ? 'updated' : 'created');
        });
        return back()->with('success', 'Department saved.');
    }

    public function designation(Request $request, ?int $id = null)
    {
        $school = $this->school($request);
        $data = $request->validate(['title' => 'required|string|max:100', 'department_id' => 'nullable|integer']);
        $data['title'] = trim($data['title']);
        $data['department_id'] = isset($data['department_id']) ? (int) $data['department_id'] : null;
        DB::transaction(function () use ($request, $school, $data, $id) {
            $this->lock($request, $school);
            $designation = $id ? Designation::where('school_id', $school)->findOrFail($id) : new Designation(['school_id' => $school]);
            if ($data['department_id'] !== null) {
                $department = Department::where('school_id', $school)->findOrFail($data['department_id']);
                if (! $department->is_active && (! $id || $designation->department_id !== $department->id)) {
                    throw ValidationException::withMessages(['department_id' => 'Choose an active department.']);
                }
            }
            if ($id && $designation->department_id !== $data['department_id'] && $designation->employees()->exists()) {
                throw ValidationException::withMessages(['department_id' => 'This designation has employee history. Create a new designation instead of moving it.']);
            }
            $this->unique(Designation::where('school_id', $school), $id, 'title', $data['title']);
            if (trim($data['title']) === '') {
                throw ValidationException::withMessages(['title' => 'Designation title is required.']);
            }
            $designation->fill($data)->save();
            $this->audit($request, 'designation', $designation->id, $id ? 'updated' : 'created');
        });
        return back()->with('success', 'Designation saved.');
    }

    public function departmentStatus(Request $request, int $id)
    {
        $school = $this->school($request);
        $data = $request->validate(['is_active' => 'required|boolean']);
        DB::transaction(function () use ($request, $school, $id, $data) {
            $this->lock($request, $school);
            $item = Department::where('school_id', $school)->findOrFail($id);
            $active = (bool) $data['is_active'];
            if (! $active && $item->designations()->where('school_id', $school)->active()->exists()) {
                throw ValidationException::withMessages(['is_active' => 'Archive this department’s active designations first.']);
            }
            if ($item->is_active !== $active) {
                $item->update(['is_active' => $active]);
                $this->audit($request, 'department', $id, $active ? 'reactivated' : 'archived');
            }
        });
        return back()->with('success', 'Department status updated; prior employee assignments retained.');
    }

    public function designationStatus(Request $request, int $id)
    {
        $school = $this->school($request);
        $data = $request->validate(['is_active' => 'required|boolean']);
        DB::transaction(function () use ($request, $school, $id, $data) {
            $this->lock($request, $school);
            $item = Designation::where('school_id', $school)->findOrFail($id);
            $active = (bool) $data['is_active'];
            if ($active && $item->department_id && ! Department::where('school_id', $school)->active()->whereKey($item->department_id)->exists()) {
                throw ValidationException::withMessages(['is_active' => 'Reactivate the linked department first.']);
            }
            if ($item->is_active !== $active) {
                $item->update(['is_active' => $active]);
                $this->audit($request, 'designation', $id, $active ? 'reactivated' : 'archived');
            }
        });
        return back()->with('success', 'Designation status updated; prior employee assignments retained.');
    }

    private function lock(Request $request, int $school): void
    {
        $campus = School::whereKey($school)->lockForUpdate()->firstOrFail();
        abort_unless($campus->isAccessible() && User::whereKey($request->user()->id)->where('school_id', $school)
            ->where('role', $request->user()->role)->where('is_active', true)->exists(), 403);
    }

    private function unique($query, ?int $id, string $column, string $value): void
    {
        // Match case-insensitively consistently in SQLite and MySQL under the school lock.
        $folded = mb_strtolower(trim($value));
        $values = $query->when($id, fn ($q) => $q->whereKeyNot($id))->pluck($column);
        if ($values->contains(fn ($item) => $item !== null && mb_strtolower(trim($item)) === $folded)) {
            throw ValidationException::withMessages([$column => 'This value already exists in this school.']);
        }
    }

    private function audit(Request $request, string $type, int $id, string $verb): void
    {
        ActivityLog::create(['user_id' => $request->user()->id, 'action' => 'hr.'.$type.'.'.$verb,
            'entity_type' => $type, 'entity_id' => $id, 'description' => 'HR organization configuration changed.']);
    }
}
