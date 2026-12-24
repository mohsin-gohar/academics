<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Tests\TestCase;

class TeacherDailyOperationsTest extends TestCase
{
    public function test_teacher_records_daily_attendance_and_assignment_marks_only_for_enrolled_own_course(): void
    {
        $school = School::create(['school_name' => 'Test School', 'school_code' => 'TEST', 'school_email' => 'school@example.test', 'owner_name' => 'Owner', 'status' => 'active', 'is_active' => true]);
        $teacher = User::create(['school_id' => $school->id, 'full_name' => 'Teacher', 'email' => 'teacher@example.test', 'role' => 'teacher', 'password' => bcrypt('password123'), 'is_active' => true]);
        $otherTeacher = User::create(['school_id' => $school->id, 'full_name' => 'Other Teacher', 'email' => 'other@example.test', 'role' => 'teacher', 'password' => bcrypt('password123'), 'is_active' => true]);
        $studentUser = User::create(['school_id' => $school->id, 'full_name' => 'Student', 'email' => 'student@example.test', 'role' => 'student', 'password' => bcrypt('password123'), 'is_active' => true]);
        $student = Student::create(['school_id' => $school->id, 'user_id' => $studentUser->id, 'student_number' => 'STU-01', 'full_name' => 'Test Student', 'email' => $studentUser->email, 'enrollment_date' => today(), 'status' => 'Active']);
        $course = Course::create(['school_id' => $school->id, 'course_code' => 'TEST-A', 'course_name' => 'Owned Course', 'instructor_id' => $teacher->id, 'created_by' => $teacher->id, 'credits' => 1, 'status' => 'Active']);
        $otherCourse = Course::create(['school_id' => $school->id, 'course_code' => 'TEST-B', 'course_name' => 'Other Course', 'instructor_id' => $otherTeacher->id, 'created_by' => $otherTeacher->id, 'credits' => 1, 'status' => 'Active']);
        Enrollment::create(['school_id' => $school->id, 'course_id' => $course->id, 'student_id' => $student->id, 'enrollment_date' => today(), 'status' => 'Enrolled']);

        $this->actingAs($teacher)->get(route('teacher.dashboard'))->assertOk()->assertSee('Owned Course')->assertSee('Test Student')->assertDontSee('Other Course');
        $attendance = ['course_id' => $course->id, 'student_id' => $student->id, 'date' => today()->toDateString(), 'status' => 'present'];
        $this->post(route('teacher.take-attendance'), $attendance)->assertSessionHas('success');
        $this->post(route('teacher.take-attendance'), array_merge($attendance, ['status' => 'late']))->assertSessionHas('success');
        $this->assertDatabaseCount('attendance', 1);
        $this->get(route('teacher.courses.edit', $otherCourse->id))->assertNotFound();
        $this->delete(route('teacher.courses.destroy', $otherCourse->id))->assertNotFound();
        $this->assertDatabaseHas('courses', ['id' => $otherCourse->id]);
        $this->delete(route('teacher.courses.destroy', $course->id))->assertSessionHasErrors('course');
        $this->assertDatabaseHas('courses', ['id' => $course->id]);
        $this->assertDatabaseHas('attendance', ['school_id' => $school->id, 'student_id' => $student->id, 'status' => 'late']);
        $this->post(route('teacher.take-attendance'), array_merge($attendance, ['course_id' => $otherCourse->id]))->assertNotFound();
        $this->post(route('teacher.assignment-create'), ['course_id' => $course->id, 'title' => 'Synthetic assignment', 'due_date' => today()->toDateString(), 'max_score' => 20])->assertSessionHas('success');
        $assignment = Assessment::where('title', 'Synthetic assignment')->firstOrFail();
        $this->post(route('teacher.assignment-submit'), ['assignment_id' => $assignment->id, 'student_id' => $student->id, 'score' => 18.5])->assertSessionHas('success');
        $this->assertDatabaseHas('student_marks', ['student_id' => $student->id, 'assessment_id' => $assignment->id, 'marks_obtained' => 18.5]);
        $this->post(route('teacher.assignment-submit'), ['assignment_id' => $assignment->id, 'student_id' => $student->id, 'score' => 21])->assertSessionHasErrors('score');
        $this->flushSession();
        $this->actingAs($otherTeacher)->post(route('teacher.assignment-submit'), ['assignment_id' => $assignment->id, 'student_id' => $student->id, 'score' => 5])->assertNotFound();
        $this->assertDatabaseHas('student_marks', ['student_id' => $student->id, 'assessment_id' => $assignment->id, 'marks_obtained' => 18.5]);
    }
}
