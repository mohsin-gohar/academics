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
    public function test_preflight_rejects_mixed_or_incomplete_schema_without_mutation(): void
    {
        // Keep DDL off the suite connection: MySQL implicitly commits DDL,
        // breaking RefreshDatabase's transaction boundaries.
        $original = config('database.default');
        config(['database.connections.preflight_rehearsal' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
        ], 'database.default' => 'preflight_rehearsal']);
        try {
            $schema = \Illuminate\Support\Facades\DB::connection('preflight_rehearsal')->getSchemaBuilder();
            $schema->create('schema_migrations', fn ($table) => $table->id());
            $schema->create('migrations', function ($table) {
                $table->id();
                $table->string('migration');
            });
            \Illuminate\Support\Facades\DB::table('migrations')->insert(['migration' => 'synthetic_partial_migration']);
            $before = \Illuminate\Support\Facades\DB::table('migrations')->count();
            $this->artisan('academics:preflight')
                ->expectsOutputToContain('Legacy or mixed database detected')
                ->expectsOutputToContain('A Laravel migration is pending or missing from history.')
                ->expectsOutputToContain('Prior-branch or unknown migration history requires reviewed schema reconciliation')
                ->expectsOutputToContain('Production release requires the reviewed MySQL or MariaDB connection.')
                ->assertExitCode(1);
            $this->assertSame($before, \Illuminate\Support\Facades\DB::table('migrations')->count());
            $this->assertTrue($schema->hasTable('schema_migrations'));
        } finally {
            config(['database.default' => $original]);
            \Illuminate\Support\Facades\DB::purge('preflight_rehearsal');
        }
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
        $known->assertSessionHas('success', 'If an active account exists and email delivery is available, a password reset link will arrive.');
        $this->get('/forgot-password')->assertSee('If an active account exists and email delivery is available, a password reset link will arrive.');
        Notification::assertSentTo($user, ResetPassword::class);

        $unknown = $this->from('/forgot-password')->post('/forgot-password', ['email' => 'unknown@example.test']);
        $unknown->assertSessionHas('success', 'If an active account exists and email delivery is available, a password reset link will arrive.');
    }

    public function test_recovery_transport_failure_has_same_public_notice_and_no_provider_details(): void
    {
        Password::shouldReceive('sendResetLink')->once()
            ->andThrow(new \Symfony\Component\Mailer\Exception\TransportException('synthetic provider error'));
        $this->from('/forgot-password')->post('/forgot-password', ['email'=>'person@example.test'])
            ->assertRedirect('/forgot-password')
            ->assertSessionHas('success','If an active account exists and email delivery is available, a password reset link will arrive.');
        $this->get('/forgot-password')->assertOk()->assertSee('If an active account exists and email delivery is available, a password reset link will arrive.')
            ->assertDontSee('synthetic provider error');
    }

    public function test_student_cannot_access_sensitive_department_routes(): void
    {
        $user = $this->user('student');
        $this->actingAs($user);
        foreach (['/student/students', '/accountant/finance-desk', '/principal/workspace', '/hr/payroll', '/library/issues', '/transport/allocations', '/school-admin/announcements', '/parent/children'] as $path) {
            $this->get($path)->assertForbidden();
        }
        $this->post('/school-admin/announcements', [])->assertForbidden();
    }

    public function test_teacher_cannot_access_sensitive_finance_hr_or_student_management(): void
    {
        $this->actingAs($this->user('teacher'));
        foreach (['/student/students', '/accountant/finance-desk', '/hr/employees', '/school-admin/announcements'] as $path) {
            $this->get($path)->assertForbidden();
        }
    }
}
