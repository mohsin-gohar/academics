<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academic\StoreClassRequest;
use App\Http\Requests\Academic\UpdateClassRequest;
use App\Models\SchoolClass;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ClassesController extends Controller
{
    private const WRITE_ROLES = ['super_admin', 'admin', 'principal', 'school_admin'];

    public function index(Request $request): View
    {
        $user = Auth::user();
        $query = SchoolClass::where('school_id', $user->school_id);

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('class_code', 'like', '%' . $search . '%')
                    ->orWhere('class_name', 'like', '%' . $search . '%');
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $classes = $query->orderBy('class_name')->paginate(15)->withQueryString();

        return view('academic.classes.index', compact('classes'));
    }

    public function create(): View
    {
        $this->authorizeWrite();

        return view('academic.classes.create');
    }

    public function store(StoreClassRequest $request): \Illuminate\Http\RedirectResponse
    {
        $this->authorizeWrite();

        $class = SchoolClass::create(array_merge($request->validated(), [
            'school_id' => Auth::user()->school_id,
            'created_by' => Auth::user()->id,
        ]));

        return redirect()->route('academic.classes.index')->with('success', 'Class created successfully.');
    }

    public function edit(string $id): View
    {
        $this->authorizeWrite();

        $class = $this->scopedSchoolClass($id);

        return view('academic.classes.edit', compact('class'));
    }

    public function update(UpdateClassRequest $request, string $id): \Illuminate\Http\RedirectResponse
    {
        $this->authorizeWrite();

        $class = $this->scopedSchoolClass($id);

        \Illuminate\Support\Facades\DB::transaction(function () use ($class, $request) {
            \App\Models\School::whereKey($class->school_id)->lockForUpdate()->firstOrFail();
            $capacity = (int) $request->validated('capacity');
            if ($capacity > 0 && \App\Models\ClassMembership::where('class_id', $class->id)->current()->count() > $capacity) {
                throw \Illuminate\Validation\ValidationException::withMessages(['capacity' => 'Capacity cannot be below current enrollment.']);
            }
            $class->update($request->validated());
        });

        return redirect()->route('academic.classes.index')->with('success', 'Class updated successfully.');
    }

    public function destroy(string $id)
    {
        $this->authorizeWrite();

        $class = $this->scopedSchoolClass($id);

        \Illuminate\Support\Facades\DB::transaction(function () use ($class) {
            \App\Models\School::whereKey($class->school_id)->lockForUpdate()->firstOrFail();
            if (\App\Models\ClassMembership::where('class_id', $class->id)
                ->orWhereIn('section_id', $class->sections()->select('id'))->exists() || $class->examinations()->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['class' => 'Class has academic history. Deactivate instead.']);
            }
            if ($class->sections()->where('school_id', '!=', $class->school_id)->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['class' => 'Class has inconsistent section ownership. Reconcile the school records before deletion.']);
            }
            $class->delete();
        });

        return redirect()->route('academic.classes.index')->with('success', 'Class deleted successfully.');
    }

    private function scopedSchoolClass(string $id): SchoolClass
    {
        $user = Auth::user();

        return SchoolClass::where('school_id', $user->school_id)
            ->where('id', $id)
            ->firstOrFail();
    }

    private function authorizeWrite(): void
    {
        $user = Auth::user();

        if (! in_array($user->role, self::WRITE_ROLES, true)) {
            abort(403, 'You do not have permission to perform this action.');
        }
    }
}
