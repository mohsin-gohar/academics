<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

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

    #[\PHPUnit\Framework\Attributes\Test]
    public function login_page_returns_successful_response(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertViewIs('auth.login');
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function authenticated_user_can_access_dashboard(): void
    {
        $user = User::create([
            'full_name' => 'Test Teacher',
            'email' => 'teacher@example.com',
            'password' => bcrypt('password123'),
            'role' => 'teacher',
            'school_id' => $this->school->id,
            'is_active' => 1,
        ]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertRedirect(route('teacher.dashboard'));
        $this->get(route('teacher.dashboard'))->assertOk();
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function unauthenticated_user_is_redirected_to_login(): void
    {
        $response = $this->get('/dashboard');

        $response->assertRedirect('/login');
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function logout_ends_session_and_redirects_to_login(): void
    {
        $user = User::create([
            'full_name' => 'Test Teacher',
            'email' => 'teacher@example.com',
            'password' => bcrypt('password123'),
            'role' => 'teacher',
            'school_id' => $this->school->id,
            'is_active' => 1,
        ]);

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function inactive_user_cannot_access_protected_routes(): void
    {
        $user = User::create([
            'full_name' => 'Inactive Teacher',
            'email' => 'inactive@example.com',
            'password' => bcrypt('password123'),
            'role' => 'teacher',
            'school_id' => $this->school->id,
            'is_active' => 0,
        ]);

        $response = $this->actingAs($user)->get('/dashboard');

        // EnforceSession middleware logs out inactive users
        $response->assertStatus(302);
        $this->assertGuest();
    }
}
