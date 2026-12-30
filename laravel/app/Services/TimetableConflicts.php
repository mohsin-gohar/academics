<?php

namespace App\Services;

use App\Models\{Course, Enrollment, Timetable};
use Illuminate\Validation\ValidationException;

class TimetableConflicts
{
    /** Active weekly slots in active courses of one school. */
    public function current(int $school)
    {
        return Timetable::where('school_id', $school)->active()
            ->whereHas('course', fn ($q) => $q->where('school_id', $school)->active())
            ->whereHas('teacher', fn ($q) => $q->where('school_id', $school)->where('role', 'teacher'))
            ->with(['course', 'teacher']);
    }

    private function termsOverlap(Course $a, Course $b): bool
    {
        // Incomplete existing term dates must fail conservatively rather than
        // allow an overlapping slot to bypass conflict checks.
        return ! $a->start_date || ! $a->end_date || ! $b->start_date || ! $b->end_date
            || ($a->start_date <= $b->end_date && $b->start_date <= $a->end_date);
    }

    private function slotsOverlap(Timetable $slot, string $start, string $end): bool
    {
        $aStart = substr(trim($slot->startLabel()), 0, 5);
        $aEnd = substr(trim($slot->endLabel()), 0, 5);
        $bStart = substr(trim($start), 0, 5);
        $bEnd = substr(trim($end), 0, 5);
        return $aStart < $bEnd && $aEnd > $bStart;
    }

    private function room(string|null $room): string
    {
        return mb_strtolower(trim((string) $room));
    }

    public function checkNew(Course $course, array $data, ?int $ignoreTimetableId = null): void
    {
        $school = $course->school_id;
        $teacherId = (int) ($data['teacher_id'] ?? $course->instructor_id ?? 0);
        $students = Enrollment::where('school_id', $school)->where('course_id', $course->id)->active()
            ->whereHas('student', fn ($q) => $q->where('school_id', $school)->active())->pluck('student_id');
        $otherCourses = Enrollment::where('school_id', $school)->whereIn('student_id', $students)->active()->pluck('course_id');
        foreach ($this->current($school)->where('day_of_week', $data['day_of_week'])
            ->when($ignoreTimetableId, fn ($q) => $q->where('id', '!=', $ignoreTimetableId))->get() as $slot) {
            if (! $this->termsOverlap($course, $slot->course)
                || ! $this->slotsOverlap($slot, $data['start_time'], $data['end_time'])) {
                continue;
            }
            if ($slot->course_id === $course->id || ($teacherId > 0 && (int) $slot->teacher_id === $teacherId)
                || ($this->room($data['room'] ?? null) !== '' && $this->room($slot->room) === $this->room($data['room']))
                || $otherCourses->contains($slot->course_id)) {
                throw ValidationException::withMessages(['start_time' => 'Timetable overlaps an existing course, teacher, room or enrolled student.']);
            }
        }
    }

    public function checkEnrollment(Course $course, int $studentId): void
    {
        $school = $course->school_id;
        $otherIds = Enrollment::where('school_id', $school)->where('student_id', $studentId)->active()
            ->where('course_id', '!=', $course->id)->pluck('course_id');
        $own = $this->current($school)->where('course_id', $course->id)->get();
        $other = $this->current($school)->whereIn('course_id', $otherIds)->get();
        foreach ($own as $slot) {
            foreach ($other as $existing) {
                if ($slot->day_of_week === $existing->day_of_week && $this->termsOverlap($course, $existing->course)
                    && $this->slotsOverlap($existing, $slot->startLabel(), $slot->endLabel())) {
                    throw ValidationException::withMessages(['course_id' => 'Enrollment would create a timetable conflict for this student.']);
                }
            }
        }
    }
}
