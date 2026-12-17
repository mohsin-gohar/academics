<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academic\SaveSubjectRequest;
use App\Models\Subject;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SubjectsController extends Controller
{
    public function index(Request $request): View
    {
        $schoolId = $request->user()->school_id;
        abort_unless($schoolId, 403);
        $query = Subject::where('school_id', $schoolId);
        $search = $request->query('search');
        $search = is_string($search) ? trim(mb_substr($search, 0, 150)) : '';
        $status = $request->query('status');
        $status = in_array($status, ['Active', 'Inactive'], true) ? $status : '';

        if ($search !== '') {
            $query->where(fn ($subjects) => $subjects->where('subject_name', 'like', '%' . $search . '%')
                ->orWhere('subject_code', 'like', '%' . $search . '%'));
        }
        if ($status !== '') {
            $query->where('status', $status);
        }

        $subjects = $query->orderBy('subject_name')->orderBy('id')->paginate(15)->withQueryString();
        $canManage = $request->user()->isSchoolManagement();

        return view('academic.subjects.index', compact('subjects', 'search', 'status', 'canManage'));
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()->school_id, 403);

        return view('academic.subjects.form', ['subject' => new Subject(['status' => 'Active', 'credits' => 1])]);
    }

    public function store(SaveSubjectRequest $request): RedirectResponse
    {
        $subject = new Subject([
            'school_id' => $request->user()->school_id,
            'created_by' => $request->user()->id,
        ]);

        return $this->save($subject, $request, 'Subject added.');
    }

    public function edit(Request $request, int $id): View
    {
        return view('academic.subjects.form', ['subject' => $this->findSubject($request, $id)]);
    }

    public function update(SaveSubjectRequest $request, int $id): RedirectResponse
    {
        return $this->save($this->findSubject($request, $id), $request, 'Subject updated.');
    }

    private function findSubject(Request $request, int $id): Subject
    {
        $schoolId = $request->user()->school_id;
        abort_unless($schoolId, 403);

        return Subject::where('school_id', $schoolId)->findOrFail($id);
    }

    private function save(Subject $subject, SaveSubjectRequest $request, string $message): RedirectResponse
    {
        try {
            $subject->fill($request->validated())->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['subject_code' => 'That subject code is already in use at your school.']);
        }

        return redirect()->route('academic.subjects.index')->with('success', $message);
    }
}
