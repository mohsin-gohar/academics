<?php

namespace App\Services;

use App\Models\{Attendance, CourseAttendance, GradingScale, Result, Student};
use Illuminate\Support\Facades\Schema;

final class AcademicTranscriptService
{
    public static function presetRows(string $mode): array
    {
        return match ($mode) {
            'gpa_4' => [
                ['grade_letter' => 'A', 'min_percentage' => 85, 'max_percentage' => 100, 'grade_points' => 4.00, 'status_label' => 'Pass', 'remarks' => 'Excellent', 'sort_order' => 1],
                ['grade_letter' => 'A-', 'min_percentage' => 80, 'max_percentage' => 84.99, 'grade_points' => 3.70, 'status_label' => 'Pass', 'remarks' => 'Very Good', 'sort_order' => 2],
                ['grade_letter' => 'B+', 'min_percentage' => 75, 'max_percentage' => 79.99, 'grade_points' => 3.30, 'status_label' => 'Pass', 'remarks' => 'Good', 'sort_order' => 3],
                ['grade_letter' => 'B', 'min_percentage' => 70, 'max_percentage' => 74.99, 'grade_points' => 3.00, 'status_label' => 'Pass', 'remarks' => 'Above Average', 'sort_order' => 4],
                ['grade_letter' => 'B-', 'min_percentage' => 65, 'max_percentage' => 69.99, 'grade_points' => 2.70, 'status_label' => 'Pass', 'remarks' => 'Satisfactory', 'sort_order' => 5],
                ['grade_letter' => 'C+', 'min_percentage' => 60, 'max_percentage' => 64.99, 'grade_points' => 2.30, 'status_label' => 'Pass', 'remarks' => 'Fair', 'sort_order' => 6],
                ['grade_letter' => 'C', 'min_percentage' => 55, 'max_percentage' => 59.99, 'grade_points' => 2.00, 'status_label' => 'Pass', 'remarks' => 'Average', 'sort_order' => 7],
                ['grade_letter' => 'D', 'min_percentage' => 50, 'max_percentage' => 54.99, 'grade_points' => 1.00, 'status_label' => 'Pass', 'remarks' => 'Minimum Pass', 'sort_order' => 8],
                ['grade_letter' => 'F', 'min_percentage' => 0, 'max_percentage' => 49.99, 'grade_points' => 0.00, 'status_label' => 'Fail', 'remarks' => 'Fail', 'sort_order' => 9],
            ],
            'competency' => [
                ['grade_letter' => 'Distinction', 'min_percentage' => 85, 'max_percentage' => 100, 'grade_points' => 4.00, 'status_label' => 'Pass', 'remarks' => 'Exceeded Standard', 'sort_order' => 1],
                ['grade_letter' => 'Merit', 'min_percentage' => 70, 'max_percentage' => 84.99, 'grade_points' => 3.00, 'status_label' => 'Pass', 'remarks' => 'Strong Competence', 'sort_order' => 2],
                ['grade_letter' => 'Pass', 'min_percentage' => 50, 'max_percentage' => 69.99, 'grade_points' => 2.00, 'status_label' => 'Pass', 'remarks' => 'Competent', 'sort_order' => 3],
                ['grade_letter' => 'NYC', 'min_percentage' => 0, 'max_percentage' => 49.99, 'grade_points' => 0.00, 'status_label' => 'Fail', 'remarks' => 'Not Yet Competent', 'sort_order' => 4],
            ],
            default => [
                ['grade_letter' => 'A+', 'min_percentage' => 90, 'max_percentage' => 100, 'grade_points' => 4.00, 'status_label' => 'Pass', 'remarks' => 'Outstanding', 'sort_order' => 1],
                ['grade_letter' => 'A', 'min_percentage' => 80, 'max_percentage' => 89.99, 'grade_points' => 3.70, 'status_label' => 'Pass', 'remarks' => 'Excellent', 'sort_order' => 2],
                ['grade_letter' => 'B+', 'min_percentage' => 70, 'max_percentage' => 79.99, 'grade_points' => 3.30, 'status_label' => 'Pass', 'remarks' => 'Very Good', 'sort_order' => 3],
                ['grade_letter' => 'B', 'min_percentage' => 60, 'max_percentage' => 69.99, 'grade_points' => 3.00, 'status_label' => 'Pass', 'remarks' => 'Good', 'sort_order' => 4],
                ['grade_letter' => 'C', 'min_percentage' => 50, 'max_percentage' => 59.99, 'grade_points' => 2.00, 'status_label' => 'Pass', 'remarks' => 'Satisfactory', 'sort_order' => 5],
                ['grade_letter' => 'D', 'min_percentage' => 40, 'max_percentage' => 49.99, 'grade_points' => 1.00, 'status_label' => 'Pass', 'remarks' => 'Pass', 'sort_order' => 6],
                ['grade_letter' => 'F', 'min_percentage' => 0, 'max_percentage' => 39.99, 'grade_points' => 0.00, 'status_label' => 'Fail', 'remarks' => 'Needs Improvement', 'sort_order' => 7],
            ],
        };
    }

    private function resolveFromRows(array $rows, float $percentage): array
    {
        $clamped = max(0, min(100, round($percentage, 2)));
        foreach ($rows as $row) {
            if ($clamped >= (float) $row['min_percentage'] && $clamped <= (float) $row['max_percentage']) {
                return $row;
            }
        }
        foreach ($rows as $row) {
            if ($clamped >= (float) $row['min_percentage']) {
                return $row;
            }
        }

        return end($rows) ?: [
            'grade_letter' => '—',
            'grade_points' => 0.0,
            'status_label' => 'N/A',
            'remarks' => '',
        ];
    }

    private function scaleRows(int $schoolId, string $mode = 'percentage'): array
    {
        $configured = Schema::hasTable('grading_scales')
            ? GradingScale::where('school_id', $schoolId)->orderByDesc('min_percentage')->get()
            : collect();

        return $configured->isNotEmpty()
            ? $configured->map(fn (GradingScale $g) => [
                'grade_letter' => $g->grade_letter,
                'min_percentage' => (float) $g->min_percentage,
                'max_percentage' => (float) $g->max_percentage,
                'grade_points' => (float) $g->grade_points,
                'status_label' => $g->status_label,
                'remarks' => $g->remarks,
            ])->all()
            : self::presetRows($mode);
    }

    public function resolveGrade(int $schoolId, float $percentage, string $mode = 'percentage'): array
    {
        return $this->resolveFromRows($this->scaleRows($schoolId, $mode), $percentage);
    }

    public function publicationPolicy(int $schoolId, string $mode, int $credits, float $maxMarks): array
    {
        return [
            'version' => 1,
            'grading_mode' => $mode,
            'scale_rows' => $this->scaleRows($schoolId, $mode),
            'credits' => max(1, $credits),
            'max_marks' => $maxMarks,
        ];
    }

    private function comparablePolicy($entries): bool
    {
        return $entries->pluck('policy_key')->unique()->count() === 1
            && ! $entries->contains(fn ($row) => $row['grade_points'] === null);
    }

    public function buildForStudent(Student $student, ?int $termId = null): array
    {
        $schoolId = (int) $student->school_id;
        $school = $student->school;
        $mode = (string) ($school?->grading_mode ?? 'percentage');
        $scaleRows = $this->scaleRows($schoolId, $mode);
        $filterTerm = $termId ? \App\Models\AcademicTerm::where('school_id', $schoolId)->find($termId) : null;

        $resultsQuery = Result::where('school_id', $schoolId)
            ->where('student_id', $student->id)
            ->where('published', true)
            ->whereHas('examination', function ($q) use ($schoolId, $termId) {
                $q->where('school_id', $schoolId)->where('status', 'Completed');
                if ($termId) {
                    $q->where('academic_term_id', $termId);
                }
            })
            ->with([
                'examination' => fn ($q) => $q->where('school_id', $schoolId)
                    ->with(['subject' => fn ($s) => $s->where('school_id', $schoolId), 'academicTerm' => fn ($t) => $t->where('school_id', $schoolId), 'classModel' => fn ($c) => $c->where('school_id', $schoolId)]),
            ])
            ->orderBy('id');

        $entries = $resultsQuery->get()->map(function (Result $result) use ($scaleRows, $mode) {
            $exam = $result->examination;
            $policy = $exam?->publication_policy;
            $frozen = is_array($policy) && ($policy['version'] ?? null) === 1
                && ! empty($policy['scale_rows']) && isset($policy['credits'], $policy['max_marks'], $policy['grading_mode']);
            // Older records lack a publication policy. Show the stored grade, not a new grade
            // invented from today's scale. Any derived legacy metrics are clearly estimates.
            $rows = $frozen ? $policy['scale_rows'] : $scaleRows;
            $rowMode = $frozen ? $policy['grading_mode'] : $mode;
            $max = (float) ($frozen ? $policy['max_marks'] : ($exam?->max_marks ?? 0));
            $scored = $result->total_marks !== null ? (float) $result->total_marks : null;
            $effectiveCredits = max(1, (int) ($frozen ? $policy['credits'] : ($exam?->subject?->credits ?? 1)));
            $pct = ($scored !== null && $max > 0) ? round(($scored / $max) * 100, 2) : null;
            $resolved = $pct !== null ? $this->resolveFromRows($rows, $pct) : null;
            $outcome = strtolower((string) ($result->outcome_status ?? ''));
            $isAbsent = $outcome === 'absent' || $scored === null;
            $stored = trim((string) $result->grade);
            $grade = $isAbsent ? 'AB' : ($stored !== '' ? $stored : ($resolved['grade_letter'] ?? '—'));
            $differs = ! $isAbsent && $stored !== '' && $stored !== ($resolved['grade_letter'] ?? null);
            // At publication the recorded label is authoritative. A recognized override uses
            // the matching frozen band. For pre-snapshot records a disagreement is unknown.
            $mapped = $resolved;
            if ($differs) {
                $mapped = $frozen ? collect($rows)->first(fn ($band) => $band['grade_letter'] === $stored) : null;
            }
            $points = $isAbsent ? 0.0 : (isset($mapped['grade_points']) ? (float) $mapped['grade_points'] : null);
            $status = $isAbsent ? 'Absent' : ($mapped['status_label'] ?? 'Unverified');
            $earned = $isAbsent || $status === 'Fail' ? 0 : ($status === 'Pass' ? $effectiveCredits : null);

            return [
                'result' => $result,
                'exam' => $exam,
                'term_id' => $exam?->academic_term_id,
                'term_key' => $exam?->academic_term_id ? 't_'.$exam->academic_term_id : 'general',
                'term_order' => $exam?->academicTerm?->start_date?->toDateString() ?? '9999-12-31',
                'term_name' => $exam?->academicTerm?->name ?? 'General / Unassigned Term',
                'subject_code' => $exam?->subject?->subject_code ?? '—',
                'subject_name' => $exam?->subject?->subject_name ?? ($exam?->title ?? 'Exam'),
                'credits' => $effectiveCredits,
                'max_marks' => $max,
                'marks_obtained' => $isAbsent ? null : $scored,
                'percentage' => $isAbsent ? 0.0 : $pct,
                'grade_letter' => $grade,
                'grade_points' => $points,
                'status_label' => $status,
                'remarks' => $result->comments ?: ($mapped['remarks'] ?? ''),
                'quality_points' => $points === null ? null : round($points * $effectiveCredits, 2),
                'earned_credits' => $earned,
                'counted_in_gpa' => $isAbsent || $pct !== null,
                'policy_key' => ($frozen ? 'frozen:' : 'legacy:').hash('sha256', json_encode([$rowMode, $rows])),
                'policy_mode' => $rowMode,
                'policy_rows' => $rows,
                'policy_frozen' => $frozen,
                'recorded_override' => $differs,
            ];
        });

        $terms = $entries->sortBy('term_order')->groupBy('term_key')->map(function ($group) {
            $first = $group->first();
            $gpaRows = $group->where('counted_in_gpa', true);
            $attempted = (int) $gpaRows->sum('credits');
            $earned = $gpaRows->contains(fn ($r) => $r['earned_credits'] === null) ? null : (int) $gpaRows->sum('earned_credits');
            $quality = (float) $gpaRows->sum('quality_points');
            $totalScored = (float) $group->sum(fn ($r) => $r['marks_obtained'] ?? 0.0);
            $totalMax = (float) $group->sum('max_marks');

            return [
                'term_name' => $first['term_name'],
                'rows' => $group->values(),
                'credits_attempted' => $attempted,
                'credits_earned' => $earned,
                'sgpa' => $attempted > 0 && $this->comparablePolicy($gpaRows) ? round($quality / $attempted, 2) : null,
                'percentage' => $totalMax > 0 ? round(($totalScored / $totalMax) * 100, 2) : null,
            ];
        })->values();

        $allGpaRows = $entries->where('counted_in_gpa', true);
        $totalAttempted = (int) $allGpaRows->sum('credits');
        $totalEarned = $allGpaRows->contains(fn ($r) => $r['earned_credits'] === null) ? null : (int) $allGpaRows->sum('earned_credits');
        $totalQuality = (float) $allGpaRows->sum('quality_points');
        $sumObtained = (float) $entries->sum(fn ($r) => $r['marks_obtained'] ?? 0.0);
        $sumMax = (float) $entries->sum('max_marks');
        $overallPct = $sumMax > 0 ? round(($sumObtained / $sumMax) * 100, 2) : null;
        $comparable = $this->comparablePolicy($allGpaRows);
        $cgpa = $totalAttempted > 0 && $comparable ? round($totalQuality / $totalAttempted, 2) : null;
        $hasOverrides = $entries->contains(fn ($row) => $row['recorded_override']);
        $overallGrade = $overallPct !== null && $comparable && ! $hasOverrides
            ? $this->resolveFromRows($allGpaRows->first()['policy_rows'], $overallPct)
            : null;
        $distinctModes = $entries->pluck('policy_mode')->unique();
        $hasLegacy = $entries->contains(fn ($r) => ! $r['policy_frozen']);
        $mixedPolicies = $entries->pluck('policy_key')->unique()->count() > 1;

        // Attendance summary (daily + optional course/lecture), scoped to term dates if selected
        $dailyQuery = Attendance::where('school_id', $schoolId)->where('student_id', $student->id);
        $courseQuery = Schema::hasTable('course_attendance')
            ? CourseAttendance::where('school_id', $schoolId)->where('student_id', $student->id)
            : null;
        if ($filterTerm && $filterTerm->start_date && $filterTerm->end_date) {
            $dailyQuery->whereDate('attendance_date', '>=', $filterTerm->start_date)->whereDate('attendance_date', '<=', $filterTerm->end_date);
            $courseQuery?->whereDate('session_date', '>=', $filterTerm->start_date)->whereDate('session_date', '<=', $filterTerm->end_date);
        }
        $dailyTotal = (clone $dailyQuery)->count();
        $dailyPresent = (clone $dailyQuery)->whereIn('status', ['present', 'late'])->count();
        $courseTotal = $courseQuery ? (clone $courseQuery)->count() : 0;
        $coursePresent = $courseQuery ? (clone $courseQuery)->whereIn('status', ['present', 'late'])->count() : 0;

        $academicRecord = StudentAcademicRecord::forStudent($student);

        return [
            'school' => $school,
            'student' => $student,
            'grading_mode' => $distinctModes->count() > 1 ? 'mixed policies' : ($distinctModes->first() ?? $mode),
            'has_legacy_estimates' => $hasLegacy,
            'mixed_policies' => $mixedPolicies,
            'has_recorded_overrides' => $hasOverrides,
            'terms' => $terms,
            'entries' => $entries,
            'coursework' => $academicRecord['assessments'],
            'summary' => [
                'credits_attempted' => $totalAttempted,
                'credits_earned' => $totalEarned,
                'cgpa' => $cgpa,
                'total_obtained' => round($sumObtained, 2),
                'total_max' => round($sumMax, 2),
                'overall_percentage' => $overallPct,
                'overall_grade' => $overallGrade['grade_letter'] ?? null,
                'standing' => $overallGrade['remarks'] ?? null,
                'daily_attendance_total' => $dailyTotal,
                'daily_attendance_rate' => $dailyTotal > 0 ? round(($dailyPresent / $dailyTotal) * 100, 1) : null,
                'course_attendance_total' => $courseTotal,
                'course_attendance_rate' => $courseTotal > 0 ? round(($coursePresent / $courseTotal) * 100, 1) : null,
            ],
        ];
    }
}
