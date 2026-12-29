<?php

namespace Tests\Feature;

use App\Models\{Course, Enrollment, ParentStudent, School, Student, Timetable, User};
use Tests\TestCase;

class TimetableWorkflowTest extends TestCase
{
    private function school(string $code): School
    {
        return School::create(['school_name' => 'QA '.$code, 'school_code' => $code, 'school_email' => $code.'@example.test', 'owner_name' => 'QA Owner', 'status' => 'active', 'is_active' => true]);
    }

    private function actor(School $school, string $role, string $name): User
    {
        return User::create(['school_id' => $school->id, 'full_name' => $name, 'email' => $name.'@example.test', 'role' => $role, 'password' => bcrypt('SyntheticPassword'), 'is_active' => true]);
    }

    private function course(School $school, User $teacher, string $code): Course
    {
        return Course::create(['school_id' => $school->id, 'course_code' => $code, 'course_name' => 'Course '.$code, 'instructor_id' => $teacher->id, 'created_by' => $teacher->id, 'status' => 'Active', 'credits' => 1, 'capacity' => 10, 'start_date' => '2027-01-01', 'end_date' => '2027-06-30']);
    }

    private function asActor(User $user): self
    {
        $this->flushSession();
        return $this->actingAs($user);
    }

    public function test_schedule_conflicts_enrollment_scope_and_cancelled_history(): void
    {
        $a = $this->school('A');
        $b = $this->school('B');
        $admin = $this->actor($a, 'school_admin', 'Admin');
        $teacher = $this->actor($a, 'teacher', 'Teacher');
        $otherTeacher = $this->actor($a, 'teacher', 'OtherTeacher');
        $foreignAdmin = $this->actor($b, 'school_admin', 'ForeignAdmin');
        $foreignTeacher = $this->actor($b, 'teacher', 'ForeignTeacher');
        $studentUser = $this->actor($a, 'student', 'Student');
        $parent = $this->actor($a, 'parent', 'Parent');
        $unrelated = $this->actor($a, 'parent', 'Unrelated');
        $student = Student::create(['school_id' => $a->id, 'user_id' => $studentUser->id, 'full_name' => 'Student', 'email' => $studentUser->email, 'student_number' => 'A-1', 'status' => 'Active']);
        ParentStudent::create(['school_id' => $a->id, 'student_id' => $student->id, 'parent_id' => $parent->id, 'relationship' => 'guardian']);
        $first = $this->course($a, $teacher, 'FIRST');
        $sameTeacher = $this->course($a, $teacher, 'TEACHER');
        $second = $this->course($a, $otherTeacher, 'SECOND');
        $third = $this->course($a, $otherTeacher, 'THIRD');
        $foreign = $this->course($b, $foreignTeacher, 'FOREIGN');
        Enrollment::create(['school_id' => $a->id, 'student_id' => $student->id, 'course_id' => $first->id, 'enrollment_date' => today(), 'status' => 'Enrolled']);
        Enrollment::create(['school_id' => $a->id, 'student_id' => $student->id, 'course_id' => $third->id, 'enrollment_date' => today(), 'status' => 'Enrolled']);
        $slot = ['course_id' => $first->id, 'day_of_week' => 'Monday', 'start_time' => '09:00', 'end_time' => '10:00', 'room' => 'Room A'];
        $this->asActor($admin)->get('/timetable')->assertOk()->assertSee('Schedule a weekly course');
        $this->post('/timetable', array_replace($slot, ['course_id' => $foreign->id]))->assertNotFound();
        $this->post('/timetable', array_replace($slot, ['end_time' => '08:00']))->assertSessionHasErrors('end_time');
        $this->post('/timetable', $slot)->assertSessionHas('success');
        $firstSlot = Timetable::firstOrFail();
        $this->assertSame($teacher->id, $firstSlot->teacher_id);
        $this->post('/timetable', array_replace($slot, ['course_id' => $sameTeacher->id, 'room' => 'Other']))->assertSessionHasErrors('start_time');
        $this->post('/timetable', array_replace($slot, ['course_id' => $second->id, 'room' => 'room a']))->assertSessionHasErrors('start_time');
        $this->post('/timetable', array_replace($slot, ['course_id' => $third->id, 'room' => 'Other']))->assertSessionHasErrors('start_time');
        // Different teacher/room and no shared enrollment means parallel slots are valid.
        $this->post('/timetable', array_replace($slot, ['course_id' => $second->id, 'room' => 'Room B']))->assertSessionHas('success');
        $this->post('/academic/enrollments', ['course_id' => $second->id, 'student_id' => $student->id, 'enrollment_date' => today()->toDateString()])->assertSessionHasErrors('course_id');
        $this->post('/timetable', array_replace($slot, ['course_id' => $sameTeacher->id, 'start_time' => '10:00', 'end_time' => '11:00']))->assertSessionHas('success');
        $this->asActor($foreignAdmin)->post('/timetable', array_replace($slot, ['course_id' => $foreign->id]))->assertSessionHas('success');
        $this->post('/timetable/'.$firstSlot->id.'/cancel')->assertNotFound();
        $this->asActor($teacher)->get('/timetable')->assertOk()->assertSee('Course FIRST')->assertDontSee('Course SECOND')->assertDontSee('Course FOREIGN');
        $this->post('/timetable', $slot)->assertForbidden();
        $this->asActor($studentUser)->get('/timetable')->assertOk()->assertSee('Course FIRST')->assertDontSee('Course SECOND');
        $this->asActor($parent)->get('/timetable?student='.$student->id)->assertOk()->assertSee('Course FIRST')->assertDontSee('Course SECOND');
        $this->asActor($unrelated)->get('/timetable?student='.$student->id)->assertNotFound();
        $this->asActor($admin)->post('/timetable/'.$firstSlot->id.'/cancel')->assertSessionHas('success');
        $this->assertSame('Cancelled', $firstSlot->fresh()->status);
        $this->post('/timetable/'.$firstSlot->id.'/cancel')->assertSessionHas('success');
        $this->post('/academic/enrollments', ['course_id' => $second->id, 'student_id' => $student->id, 'enrollment_date' => today()->toDateString()])->assertSessionHas('success');
        $this->asActor($studentUser)->get('/timetable')->assertOk()->assertDontSee('Course FIRST')->assertSee('Course SECOND');
        $this->assertDatabaseHas('activity_logs', ['action' => 'timetable.cancelled', 'entity_id' => $firstSlot->id]);
    }

    public function test_scheduled_course_cannot_change_instructor_or_be_deleted_until_history_is_preserved(): void
    {
        $a = $this->school('A');
        $admin = $this->actor($a, 'school_admin', 'Admin');
        $teacher = $this->actor($a, 'teacher', 'Teacher');
        $other = $this->actor($a, 'teacher', 'Other');
        $course = $this->course($a, $teacher, 'FIRST');
        $this->asActor($admin)->post('/timetable', ['course_id' => $course->id, 'day_of_week' => 'Friday', 'start_time' => '08:00', 'end_time' => '09:00'])->assertSessionHas('success');
        $payload = ['course_code' => $course->course_code, 'course_name' => $course->course_name, 'credits' => 1, 'instructor_id' => $other->id, 'start_date' => '2027-01-01', 'end_date' => '2027-06-30', 'capacity' => 10, 'status' => 'Active'];
        $this->put('/teacher/courses/'.$course->id, $payload)->assertSessionHasErrors('course');
        $this->assertSame($teacher->id, $course->fresh()->instructor_id);
        $this->delete('/teacher/courses/'.$course->id)->assertSessionHasErrors('course');
        $this->post('/timetable/'.Timetable::firstOrFail()->id.'/cancel')->assertSessionHas('success');
        $this->put('/teacher/courses/'.$course->id, $payload)->assertSessionHas('success');
        $this->delete('/teacher/courses/'.$course->id)->assertSessionHasErrors('course');
        $this->assertModelExists($course);
    }
}
