<?php

namespace App\Services;

use App\Models\School;

final class InstitutionProfile
{
    public const TYPES = [
        'school' => 'School',
        'college' => 'College',
        'university' => 'University',
        'center' => 'Coaching / Training Center',
    ];

    public const CURRENCIES = ['PKR', 'USD', 'EUR', 'GBP', 'AED', 'SAR', 'INR', 'CAD', 'AUD'];

    public const GRADING_MODES = [
        'percentage' => 'Percentage & Letter Grade',
        'gpa_4' => '4.0 GPA / CGPA Scale',
        'competency' => 'Competency (Distinction / Merit / Pass)',
    ];

    public const ATTENDANCE_MODES = [
        'daily' => 'Daily Attendance',
        'course' => 'Course / Lecture Attendance',
        'both' => 'Both Daily & Course Attendance',
    ];

    public static function defaultsForType(string $type): array
    {
        return match ($type) {
            'college' => ['grading_mode' => 'gpa_4', 'attendance_mode' => 'both'],
            'university' => ['grading_mode' => 'gpa_4', 'attendance_mode' => 'course'],
            'center' => ['grading_mode' => 'competency', 'attendance_mode' => 'course'],
            default => ['grading_mode' => 'percentage', 'attendance_mode' => 'daily'],
        };
    }

    public static function normalizeType(?string $type): string
    {
        $value = strtolower(trim((string) $type));

        return array_key_exists($value, self::TYPES) ? $value : 'school';
    }

    public static function typeLabel(?School $school): string
    {
        return self::TYPES[self::normalizeType($school?->institution_type)];
    }

    public static function currency(?School $school): string
    {
        $code = strtoupper(trim((string) ($school?->currency_code ?? 'PKR')));

        return in_array($code, self::CURRENCIES, true) ? $code : 'PKR';
    }

    public static function formatMoney(float|int|string $amount, ?School $school = null): string
    {
        return self::currency($school).' '.number_format((float) $amount, 2);
    }

    public static function labels(?School $school): array
    {
        return match (self::normalizeType($school?->institution_type)) {
            'college' => [
                'institution' => 'College',
                'unit' => 'Class / Group',
                'units' => 'Classes & Groups',
                'subgroup' => 'Section',
                'subgroups' => 'Sections',
                'term' => 'Semester',
                'terms' => 'Semesters',
                'program' => 'Program',
                'programs' => 'Programs',
                'instructor' => 'Lecturer',
                'instructors' => 'Faculty',
                'head' => 'Principal / HOD',
                'learner' => 'Student',
                'learners' => 'Students',
                'credential' => 'Transcript',
            ],
            'university' => [
                'institution' => 'University',
                'unit' => 'Faculty / Cohort',
                'units' => 'Cohorts',
                'subgroup' => 'Section / Lab',
                'subgroups' => 'Sections & Labs',
                'term' => 'Semester',
                'terms' => 'Semesters',
                'program' => 'Degree Program',
                'programs' => 'Degree Programs',
                'instructor' => 'Professor / Lecturer',
                'instructors' => 'Faculty',
                'head' => 'Dean / HOD',
                'learner' => 'Student',
                'learners' => 'Students',
                'credential' => 'Official Transcript',
            ],
            'center' => [
                'institution' => 'Training Center',
                'unit' => 'Batch',
                'units' => 'Batches',
                'subgroup' => 'Slot / Group',
                'subgroups' => 'Slots & Groups',
                'term' => 'Intake',
                'terms' => 'Intakes',
                'program' => 'Track / Diploma',
                'programs' => 'Tracks & Diplomas',
                'instructor' => 'Trainer',
                'instructors' => 'Trainers',
                'head' => 'Center Head',
                'learner' => 'Trainee',
                'learners' => 'Trainees',
                'credential' => 'Performance Report',
            ],
            default => [
                'institution' => 'School',
                'unit' => 'Class',
                'units' => 'Classes',
                'subgroup' => 'Section',
                'subgroups' => 'Sections',
                'term' => 'Term',
                'terms' => 'Academic Terms',
                'program' => 'Academic Stream',
                'programs' => 'Academic Streams',
                'instructor' => 'Teacher',
                'instructors' => 'Teachers',
                'head' => 'Principal',
                'learner' => 'Student',
                'learners' => 'Students',
                'credential' => 'Report Card',
            ],
        };
    }
}
