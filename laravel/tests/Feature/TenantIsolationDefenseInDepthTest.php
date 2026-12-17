<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

use PHPUnit\Framework\Attributes\Test;

/**
 * Defense-in-depth tenant isolation: the BelongsToSchool global scope must
 * hide other schools' rows from school-scoped contexts even when a query site
 * forgets its explicit where('school_id'), while super admins keep platform
 * visibility.
 */
class TenantIsolationDefenseInDepthTest extends TestCase
{
    use RefreshDatabase;

    private School $schoolA;

    private School $schoolB;

    private User $adminA;

    private User $superAdmin;

    private Student $studentA;

    private Student $studentB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->schoolA = School::create([
            'school_name' => 'School A', 'school_code' => 'TID-A',
            'school_email' => 'a@example.com', 'owner_name' => 'Owner A',
            'status' => 'active', 'is_active' => 1,
        ]);
        $this->schoolB = School::create([
            'school_name' => 'School B', 'school_code' => 'TID-B',
            'school_email' => 'b@example.com', 'owner_name' => 'Owner B',
            'status' => 'active', 'is_active' => 1,
        ]);

        $this->adminA = User::create([
            'full_name' => 'Admin A', 'email' => 'admin-a-' . uniqid() . '@example.com',
            'password' => bcrypt('password123'), 'role' => 'school_admin',
            'school_id' => $this->schoolA->id, 'is_active' => 1,
        ]);
        $this->superAdmin = User::create([
            'full_name' => 'Platform', 'email' => 'super-' . uniqid() . '@example.com',
            'password' => bcrypt('password123'), 'role' => 'super_admin',
            'school_id' => null, 'is_active' => 1,
        ]);

        $this->studentA = Student::create([
            'school_id' => $this->schoolA->id, 'full_name' => 'Student A',
            'student_number' => 'TID-A1', 'email' => 'tid-a1@students.example.com', 'status' => 'Active',
            'user_id' => User::create([
                'full_name' => 'Student A Account', 'email' => 'tid-a1-user-' . uniqid() . '@example.com',
                'password' => bcrypt('password123'), 'role' => 'student',
                'school_id' => $this->schoolA->id, 'is_active' => 1,
            ])->id,
        ]);
        $this->studentB = Student::create([
            'school_id' => $this->schoolB->id, 'full_name' => 'Student B',
            'student_number' => 'TID-B1', 'email' => 'tid-b1@students.example.com', 'status' => 'Active',
        ]);
    }

    #[Test]
    public function the_global_scope_hides_other_schools_rows(): void
    {
        $this->actingAs($this->adminA);

        $this->assertNull(Student::find($this->studentB->id), 'Cross-school row must be invisible through the scope.');
        $this->assertNotNull(Student::find($this->studentA->id));
        $this->assertSame(1, Student::count(), 'Only the bound school\'s rows are visible.');
    }

    #[Test]
    public function cross_school_rows_stay_invisible_after_direct_authentication(): void
    {
        // Same result when the binding is explicit rather than derived from
        // the authenticated user (EnforceSession sets this in real requests).
        app()->instance('tenant.school_id', $this->schoolA->id);

        $this->assertNull(Student::find($this->studentB->id));
        $this->assertSame(1, Student::where('status', 'Active')->count());
    }

    #[Test]
    public function super_admins_are_not_bound_to_a_tenant(): void
    {
        $this->actingAs($this->superAdmin);

        $this->assertNotNull(Student::find($this->studentA->id));
        $this->assertNotNull(Student::find($this->studentB->id));
        $this->assertSame(2, Student::count());
    }

    #[Test]
    public function writes_without_school_id_are_filled_from_the_bound_tenant(): void
    {
        $this->actingAs($this->adminA);

        $course = Course::create([
            'course_code' => 'TID-C1',
            'course_name' => 'Auto-filled Course',
            'status' => 'Active',
            'created_by' => $this->adminA->id,
        ]);

        $this->assertSame($this->schoolA->id, (int) $course->school_id);
    }

    #[Test]
    public function an_idor_attempt_on_another_schools_student_is_forbidden(): void
    {
        $this->actingAs($this->adminA)
            ->get(route('student.students.show', $this->studentB->id))
            ->assertForbidden();

        $this->actingAs($this->adminA)
            ->get(route('student.students.edit', $this->studentB->id))
            ->assertForbidden();
    }

    #[Test]
    public function an_idor_update_attempt_is_forbidden_and_leaves_the_foreign_row_untouched(): void
    {
        $this->actingAs($this->adminA)
            ->put(route('student.students.update', $this->studentB->id), [
                'full_name' => 'Hijacked Name',
            ])
            ->assertForbidden();

        $this->assertSame('Student B', $this->studentB->fresh()->full_name);
    }

    #[Test]
    public function own_school_rows_remain_fully_accessible(): void
    {
        $this->actingAs($this->adminA)
            ->get(route('student.students.show', $this->studentA->id))
            ->assertOk();
    }
}
