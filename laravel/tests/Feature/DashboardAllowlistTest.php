<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

use PHPUnit\Framework\Attributes\Test;

class DashboardAllowlistTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $code, string $role): User
    {
        $school = School::create([
            'school_name' => 'School ' . $code,
            'school_code' => $code,
            'school_email' => $code . '@example.com',
            'owner_name' => 'Owner ' . $code,
            'status' => 'active',
            'is_active' => 1,
        ]);

        return User::create([
            'full_name' => ucfirst($role) . ' ' . $code,
            'email' => $role . '-' . strtolower($code) . '@example.com',
            'password' => bcrypt('password123'),
            'role' => $role,
            'school_id' => $school->id,
            'is_active' => 1,
        ]);
    }

    #[Test]
    public function school_admin_can_access_specialist_dashboards(): void
    {
        $admin = $this->makeUser('SCH-D1', 'school_admin');

        $this->actingAs($admin)->get(route('accountant.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('hr.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('library.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('transport.dashboard'))->assertOk();
    }

    #[Test]
    public function principal_can_access_specialist_dashboards(): void
    {
        $principal = $this->makeUser('SCH-D2', 'principal');

        $this->actingAs($principal)->get(route('accountant.dashboard'))->assertOk();
        $this->actingAs($principal)->get(route('hr.dashboard'))->assertOk();
        $this->actingAs($principal)->get(route('library.dashboard'))->assertOk();
        $this->actingAs($principal)->get(route('transport.dashboard'))->assertOk();
    }

    #[Test]
    public function specialist_roles_keep_access(): void
    {
        $accountant = $this->makeUser('SCH-D3', 'accountant');
        $hr = $this->makeUser('SCH-D4', 'hr_manager');
        $librarian = $this->makeUser('SCH-D5', 'librarian');
        $transport = $this->makeUser('SCH-D6', 'transport_manager');

        $this->actingAs($accountant)->get(route('accountant.dashboard'))->assertOk();
        $this->actingAs($hr)->get(route('hr.dashboard'))->assertOk();
        $this->actingAs($librarian)->get(route('library.dashboard'))->assertOk();
        $this->actingAs($transport)->get(route('transport.dashboard'))->assertOk();
    }

    #[Test]
    public function unauthorized_roles_are_still_rejected(): void
    {
        $teacher = $this->makeUser('SCH-D7', 'teacher');
        $student = $this->makeUser('SCH-D8', 'student');
        $parent = $this->makeUser('SCH-D9', 'parent');

        foreach ([$teacher, $student, $parent] as $user) {
            $this->actingAs($user)->get(route('accountant.dashboard'))->assertForbidden();
            $this->actingAs($user)->get(route('hr.dashboard'))->assertForbidden();
            $this->actingAs($user)->get(route('library.dashboard'))->assertForbidden();
            $this->actingAs($user)->get(route('transport.dashboard'))->assertForbidden();
        }
    }
}
