<?php

namespace App\Services;

use App\Models\{Assessment, Enrollment, Result, Student};

class StudentAcademicRecord
{
    public static function forStudent(Student $student): array
    {
        $school = $student->school_id;
        // Keep historical recorded marks after course completion; do not show new ungraded work for closed enrollments.
        $enrollments = Enrollment::where('school_id', $school)->where('student_id', $student->id)
            ->whereHas('course', fn ($q) => $q->where('school_id', $school))->get();
        $active = $enrollments->where('status', 'Enrolled')->pluck('course_id');
        $assessments = Assessment::where('school_id', $school)
            ->whereIn('course_id', $enrollments->pluck('course_id'))
            ->whereHas('course', fn ($q) => $q->where('school_id', $school))
            ->with(['course', 'marks' => fn ($q) => $q->where('school_id', $school)->where('student_id', $student->id)])
            ->where(fn ($q) => $q->whereIn('course_id', $active)->orWhereHas('marks', fn ($m) => $m->where('school_id', $school)->where('student_id', $student->id)))
            ->orderByDesc('due_date')->get()->map(function ($assessment) {
                $score = $assessment->marks->first()?->marks_obtained;
                $max = (float) $assessment->max_marks;
                $percent = $score !== null && $max > 0 && (float) $score >= 0 && (float) $score <= $max
                    ? round((float) $score / $max * 100, 2) : null;
                return ['assessment' => $assessment, 'score' => $score, 'percent' => $percent];
            });
        $results = Result::where('school_id', $school)->where('student_id', $student->id)->where('published', true)
            ->whereHas('examination', fn ($q) => $q->where('school_id', $school)->where('status', 'Completed'))
            ->with(['examination' => fn ($q) => $q->where('school_id', $school)])->latest()->get();
        $scheduledExams = \App\Models\Examination::where('school_id', $school)->where('status', 'Scheduled')
            ->whereNotNull('roster_frozen_at')
            ->whereHas('results', fn ($q) => $q->where('school_id', $school)->where('student_id', $student->id))
            ->orderBy('exam_date')->get(['id','title','exam_date']);
        return compact('assessments', 'results', 'scheduledExams');
    }
}
