<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\{AcademicProgram, AcademicTerm, ActivityLog, ParentStudent, School, Student, StudentCertificate};
use App\Services\{AcademicTranscriptService, InstitutionProfile};
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CredentialsController extends Controller
{
    private function isManager($user): bool
    {
        return $user && $user->school_id && in_array($user->role, ['school_admin', 'admin', 'principal'], true);
    }

    private function resolveAccessibleStudent(Request $request, ?int $studentId = null): Student
    {
        $user = $request->user();
        abort_unless($user && $user->school_id, 403);
        $schoolId = (int) $user->school_id;

        if ($user->role === 'student') {
            $student = Student::where('school_id', $schoolId)->where('user_id', $user->id)->first();
            abort_unless($student, 404, 'Student profile not linked.');
            abort_if($studentId !== null && (int) $student->id !== $studentId, 403);

            return $student;
        }

        if ($user->role === 'parent') {
            abort_if($studentId === null, 403);
            $linked = ParentStudent::where('school_id', $schoolId)
                ->where('parent_id', $user->id)
                ->where('student_id', $studentId)
                ->exists();
            abort_unless($linked, 403);

            return Student::where('school_id', $schoolId)->findOrFail($studentId);
        }

        if ($this->isManager($user)) {
            abort_if($studentId === null, 404);

            return Student::where('school_id', $schoolId)->findOrFail($studentId);
        }

        abort(403);
    }

    public function transcript(Request $request, ?int $studentId = null): View
    {
        $student = $this->resolveAccessibleStudent($request, $studentId);
        $student->load(['school', 'program', 'currentTerm']);

        $data = $request->validate(['term_id' => ['nullable', 'integer']]);
        $termId = ! empty($data['term_id']) ? (int) $data['term_id'] : null;
        if ($termId) {
            AcademicTerm::where('school_id', $student->school_id)->findOrFail($termId);
        }

        $transcript = app(AcademicTranscriptService::class)->buildForStudent($student, $termId);
        $terms = AcademicTerm::where('school_id', $student->school_id)->orderByDesc('start_date')->get();
        $labels = InstitutionProfile::labels($student->school);

        return view('academic.credentials.transcript', compact('transcript', 'terms', 'termId', 'labels'));
    }

    public function idCard(Request $request, ?int $studentId = null): View
    {
        $student = $this->resolveAccessibleStudent($request, $studentId);
        $student->load(['school', 'program', 'currentTerm']);
        $labels = InstitutionProfile::labels($student->school);
        $validUntil = ($student->enrollment_date ?? now())->copy()->addYear();

        return view('academic.credentials.id-card', compact('student', 'labels', 'validUntil'));
    }

    public function certificates(Request $request): View
    {
        $user = $request->user();
        abort_unless($user && $user->school_id, 403);
        $schoolId = (int) $user->school_id;
        $school = School::findOrFail($schoolId);
        $labels = InstitutionProfile::labels($school);
        $manage = $this->isManager($user);

        $query = StudentCertificate::where('school_id', $schoolId)
            ->with(['student' => fn ($q) => $q->where('school_id', $schoolId), 'program' => fn ($q) => $q->where('school_id', $schoolId)])
            ->orderByDesc('issue_date')
            ->orderByDesc('id');

        if ($user->role === 'student') {
            $ownStudent = Student::where('school_id', $schoolId)->where('user_id', $user->id)->first();
            $query->where('student_id', $ownStudent?->id ?? -1);
        } elseif ($user->role === 'parent') {
            $childIds = ParentStudent::where('school_id', $schoolId)->where('parent_id', $user->id)->pluck('student_id');
            $query->whereIn('student_id', $childIds->isNotEmpty() ? $childIds : [-1]);
        } elseif (! $manage) {
            abort(403);
        }

        $certificates = $query->paginate(20)->withQueryString();
        $students = $manage ? Student::where('school_id', $schoolId)->orderBy('full_name')->get() : collect();
        $programs = $manage ? AcademicProgram::where('school_id', $schoolId)->active()->orderBy('program_name')->get() : collect();

        return view('academic.credentials.certificates', compact('school', 'labels', 'manage', 'certificates', 'students', 'programs'));
    }

    public function storeCertificate(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->isManager($user), 403);
        $schoolId = (int) $user->school_id;

        $data = $request->validate([
            'student_id' => ['required', 'integer'],
            'program_id' => ['nullable', 'integer'],
            'certificate_type' => ['required', Rule::in(array_keys(StudentCertificate::TYPES))],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'issue_date' => ['required', 'date_format:Y-m-d'],
        ]);

        DB::transaction(function () use ($schoolId, $data, $user) {
            $school = School::whereKey($schoolId)->lockForUpdate()->firstOrFail();
            $student = Student::where('school_id', $schoolId)->findOrFail($data['student_id']);
            $programId = null;
            if (! empty($data['program_id'])) {
                $programId = AcademicProgram::where('school_id', $schoolId)->findOrFail($data['program_id'])->id;
            } elseif ($student->program_id) {
                $programId = AcademicProgram::where('school_id', $schoolId)->whereKey($student->program_id)->value('id');
            }

            $year = substr($data['issue_date'], 0, 4);
            $seq = StudentCertificate::where('school_id', $schoolId)->whereYear('issue_date', $year)->count() + 1;
            $code = preg_replace('/[^A-Z0-9]/', '', strtoupper($school->school_code ?: 'AC'));
            $certNumber = sprintf('CERT-%s-%s-%04d', $code, $year, $seq);
            while (StudentCertificate::where('school_id', $schoolId)->where('certificate_number', $certNumber)->exists()) {
                $seq++;
                $certNumber = sprintf('CERT-%s-%s-%04d', $code, $year, $seq);
            }

            do {
                $verifyCode = strtoupper(Str::random(12));
            } while (StudentCertificate::where('verification_code', $verifyCode)->exists());

            $cert = StudentCertificate::create([
                'school_id' => $schoolId,
                'student_id' => $student->id,
                'program_id' => $programId,
                'certificate_type' => $data['certificate_type'],
                'certificate_number' => $certNumber,
                'verification_code' => $verifyCode,
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'issue_date' => $data['issue_date'],
                'status' => 'Issued',
                'issued_by' => $user->id,
            ]);

            ActivityLog::create([
                'user_id' => $user->id,
                'action' => 'certificate_issued',
                'entity_type' => 'StudentCertificate',
                'entity_id' => $cert->id,
                'description' => $cert->certificate_number,
            ]);
        });

        return back()->with('success', 'Certificate issued with unique verification code.');
    }

    public function revokeCertificate(Request $request, int $id): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->isManager($user), 403);
        $schoolId = (int) $user->school_id;

        $data = $request->validate([
            'revoked_reason' => ['required', 'string', 'max:255'],
        ]);

        $cert = StudentCertificate::where('school_id', $schoolId)->findOrFail($id);
        $cert->update([
            'status' => 'Revoked',
            'revoked_reason' => $data['revoked_reason'],
            'revoked_at' => now(),
        ]);

        ActivityLog::create([
            'user_id' => $user->id,
            'action' => 'certificate_revoked',
            'entity_type' => 'StudentCertificate',
            'entity_id' => $cert->id,
            'description' => $cert->certificate_number,
        ]);

        return back()->with('success', 'Certificate revoked; history retained.');
    }

    public function printCertificate(Request $request, int $id): View
    {
        $user = $request->user();
        abort_unless($user && $user->school_id, 403);
        $cert = StudentCertificate::where('school_id', $user->school_id)
            ->with(['school', 'student', 'program', 'issuer'])
            ->findOrFail($id);

        // Enforce student / parent / manager scope strictly.
        $this->resolveAccessibleStudent($request, (int) $cert->student_id);
        $labels = InstitutionProfile::labels($cert->school);

        return view('academic.credentials.certificate-print', compact('cert', 'labels'));
    }

    public function verifyPublic(Request $request): View
    {
        $rawCode = strtoupper(trim((string) $request->query('code', '')));
        $result = null;
        $searched = $rawCode !== '';

        if ($searched) {
            $cert = StudentCertificate::where('verification_code', $rawCode)
                ->with(['school', 'student', 'program'])
                ->first();

            if ($cert && $cert->school && $cert->school->isAccessible() && $cert->school->certificate_verification_public) {
                $result = [
                    'status' => $cert->status,
                    'certificate_number' => $cert->certificate_number,
                    'certificate_type' => StudentCertificate::TYPES[$cert->certificate_type] ?? $cert->certificate_type,
                    'title' => $cert->title,
                    'holder_name' => $cert->student?->full_name ?? '—',
                    'issue_date' => $cert->issue_date?->format('d M Y') ?? '—',
                    'school_name' => $cert->school->school_name,
                    'school_code' => $cert->school->school_code,
                    'program_name' => $cert->program?->program_name,
                ];
            }
        }

        return view('public.verify-certificate', compact('rawCode', 'searched', 'result'));
    }
}
