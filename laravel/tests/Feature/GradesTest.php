<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentMark;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GradesTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $teacher;

    private Course $course;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::create([
            'school_name' => 'Grades School',
            'school_code' => 'GRD-1',
            'school_email' => 'grades@example.com',
            'owner_name' => 'Owner',
            'status' => 'active',
            'is_active' => 1,
        ]);

        $this->teacher = $this->makeUser('teacher', 'teacher');
        $this->course = Course::create([
            'school_id' => $this->school->id,
            'course_code' => 'MATH-101',
            'course_name' => 'Mathematics',
            'instructor_id' => $this->teacher->id,
            'status' => 'Active',
            'created_by' => $this->teacher->id,
        ]);
        $this->student = $this->makeStudent('G-STD-1');
    }

    private function makeUser(string $name, string $role, ?School $school = null): User
    {
        return User::create([
            'full_name' => ucfirst($name),
            'email' => strtolower($role . '-' . $name . '-' . uniqid()) . '@example.com',
            'password' => bcrypt('password123'),
            'role' => $role,
            'school_id' => ($school ?? $this->school)->id,
            'is_active' => 1,
        ]);
    }

    private function makeStudent(string $number): Student
    {
        return Student::create([
            'school_id' => $this->school->id,
            'full_name' => 'Student ' . $number,
            'student_number' => $number,
            'email' => strtolower($number) . '@students.example.com',
            'status' => 'Active',
        ]);
    }

    private function enroll(Student $student, Course $course, string $status = 'Enrolled'): Enrollment
    {
        return Enrollment::create([
            'student_id' => $student->id,
            'course_id' => $course->id,
            'school_id' => $this->school->id,
            'enrollment_date' => now()->toDateString(),
            'status' => $status,
        ]);
    }

    private function validAssessmentPayload(): array
    {
        return [
            'course_id' => $this->course->id,
            'title' => 'Midterm Quiz',
            'assessment_type' => 'quiz',
            'max_marks' => 50,
            'weight' => 2,
            'due_date' => now()->addWeek()->toDateString(),
        ];
    }

    /** @test */
    public function teacher_can_create_assessment_for_own_course(): void
    {
        $this->actingAs($this->teacher)
            ->post(route('academic.grades.store'), $this->validAssessmentPayload())
            ->assertRedirect(route('academic.grades.enter', Assessment::first()->id));

        $this->assertDatabaseHas('assessments', [
            'school_id' => $this->school->id,
            'course_id' => $this->course->id,
            'title' => 'Midterm Quiz',
            'created_by' => $this->teacher->id,
        ]);
    }

    /** @test */
    public function teacher_cannot_create_assessment_for_another_teachers_course(): void
    {
        $otherTeacher = $this->makeUser('other-teacher', 'teacher');
        $foreignCourse = Course::create([
            'school_id' => $this->school->id,
            'course_code' => 'ENG-101',
            'course_name' => 'English',
            'instructor_id' => $otherTeacher->id,
            'status' => 'Active',
            'created_by' => $otherTeacher->id,
        ]);

        $payload = $this->validAssessmentPayload();
        $payload['course_id'] = $foreignCourse->id;

        $this->actingAs($this->teacher)
            ->post(route('academic.grades.store'), $payload)
            ->assertForbidden();

        $this->assertSame(0, Assessment::count());
    }

    /** @test */
    public function assessment_course_must_belong_to_the_same_school(): void
    {
        $otherSchool = School::create([
            'school_name' => 'Other School',
            'school_code' => 'GRD-2',
            'school_email' => 'other@example.com',
            'owner_name' => 'Owner 2',
            'status' => 'active',
            'is_active' => 1,
        ]);
        $foreignCourse = Course::create([
            'school_id' => $otherSchool->id,
            'course_code' => 'SCI-999',
            'course_name' => 'Science',
            'status' => 'Active',
            'created_by' => $this->teacher->id,
        ]);

        $payload = $this->validAssessmentPayload();
        $payload['course_id'] = $foreignCourse->id;

        $this->actingAs($this->teacher)
            ->post(route('academic.grades.store'), $payload)
            ->assertSessionHasErrors('course_id');

        $this->assertSame(0, Assessment::count());
    }

    /** @test */
    public function teacher_can_enter_marks_for_enrolled_students(): void
    {
        $this->enroll($this->student, $this->course);
        $assessment = Assessment::create([
            'school_id' => $this->school->id,
            'course_id' => $this->course->id,
            'title' => 'Quiz 1',
            'assessment_type' => 'quiz',
            'max_marks' => 50,
            'weight' => 1,
            'created_by' => $this->teacher->id,
        ]);

        $this->actingAs($this->teacher)
            ->post(route('academic.grades.save-marks', $assessment->id), [
                'marks' => [$this->student->id => '45.5'],
                'remarks' => [$this->student->id => 'Good work'],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('student_marks', [
            'assessment_id' => $assessment->id,
            'student_id' => $this->student->id,
            'marks_obtained' => 45.5,
            'graded_by' => $this->teacher->id,
        ]);
    }

    /** @test */
    public function marks_above_maximum_are_rejected(): void
    {
        $this->enroll($this->student, $this->course);
        $assessment = Assessment::create([
            'school_id' => $this->school->id,
            'course_id' => $this->course->id,
            'title' => 'Quiz 1',
            'assessment_type' => 'quiz',
            'max_marks' => 50,
            'weight' => 1,
            'created_by' => $this->teacher->id,
        ]);

        $this->actingAs($this->teacher)
            ->post(route('academic.grades.save-marks', $assessment->id), [
                'marks' => [$this->student->id => '55'],
            ])
            ->assertSessionHasErrors('marks');

        $this->assertSame(0, StudentMark::count());
    }

    /** @test */
    public function marks_for_non_enrolled_students_are_rejected(): void
    {
        $this->enroll($this->student, $this->course, 'Dropped');
        $assessment = Assessment::create([
            'school_id' => $this->school->id,
            'course_id' => $this->course->id,
            'title' => 'Quiz 1',
            'assessment_type' => 'quiz',
            'max_marks' => 50,
            'weight' => 1,
            'created_by' => $this->teacher->id,
        ]);

        $this->actingAs($this->teacher)
            ->post(route('academic.grades.save-marks', $assessment->id), [
                'marks' => [$this->student->id => '40'],
            ])
            ->assertSessionHasErrors('marks');

        $this->assertSame(0, StudentMark::count());
    }

    /** @test */
    public function cross_school_students_cannot_receive_marks(): void
    {
        $this->enroll($this->student, $this->course);
        $assessment = Assessment::create([
            'school_id' => $this->school->id,
            'course_id' => $this->course->id,
            'title' => 'Quiz 1',
            'assessment_type' => 'quiz',
            'max_marks' => 50,
            'weight' => 1,
            'created_by' => $this->teacher->id,
        ]);

        $otherSchool = School::create([
            'school_name' => 'Other School 2',
            'school_code' => 'GRD-3',
            'school_email' => 'other2@example.com',
            'owner_name' => 'Owner 3',
            'status' => 'active',
            'is_active' => 1,
        ]);
        $foreignStudent = Student::create([
            'school_id' => $otherSchool->id,
            'full_name' => 'Foreign Student',
            'student_number' => 'F-STD-1',
            'email' => 'foreign@students.example.com',
            'status' => 'Active',
        ]);

        $this->actingAs($this->teacher)
            ->post(route('academic.grades.save-marks', $assessment->id), [
                'marks' => [$foreignStudent->id => '40'],
            ])
            ->assertSessionHasErrors('marks');

        $this->assertSame(0, StudentMark::count());
    }

    /** @test */
    public function re_saving_marks_updates_instead_of_duplicating(): void
    {
        $this->enroll($this->student, $this->course);
        $assessment = Assessment::create([
            'school_id' => $this->school->id,
            'course_id' => $this->course->id,
            'title' => 'Quiz 1',
            'assessment_type' => 'quiz',
            'max_marks' => 50,
            'weight' => 1,
            'created_by' => $this->teacher->id,
        ]);

        foreach (['30', '42'] as $mark) {
            $this->actingAs($this->teacher)
                ->post(route('academic.grades.save-marks', $assessment->id), [
                    'marks' => [$this->student->id => $mark],
                ])
                ->assertRedirect();
        }

        $this->assertSame(1, StudentMark::count());
        $this->assertSame('42.00', (string) StudentMark::first()->marks_obtained);
    }

    /** @test */
    public function students_and_parents_cannot_access_the_grades_write_path(): void
    {
        foreach (['student' => null, 'parent' => null] as $role => $_) {
            $user = $this->makeUser('blocked-' . $role, $role);

            $this->actingAs($user)->get(route('academic.grades.index'))->assertForbidden();
            $this->actingAs($user)->get(route('academic.grades.create'))->assertForbidden();
            $this->actingAs($user)->post(route('academic.grades.store'), $this->validAssessmentPayload())->assertForbidden();
        }

        $this->assertSame(0, Assessment::count());
    }

    /** @test */
    public function parent_grades_page_shows_entered_marks(): void
    {
        $this->enroll($this->student, $this->course);
        $assessment = Assessment::create([
            'school_id' => $this->school->id,
            'course_id' => $this->course->id,
            'title' => 'Quiz 1',
            'assessment_type' => 'quiz',
            'max_marks' => 50,
            'weight' => 1,
            'created_by' => $this->teacher->id,
        ]);

        $this->actingAs($this->teacher)
            ->post(route('academic.grades.save-marks', $assessment->id), [
                'marks' => [$this->student->id => '45'],
            ])
            ->assertRedirect();

        $parent = $this->makeUser('parent-1', 'parent');
        \App\Models\ParentStudent::create([
            'school_id' => $this->school->id,
            'parent_id' => $parent->id,
            'student_id' => $this->student->id,
            'relationship' => 'guardian',
        ]);

        $this->actingAs($parent)
            ->get(route('parent.grades', ['student' => $this->student->id]))
            ->assertOk()
            ->assertSee('Quiz 1')
            ->assertSee('Mathematics')
            ->assertSee('45 / 50');
    }
}
