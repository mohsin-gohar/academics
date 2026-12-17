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

        SchoolClass::create(array_merge($request->validated(), [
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

        $class->update($request->validated());

        return redirect()->route('academic.classes.index')->with('success', 'Class updated successfully.');
    }

    public function destroy(string $id)
    {
        $this->authorizeWrite();

        $class = $this->scopedSchoolClass($id);

        // Delete dependent sections first (transactional safety).
        $class->sections()->delete();

        $class->delete();

        return redirect()->route('academic.classes.index')->with('success', 'Class deleted successfully.');
    }

    /**
     * Resolve a class for the current tenant.
     *
     * Missing records are a 404; records that exist in another school are an
     * explicit 403 so cross-tenant probing is reported as an authorization
     * failure rather than silently looking like a missing page.
     */
    private function scopedSchoolClass(string $id): SchoolClass
    {
        $user = Auth::user();
        $class = SchoolClass::findForAuthorization($id);

        if (! $class) {
            abort(404);
        }

        if ((int) $class->school_id !== (int) $user->school_id) {
            abort(403, 'You do not have permission to access this class.');
        }

        return $class;
    }

    private function authorizeWrite(): void
    {
        $user = Auth::user();

        if (! in_array($user->role, self::WRITE_ROLES, true)) {
            abort(403, 'You do not have permission to perform this action.');
        }

        if (! $user->school_id) {
            abort(403, 'A school context is required for this action.');
        }
    }
}
