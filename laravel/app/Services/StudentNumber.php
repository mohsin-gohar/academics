<?php

namespace App\Services;

use App\Models\Student;

final class StudentNumber
{
    /** Caller must hold the school row lock in the same transaction. */
    public static function next(int $schoolId): string
    {
        $prefix = 'STU-'.date('Y').'-';
        $last = Student::where('school_id', $schoolId)->where('student_number', 'like', $prefix.'%')
            ->pluck('student_number')->map(fn ($number) => (int) substr($number, strlen($prefix)))->max() ?? 0;
        return $prefix.str_pad($last + 1, 3, '0', STR_PAD_LEFT);
    }
}
