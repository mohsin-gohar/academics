<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Regression tests for the 2026-12-14 authorization hardening: sensitive
 * module routes must reject roles that do not own them, server-side.
 */
class AuthorizationHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected School $school;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::create([
            'school_name' => 'Test School',
            'school_code' => 'SCH001',
            'school_email' => 'school@example.com',
            'owner_name' => 'Test Owner',
            'status' => 'active',
            'is_active' => 1,
        ]);
    }

    protected function userWithRole(string $role, string $email): User
    {
        return User::create([
            'full_name' => ucfirst($role) . ' User',
            'email' => $email,
            'password' => bcrypt('password123'),
            'role' => $role,
            'school_id' => $this->school->id,
            'is_active' => 1,
        ]);
    }

    /** @test */
    public function teacher_cannot_access_library_issues(): void
    {
        $teacher = $this->userWithRole('teacher', 't-lib@example.com');
        $this->actingAs($teacher)->get('/library/issues')->assertStatus(403);
    }

    /** @test */
    public function librarian_can_access_library_issues(): void
    {
        $librarian = $this->userWithRole('librarian', 'lib@example.com');
        $this->actingAs($librarian)->get('/library/issues')->assertStatus(200);
    }

    /** @test */
    public function teacher_cannot_access_transport_allocations(): void
    {
        $teacher = $this->userWithRole('teacher', 't-tr@example.com');
        $this->actingAs($teacher)->get('/transport/allocations')->assertStatus(403);
    }

    /** @test */
    public function teacher_cannot_access_hr_payroll(): void
    {
        $teacher = $this->userWithRole('teacher', 't-pay@example.com');
        $this->actingAs($teacher)->get('/hr/payroll')->assertStatus(403);
    }

    /** @test */
    public function hr_manager_can_access_hr_payroll(): void
    {
        $hr = $this->userWithRole('hr_manager', 'hr@example.com');
        $this->actingAs($hr)->get('/hr/payroll')->assertStatus(200);
    }

    /** @test */
    public function teacher_cannot_access_finance_desk(): void
    {
        $teacher = $this->userWithRole('teacher', 't-fin@example.com');
        $this->actingAs($teacher)->get('/accountant/finance-desk')->assertStatus(403);
    }

    /** @test */
    public function accountant_can_access_finance_desk(): void
    {
        $accountant = $this->userWithRole('accountant', 'acc@example.com');
        $this->actingAs($accountant)->get('/accountant/finance-desk')->assertStatus(200);
    }

    /** @test */
    public function teacher_cannot_post_school_announcements(): void
    {
        $teacher = $this->userWithRole('teacher', 't-ann@example.com');
        $this->actingAs($teacher)->post('/school-admin/announcements', [
            'title' => 'Unauthorized',
            'content' => 'Should not be created',
            'target_roles' => 'all',
            'priority' => 'Normal',
        ])->assertStatus(403);

        $this->assertDatabaseMissing('announcements', ['title' => 'Unauthorized']);
    }

    /** @test */
    public function student_cannot_post_parent_messages(): void
    {
        $student = $this->userWithRole('student', 's-msg@example.com');
        $this->actingAs($student)->post('/parent/messages', [
            'receiver_type' => 'student',
            'receiver_id' => $student->id,
            'subject' => 'Hi',
            'message' => 'Should be blocked',
        ])->assertStatus(403);
    }
}
