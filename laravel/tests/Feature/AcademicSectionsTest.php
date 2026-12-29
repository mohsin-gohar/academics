<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicSectionsTest extends TestCase
{
    use RefreshDatabase;

    #[\PHPUnit\Framework\Attributes\Test]
    public function school_admin_can_view_sections_index(): void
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

        $response = $this->actingAs($admin)->get('/academic/sections');

        $response->assertStatus(200);
        $response->assertViewIs('academic.sections.index');
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function student_cannot_access_sections_index(): void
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

        $response = $this->actingAs($student)->get('/academic/sections');

        $response->assertStatus(403);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function principal_can_create_section(): void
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

        $class = SchoolClass::create([
            'school_id' => $school->id,
            'class_code' => 'GRADE10',
            'class_name' => 'Grade 10',
            'status' => 'Active',
            'created_by' => $principal->id,
        ]);

        $response = $this->actingAs($principal)->post('/academic/sections', [
            'class_id' => $class->id,
            'section_code' => 'A',
            'section_name' => 'Section A',
            'capacity' => 30,
            'room' => 'Room 101',
            'schedule' => 'Mon-Fri 8am-2pm',
        ]);

        $response->assertRedirect('/academic/sections');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('sections', [
            'section_code' => 'A',
            'section_name' => 'Section A',
            'school_id' => $school->id,
            'class_id' => $class->id,
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function principal_can_update_section(): void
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

        $class = SchoolClass::create([
            'school_id' => $school->id,
            'class_code' => 'GRADE10',
            'class_name' => 'Grade 10',
            'status' => 'Active',
            'created_by' => $principal->id,
        ]);

        $section = Section::create([
            'school_id' => $school->id,
            'class_id' => $class->id,
            'section_code' => 'A',
            'section_name' => 'Section A',
            'capacity' => 30,
        ]);

        $response = $this->actingAs($principal)->put('/academic/sections/' . $section->id, [
            'class_id' => $class->id,
            'section_code' => 'A',
            'section_name' => 'Section Alpha',
            'capacity' => 35,
            'room' => 'Room 102',
            'schedule' => 'Mon-Fri 8am-2pm',
        ]);

        $response->assertRedirect('/academic/sections');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('sections', [
            'id' => $section->id,
            'section_name' => 'Section Alpha',
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function principal_cannot_update_another_schools_section(): void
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

        $principal1 = User::create([
            'full_name' => 'Principal 1',
            'email' => 'principal1@example.com',
            'password' => bcrypt('password123'),
            'role' => 'principal',
            'school_id' => $school1->id,
            'is_active' => 1,
        ]);

        $class = SchoolClass::create([
            'school_id' => $school2->id,
            'class_code' => 'GRADE10',
            'class_name' => 'Grade 10',
            'status' => 'Active',
            'created_by' => $principal1->id,
        ]);

        $section = Section::create([
            'school_id' => $school2->id,
            'class_id' => $class->id,
            'section_code' => 'A',
            'section_name' => 'Section A',
        ]);

        $response = $this->actingAs($principal1)->put('/academic/sections/' . $section->id, [
            'class_id' => $class->id,
            'section_code' => 'A',
            'section_name' => 'Hacked',
        ]);

        $response->assertStatus(403);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function principal_can_delete_own_school_section(): void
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

        $class = SchoolClass::create([
            'school_id' => $school->id,
            'class_code' => 'GRADE10',
            'class_name' => 'Grade 10',
            'status' => 'Active',
            'created_by' => $principal->id,
        ]);

        $section = Section::create([
            'school_id' => $school->id,
            'class_id' => $class->id,
            'section_code' => 'A',
            'section_name' => 'Section A',
        ]);

        $response = $this->actingAs($principal)->delete('/academic/sections/' . $section->id);

        $response->assertRedirect('/academic/sections');
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('sections', ['id' => $section->id]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function section_creation_validates_required_fields(): void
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

        $response = $this->actingAs($principal)->post('/academic/sections', []);

        $response->assertSessionHasErrors('class_id');
        $response->assertSessionHasErrors('section_code');
        $response->assertSessionHasErrors('section_name');
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function section_code_is_unique_per_school(): void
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

        $class = SchoolClass::create([
            'school_id' => $school->id,
            'class_code' => 'GRADE10',
            'class_name' => 'Grade 10',
            'status' => 'Active',
            'created_by' => $principal->id,
        ]);

        Section::create([
            'school_id' => $school->id,
            'class_id' => $class->id,
            'section_code' => 'A',
            'section_name' => 'Section A',
        ]);

        $response = $this->actingAs($principal)->post('/academic/sections', [
            'class_id' => $class->id,
            'section_code' => 'A',
            'section_name' => 'Duplicate',
        ]);

        $response->assertSessionHasErrors('section_code');
    }
}
