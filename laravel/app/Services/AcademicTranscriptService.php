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

        $entries = $resultsQuery->get()->map(function (Result $result) use ($scaleRows) {
            $exam = $result->examination;
            $max = (float) ($exam?->max_marks ?? 0);
            $scored = $result->total_marks !== null ? (float) $result->total_marks : null;
            $credits = max(0, (int) ($exam?->subject?->credits ?? 1));
            $effectiveCredits = $credits > 0 ? $credits : 1;
            $pct = ($scored !== null && $max > 0) ? round(($scored / $max) * 100, 2) : null;
            $resolved = $pct !== null ? $this->resolveFromRows($scaleRows, $pct) : null;
            $outcome = strtolower((string) ($result->outcome_status ?? ''));
            $isAbsent = $outcome === 'absent' || $scored === null;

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
                'grade_letter' => $isAbsent ? 'AB' : ($resolved['grade_letter'] ?? ($result->grade ?: '—')),
                'grade_points' => $isAbsent ? 0.0 : (float) ($resolved['grade_points'] ?? 0.0),
                'status_label' => $isAbsent ? 'Absent' : ($resolved['status_label'] ?? 'Pass'),
                'remarks' => $result->comments ?: ($resolved['remarks'] ?? ''),
                'quality_points' => $isAbsent ? 0.0 : round(((float) ($resolved['grade_points'] ?? 0.0)) * $effectiveCredits, 2),
                'earned_credits' => (! $isAbsent && ($resolved['status_label'] ?? 'Pass') !== 'Fail') ? $effectiveCredits : 0,
                'counted_in_gpa' => $isAbsent || $pct !== null,
            ];
        });

        $terms = $entries->sortBy('term_order')->groupBy('term_key')->map(function ($group) {
            $first = $group->first();
            $gpaRows = $group->where('counted_in_gpa', true);
            $attempted = (int) $gpaRows->sum('credits');
            $earned = (int) $gpaRows->sum('earned_credits');
            $quality = (float) $gpaRows->sum('quality_points');
            $totalScored = (float) $group->sum(fn ($r) => $r['marks_obtained'] ?? 0.0);
            $totalMax = (float) $group->sum('max_marks');

            return [
                'term_name' => $first['term_name'],
                'rows' => $group->values(),
                'credits_attempted' => $attempted,
                'credits_earned' => $earned,
                'sgpa' => $attempted > 0 ? round($quality / $attempted, 2) : null,
                'percentage' => $totalMax > 0 ? round(($totalScored / $totalMax) * 100, 2) : null,
            ];
        })->values();

        $allGpaRows = $entries->where('counted_in_gpa', true);
        $totalAttempted = (int) $allGpaRows->sum('credits');
        $totalEarned = (int) $allGpaRows->sum('earned_credits');
        $totalQuality = (float) $allGpaRows->sum('quality_points');
        $sumObtained = (float) $entries->sum(fn ($r) => $r['marks_obtained'] ?? 0.0);
        $sumMax = (float) $entries->sum('max_marks');
        $overallPct = $sumMax > 0 ? round(($sumObtained / $sumMax) * 100, 2) : null;
        $cgpa = $totalAttempted > 0 ? round($totalQuality / $totalAttempted, 2) : null;
        $overallGrade = $overallPct !== null ? $this->resolveFromRows($scaleRows, $overallPct) : null;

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
            'grading_mode' => $mode,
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
