<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

final class TemporaryDemoReleaseTest extends TestCase
{
    public function test_demo_does_not_offer_or_send_recovery_email(): void
    {
        config(['app.academics_demo' => true]);
        Notification::fake();
        $this->get('/forgot-password')->assertOk()->assertSee('Email password recovery is unavailable in this demo')->assertDontSee('Send Password Reset Link');
        $this->post('/forgot-password', ['email' => 'qa@example.test'])->assertRedirect('/forgot-password')->assertSessionHasErrors('email');
        $this->get('/reset-password/example?email=qa%40example.test')->assertRedirect('/forgot-password');
        $this->post('/reset-password', ['email' => 'qa@example.test', 'token' => 'example', 'password' => 'test-password-123', 'password_confirmation' => 'test-password-123'])->assertRedirect('/forgot-password');
        Notification::assertNothingSent();
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_demo_cannot_be_certified_as_production(): void
    {
        config(['app.academics_demo' => true, 'mail.default' => 'array']);
        $this->artisan('academics:preflight')
            ->expectsOutputToContain('Demo mode cannot pass production preflight')
            ->expectsOutputToContain('Production password reset needs a working mail transport')
            ->assertExitCode(1);
    }

    public function test_demo_preflight_rejects_other_domain_and_provider_configuration(): void
    {
        config(['app.academics_demo' => true, 'app.url' => 'https://example.org', 'mail.default' => 'array', 'clerk.enabled' => false, 'queue.default' => 'sync']);
        $this->artisan('academics:demo-preflight')
            ->expectsOutputToContain('Demo release requires the exact approved temporary URL')
            ->assertExitCode(1);
        config(['app.url' => 'https://sturdy-seashell-dragonfly-19.hostingersite.com', 'clerk.enabled' => true]);
        $this->artisan('academics:demo-preflight')
            ->expectsOutputToContain('Demo release requires the exact approved temporary URL')
            ->assertExitCode(1);
    }
}
