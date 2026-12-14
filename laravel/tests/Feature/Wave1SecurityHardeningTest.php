<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/**
 * Wave 1 production-blocker regression tests.
 *
 * Covers the audit findings:
 *  1. Password reset must complete (no missing `must_change_password` column).
 *  2. session_version must invalidate pre-reset sessions.
 *  3. Attendance/assignment endpoints must be gated server-side.
 *  4. Instructor assignment must be rejected across tenants.
 */
class Wave1SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected School $school;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = School::create([
            'school_name' => 'Wave One School',
            'school_code' => 'WAV001',
            'school_email' => 'wave1@example.com',
            'owner_name' => 'Wave Owner',
            'status' => 'active',
            'is_active' => 1,
        ]);
    }

    protected function createUser(array $overrides = []): User
    {
        return User::create(array_merge([
            'full_name' => 'Wave User',
            'email' => 'wave-user@example.com',
            'password' => bcrypt('OldPassword123'),
            'role' => 'teacher',
            'school_id' => $this->school->id,
            'is_active' => 1,
        ], $overrides));
    }

    protected function createCourse(User $instructor, array $overrides = []): Course
    {
        return Course::create(array_merge([
            'school_id' => $this->school->id,
            'course_code' => 'W1-' . uniqid(),
            'course_name' => 'Wave One Course',
            'credits' => 3,
            'instructor_id' => $instructor->id,
            'created_by' => $instructor->id,
            'start_date' => '2026-01-01',
            'end_date' => '2026-06-01',
            'capacity' => 30,
            'status' => 'Active',
        ], $overrides));
    }

    protected function createStudent(array $overrides = []): Student
    {
        return Student::create(array_merge([
            'user_id' => null,
            'student_number' => 'STU-W1-' . uniqid(),
            'full_name' => 'Wave Student',
            'email' => 'wave-student-' . uniqid() . '@example.com',
            'school_id' => $this->school->id,
            'enrollment_date' => '2026-01-01',
            'status' => 'Active',
        ], $overrides));
    }

    // ------------------------------------------------------------------
    // Issue 1: password reset completes without a SQL error
    // ------------------------------------------------------------------

    /** @test */
    public function password_reset_completes_successfully(): void
    {
        $user = $this->createUser();
        $user->forceFill(['session_version' => 0])->save();

        $token = Password::createToken($user);

        $response = $this->post('/reset-password', [
            'email' => $user->email,
            'token' => $token,
            'password' => 'BrandNewPassword123',
            'password_confirmation' => 'BrandNewPassword123',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHas('success');

        $user->refresh();
        $this->assertTrue(Hash::check('BrandNewPassword123', $user->password));
        $this->assertSame(1, (int) $user->session_version);
        $this->assertFalse((bool) $user->must_change_password);
    }

    /** @test */
    public function login_with_new_password_works_after_reset(): void
    {
        $user = $this->createUser();

        $token = Password::createToken($user);
        $this->post('/reset-password', [
            'email' => $user->email,
            'token' => $token,
            'password' => 'BrandNewPassword123',
            'password_confirmation' => 'BrandNewPassword123',
        ])->assertRedirect('/login');

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'BrandNewPassword123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    // ------------------------------------------------------------------
    // Issue 2: session_version enforcement
    // ------------------------------------------------------------------

    /** @test */
    public function session_open_before_reset_is_rejected_afterwards(): void
    {
        $user = $this->createUser();

        // Real login so the session stores the current session_version.
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'OldPassword123',
        ])->assertRedirect(route('dashboard'));

        // A reset performed from another context bumps the version.
        $token = Password::createToken($user);
        $this->post('/reset-password', [
            'email' => $user->email,
            'token' => $token,
            'password' => 'AnotherNewPassword123',
            'password_confirmation' => 'AnotherNewPassword123',
        ])->assertRedirect('/login');

        // The previously authenticated session must now be rejected.
        $response = $this->get('/dashboard');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }

    /** @test */
    public function login_works_normally_after_other_sessions_are_revoked(): void
    {
        $user = $this->createUser();

        $token = Password::createToken($user);
        $this->post('/reset-password', [
            'email' => $user->email,
            'token' => $token,
            'password' => 'AnotherNewPassword123',
            'password_confirmation' => 'AnotherNewPassword123',
        ])->assertRedirect('/login');

        // The new login pins the current version and must NOT be evicted.
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'AnotherNewPassword123',
        ])->assertRedirect(route('dashboard'));

        $this->get('/dashboard')->assertRedirect(route('teacher.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    /** @test */
    public function sessions_that_predate_version_tracking_are_grandfathered(): void
    {
        $user = $this->createUser();

        // actingAs simulates a session created before this control shipped:
        // no session_version key is present. EnforceSession must initialize
        // it instead of logging the user out. (/dashboard routes teachers on
        // to their workspace, so authenticated-ness is the assertion.)
        $response = $this->actingAs($user)->withSession([])->get('/dashboard');

        $response->assertRedirect(route('teacher.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    // ------------------------------------------------------------------
    // Issue 3: attendance / assignment authorization
    // ------------------------------------------------------------------

    /** @test */
    public function staff_roles_without_academic_permissions_cannot_record_attendance(): void
    {
        $teacher = $this->createUser();
        $course = $this->createCourse($teacher);
        $student = $this->createStudent();

        $payload = [
            'course_id' => $course->id,
            'student_id' => $student->id,
            'status' => 'present',
            'date' => '2026-06-01',
        ];

        foreach (['accountant', 'hr_manager', 'librarian', 'transport_manager'] as $role) {
            $roleUser = $this->createUser([
                'email' => $role . '@example.com',
                'role' => $role,
            ]);

            $this->actingAs($roleUser)
                ->post('/teacher/take-attendance', $payload)
                ->assertStatus(403);
        }

        $this->assertDatabaseMissing('attendance', ['student_id' => $student->id]);
    }

    /** @test */
    public function parent_and_student_cannot_record_attendance(): void
    {
        $teacher = $this->createUser();
        $course = $this->createCourse($teacher);
        $student = $this->createStudent();

        foreach (['parent', 'student'] as $role) {
            $roleUser = $this->createUser([
                'email' => $role . '@example.com',
                'role' => $role,
            ]);

            $this->actingAs($roleUser)
                ->post('/teacher/take-attendance', [
                    'course_id' => $course->id,
                    'student_id' => $student->id,
                    'status' => 'present',
                    'date' => '2026-06-01',
                ])
                ->assertStatus(403);
        }
    }

    /** @test */
    public function teacher_can_record_attendance(): void
    {
        $teacher = $this->createUser();
        $course = $this->createCourse($teacher);
        $student = $this->createStudent();

        $response = $this->actingAs($teacher)->post('/teacher/take-attendance', [
            'course_id' => $course->id,
            'student_id' => $student->id,
            'status' => 'present',
            'date' => '2026-06-01',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('attendance', [
            'school_id' => $this->school->id,
            'student_id' => $student->id,
            'status' => 'present',
        ]);
    }

    /** @test */
    public function principal_can_record_attendance(): void
    {
        $teacher = $this->createUser();
        $course = $this->createCourse($teacher);
        $student = $this->createStudent();

        $principal = $this->createUser([
            'email' => 'principal@example.com',
            'role' => 'principal',
        ]);

        $response = $this->actingAs($principal)->post('/teacher/take-attendance', [
            'course_id' => $course->id,
            'student_id' => $student->id,
            'status' => 'absent',
            'date' => '2026-06-02',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
    }

    /** @test */
    public function staff_roles_without_academic_permissions_cannot_create_assignments(): void
    {
        $teacher = $this->createUser();
        $course = $this->createCourse($teacher);

        foreach (['accountant', 'hr_manager', 'librarian', 'transport_manager'] as $role) {
            $roleUser = $this->createUser([
                'email' => 'assign-' . $role . '@example.com',
                'role' => $role,
            ]);

            $this->actingAs($roleUser)
                ->post('/teacher/assignment-create', [
                    'course_id' => $course->id,
                    'title' => 'Unauthorized Assignment',
                    'due_date' => '2026-07-01',
                    'max_score' => 100,
                ])
                ->assertStatus(403);
        }

        $this->assertDatabaseMissing('assignments', ['title' => 'Unauthorized Assignment']);
    }

    /** @test */
    public function teacher_can_create_assignment(): void
    {
        $teacher = $this->createUser();
        $course = $this->createCourse($teacher);

        $response = $this->actingAs($teacher)->post('/teacher/assignment-create', [
            'course_id' => $course->id,
            'title' => 'Legitimate Assignment',
            'due_date' => '2026-07-01',
            'max_score' => 100,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('assignments', ['title' => 'Legitimate Assignment']);
    }

    // ------------------------------------------------------------------
    // Issue 4: instructor tenant check
    // ------------------------------------------------------------------

    /** @test */
    public function instructor_from_another_school_is_rejected(): void
    {
        $teacher = $this->createUser();

        $otherSchool = School::create([
            'school_name' => 'Other School',
            'school_code' => 'OTH001',
            'school_email' => 'other@example.com',
            'owner_name' => 'Other Owner',
            'status' => 'active',
            'is_active' => 1,
        ]);

        $foreignInstructor = User::create([
            'full_name' => 'Foreign Instructor',
            'email' => 'foreign@example.com',
            'password' => bcrypt('password123'),
            'role' => 'teacher',
            'school_id' => $otherSchool->id,
            'is_active' => 1,
        ]);

        $response = $this->actingAs($teacher)->post('/teacher/courses', [
            'course_code' => 'CRS-FOREIGN',
            'course_name' => 'Cross Tenant Course',
            'credits' => 3,
            'instructor_id' => $foreignInstructor->id,
            'start_date' => '2026-01-01',
            'end_date' => '2026-06-01',
            'capacity' => 30,
            'status' => 'Active',
        ]);

        $response->assertSessionHasErrors('instructor_id');
        $this->assertDatabaseMissing('courses', ['course_code' => 'CRS-FOREIGN']);
    }

    /** @test */
    public function instructor_from_the_same_school_is_accepted(): void
    {
        $teacher = $this->createUser();

        $colleague = $this->createUser([
            'email' => 'colleague@example.com',
        ]);

        $response = $this->actingAs($teacher)->post('/teacher/courses', [
            'course_code' => 'CRS-VALID',
            'course_name' => 'Same School Course',
            'credits' => 3,
            'instructor_id' => $colleague->id,
            'start_date' => '2026-01-01',
            'end_date' => '2026-06-01',
            'capacity' => 30,
            'status' => 'Active',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('courses', [
            'course_code' => 'CRS-VALID',
            'instructor_id' => $colleague->id,
        ]);
    }

    /** @test */
    public function nonexistent_instructor_is_rejected(): void
    {
        $teacher = $this->createUser();

        $response = $this->actingAs($teacher)->post('/teacher/courses', [
            'course_code' => 'CRS-GHOST',
            'course_name' => 'Ghost Instructor Course',
            'credits' => 3,
            'instructor_id' => 999999,
            'start_date' => '2026-01-01',
            'end_date' => '2026-06-01',
            'capacity' => 30,
            'status' => 'Active',
        ]);

        $response->assertSessionHasErrors('instructor_id');
        $this->assertDatabaseMissing('courses', ['course_code' => 'CRS-GHOST']);
    }
}
