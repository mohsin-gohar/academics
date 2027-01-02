<?php

namespace App\Services;

use App\Models\{Course, Enrollment, Timetable};
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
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

    /** Date-only inclusive window; null means the dates are unreliable. */
    private function window(?CarbonInterface $from, ?CarbonInterface $until): ?array
    {
        if (! $from || ! $until || $from->gt($until)) {
            return null;
        }
        return [CarbonImmutable::parse($from->toDateString()), CarbonImmutable::parse($until->toDateString())];
    }

    private function courseWindow(Course $course): ?array
    {
        return $this->window($course->start_date, $course->end_date);
    }

    private function slotWindow(Timetable $slot): ?array
    {
        // Prefer persisted schedule dates. Legacy rows with both dates absent
        // retain the prior course-date fallback; partial/invalid windows are unknown.
        if ($slot->effective_from || $slot->effective_until) {
            return $this->window($slot->effective_from, $slot->effective_until);
        }
        return $this->courseWindow($slot->course);
    }

    private function includesWeekday(CarbonImmutable $from, CarbonImmutable $until, string $weekday): bool
    {
        if ($from->gt($until)) {
            return false;
        }
        $index = array_search($weekday, Timetable::DAYS, true);
        if ($index === false) {
            return true; // Unknown legacy weekday: never use it to bypass conflict checks.
        }
        $offset = ($index + 1 - $from->dayOfWeekIso + 7) % 7;
        return $from->addDays($offset)->lte($until);
    }

    private function datesOverlap(?array $a, ?array $b, string $weekday): bool
    {
        if ($a === null || $b === null) {
            return true; // Incomplete/invalid legacy dates fail conservatively.
        }
        $from = $a[0]->gte($b[0]) ? $a[0] : $b[0];
        $until = $a[1]->lte($b[1]) ? $a[1] : $b[1];
        return $this->includesWeekday($from, $until, $weekday);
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
        $window = $this->courseWindow($course);
        if ($window && ! $this->includesWeekday($window[0], $window[1], $data['day_of_week'])) {
            throw ValidationException::withMessages(['day_of_week' => 'This weekday does not occur within the course date range.']);
        }
        $school = $course->school_id;
        $teacherId = (int) ($data['teacher_id'] ?? $course->instructor_id ?? 0);
        $students = Enrollment::where('school_id', $school)->where('course_id', $course->id)->active()
            ->whereHas('student', fn ($q) => $q->where('school_id', $school)->active())->pluck('student_id');
        $otherCourses = Enrollment::where('school_id', $school)->whereIn('student_id', $students)->active()->pluck('course_id');
        foreach ($this->current($school)->where('day_of_week', $data['day_of_week'])
            ->when($ignoreTimetableId, fn ($q) => $q->where('id', '!=', $ignoreTimetableId))->get() as $slot) {
            if (! $this->datesOverlap($window, $this->slotWindow($slot), $data['day_of_week'])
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
                if ($slot->day_of_week === $existing->day_of_week && $this->datesOverlap($this->slotWindow($slot), $this->slotWindow($existing), $slot->day_of_week)
                    && $this->slotsOverlap($existing, $slot->startLabel(), $slot->endLabel())) {
                    throw ValidationException::withMessages(['course_id' => 'Enrollment would create a timetable conflict for this student.']);
                }
            }
        }
    }
}
