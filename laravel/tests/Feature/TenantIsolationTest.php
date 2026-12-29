<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    #[\PHPUnit\Framework\Attributes\Test]
    public function school_admin_cannot_access_another_schools_students(): void
    {
        $school1 = School::create([
            'school_name' => 'School One',
            'school_code' => 'SCH001',
            'school_email' => 's1@example.com',
            'owner_name' => 'Owner 1',
            'status' => 'active',
            'is_active' => 1,
        ]);

        $school2 = School::create([
            'school_name' => 'School Two',
            'school_code' => 'SCH002',
            'school_email' => 's2@example.com',
            'owner_name' => 'Owner 2',
            'status' => 'active',
            'is_active' => 1,
        ]);

        $admin = User::create([
            'full_name' => 'School Admin 1',
            'email' => 'admin1@example.com',
            'password' => bcrypt('password123'),
            'role' => 'school_admin',
            'school_id' => $school1->id,
            'is_active' => 1,
        ]);

        $student = \App\Models\Student::create([
            'user_id' => null,
            'student_number' => 'STU-0001',
            'full_name' => 'School Two Student',
            'email' => 'student2@example.com',
            'school_id' => $school2->id,
            'status' => 'Active',
        ]);

        $response = $this->actingAs($admin)
            ->get('/student/students/' . $student->id);

        $response->assertStatus(403);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function teacher_cannot_access_another_schools_students(): void
    {
        $school1 = School::create([
            'school_name' => 'School One',
            'school_code' => 'SCH001',
            'school_email' => 's1@example.com',
            'owner_name' => 'Owner 1',
            'status' => 'active',
            'is_active' => 1,
        ]);

        $school2 = School::create([
            'school_name' => 'School Two',
            'school_code' => 'SCH002',
            'school_email' => 's2@example.com',
            'owner_name' => 'Owner 2',
            'status' => 'active',
            'is_active' => 1,
        ]);

        $teacher = User::create([
            'full_name' => 'Teacher 1',
            'email' => 'teacher1@example.com',
            'password' => bcrypt('password123'),
            'role' => 'teacher',
            'school_id' => $school1->id,
            'is_active' => 1,
        ]);

        $student = \App\Models\Student::create([
            'user_id' => null,
            'student_number' => 'STU-0002',
            'full_name' => 'School Two Student',
            'email' => 'student3@example.com',
            'school_id' => $school2->id,
            'status' => 'Active',
        ]);

        $response = $this->actingAs($teacher)
            ->get('/student/students/' . $student->id);

        $response->assertStatus(403);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function super_admin_can_access_all_schools(): void
    {
        $school = School::create([
            'school_name' => 'School One',
            'school_code' => 'SCH001',
            'school_email' => 's1@example.com',
            'owner_name' => 'Owner 1',
            'status' => 'active',
            'is_active' => 1,
        ]);

        $superAdmin = User::create([
            'full_name' => 'Super Admin',
            'email' => 'super@example.com',
            'password' => bcrypt('password123'),
            'role' => 'super_admin',
            'school_id' => null,
            'is_active' => 1,
        ]);

        $response = $this->actingAs($superAdmin)->get('/super-admin');

        $response->assertStatus(200);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function student_index_is_school_scoped(): void
    {
        $school1 = School::create([
            'school_name' => 'School One',
            'school_code' => 'SCH001',
            'school_email' => 's1@example.com',
            'owner_name' => 'Owner 1',
            'status' => 'active',
            'is_active' => 1,
        ]);

        $school2 = School::create([
            'school_name' => 'School Two',
            'school_code' => 'SCH002',
            'school_email' => 's2@example.com',
            'owner_name' => 'Owner 2',
            'status' => 'active',
            'is_active' => 1,
        ]);

        $admin = User::create([
            'full_name' => 'School Admin 1',
            'email' => 'admin1@example.com',
            'password' => bcrypt('password123'),
            'role' => 'school_admin',
            'school_id' => $school1->id,
            'is_active' => 1,
        ]);

        \App\Models\Student::create([
            'user_id' => null,
            'student_number' => 'STU-0001',
            'full_name' => 'School One Student',
            'email' => 'student1@example.com',
            'school_id' => $school1->id,
            'status' => 'Active',
        ]);

        \App\Models\Student::create([
            'user_id' => null,
            'student_number' => 'STU-0002',
            'full_name' => 'School Two Student',
            'email' => 'student2@example.com',
            'school_id' => $school2->id,
            'status' => 'Active',
        ]);

        $response = $this->actingAs($admin)->get('/student/students');

        $response->assertStatus(200);
        $response->assertSee('School One Student');
        $response->assertDontSee('School Two Student');
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function school_admin_cannot_access_another_schools_classes(): void
    {
        $school1 = School::create([
            'school_name' => 'School One',
            'school_code' => 'SCH001',
            'school_email' => 's1@example.com',
            'owner_name' => 'Owner 1',
            'status' => 'active',
            'is_active' => 1,
        ]);

        $school2 = School::create([
            'school_name' => 'School Two',
            'school_code' => 'SCH002',
            'school_email' => 's2@example.com',
            'owner_name' => 'Owner 2',
            'status' => 'active',
            'is_active' => 1,
        ]);

        $admin = User::create([
            'full_name' => 'School Admin 1',
            'email' => 'admin1@example.com',
            'password' => bcrypt('password123'),
            'role' => 'school_admin',
            'school_id' => $school1->id,
            'is_active' => 1,
        ]);

        \App\Models\SchoolClass::create([
            'school_id' => $school2->id,
            'class_code' => 'GRADE10',
            'class_name' => 'Grade 10',
            'status' => 'Active',
            'created_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->get('/academic/classes');

        $response->assertStatus(200);
        $response->assertDontSee('GRADE10');
    }
}
