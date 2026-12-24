<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class ReleaseSafetyTest extends TestCase
{
    public function test_a_changed_role_revokes_the_existing_session_even_with_a_fresh_user_model(): void
    {
        $user = $this->user();
        $this->actingAs($user)->get('/leave')->assertOk();
        $user->update(['role' => 'accountant']);
        $this->actingAs($user->fresh())->get('/leave')->assertRedirect('/login');
        $this->assertGuest();
    }
    private function user(string $role = 'teacher'): User
    {
        $school = School::create([
            'school_name' => 'Release Test School',
            'school_code' => 'RELEASE',
            'school_email' => 'school@example.test',
            'owner_name' => 'Test Owner',
            'status' => 'active',
            'is_active' => 1,
        ]);

        return User::create([
            'school_id' => $school->id,
            'full_name' => 'Release Test Account',
            'email' => 'person@example.test',
            'role' => $role,
            'is_active' => 1,
            'password' => Hash::make('old-password-123'),
            'session_version' => 'old-version',
        ]);
    }

    public function test_password_reset_rejects_invalid_token_and_accepts_valid_token_only_once(): void
    {
        $user = $this->user();
        $this->get('/reset-password/invalidtoken?email=person%40example.test')
            ->assertRedirect(route('password.request'));

        $token = Password::broker()->createToken($user);
        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk()
            ->assertViewIs('auth.reset-password');

        $data = ['token' => $token, 'email' => $user->email, 'password' => 'new-password-123', 'password_confirmation' => 'new-password-123'];
        $this->post(route('password.update'), $data)->assertRedirect('/login');
        $this->assertTrue(Hash::check('new-password-123', $user->fresh()->password));
        $this->assertNotSame('old-version', $user->fresh()->session_version);
        $this->assertFalse(Password::broker()->tokenExists($user->fresh(), $token));
    }

    public function test_forgot_password_does_not_disclose_account_existence(): void
    {
        $user = $this->user();
        Notification::fake();

        $known = $this->from('/forgot-password')->post('/forgot-password', ['email' => $user->email]);
        $known->assertRedirect('/forgot-password');
        $known->assertSessionHas('success', 'If an active account exists, a password reset link has been sent.');
        Notification::assertSentTo($user, ResetPassword::class);

        $unknown = $this->from('/forgot-password')->post('/forgot-password', ['email' => 'unknown@example.test']);
        $unknown->assertSessionHas('success', 'If an active account exists, a password reset link has been sent.');
    }

    public function test_student_cannot_access_sensitive_department_routes(): void
    {
        $user = $this->user('student');
        $this->actingAs($user);
        foreach (['/student/students/create', '/accountant/finance-desk', '/principal/workspace', '/hr/payroll', '/library/issues', '/transport/allocations', '/school-admin/announcements', '/parent/children'] as $path) {
            $this->get($path)->assertForbidden();
        }
        $this->post('/school-admin/announcements', [])->assertForbidden();
        $this->post('/student/students', [])->assertForbidden();
    }

    public function test_teacher_cannot_access_sensitive_finance_hr_or_student_management(): void
    {
        $this->actingAs($this->user('teacher'));
        foreach (['/student/students/create', '/accountant/finance-desk', '/hr/employees', '/school-admin/announcements'] as $path) {
            $this->get($path)->assertForbidden();
        }
        $this->post('/student/students', [])->assertForbidden();
    }
}
