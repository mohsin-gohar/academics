<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academic\StoreSectionRequest;
use App\Http\Requests\Academic\UpdateSectionRequest;
use App\Models\SchoolClass;
use App\Models\Section;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SectionsController extends Controller
{
    private const WRITE_ROLES = ['super_admin', 'admin', 'principal', 'school_admin'];

    public function index(Request $request): View
    {
        $user = Auth::user();
        $query = Section::where('school_id', $user->school_id);

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('section_code', 'like', '%' . $search . '%')
                    ->orWhere('section_name', 'like', '%' . $search . '%');
            });
        }

        if ($request->filled('class_id')) {
            $query->where('class_id', $request->input('class_id'));
        }

        $sections = $query->with('classModel')->orderBy('section_name')->paginate(15)->withQueryString();

        return view('academic.sections.index', compact('sections'));
    }

    public function create(): View
    {
        $this->authorizeWrite();

        $user = Auth::user();
        $classes = SchoolClass::where('school_id', $user->school_id)
            ->orderBy('class_name')
            ->get();

        return view('academic.sections.create', compact('classes'));
    }

    public function store(StoreSectionRequest $request): \Illuminate\Http\RedirectResponse
    {
        $this->authorizeWrite();

        $user = Auth::user();

        Section::create(array_merge($request->validated(), [
            'class_id' => $request->input('class_id'),
            'school_id' => $user->school_id,
        ]));

        return redirect()->route('academic.sections.index')->with('success', 'Section created successfully.');
    }

    public function edit(string $id): View
    {
        $this->authorizeWrite();

        $section = $this->scopedSection($id);

        $classes = SchoolClass::where('school_id', Auth::user()->school_id)
            ->orderBy('class_name')
            ->get();

        return view('academic.sections.edit', compact('section', 'classes'));
    }

    public function update(UpdateSectionRequest $request, string $id): \Illuminate\Http\RedirectResponse
    {
        $this->authorizeWrite();

        $section = $this->scopedSection($id);

        $section->update($request->validated());

        return redirect()->route('academic.sections.index')->with('success', 'Section updated successfully.');
    }

    public function destroy(string $id)
    {
        $this->authorizeWrite();

        $section = $this->scopedSection($id);

        $section->delete();

        return redirect()->route('academic.sections.index')->with('success', 'Section deleted successfully.');
    }

    /**
     * Resolve a section for the current tenant (404 missing, 403 cross-tenant).
     */
    private function scopedSection(string $id): Section
    {
        $user = Auth::user();
        $section = Section::findForAuthorization($id);

        if (! $section) {
            abort(404);
        }

        if ((int) $section->school_id !== (int) $user->school_id) {
            abort(403, 'You do not have permission to access this section.');
        }

        return $section;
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
