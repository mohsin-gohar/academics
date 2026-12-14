<?php

namespace Tests\Feature;

use App\Models\LeaveRequest;
use App\Models\Notification;
use App\Models\ParentStudent;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

use PHPUnit\Framework\Attributes\Test;

class LeaveIntakeTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::create([
            'school_name' => 'Leave School',
            'school_code' => 'LV-1',
            'school_email' => 'leave@example.com',
            'owner_name' => 'Owner',
            'status' => 'active',
            'is_active' => 1,
        ]);
    }

    private function makeUser(string $role): User
    {
        return User::create([
            'full_name' => ucfirst($role),
            'email' => $role . '-' . uniqid() . '@example.com',
            'password' => bcrypt('password123'),
            'role' => $role,
            'school_id' => $this->school->id,
            'is_active' => 1,
        ]);
    }

    private function validPayload(): array
    {
        return [
            'leave_type' => 'Medical',
            'start_date' => now()->addWeek()->toDateString(),
            'end_date' => now()->addDays(9)->toDateString(),
            'reason' => 'Doctor appointment.',
        ];
    }

    #[Test]
    public function staff_can_apply_for_their_own_leave(): void
    {
        $teacher = $this->makeUser('teacher');

        $this->actingAs($teacher)
            ->post(route('leave.store'), $this->validPayload())
            ->assertRedirect(route('leave.my'))
            ->assertSessionHas('success');

        $leave = LeaveRequest::first();
        $this->assertSame('Pending', $leave->status);
        $this->assertSame($teacher->id, $leave->user_id);
        $this->assertSame($this->school->id, $leave->school_id);
    }

    #[Test]
    public function applying_notifies_school_approvers(): void
    {
        $teacher = $this->makeUser('teacher');
        $this->makeUser('hr_manager');
        $this->makeUser('school_admin');

        $this->actingAs($teacher)
            ->post(route('leave.store'), $this->validPayload())
            ->assertRedirect();

        $this->assertSame(2, Notification::count());
        $this->assertSame(0, Notification::where('user_id', $teacher->id)->count());
    }

    #[Test]
    public function end_date_before_start_date_is_rejected(): void
    {
        $teacher = $this->makeUser('teacher');

        $payload = $this->validPayload();
        $payload['end_date'] = now()->addDays(2)->toDateString();

        $this->actingAs($teacher)
            ->post(route('leave.store'), $payload)
            ->assertSessionHasErrors('end_date');

        $this->assertSame(0, LeaveRequest::count());
    }

    #[Test]
    public function invalid_leave_type_is_rejected(): void
    {
        $teacher = $this->makeUser('teacher');

        $payload = $this->validPayload();
        $payload['leave_type'] = 'Sick';

        $this->actingAs($teacher)
            ->post(route('leave.store'), $payload)
            ->assertSessionHasErrors('leave_type');

        $this->assertSame(0, LeaveRequest::count());
    }

    #[Test]
    public function submitted_request_reaches_the_hr_approval_queue(): void
    {
        $teacher = $this->makeUser('teacher');
        $hr = $this->makeUser('hr_manager');

        $this->actingAs($teacher)->post(route('leave.store'), $this->validPayload())->assertRedirect();

        $this->actingAs($hr)->get(route('hr.leave'))->assertOk()->assertSee('Medical');

        $this->actingAs($hr)
            ->post(route('hr.leave.decide'), ['id' => LeaveRequest::first()->id, 'decision' => 'approve'])
            ->assertRedirect();

        $this->assertSame('Approved', LeaveRequest::first()->status);
    }

    #[Test]
    public function students_cannot_apply_for_leave(): void
    {
        $studentUser = $this->makeUser('student');

        $this->actingAs($studentUser)
            ->post(route('leave.store'), $this->validPayload())
            ->assertForbidden();

        $this->actingAs($studentUser)->get(route('leave.my'))->assertForbidden();

        $this->assertSame(0, LeaveRequest::count());
    }

    #[Test]
    public function parent_leave_page_no_longer_crashes_for_a_selected_student(): void
    {
        $parent = $this->makeUser('parent');
        $student = Student::create([
            'school_id' => $this->school->id,
            'full_name' => 'Leave Student',
            'student_number' => 'LV-S1',
            'email' => 'lv-s1@students.example.com',
            'status' => 'Active',
        ]);
        ParentStudent::create([
            'school_id' => $this->school->id,
            'parent_id' => $parent->id,
            'student_id' => $student->id,
            'relationship' => 'guardian',
        ]);

        $this->actingAs($parent)
            ->get(route('parent.leave-requests', ['student' => $student->id]))
            ->assertOk();
    }
}
