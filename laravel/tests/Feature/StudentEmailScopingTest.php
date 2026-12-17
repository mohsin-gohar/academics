<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

use PHPUnit\Framework\Attributes\Test;

class StudentEmailScopingTest extends TestCase
{
    use RefreshDatabase;

    private function makeSchoolAdmin(string $code): User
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
            'full_name' => 'Admin ' . $code,
            'email' => strtolower($code) . '.admin@example.com',
            'password' => bcrypt('password123'),
            'role' => 'school_admin',
            'school_id' => $school->id,
            'is_active' => 1,
        ]);
    }

    private function payload(string $email): array
    {
        return [
            'full_name' => 'Test Student',
            'email' => $email,
            'enrollment_date' => now()->toDateString(),
            'status' => 'Active',
        ];
    }

    #[Test]
    public function same_email_can_exist_as_students_in_two_schools(): void
    {
        $adminA = $this->makeSchoolAdmin('SCH-E1');
        $adminB = $this->makeSchoolAdmin('SCH-E2');

        $this->actingAs($adminA)->post(route('student.students.store'), $this->payload('shared@example.com'))
            ->assertSessionHasNoErrors();
        $this->actingAs($adminB)->post(route('student.students.store'), $this->payload('shared@example.com'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('students', 2);
    }

    #[Test]
    public function duplicate_email_within_one_school_is_rejected(): void
    {
        $adminA = $this->makeSchoolAdmin('SCH-E3');

        $this->actingAs($adminA)->post(route('student.students.store'), $this->payload('dup@example.com'))
            ->assertSessionHasNoErrors();
        $this->actingAs($adminA)->post(route('student.students.store'), $this->payload('dup@example.com'))
            ->assertSessionHasErrors('email');
    }

    #[Test]
    public function globally_taken_email_derives_unique_login_but_keeps_profile_email(): void
    {
        $adminA = $this->makeSchoolAdmin('SCH-E4');
        $adminB = $this->makeSchoolAdmin('SCH-E5');

        $this->actingAs($adminA)->post(route('student.students.store'), $this->payload('login@example.com'))
            ->assertSessionHasNoErrors();
        $this->actingAs($adminB)->post(route('student.students.store'), $this->payload('login@example.com'))
            ->assertSessionHasNoErrors();

        // Two student profiles share the email; two distinct logins exist.
        // The count is over the whole table on purpose: the assertion is that
        // two schools each stored a profile with the same email, so the
        // tenant scope must be bypassed here.
        $this->assertSame(2, \App\Models\Student::withoutGlobalScope('tenantSchool')->where('email', 'login@example.com')->count());
        $this->assertSame(4, User::withoutGlobalScope('tenantSchool')->count());
        $logins = User::withoutGlobalScope('tenantSchool')->where('email', 'like', '%login%')->orderBy('id')->pluck('email')->all();
        $this->assertSame(2, count($logins));
        $this->assertNotEquals($logins[0], $logins[1]);
    }
}
