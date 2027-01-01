<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\{AcademicProgram, AcademicTerm, ActivityLog, Department, GradingScale, School};
use App\Services\{AcademicTranscriptService, InstitutionProfile};
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AcademicStructureController extends Controller
{
    private function school(): int
    {
        $user = auth()->user();
        abort_unless($user && $user->school_id && in_array($user->role, ['school_admin', 'admin', 'principal'], true), 403);

        return (int) $user->school_id;
    }

    private function log(string $action, string $type, int $id): void
    {
        ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'entity_type' => $type,
            'entity_id' => $id,
            'description' => $action,
        ]);
    }

    public function index(): View
    {
        $schoolId = $this->school();
        $school = School::findOrFail($schoolId);
        $labels = InstitutionProfile::labels($school);
        $terms = AcademicTerm::where('school_id', $schoolId)->orderByDesc('is_current')->orderByDesc('start_date')->get();
        $programs = AcademicProgram::where('school_id', $schoolId)->with('department')->orderBy('program_name')->get();
        $departments = Department::where('school_id', $schoolId)->active()->orderBy('name')->get();
        $scales = GradingScale::where('school_id', $schoolId)->orderByDesc('min_percentage')->orderBy('sort_order')->get();

        return view('academic.structure.index', compact('school', 'labels', 'terms', 'programs', 'departments', 'scales'));
    }

    public function storeTerm(Request $request): RedirectResponse
    {
        $schoolId = $this->school();
        if (is_string($request->input('code'))) {
            $request->merge(['code' => strtoupper(trim($request->input('code')))]);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:40', Rule::unique('academic_terms')->where('school_id', $schoolId)],
            'term_type' => ['required', Rule::in(AcademicTerm::TYPES)],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'status' => ['nullable', Rule::in(AcademicTerm::STATUSES)],
            'is_current' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($schoolId, $data, $request) {
            School::whereKey($schoolId)->lockForUpdate()->firstOrFail();
            $isCurrent = $request->boolean('is_current');
            if ($isCurrent) {
                AcademicTerm::where('school_id', $schoolId)->update(['is_current' => false]);
            }
            $term = AcademicTerm::create([
                'school_id' => $schoolId,
                'name' => $data['name'],
                'code' => strtoupper(trim($data['code'])),
                'term_type' => $data['term_type'],
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'status' => $data['status'] ?? 'Active',
                'is_current' => $isCurrent,
                'created_by' => auth()->id(),
            ]);
            $this->log('academic_term_created', 'AcademicTerm', $term->id);
        });

        return back()->with('success', 'Academic term saved.');
    }

    public function setCurrentTerm(int $id): RedirectResponse
    {
        $schoolId = $this->school();
        DB::transaction(function () use ($schoolId, $id) {
            School::whereKey($schoolId)->lockForUpdate()->firstOrFail();
            $term = AcademicTerm::where('school_id', $schoolId)->findOrFail($id);
            AcademicTerm::where('school_id', $schoolId)->update(['is_current' => false]);
            $term->update(['is_current' => true, 'status' => 'Active']);
            $this->log('academic_term_set_current', 'AcademicTerm', $term->id);
        });

        return back()->with('success', 'Current academic term updated.');
    }

    public function termStatus(Request $request, int $id): RedirectResponse
    {
        $schoolId = $this->school();
        $data = $request->validate(['status' => ['required', Rule::in(AcademicTerm::STATUSES)]]);
        $term = AcademicTerm::where('school_id', $schoolId)->findOrFail($id);
        $updates = ['status' => $data['status']];
        if ($data['status'] === 'Closed') {
            $updates['is_current'] = false;
        }
        $term->update($updates);
        $this->log('academic_term_status_updated', 'AcademicTerm', $term->id);

        return back()->with('success', 'Term status updated.');
    }

    public function storeProgram(Request $request): RedirectResponse
    {
        $schoolId = $this->school();
        if (is_string($request->input('program_code'))) {
            $request->merge(['program_code' => strtoupper(trim($request->input('program_code')))]);
        }
        $data = $request->validate([
            'program_code' => ['required', 'string', 'max:40', Rule::unique('academic_programs')->where('school_id', $schoolId)],
            'program_name' => ['required', 'string', 'max:160'],
            'department_id' => ['nullable', 'integer'],
            'level' => ['required', Rule::in(array_keys(AcademicProgram::LEVELS))],
            'duration_terms' => ['required', 'integer', 'min:1', 'max:20'],
            'total_credits' => ['nullable', 'integer', 'min:1', 'max:400'],
        ]);

        if (! empty($data['department_id'])) {
            Department::where('school_id', $schoolId)->active()->findOrFail($data['department_id']);
        }

        $program = AcademicProgram::create([
            'school_id' => $schoolId,
            'department_id' => $data['department_id'] ?? null,
            'program_code' => strtoupper(trim($data['program_code'])),
            'program_name' => $data['program_name'],
            'level' => $data['level'],
            'duration_terms' => $data['duration_terms'],
            'total_credits' => $data['total_credits'] ?? null,
            'status' => 'Active',
            'created_by' => auth()->id(),
        ]);
        $this->log('academic_program_created', 'AcademicProgram', $program->id);

        return back()->with('success', 'Program / track created.');
    }

    public function programStatus(Request $request, int $id): RedirectResponse
    {
        $schoolId = $this->school();
        $data = $request->validate(['status' => ['required', Rule::in(AcademicProgram::STATUSES)]]);
        $program = AcademicProgram::where('school_id', $schoolId)->findOrFail($id);
        $program->update(['status' => $data['status']]);
        $this->log('academic_program_status_updated', 'AcademicProgram', $program->id);

        return back()->with('success', 'Program status updated.');
    }

    public function storeScale(Request $request): RedirectResponse
    {
        $schoolId = $this->school();
        $data = $request->validate([
            'grade_letter' => ['required', 'string', 'max:25', Rule::unique('grading_scales')->where('school_id', $schoolId)],
            'min_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'max_percentage' => ['required', 'numeric', 'min:0', 'max:100', 'gte:min_percentage'],
            'grade_points' => ['required', 'numeric', 'min:0', 'max:10'],
            'status_label' => ['required', 'in:Pass,Fail'],
            'remarks' => ['nullable', 'string', 'max:120'],
        ]);

        DB::transaction(function () use ($schoolId, $data) {
            School::whereKey($schoolId)->lockForUpdate()->firstOrFail();
            if (GradingScale::where('school_id', $schoolId)->where('grade_letter', $data['grade_letter'])->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['grade_letter' => 'This grading band already exists.']);
            }
            $scale = GradingScale::create($data + ['school_id' => $schoolId, 'sort_order' => 0]);
            $this->log('grading_scale_created', 'GradingScale', $scale->id);
        });

        return back()->with('success', 'Grading band added.');
    }

    public function applyPreset(Request $request): RedirectResponse
    {
        $schoolId = $this->school();
        $data = $request->validate([
            'mode' => ['required', Rule::in(array_keys(InstitutionProfile::GRADING_MODES))],
        ]);

        DB::transaction(function () use ($schoolId, $data) {
            School::whereKey($schoolId)->lockForUpdate()->firstOrFail()->update(['grading_mode' => $data['mode']]);
            GradingScale::where('school_id', $schoolId)->delete();
            foreach (AcademicTranscriptService::presetRows($data['mode']) as $row) {
                GradingScale::create($row + ['school_id' => $schoolId]);
            }
            $this->log('grading_scale_preset_applied', 'School', $schoolId);
        });

        return back()->with('success', 'Grading scale preset applied.');
    }

    public function destroyScale(int $id): RedirectResponse
    {
        $schoolId = $this->school();
        DB::transaction(function () use ($schoolId, $id) {
            School::whereKey($schoolId)->lockForUpdate()->firstOrFail();
            $scale = GradingScale::where('school_id', $schoolId)->findOrFail($id);
            $scale->delete();
            $this->log('grading_scale_deleted', 'GradingScale', $id);
        });

        return back()->with('success', 'Grading band removed.');
    }
}
