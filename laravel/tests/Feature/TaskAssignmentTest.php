<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\School;
use App\Models\Student;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

use PHPUnit\Framework\Attributes\Test;

class TaskAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $teacher;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::create([
            'school_name' => 'Task School',
            'school_code' => 'TSK-1',
            'school_email' => 'tasks@example.com',
            'owner_name' => 'Owner',
            'status' => 'active',
            'is_active' => 1,
        ]);

        $this->teacher = $this->makeUser('teacher');
        $this->student = Student::create([
            'school_id' => $this->school->id,
            'full_name' => 'Task Student',
            'student_number' => 'TSK-S1',
            'email' => 'tsk-s1@students.example.com',
            'status' => 'Active',
        ]);
    }

    private function makeUser(string $role, ?School $school = null): User
    {
        return User::create([
            'full_name' => ucfirst($role),
            'email' => $role . '-' . uniqid() . '@example.com',
            'password' => bcrypt('password123'),
            'role' => $role,
            'school_id' => ($school ?? $this->school)->id,
            'is_active' => 1,
        ]);
    }

    private function validPayload(): array
    {
        return [
            'student_id' => $this->student->id,
            'title' => 'Finish homework chapter 4',
            'priority' => 'High',
            'due_date' => now()->addWeek()->toDateString(),
        ];
    }

    #[Test]
    public function staff_can_assign_a_task_to_a_student(): void
    {
        $this->actingAs($this->teacher)
            ->post(route('tasks.store'), $this->validPayload())
            ->assertRedirect()
            ->assertSessionHas('success');

        $task = Task::first();
        $this->assertSame('Finish homework chapter 4', $task->title);
        $this->assertSame($this->teacher->id, $task->user_id);
        $this->assertSame($this->student->id, $task->student_id);
        $this->assertSame('Pending', $task->status);
    }

    #[Test]
    public function tasks_cannot_target_students_of_another_school(): void
    {
        $otherSchool = School::create([
            'school_name' => 'Other Task School',
            'school_code' => 'TSK-2',
            'school_email' => 'tasks2@example.com',
            'owner_name' => 'Owner 2',
            'status' => 'active',
            'is_active' => 1,
        ]);
        $foreignStudent = Student::create([
            'school_id' => $otherSchool->id,
            'full_name' => 'Foreign Student',
            'student_number' => 'TSK-F1',
            'email' => 'tsk-f1@students.example.com',
            'status' => 'Active',
        ]);

        $payload = $this->validPayload();
        $payload['student_id'] = $foreignStudent->id;

        $this->actingAs($this->teacher)
            ->post(route('tasks.store'), $payload)
            ->assertSessionHasErrors('student_id');

        $this->assertSame(0, Task::count());
    }

    #[Test]
    public function course_must_belong_to_the_same_school(): void
    {
        $otherSchool = School::create([
            'school_name' => 'Other Task School 2',
            'school_code' => 'TSK-3',
            'school_email' => 'tasks3@example.com',
            'owner_name' => 'Owner 3',
            'status' => 'active',
            'is_active' => 1,
        ]);
        $foreignCourse = Course::create([
            'school_id' => $otherSchool->id,
            'course_code' => 'FRN-1',
            'course_name' => 'Foreign Course',
            'status' => 'Active',
            'created_by' => $this->teacher->id,
        ]);

        $payload = $this->validPayload();
        $payload['course_id'] = $foreignCourse->id;

        $this->actingAs($this->teacher)
            ->post(route('tasks.store'), $payload)
            ->assertSessionHasErrors('course_id');

        $this->assertSame(0, Task::count());
    }

    #[Test]
    public function assigning_staff_member_can_complete_the_task(): void
    {
        $this->actingAs($this->teacher)
            ->post(route('tasks.store'), $this->validPayload())
            ->assertRedirect();

        $task = Task::first();

        $this->actingAs($this->teacher)
            ->post(route('tasks.complete', $task->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $task->refresh();
        $this->assertSame('Completed', $task->status);
        $this->assertNotNull($task->completed_at);
    }

    #[Test]
    public function other_staff_cannot_complete_someone_elses_task(): void
    {
        $this->actingAs($this->teacher)
            ->post(route('tasks.store'), $this->validPayload())
            ->assertRedirect();

        $task = Task::first();
        $otherTeacher = $this->makeUser('teacher-2');

        $this->actingAs($otherTeacher)
            ->post(route('tasks.complete', $task->id))
            ->assertForbidden();

        $this->assertSame('Pending', $task->fresh()->status);
    }

    #[Test]
    public function school_admin_can_complete_any_task_in_their_school(): void
    {
        $this->actingAs($this->teacher)
            ->post(route('tasks.store'), $this->validPayload())
            ->assertRedirect();

        $admin = $this->makeUser('school_admin');

        $this->actingAs($admin)
            ->post(route('tasks.complete', Task::first()->id))
            ->assertRedirect();

        $this->assertSame('Completed', Task::first()->fresh()->status);
    }

    #[Test]
    public function students_cannot_access_the_task_administration(): void
    {
        $studentUser = $this->makeUser('student');

        $this->actingAs($studentUser)->get(route('tasks.index'))->assertForbidden();
        $this->actingAs($studentUser)->post(route('tasks.store'), $this->validPayload())->assertForbidden();
        $this->actingAs($studentUser)->post(route('tasks.complete', '1'))->assertForbidden();

        $this->assertSame(0, Task::count());
    }

    #[Test]
    public function student_dashboard_shows_assigned_tasks(): void
    {
        $studentUser = $this->makeUser('student');
        $this->student->update(['user_id' => $studentUser->id]);

        $this->actingAs($this->teacher)
            ->post(route('tasks.store'), $this->validPayload())
            ->assertRedirect();

        $this->actingAs($studentUser)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('Finish homework chapter 4');
    }
}
