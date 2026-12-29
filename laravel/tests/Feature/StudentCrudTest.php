<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentCrudTest extends TestCase
{
    use RefreshDatabase;

    #[\PHPUnit\Framework\Attributes\Test]
    public function school_admin_can_create_student(): void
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

        $response = $this->actingAs($admin)->post('/student/students', [
            'full_name' => 'New Student',
            'email' => 'newstudent@example.com',
            'phone' => '1234567890',
            'date_of_birth' => '2005-01-01',
            'gender' => 'Male',
            'address' => '123 Street',
            'enrollment_date' => '2024-01-01',
            'status' => 'Active',
        ]);

        $response->assertRedirect('/student/students');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('students', [
            'full_name' => 'New Student',
            'email' => 'newstudent@example.com',
            'school_id' => $school->id,
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function student_cannot_create_student(): void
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

        $response = $this->actingAs($student)->post('/student/students', [
            'full_name' => 'New Student',
            'email' => 'newstudent@example.com',
        ]);

        $response->assertStatus(403);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function school_admin_can_update_own_school_student(): void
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

        $student = Student::create([
            'user_id' => null,
            'student_number' => 'STU-0001',
            'full_name' => 'Old Name',
            'email' => 'old@example.com',
            'school_id' => $school->id,
            'status' => 'Active',
        ]);

        $response = $this->actingAs($admin)->put('/student/students/' . $student->id, [
            'full_name' => 'Updated Name',
            'email' => 'updated@example.com',
            'phone' => '1234567890',
            'date_of_birth' => '2005-01-01',
            'gender' => 'Male',
            'address' => '123 Street',
            'enrollment_date' => '2024-01-01',
            'status' => 'Active',
        ]);

        $response->assertRedirect('/student/students');
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('students', [
            'id' => $student->id,
            'full_name' => 'Updated Name',
            'email' => 'updated@example.com',
        ]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function school_admin_cannot_update_another_schools_student(): void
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

        $student = Student::create([
            'user_id' => null,
            'student_number' => 'STU-0002',
            'full_name' => 'School Two Student',
            'email' => 'student2@example.com',
            'school_id' => $school2->id,
            'status' => 'Active',
        ]);

        $response = $this->actingAs($admin)->put('/student/students/' . $student->id, [
            'full_name' => 'Hacked Name',
            'email' => 'hacked@example.com',
            'status' => 'Active',
        ]);

        $response->assertStatus(403);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function school_admin_can_delete_own_school_student(): void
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

        $student = Student::create([
            'user_id' => null,
            'student_number' => 'STU-0001',
            'full_name' => 'To Delete',
            'email' => 'todelete@example.com',
            'school_id' => $school->id,
            'status' => 'Active',
        ]);

        $response = $this->actingAs($admin)->delete('/student/students/' . $student->id);

        $response->assertRedirect('/student/students');
        $response->assertSessionHas('success');

        $this->assertDatabaseMissing('students', ['id' => $student->id]);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function student_cannot_delete_student(): void
    {
        $school = School::create([
            'school_name' => 'School One',
            'school_code' => 'SCH001',
            'school_email' => 's1@example.com',
            'owner_name' => 'Owner 1',
            'status' => 'active',
            'is_active' => 1,
        ]);

        $studentUser = User::create([
            'full_name' => 'Student',
            'email' => 'student@example.com',
            'password' => bcrypt('password123'),
            'role' => 'student',
            'school_id' => $school->id,
            'is_active' => 1,
        ]);

        $student = Student::create([
            'user_id' => $studentUser->id,
            'student_number' => 'STU-0001',
            'full_name' => 'Student',
            'email' => 'student@example.com',
            'school_id' => $school->id,
            'status' => 'Active',
        ]);

        $response = $this->actingAs($studentUser)->delete('/student/students/' . $student->id);

        $response->assertStatus(403);
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function student_creation_validates_required_fields(): void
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

        $response = $this->actingAs($admin)->post('/student/students', []);

        $response->assertSessionHasErrors('full_name');
        $response->assertSessionHasErrors('email');
    }

    #[\PHPUnit\Framework\Attributes\Test]
    public function student_number_is_school_scoped(): void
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

        $admin2 = User::create([
            'full_name' => 'School Admin 2',
            'email' => 'admin2@example.com',
            'password' => bcrypt('password123'),
            'role' => 'school_admin',
            'school_id' => $school2->id,
            'is_active' => 1,
        ]);

        $this->actingAs($admin1)->post('/student/students', [
            'full_name' => 'Student One',
            'email' => 's1@example.com',
            'enrollment_date' => '2024-01-01',
            'status' => 'Active',
        ]);

        // Independent school login must not inherit the preceding school's session.
        $this->flushSession();
        $this->actingAs($admin2)->post('/student/students', [
            'full_name' => 'Student Two',
            'email' => 's2@example.com',
            'enrollment_date' => '2024-01-01',
            'status' => 'Active',
        ]);

        // Both schools can have STU-2026-001 (school-scoped)
        $this->assertDatabaseHas('students', [
            'school_id' => $school1->id,
            'student_number' => 'STU-'.date('Y').'-001',
        ]);
        $this->assertDatabaseHas('students', [
            'school_id' => $school2->id,
            'student_number' => 'STU-'.date('Y').'-001',
        ]);
    }
}
