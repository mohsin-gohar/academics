<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicClassesTest extends TestCase
{
    use RefreshDatabase;

    #[\PHPUnit\Framework\Attributes\Test]
    public function school_admin_can_view_classes_index(): void
    {
        $school = School::create([
            'school_name' => 'School One',
            'school_code' => 'SCH001',
            'school_email' => 's1@example.com',
            'owner_name' => 'Owner 1',
            'status' => 'active',
            'is_active' => 1,
        ]);

        $admin = User::create([
            'full_name' => 'School Admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('password123'),
            'role' => 'school_admin',
            'school_id' => $school->id,
            'is_active' => 1,
        ]);

        $response = $this->actingAs($admin)->get('/academic/classes');

        $response->assertStatus(200);
        $response->assertViewIs('academic.classes.index');
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function student_cannot_access_classes_index(): void
    {
        $school = School::create([
            'school_name' => 'School One',
            'school_code' => 'SCH001',
            'school_email' => 's1@example.com',
            'owner_name' => 'Owner 1',
            'status' => 'active',
            'is_active' => 1,
        ]);

        $student = User::create([
            'full_name' => 'Student',
            'email' => 'student@example.com',
            'password' => bcrypt('password123'),
            'role' => 'student',
            'school_id' => $school->id,
            'is_active' => 1,
        ]);

        $response = $this->actingAs($student)->get('/academic/classes');

        $response->assertStatus(403);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function principal_can_create_class(): void
    {
        $school = School::create([
            'school_name' => 'School One',
            'school_code' => 'SCH001',
            'school_email' => 's1@example.com',
            'owner_name' => 'Owner 1',
            'status' => 'active',
            'is_active' => 1,
        ]);

        $principal = User::create([
            'full_name' => 'Principal',
            'email' => 'principal@example.com',
            'password' => bcrypt('password123'),
            'role' => 'principal',
            'school_id' => $school->id,
            'is_active' => 1,
        ]);

        $response = $this->actingAs($principal)->post('/academic/classes', [
            'class_code' => 'GRADE10',
            'class_name' => 'Grade 10',
            'description' => 'Tenth grade',
            'capacity' => 40,
            'room' => 'Room 101',
            'status' => 'Active',
        ]);

        $response->assertRedirect('/academic/classes');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('classes', [
            'class_code' => 'GRADE10',
            'class_name' => 'Grade 10',
            'school_id' => $school->id,
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function class_creation_requires_authentication(): void
    {
        $response = $this->post('/academic/classes', [
            'class_code' => 'GRADE10',
            'class_name' => 'Grade 10',
        ]);

        $response->assertRedirect('/login');
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function school_admin_can_update_class(): void
    {
        $school = School::create([
            'school_name' => 'School One',
            'school_code' => 'SCH001',
            'school_email' => 's1@example.com',
            'owner_name' => 'Owner 1',
            'status' => 'active',
            'is_active' => 1,
        ]);

        $admin = User::create([
            'full_name' => 'School Admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('password123'),
            'role' => 'school_admin',
            'school_id' => $school->id,
            'is_active' => 1,
        ]);

        $class = SchoolClass::create([
            'school_id' => $school->id,
            'class_code' => 'GRADE9',
            'class_name' => 'Grade 9',
            'status' => 'Active',
            'created_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->put('/academic/classes/' . $class->id, [
            'class_code' => 'GRADE9',
            'class_name' => 'Grade 9 Updated',
            'description' => 'Ninth grade',
            'capacity' => 35,
            'room' => 'Room 102',
            'status' => 'Active',
        ]);

        $response->assertRedirect('/academic/classes');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('classes', [
            'id' => $class->id,
            'class_name' => 'Grade 9 Updated',
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function school_admin_cannot_update_another_schools_class(): void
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

        $admin1 = User::create([
            'full_name' => 'School Admin 1',
            'email' => 'admin1@example.com',
            'password' => bcrypt('password123'),
            'role' => 'school_admin',
            'school_id' => $school1->id,
            'is_active' => 1,
        ]);

        $class = SchoolClass::create([
            'school_id' => $school2->id,
            'class_code' => 'GRADE10',
            'class_name' => 'Grade 10',
            'status' => 'Active',
            'created_by' => $admin1->id,
        ]);

        $response = $this->actingAs($admin1)->put('/academic/classes/' . $class->id, [
            'class_code' => 'GRADE10',
            'class_name' => 'Hacked',
            'status' => 'Active',
        ]);

        $response->assertStatus(403);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function school_admin_can_delete_own_school_class(): void
    {
        $school = School::create([
            'school_name' => 'School One',
            'school_code' => 'SCH001',
            'school_email' => 's1@example.com',
            'owner_name' => 'Owner 1',
            'status' => 'active',
            'is_active' => 1,
        ]);

        $admin = User::create([
            'full_name' => 'School Admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('password123'),
            'role' => 'school_admin',
            'school_id' => $school->id,
            'is_active' => 1,
        ]);

        $class = SchoolClass::create([
            'school_id' => $school->id,
            'class_code' => 'GRADE11',
            'class_name' => 'Grade 11',
            'status' => 'Active',
            'created_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->delete('/academic/classes/' . $class->id);

        $response->assertRedirect('/academic/classes');
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('classes', ['id' => $class->id]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function class_code_is_unique_per_school(): void
    {
        $school = School::create([
            'school_name' => 'School One',
            'school_code' => 'SCH001',
            'school_email' => 's1@example.com',
            'owner_name' => 'Owner 1',
            'status' => 'active',
            'is_active' => 1,
        ]);

        $admin = User::create([
            'full_name' => 'School Admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('password123'),
            'role' => 'school_admin',
            'school_id' => $school->id,
            'is_active' => 1,
        ]);

        SchoolClass::create([
            'school_id' => $school->id,
            'class_code' => 'GRADE10',
            'class_name' => 'Grade 10',
            'status' => 'Active',
            'created_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->post('/academic/classes', [
            'class_code' => 'GRADE10',
            'class_name' => 'Grade 10 Duplicate',
            'status' => 'Active',
        ]);

        $response->assertSessionHasErrors('class_code');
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

        $admin1 = User::create([
            'full_name' => 'School Admin 1',
            'email' => 'admin1@example.com',
            'password' => bcrypt('password123'),
            'role' => 'school_admin',
            'school_id' => $school1->id,
            'is_active' => 1,
        ]);

        SchoolClass::create([
            'school_id' => $school2->id,
            'class_code' => 'GRADE10',
            'class_name' => 'School Two Grade 10',
            'status' => 'Active',
            'created_by' => $admin1->id,
        ]);

        $response = $this->actingAs($admin1)->get('/academic/classes');

        $response->assertStatus(200);
        $response->assertDontSee('School Two Grade 10');
    }
}
