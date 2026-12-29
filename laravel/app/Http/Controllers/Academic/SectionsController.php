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
    private const WRITE_ROLES = ['super_admin', 'school_admin', 'admin', 'principal'];

    public function index(Request $request): View
    {
        $user = Auth::user();
        $query = Section::where('school_id', $user->school_id)->whereHas('classModel', function ($q) use ($user) {
            $q->where('classes.school_id', $user->school_id);
        });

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

        $classes = SchoolClass::where('school_id', $user->school_id)->orderBy('class_name')->get(['id', 'class_name']);

        return view('academic.sections.index', compact('sections', 'classes'));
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

        \Illuminate\Support\Facades\DB::transaction(function () use ($user, $request) {
            \App\Models\School::whereKey($user->school_id)->lockForUpdate()->firstOrFail();
            $data = $request->validated();
            if (! SchoolClass::where('school_id', $user->school_id)->whereKey($data['class_id'])->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['class_id' => 'Choose an existing class in your school.']);
            }
            Section::create($data + ['school_id' => $user->school_id]);
        });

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

        \Illuminate\Support\Facades\DB::transaction(function () use ($section, $request) {
            \App\Models\School::whereKey($section->school_id)->lockForUpdate()->firstOrFail();
            $data = $request->validated();
            if (! SchoolClass::where('school_id', $section->school_id)->whereKey($data['class_id'])->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['class_id' => 'Choose an existing class in your school.']);
            }
            $history = \App\Models\ClassMembership::where('section_id', $section->id);
            if (isset($data['class_id']) && (int) $data['class_id'] !== (int) $section->class_id && $history->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['class_id' => 'Section has academic history and cannot move to another class.']);
            }
            if (($data['capacity'] ?? 0) > 0 && $history->current()->count() > $data['capacity']) {
                throw \Illuminate\Validation\ValidationException::withMessages(['capacity' => 'Capacity cannot be below current enrollment.']);
            }
            $section->update($data);
        });

        return redirect()->route('academic.sections.index')->with('success', 'Section updated successfully.');
    }

    public function destroy(string $id)
    {
        $this->authorizeWrite();

        $section = $this->scopedSection($id);

        \Illuminate\Support\Facades\DB::transaction(function () use ($section) {
            \App\Models\School::whereKey($section->school_id)->lockForUpdate()->firstOrFail();
            if (\App\Models\ClassMembership::where('section_id', $section->id)->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['section' => 'Section has academic history and cannot be deleted.']);
            }
            $section->delete();
        });

        return redirect()->route('academic.sections.index')->with('success', 'Section deleted successfully.');
    }

    private function scopedSection(string $id): Section
    {
        $user = Auth::user();

        return Section::where('school_id', $user->school_id)->whereHas('classModel', function ($q) use ($user) {
            $q->where('classes.school_id', $user->school_id);
        })->where('id', $id)->firstOrFail();
    }

    private function authorizeWrite(): void
    {
        $user = Auth::user();

        if (! in_array($user->role, self::WRITE_ROLES, true)) {
            abort(403, 'You do not have permission to perform this action.');
        }
    }
}
