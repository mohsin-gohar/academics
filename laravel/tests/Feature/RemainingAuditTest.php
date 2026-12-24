<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use Tests\TestCase;

class RemainingAuditTest extends TestCase
{
    public function test_password_reset_rejects_array_tokens_and_passwords(): void
    {
        $this->postJson('/reset-password', ['email' => 'synthetic@example.test',
            'token' => ['invalid'], 'password' => array_fill(0, 10, 'x'),
            'password_confirmation' => array_fill(0, 10, 'x')])
            ->assertUnprocessable()->assertJsonValidationErrors(['token', 'password']);
    }
    public function test_transport_accepts_profile_ids_and_rejects_stops_from_other_routes(): void
    {
        $school = School::create(['school_name' => 'Audit', 'school_code' => 'AUD', 'school_email' => 'audit@example.test', 'owner_name' => 'Audit', 'status' => 'active', 'is_active' => 1]);
        $user = User::factory()->create(['school_id' => $school->id, 'role' => 'transport_manager', 'is_active' => 1]);
        $student = \App\Models\Student::create(['school_id' => $school->id, 'full_name' => 'No login', 'student_number' => 'AUD', 'email' => 'p@example.test', 'status' => 'Active']);
        $route = \App\Models\TransportRoute::create(['school_id' => $school->id, 'route_name' => 'A', 'start_point' => 'A', 'end_point' => 'B']);
        $other = \App\Models\TransportRoute::create(['school_id' => $school->id, 'route_name' => 'B', 'start_point' => 'A', 'end_point' => 'B']);
        $stop = \App\Models\TransportStop::create(['school_id' => $school->id, 'route_id' => $route->id, 'stop_name' => 'A']);
        $payload = ['student_id' => $student->id, 'route_id' => $route->id, 'stop_id' => $stop->id, 'academic_session' => '2026', 'status' => 'active'];
        $this->actingAs($user)->post('/transport/allocations', $payload)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('transport_allocations', ['student_id' => $student->id, 'route_id' => $route->id]);
        $payload['route_id'] = $other->id;
        $this->post('/transport/allocations', $payload)->assertSessionHasErrors('stop_id');
        $this->get('/transport/allocations/create')->assertOk();
    }
    public function test_non_academic_staff_cannot_read_or_write_gradebook(): void
    {
        $school = School::create(['school_name' => 'Audit', 'school_code' => 'AUD', 'school_email' => 'audit@example.test', 'owner_name' => 'Audit', 'status' => 'active', 'is_active' => 1]);
        foreach (['accountant', 'hr_manager', 'librarian', 'transport_manager'] as $role) {
            $user = User::factory()->create(['school_id' => $school->id, 'role' => $role, 'is_active' => 1]);
            $this->actingAs($user)->get('/grades')->assertForbidden();
            $this->post('/grades', [])->assertForbidden();
            $this->post('/grades/1/enter', [])->assertForbidden();
        }
    }

    public function test_teacher_cannot_read_hr_or_expense_records(): void
    {
        $school = School::create(['school_name' => 'Audit', 'school_code' => 'AUD', 'school_email' => 'audit@example.test', 'owner_name' => 'Audit', 'status' => 'active', 'is_active' => 1]);
        $user = User::factory()->create(['school_id' => $school->id, 'role' => 'teacher', 'is_active' => 1]);
        $this->actingAs($user)->get('/hr/employees')->assertForbidden();
        $this->get('/principal/expenses')->assertForbidden();
    }

    public function test_school_admin_can_create_sections(): void
    {
        $school = School::create(['school_name' => 'Audit', 'school_code' => 'AUD', 'school_email' => 'audit@example.test', 'owner_name' => 'Audit', 'status' => 'active', 'is_active' => 1]);
        $user = User::factory()->create(['school_id' => $school->id, 'role' => 'school_admin', 'is_active' => 1]);
        $this->actingAs($user)->get('/academic/sections/create')->assertOk();
    }
}
