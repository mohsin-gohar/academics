<?php

namespace Tests\Feature;

use App\Models\{Assessment, Course, Enrollment, Examination, ParentStudent, Result, School, Student, StudentMark, Task, User};
use Tests\TestCase;

class AcademicWorkflowsTest extends TestCase
{
    private function school(string $code): School
    {
        return School::create(['school_name' => "Test $code", 'school_code' => $code, 'school_email' => "$code@example.test", 'owner_name' => 'Owner', 'status' => 'active', 'is_active' => true]);
    }

    private function account(School $school, string $name, string $role): User
    {
        return User::create(['school_id' => $school->id, 'full_name' => $name, 'email' => "$name@example.test", 'role' => $role, 'password' => bcrypt('password123'), 'is_active' => true]);
    }

    private function student(User $user): Student
    {
        return Student::create(['school_id' => $user->school_id, 'user_id' => $user->id, 'student_number' => "ST-$user->id", 'full_name' => $user->full_name, 'email' => $user->email, 'status' => 'Active']);
    }

    private function course(User $teacher): Course
    {
        return Course::create(['school_id' => $teacher->school_id, 'course_code' => 'COURSE', 'course_name' => 'Synthetic mathematics', 'instructor_id' => $teacher->id, 'created_by' => $teacher->id, 'capacity' => 1, 'status' => 'Active']);
    }

    public function test_enrollment_authorization_capacity_and_history(): void
    {
        $school = $this->school('A');
        $admin = $this->account($school, 'admin', 'school_admin');
        $teacher = $this->account($school, 'teacher', 'teacher');
        $course = $this->course($teacher);
        $student = $this->student($this->account($school, 'first', 'student'));
        $second = $this->student($this->account($school, 'second', 'student'));
        $foreign = $this->student($this->account($this->school('B'), 'foreign', 'student'));
        $data = ['course_id' => $course->id, 'student_id' => $student->id, 'enrollment_date' => today()->toDateString()];
        $this->actingAs($teacher)->post(route('academic.enrollments.store'), $data)->assertForbidden();
        $this->flushSession();
        $this->actingAs($admin)->get(route('academic.enrollments.index'))->assertOk()->assertSee('Synthetic mathematics')->assertDontSee('foreign');
        $this->post(route('academic.enrollments.store'), array_replace($data, ['student_id' => $foreign->id]))->assertNotFound();
        $this->post(route('academic.enrollments.store'), $data)->assertSessionHas('success');
        $this->post(route('academic.enrollments.store'), $data)->assertSessionHas('success');
        $this->assertDatabaseCount('enrollments', 1);
        $this->post(route('academic.enrollments.store'), array_replace($data, ['student_id' => $second->id]))->assertSessionHasErrors('course_id');
        $id = Enrollment::firstOrFail()->id;
        $this->post(route('academic.enrollments.close', $id), ['status' => 'Completed'])->assertSessionHas('success');
        $this->post(route('academic.enrollments.close', $id), ['status' => 'Withdrawn'])->assertSessionHasErrors('status');
        $this->post(route('academic.enrollments.store'), $data)->assertSessionHasErrors('student_id');
        $this->post(route('academic.enrollments.store'), array_replace($data, ['student_id' => $second->id]))->assertSessionHas('success');
        $this->assertDatabaseHas('enrollments', ['id' => $id, 'status' => 'Completed']);
    }

    public function test_student_parent_see_exact_scores_zero_missing_and_only_published_results(): void
    {
        $school = $this->school('A');
        $teacher = $this->account($school, 'teacher', 'teacher');
        $user = $this->account($school, 'student', 'student');
        $student = $this->student($user);
        $parent = $this->account($school, 'parent', 'parent');
        $other = $this->student($this->account($school, 'other', 'student'));
        ParentStudent::create(['school_id' => $school->id, 'student_id' => $student->id, 'parent_id' => $parent->id, 'relationship' => 'father']);
        $course = $this->course($teacher);
        Enrollment::create(['school_id' => $school->id, 'student_id' => $student->id, 'course_id' => $course->id, 'enrollment_date' => today(), 'status' => 'Enrolled']);
        foreach (['Eighteen' => 18.5, 'Real zero' => 0, 'Not marked yet' => null] as $title => $score) {
            $assessment = Assessment::create(['school_id' => $school->id, 'course_id' => $course->id, 'title' => $title, 'assessment_type' => 'assignment', 'max_marks' => 20, 'created_by' => $teacher->id]);
            if ($score !== null) StudentMark::create(['school_id' => $school->id, 'assessment_id' => $assessment->id, 'student_id' => $student->id, 'marks_obtained' => $score]);
        }
        foreach (['Published result' => true, 'Private draft' => false] as $title => $published) {
            $exam = Examination::create(['school_id' => $school->id, 'title' => $title, 'exam_date' => today(), 'status' => 'Completed', 'max_marks' => 20]);
            $result = Result::create(['school_id' => $school->id, 'student_id' => $student->id, 'exam_id' => $exam->id, 'total_marks' => 0, 'published' => $published]);
            $this->assertTrue($exam->results()->whereKey($result->id)->exists());
        }
        $this->flushSession();
        $this->actingAs($user)->get(route('student.dashboard'))->assertOk()->assertSee('92.5%')->assertSee('>0%</td>', false)->assertSee('Not graded')->assertSee('Published result')->assertDontSee('Private draft');
        $this->flushSession();
        $this->actingAs($parent)->get(route('parent.grades'))->assertOk()->assertSee('92.5%')->assertSee('>0%</td>', false)->assertSee('Not graded')->assertSee('Published result')->assertDontSee('Private draft');
        $this->get(route('parent.child', $student->id))->assertOk()->assertSee('92.5%')->assertDontSee('Private draft');
        $this->get(route('parent.grades', ['student' => $other->id]))->assertOk()->assertDontSee('Published result')->assertDontSee('Eighteen');
        $this->get(route('parent.child', $other->id))->assertNotFound();
    }

    public function test_teacher_assigns_task_and_only_linked_student_completes_without_grade(): void
    {
        $school = $this->school('A');
        $teacher = $this->account($school, 'teacher', 'teacher');
        $user = $this->account($school, 'student', 'student');
        $student = $this->student($user);
        $other = $this->account($school, 'other', 'student');
        $otherStudent = $this->student($other);
        $course = $this->course($teacher);
        Enrollment::create(['school_id' => $school->id, 'student_id' => $student->id, 'course_id' => $course->id, 'enrollment_date' => today(), 'status' => 'Enrolled']);
        $data = ['course_id' => $course->id, 'student_id' => $student->id, 'title' => 'Read chapter', 'due_date' => today()->toDateString(), 'priority' => 'Medium'];
        $this->actingAs($teacher)->post(route('teacher.task-create'), array_replace($data, ['student_id' => $otherStudent->id]))->assertForbidden();
        $this->post(route('teacher.task-create'), $data)->assertSessionHas('success');
        $task = Task::firstOrFail();
        $this->flushSession();
        $this->actingAs($other)->get(route('student.dashboard'))->assertOk()->assertDontSee('Read chapter');
        $this->post(route('student.tasks.complete', $task->id))->assertNotFound();
        $this->flushSession();
        $this->actingAs($user)->get(route('student.dashboard'))->assertOk()->assertSee('Read chapter')->assertSee('Mark complete');
        $this->post(route('student.tasks.complete', $task->id))->assertSessionHas('success');
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'status' => 'Completed']);
        $firstTime = $task->fresh()->completed_at;
        $this->post(route('student.tasks.complete', $task->id))->assertSessionHas('success');
        $this->assertEquals($firstTime, $task->fresh()->completed_at);
        $this->assertDatabaseCount('student_marks', 0);
        $this->flushSession();
        $this->actingAs($teacher)->get(route('teacher.dashboard'))->assertOk()->assertSee('Read chapter · Completed');
    }
}
