<?php

namespace App\Http\Controllers\SchoolAdmin;

use App\Http\Controllers\Controller;
use App\Models\{ActivityLog, AdmissionApplication, School, Student, User};
use App\Services\{SchoolAccountProvisioner, StudentNumber};
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdmissionsController extends Controller
{
    private function school(Request $request): int
    {
        abort_unless($request->user()->school_id && $request->user()->can('students.manage'), 403);
        return $request->user()->school_id;
    }

    private function lockSchool(Request $request, int $school): void
    {
        $campus = School::whereKey($school)->lockForUpdate()->firstOrFail();
        abort_unless($campus->isAccessible() && User::whereKey($request->user()->id)->where('school_id', $school)
            ->where('role', $request->user()->role)->where('is_active', true)->exists(), 403);
    }

    private function item(int $school, int $id): AdmissionApplication
    {
        return AdmissionApplication::where('school_id', $school)->whereKey($id)->lockForUpdate()->firstOrFail();
    }

    private function audit(Request $request, AdmissionApplication $item, string $action): void
    {
        ActivityLog::create(['user_id' => $request->user()->id, 'action' => 'admissions.'.$action,
            'entity_type' => 'admission_application', 'entity_id' => $item->id,
            'description' => 'School admission workflow recorded.']);
    }

    private function form(Request $request): array
    {
        if (is_string($request->applicant_email)) $request->merge(['applicant_email' => Str::lower(trim($request->applicant_email))]);
        return $request->validate([
            'applicant_name' => 'required|string|max:100',
            'applicant_email' => 'required|email|max:150',
            'guardian_name' => 'nullable|string|max:100',
            'guardian_phone' => 'nullable|string|max:20',
            'class_interest' => 'nullable|string|max:100',
        ]);
    }

    private function duplicate(int $school, string $email, ?int $id = null): void
    {
        $q = AdmissionApplication::where('school_id', $school)->where('applicant_email', $email)
            ->whereIn('status', ['submitted', 'under_review', 'accepted', 'enrolled']);
        if ($id) $q->where('id', '!=', $id);
        if ($q->exists()) throw ValidationException::withMessages(['applicant_email' => 'An active or enrolled application already exists for this email.']);
    }

    public function index(Request $request)
    {
        $school = $this->school($request);
        $status = $request->validate(['status' => 'nullable|in:'.implode(',', AdmissionApplication::STATUSES)])['status'] ?? null;
        $counts = AdmissionApplication::where('school_id', $school)->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');
        $applications = AdmissionApplication::where('school_id', $school)
            ->with(['student' => fn ($q) => $q->where('school_id', $school)])
            ->when($status, fn ($q) => $q->where('status', $status))->latest('id')->paginate(20)->withQueryString();

        return view('school-admin.admissions', compact('applications', 'counts', 'status'));
    }

    public function store(Request $request)
    {
        $school = $this->school($request); $data = $this->form($request);
        DB::transaction(function () use ($request, $school, $data) {
            $this->lockSchool($request, $school);
            $this->duplicate($school, $data['applicant_email']);
            $item = AdmissionApplication::create($data + ['school_id' => $school, 'created_by' => $request->user()->id]);
            $this->audit($request, $item, 'submitted');
        });
        return back()->with('success', 'Admission application recorded.');
    }

    public function update(Request $request, int $id)
    {
        $school = $this->school($request); $data = $this->form($request);
        DB::transaction(function () use ($request, $school, $id, $data) {
            $this->lockSchool($request, $school);
            $item = $this->item($school, $id);
            if (! $item->editable()) throw ValidationException::withMessages(['status' => 'Only submitted or under-review applications can be edited.']);
            $this->duplicate($school, $data['applicant_email'], $id);
            $item->update($data);
            $this->audit($request, $item, 'updated');
        });
        return back()->with('success', 'Application details updated.');
    }

    public function transition(Request $request, int $id)
    {
        $school = $this->school($request);
        $next = $request->validate(['status' => 'required|in:under_review,accepted,rejected,withdrawn'])['status'];
        DB::transaction(function () use ($request, $school, $id, $next) {
            $this->lockSchool($request, $school);
            $item = $this->item($school, $id);
            if ($item->status === $next) return;
            if (! in_array($next, AdmissionApplication::TRANSITIONS[$item->status] ?? [], true)) {
                throw ValidationException::withMessages(['status' => 'This application cannot move to the requested status.']);
            }
            $item->update(['status' => $next]);
            $this->audit($request, $item, $next);
        });
        return back()->with('success', 'Admission status updated.');
    }

    public function enroll(Request $request, int $id)
    {
        $school = $this->school($request);
        $date = $request->validate(['enrolled_on' => 'required|date|before_or_equal:today'])['enrolled_on'];
        try {
            DB::transaction(function () use ($request, $school, $id, $date) {
                $this->lockSchool($request, $school);
                $item = $this->item($school, $id);
                if ($item->status === 'enrolled' && $item->student_id
                    && Student::where('school_id', $school)->whereKey($item->student_id)->exists()) return;
                if ($item->status !== 'accepted' || $item->student_id) {
                    throw ValidationException::withMessages(['status' => 'Only an accepted, unlinked application can be enrolled.']);
                }
                $email = $item->applicant_email;
                // Generic conflict message: do not expose other schools' records.
                if (User::whereRaw('LOWER(email) = ?', [$email])->exists() || Student::whereRaw('LOWER(email) = ?', [$email])->exists()) {
                    throw ValidationException::withMessages(['applicant_email' => 'This email cannot be used for a new student account. Review the existing account separately.']);
                }
                $user = SchoolAccountProvisioner::create($school, $item->applicant_name, $email, 'student');
                $student = Student::create(['school_id' => $school, 'user_id' => $user->id,
                    'student_number' => StudentNumber::next($school), 'full_name' => $item->applicant_name,
                    'email' => $email, 'enrollment_date' => $date, 'status' => 'Active']);
                $item->update(['student_id' => $student->id, 'status' => 'enrolled', 'enrolled_on' => $date]);
                $this->audit($request, $item, 'enrolled');
            });
        } catch (QueryException $e) {
            if (in_array((string) $e->getCode(), ['23000','23505'], true)) {
                throw ValidationException::withMessages(['applicant_email' => 'The student account could not be created because its identifier is already in use.']);
            }
            throw $e;
        }
        return back()->with('success', 'Student enrolled. The student can use the existing password reset workflow; no invitation was sent.');
    }
}
