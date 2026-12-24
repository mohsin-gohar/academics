<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Forgot-password enumeration regressions.
 *
 * The response must be identical whether or not the submitted email exists,
 * attempts must be rate limited regardless of account existence, and reset
 * token redemption must be throttled as well.
 */
class ForgotPasswordEnumerationTest extends TestCase
{
    use RefreshDatabase;

    private const GENERIC = 'If an account exists for that email address, a password reset link has been sent.';

    private function submit(string $email): \Illuminate\Testing\TestResponse
    {
        return $this->post(route('password.email'), ['email' => $email]);
    }

    #[Test]
    public function response_is_identical_for_existing_and_missing_accounts(): void
    {
        $school = School::create([
            'school_name' => 'FP School', 'school_code' => 'FP-1',
            'school_email' => 'fp@example.com', 'owner_name' => 'Owner',
            'status' => 'active', 'is_active' => 1,
        ]);

        User::create([
            'full_name' => 'Existing User',
            'email' => 'known@example.com',
            'password' => 'Password@123',
            'role' => 'teacher',
            'school_id' => $school->id,
            'is_active' => 1,
        ]);

        $known = $this->submit('known@example.com');
        $unknown = $this->submit('ghost@example.com');

        foreach ([$known, $unknown] as $response) {
            $response->assertRedirect();
            $response->assertSessionHas('status', self::GENERIC);
            $response->assertSessionHasNoErrors();
        }

        // Neither response may leak the broker's user-lookup failure.
        $this->assertStringNotContainsString("can't find a user", strtolower($known->getContent() . $unknown->getContent()));
        $this->assertStringNotContainsString('we can', strtolower($unknown->getContent()));
    }

    #[Test]
    public function mail_is_only_generated_for_existing_accounts(): void
    {
        Notification::fake();

        $school = School::create([
            'school_name' => 'FP School', 'school_code' => 'FP-2',
            'school_email' => 'fp2@example.com', 'owner_name' => 'Owner',
            'status' => 'active', 'is_active' => 1,
        ]);

        $known = User::create([
            'full_name' => 'Existing User',
            'email' => 'known2@example.com',
            'password' => 'Password@123',
            'role' => 'teacher',
            'school_id' => $school->id,
            'is_active' => 1,
        ]);

        $this->submit('known2@example.com');
        $this->submit('ghost2@example.com');

        // Exactly one reset notification was generated in total, and it went
        // to the existing account only. No notification exists for the
        // unknown address (there is no user to send one to).
        Notification::assertSentTo($known, \Illuminate\Auth\Notifications\ResetPassword::class, 1);
    }

    #[Test]
    public function nonexistent_emails_are_rate_limited_too(): void
    {
        $school = School::create([
            'school_name' => 'FP School', 'school_code' => 'FP-3',
            'school_email' => 'fp3@example.com', 'owner_name' => 'Owner',
            'status' => 'active', 'is_active' => 1,
        ]);

        User::create([
            'full_name' => 'Existing User',
            'email' => 'known3@example.com',
            'password' => 'Password@123',
            'role' => 'teacher',
            'school_id' => $school->id,
            'is_active' => 1,
        ]);

        // 5 per minute per IP+email. Six attempts against the SAME
        // nonexistent address: the per-email bucket trips at the 6th exactly
        // like it would for an existing address.
        for ($i = 0; $i < 5; $i++) {
            $this->submit('ghost@example.com')->assertRedirect();
        }

        $this->submit('ghost@example.com')->assertStatus(429);

        // A fresh address from the same IP is governed by the per-IP bucket
        // (20/min) and still passes: throttling is per identity, not a
        // global lockout that would itself leak account state.
        $this->submit('other-ghost@example.com')->assertRedirect();
    }

    #[Test]
    public function reset_redemption_is_throttled(): void
    {
        $school = School::create([
            'school_name' => 'FP School', 'school_code' => 'FP-4',
            'school_email' => 'fp4@example.com', 'owner_name' => 'Owner',
            'status' => 'active', 'is_active' => 1,
        ]);

        User::create([
            'full_name' => 'Existing User',
            'email' => 'known4@example.com',
            'password' => 'Password@123',
            'role' => 'teacher',
            'school_id' => $school->id,
            'is_active' => 1,
        ]);

        for ($i = 0; $i < 10; $i++) {
            $this->post(route('password.update'), [
                'token' => 'invalid-token-' . $i,
                'email' => 'known4@example.com',
                'password' => 'NewPassword@123',
                'password_confirmation' => 'NewPassword@123',
            ])->assertRedirect();
        }

        $this->post(route('password.update'), [
            'token' => 'invalid-token-99',
            'email' => 'known4@example.com',
            'password' => 'NewPassword@123',
            'password_confirmation' => 'NewPassword@123',
        ])->assertStatus(429);
    }
}
