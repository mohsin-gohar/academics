<?php

namespace Tests\Feature;

use App\Models\{Attendance, Course, Enrollment, ParentStudent, School, Student, User};
use Tests\TestCase;

final class ParentAttendancePresentationTest extends TestCase
{
    private function fixture(string $mode): array
    {
        $school = School::create(['school_name' => 'Attendance QA', 'school_code' => 'AT-QA', 'school_email' => 'qa@example.test', 'owner_name' => 'Owner', 'status' => 'active', 'is_active' => true, 'attendance_mode' => $mode]);
        $makeUser = fn ($role, $name) => User::create(['school_id' => $school->id, 'role' => $role, 'full_name' => $name, 'email' => $role.'@example.test', 'password' => bcrypt('FixtureOnly123'), 'is_active' => true]);
        $teacher = $makeUser('teacher', 'QA Teacher');
        $parent = $makeUser('parent', 'QA Parent');
        $learner = $makeUser('student', 'Linked Child');
        $child = Student::create(['school_id' => $school->id, 'user_id' => $learner->id, 'student_number' => 'AT-1', 'full_name' => $learner->full_name, 'email' => $learner->email, 'status' => 'Active']);
        $other = Student::create(['school_id' => $school->id, 'student_number' => 'AT-2', 'full_name' => 'Unlinked Child', 'email' => 'other@example.test', 'status' => 'Active']);
        ParentStudent::create(['school_id' => $school->id, 'parent_id' => $parent->id, 'student_id' => $child->id, 'relationship' => 'guardian']);
        $course = Course::create(['school_id' => $school->id, 'course_code' => 'QA-1', 'course_name' => 'QA Course', 'credits' => 3, 'instructor_id' => $teacher->id, 'created_by' => $teacher->id, 'status' => 'Active']);
        Enrollment::create(['school_id' => $school->id, 'student_id' => $child->id, 'course_id' => $course->id, 'enrollment_date' => today()->subDays(10), 'status' => 'Enrolled']);
        return compact('school', 'teacher', 'parent', 'learner', 'child', 'other', 'course');
    }

    public function test_parent_daily_views_reconcile_four_statuses_with_student_and_dashboard(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2027-01-15 12:00:00'));
        extract($this->fixture('daily'));
        foreach (['present', 'late', 'absent', 'excused'] as $offset => $status) {
            $this->actingAs($teacher)->post(route('teacher.take-attendance'), [
                'course_id' => $course->id, 'student_id' => $child->id,
                'date' => today()->subDays($offset)->toDateString(), 'status' => $status,
            ])->assertSessionHas('success');
        }
        Attendance::create(['school_id' => $school->id, 'student_id' => $other->id, 'attendance_date' => today()->subDays(4), 'status' => 'absent']);
        $this->flushSession();
        $this->actingAs($parent);
        foreach ([route('parent.attendance', ['student' => $child->id]), route('parent.child', $child->id)] as $url) {
            $page = $this->get($url)->assertOk()
                ->assertSee('Present: 1')->assertSee('Late: 1')->assertSee('Absent: 1')->assertSee('Excused: 1')
                ->assertSee('Recorded days: 4')->assertSee('badge bg-success">Present', false)
                ->assertSee('badge bg-warning text-dark">Late', false)->assertSee('badge bg-danger">Absent', false)
                ->assertSee('badge bg-secondary">Excused', false)->assertDontSee('Jan 11, 2027');
            $data = $page->viewData('attendanceData');
            $this->assertSame(4, $data['total']);
            foreach (['present','late','absent','excused'] as $status) {
                $this->assertSame(1, $data[$status]);
            }
        }
        $home = $this->get('/parent')->assertOk()->assertSee('Daily attendance by child')->assertSee('50%')->assertSee('1 present / 1 late / 1 absent / 1 excused')->assertDontSee('Unlinked Child');
        $this->assertSame(1, collect($home->viewData('insights')['metrics'])->firstWhere('label', 'Daily absences this week')['value']);
        $this->get(route('parent.child', $other->id))->assertNotFound();
        $this->get(route('parent.attendance', ['student' => $other->id]))->assertOk()->assertViewHas('attendanceData', []);
        $this->flushSession();
        $this->actingAs($learner)->get('/student/attendance-history?month=2027-01')->assertOk()->assertSee('Recorded attendance rate: 50%')->assertSee('4 recorded days')->assertSee('Not recorded');
        $this->assertDatabaseCount('attendance', 5);
    }

    public function test_course_only_campus_keeps_daily_and_lecture_attendance_separate(): void
    {
        extract($this->fixture('course'));
        $this->actingAs($teacher)->post(route('course-attendance.store'), [
            'course_id' => $course->id, 'session_date' => today()->toDateString(),
            'session_label' => 'QA Lecture', 'entries' => [$child->id => ['status' => 'present']],
        ])->assertSessionHas('success');
        $this->assertDatabaseCount('attendance', 0);
        $this->flushSession();
        $this->actingAs($parent)->get('/parent')->assertOk()->assertSee('Daily attendance by child')
            ->assertSee('Not recorded')->assertSee('Course / lecture attendance')
            ->assertSee('href="'.route('course-attendance.index').'"', false);
        $this->get(route('course-attendance.index'))->assertOk()->assertSee('QA Lecture')->assertSee('100%')->assertDontSee('Unlinked Child');
    }
}
