<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

use PHPUnit\Framework\Attributes\Test;

class LoginThrottleTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $school = School::create([
            'school_name' => 'Throttle School',
            'school_code' => 'SCH-T1',
            'school_email' => 't1@example.com',
            'owner_name' => 'Owner T1',
            'status' => 'active',
            'is_active' => 1,
        ]);

        $this->user = User::create([
            'full_name' => 'Target User',
            'email' => 'target@example.com',
            'password' => bcrypt('correct-password'),
            'role' => 'teacher',
            'school_id' => $school->id,
            'is_active' => 1,
        ]);
    }

    private function attempt(string $email, string $ip, string $password = 'wrong'): \Illuminate\Testing\TestResponse
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->post(route('login'), ['email' => $email, 'password' => $password]);
    }

    #[Test]
    public function repeated_failures_lock_the_email_ip_pair(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->attempt('target@example.com', '10.0.0.1')->assertSessionHasErrors('email');
        }

        $response = $this->attempt('target@example.com', '10.0.0.1');

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many login attempts', session('errors')->default->first('email'));
        // Generic message: no second-level countdown disclosed.
        $this->assertStringNotContainsString('seconds', session('errors')->default->first('email'));
    }

    #[Test]
    public function distributed_attempts_across_emails_are_blocked_per_ip(): void
    {
        // 30 allowed per IP: 30 distributed failures exhaust the IP budget.
        for ($i = 0; $i < 30; $i++) {
            $this->attempt("attacker{$i}@example.com", '10.0.0.2')->assertSessionHasErrors('email');
        }

        // The 31st attempt is IP-blocked even though each individual email is under its own limit.
        $response = $this->attempt('brute@example.com', '10.0.0.2');

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many login attempts', session('errors')->default->first('email'));
    }

    #[Test]
    public function a_locked_email_ip_pair_does_not_block_other_ips(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->attempt('target@example.com', '10.0.0.3')->assertSessionHasErrors('email');
        }

        // A different IP can still attempt the same account.
        $this->attempt('target@example.com', '10.0.0.4', 'correct-password')
            ->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($this->user);
    }

    #[Test]
    public function successful_login_clears_the_counters(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->attempt('target@example.com', '10.0.0.5')->assertSessionHasErrors('email');
        }
        $this->assertTrue(RateLimiter::attempts('login:target@example.com|10.0.0.5') > 0);

        $this->attempt('target@example.com', '10.0.0.5', 'correct-password')->assertSessionHasNoErrors();

        $this->assertSame(0, RateLimiter::attempts('login:target@example.com|10.0.0.5'));
    }
}
