<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperAdminSchoolsTest extends TestCase
{
    use RefreshDatabase;

    private function makeSchool(string $code, string $status = 'active', int $isActive = 1): School
    {
        return School::create([
            'school_name' => 'School ' . $code,
            'school_code' => $code,
            'school_email' => strtolower($code) . '@example.com',
            'owner_name' => 'Owner ' . $code,
            'status' => $status,
            'is_active' => $isActive,
        ]);
    }

    private function makeSuperAdmin(): User
    {
        return User::create([
            'full_name' => 'Platform Admin',
            'email' => 'platform-admin@example.com',
            'password' => bcrypt('password123'),
            'role' => 'super_admin',
            'school_id' => null,
            'is_active' => 1,
        ]);
    }

    private function makeUser(string $code, string $role, ?int $schoolId = null): User
    {
        $school = $schoolId ? School::find($schoolId) : $this->makeSchool($code . '-U');

        return User::create([
            'full_name' => ucfirst($role) . ' ' . $code,
            'email' => $role . '-' . strtolower($code) . '-' . uniqid() . '@example.com',
            'password' => bcrypt('password123'),
            'role' => $role,
            'school_id' => $school->id,
            'is_active' => 1,
        ]);
    }

    /** @test */
    public function super_admin_can_list_schools(): void
    {
        $admin = $this->makeSuperAdmin();
        $school = $this->makeSchool('SCH-L1');

        $this->actingAs($admin)
            ->get(route('super-admin.schools.index'))
            ->assertOk()
            ->assertSee($school->school_name);
    }

    /** @test */
    public function super_admin_can_filter_schools_by_search(): void
    {
        $admin = $this->makeSuperAdmin();
        $match = $this->makeSchool('SCH-F1');
        $this->makeSchool('SCH-F2');

        $match->update(['school_name' => 'Zebra Academy']);

        $this->actingAs($admin)
            ->get(route('super-admin.schools.index', ['q' => 'Zebra']))
            ->assertOk()
            ->assertSee('Zebra Academy')
            ->assertDontSee('School SCH-F2');
    }

    /** @test */
    public function non_super_admins_are_forbidden_from_platform_school_management(): void
    {
        foreach (['school_admin', 'principal', 'teacher', 'accountant'] as $i => $role) {
            $user = $this->makeUser('FORB' . $i, $role);
            $school = School::first();

            $this->actingAs($user)->get(route('super-admin.schools.index'))->assertForbidden();
            $this->actingAs($user)->get(route('super-admin.schools.show', $school->id))->assertForbidden();
            $this->actingAs($user)->post(route('super-admin.schools.suspend', $school->id))->assertForbidden();
            $this->actingAs($user)->post(route('super-admin.schools.reactivate', $school->id))->assertForbidden();

            $this->assertSame('active', $school->fresh()->status);
        }
    }

    /** @test */
    public function super_admin_can_view_school_details_with_history(): void
    {
        $admin = $this->makeSuperAdmin();
        $school = $this->makeSchool('SCH-D9');
        $schoolAdmin = $this->makeUser('D9', 'school_admin', $school->id);

        ActivityLog::create([
            'user_id' => $admin->id,
            'action' => 'school.suspended',
            'entity_type' => 'school',
            'entity_id' => $school->id,
            'description' => 'Historic suspension.',
        ]);

        $this->actingAs($admin)
            ->get(route('super-admin.schools.show', $school->id))
            ->assertOk()
            ->assertSee($school->school_name)
            ->assertSee($schoolAdmin->full_name)
            ->assertSee('Historic suspension.');
    }

    /** @test */
    public function super_admin_can_suspend_an_active_school(): void
    {
        $admin = $this->makeSuperAdmin();
        $school = $this->makeSchool('SCH-S1');

        $this->actingAs($admin)
            ->post(route('super-admin.schools.suspend', $school->id))
            ->assertRedirect(route('super-admin.schools.show', $school->id));

        $school->refresh();
        $this->assertSame('suspended', $school->status);
        $this->assertFalse((bool) $school->is_active);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'school.suspended',
            'entity_type' => 'school',
            'entity_id' => $school->id,
            'user_id' => $admin->id,
        ]);
    }

    /** @test */
    public function suspension_locks_school_users_out_immediately(): void
    {
        $admin = $this->makeSuperAdmin();
        $school = $this->makeSchool('SCH-S2');
        $teacher = $this->makeUser('S2', 'teacher', $school->id);

        $this->actingAs($teacher)->get(route('teacher.dashboard'))->assertOk();

        $this->actingAs($admin)->post(route('super-admin.schools.suspend', $school->id))->assertRedirect();

        $this->actingAs($teacher)
            ->get(route('teacher.dashboard'))
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');
    }

    /** @test */
    public function reactivation_restores_access(): void
    {
        $admin = $this->makeSuperAdmin();
        $school = $this->makeSchool('SCH-R1', 'suspended', 0);
        $teacher = $this->makeUser('R1', 'teacher', $school->id);

        $this->actingAs($teacher)->get(route('teacher.dashboard'))->assertRedirect('/login');

        $this->actingAs($admin)
            ->post(route('super-admin.schools.reactivate', $school->id))
            ->assertRedirect(route('super-admin.schools.show', $school->id));

        $school->refresh();
        $this->assertSame('active', $school->status);
        $this->assertTrue((bool) $school->is_active);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'school.reactivated',
            'entity_type' => 'school',
            'entity_id' => $school->id,
        ]);

        $this->actingAs($teacher)->get(route('teacher.dashboard'))->assertOk();
    }

    /** @test */
    public function already_suspended_school_cannot_be_suspended_again(): void
    {
        $admin = $this->makeSuperAdmin();
        $school = $this->makeSchool('SCH-S3', 'suspended', 0);

        $this->actingAs($admin)
            ->post(route('super-admin.schools.suspend', $school->id))
            ->assertRedirect()
            ->assertSessionHasErrors('status');

        $this->assertSame(0, ActivityLog::where('action', 'school.suspended')->where('entity_id', $school->id)->count());
    }

    /** @test */
    public function disabled_schools_cannot_be_reactivated_via_this_endpoint(): void
    {
        $admin = $this->makeSuperAdmin();
        $school = $this->makeSchool('SCH-D3', 'disabled', 0);

        $this->actingAs($admin)
            ->post(route('super-admin.schools.reactivate', $school->id))
            ->assertRedirect()
            ->assertSessionHasErrors('status');

        $this->assertSame('disabled', $school->fresh()->status);
    }
}
