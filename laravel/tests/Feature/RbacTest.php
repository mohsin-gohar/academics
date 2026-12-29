<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RbacTest extends TestCase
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

    protected function createUser(array $overrides = []): User
    {
        return User::create(array_merge([
            'full_name' => 'Test User',
            'email' => 'user@example.com',
            'password' => bcrypt('password123'),
            'role' => 'teacher',
            'school_id' => $this->school->id,
            'is_active' => 1,
        ], $overrides));
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function super_admin_can_access_super_admin_dashboard(): void
    {
        $user = $this->createUser([
            'email' => 'super@example.com',
            'role' => 'super_admin',
            'school_id' => null,
        ]);

        $response = $this->actingAs($user)->get('/super-admin');

        $response->assertStatus(200);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function teacher_cannot_access_super_admin_dashboard(): void
    {
        $user = $this->createUser([
            'email' => 'teacher@example.com',
            'role' => 'teacher',
        ]);

        $response = $this->actingAs($user)->get('/super-admin');

        $response->assertStatus(403);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function student_cannot_access_super_admin_dashboard(): void
    {
        $user = $this->createUser([
            'email' => 'student@example.com',
            'role' => 'student',
        ]);

        $response = $this->actingAs($user)->get('/super-admin');

        $response->assertStatus(403);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function parent_cannot_access_super_admin_dashboard(): void
    {
        $user = $this->createUser([
            'email' => 'parent@example.com',
            'role' => 'parent',
        ]);

        $response = $this->actingAs($user)->get('/super-admin');

        $response->assertStatus(403);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function principal_can_access_principal_dashboard(): void
    {
        $user = $this->createUser([
            'email' => 'principal@example.com',
            'role' => 'principal',
        ]);

        $response = $this->actingAs($user)->get('/principal');

        $response->assertStatus(200);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function teacher_cannot_access_principal_dashboard(): void
    {
        $user = $this->createUser([
            'email' => 'teacher2@example.com',
            'role' => 'teacher',
        ]);

        $response = $this->actingAs($user)->get('/principal');

        $response->assertStatus(403);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function accountant_can_access_accountant_dashboard(): void
    {
        $user = $this->createUser([
            'email' => 'accountant@example.com',
            'role' => 'accountant',
        ]);

        $response = $this->actingAs($user)->get('/accountant');

        $response->assertStatus(200);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function teacher_cannot_access_accountant_dashboard(): void
    {
        $user = $this->createUser([
            'email' => 'teacher3@example.com',
            'role' => 'teacher',
        ]);

        $response = $this->actingAs($user)->get('/accountant');

        $response->assertStatus(403);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function hr_manager_can_access_hr_dashboard(): void
    {
        $user = $this->createUser([
            'email' => 'hr@example.com',
            'role' => 'hr_manager',
        ]);

        $response = $this->actingAs($user)->get('/hr');

        $response->assertStatus(200);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function librarian_can_access_library_dashboard(): void
    {
        $user = $this->createUser([
            'email' => 'librarian@example.com',
            'role' => 'librarian',
        ]);

        $response = $this->actingAs($user)->get('/library');

        $response->assertStatus(200);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function transport_manager_can_access_transport_dashboard(): void
    {
        $user = $this->createUser([
            'email' => 'transport@example.com',
            'role' => 'transport_manager',
        ]);

        $response = $this->actingAs($user)->get('/transport');

        $response->assertStatus(200);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function teacher_can_access_teacher_dashboard(): void
    {
        $user = $this->createUser([
            'email' => 'teacher4@example.com',
            'role' => 'teacher',
        ]);

        $response = $this->actingAs($user)->get('/teacher');

        $response->assertStatus(200);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function student_can_access_student_dashboard(): void
    {
        $user = $this->createUser([
            'email' => 'student2@example.com',
            'role' => 'student',
        ]);

        $response = $this->actingAs($user)->get('/student');

        $response->assertStatus(200);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function parent_can_access_parent_dashboard(): void
    {
        $user = $this->createUser([
            'email' => 'parent2@example.com',
            'role' => 'parent',
        ]);

        $response = $this->actingAs($user)->get('/parent');

        $response->assertStatus(200);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function school_admin_can_access_school_admin_dashboard(): void
    {
        $user = $this->createUser([
            'email' => 'schooladmin@example.com',
            'role' => 'school_admin',
        ]);

        $response = $this->actingAs($user)->get('/school-admin');

        $response->assertStatus(200);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function student_cannot_access_teacher_dashboard(): void
    {
        $user = $this->createUser([
            'email' => 'student3@example.com',
            'role' => 'student',
        ]);

        $response = $this->actingAs($user)->get('/teacher');

        $response->assertStatus(403);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function parent_cannot_access_teacher_dashboard(): void
    {
        $user = $this->createUser([
            'email' => 'parent3@example.com',
            'role' => 'parent',
        ]);

        $response = $this->actingAs($user)->get('/teacher');

        $response->assertStatus(403);
    }
}
