<?php

namespace Tests\Feature;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class ProductionOperationsTest extends TestCase
{
    public function test_preflight_rejects_fallback_that_logs_password_recovery_mail(): void
    {
        config(['mail.default' => 'failover', 'mail.mailers.failover' => [
            'transport' => 'failover', 'mailers' => ['smtp', 'log'],
        ]]);

        $this->artisan('academics:preflight')
            ->expectsOutputToContain('log, array, invalid or cyclic fallback transports are not allowed')
            ->assertExitCode(1);
    }

    public function test_hourly_scheduler_only_clears_expired_password_reset_tokens(): void
    {
        $events = collect(app(Schedule::class)->events())->filter(fn ($event) => str_contains($event->command ?? '', 'auth:clear-resets'));
        $this->assertCount(1, $events);
        $this->assertSame('0 * * * *', $events->first()->expression);
        $this->assertTrue($events->first()->withoutOverlapping);

        config(['auth.passwords.users.expire' => 60]);
        DB::table('password_reset_tokens')->insert([
            ['email' => 'old-qa@example.test', 'token' => 'synthetic-expired', 'created_at' => now()->subMinutes(61)],
            ['email' => 'fresh-qa@example.test', 'token' => 'synthetic-fresh', 'created_at' => now()->subMinutes(5)],
        ]);

        $this->artisan('auth:clear-resets')->assertExitCode(0);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'old-qa@example.test']);
        $this->assertDatabaseHas('password_reset_tokens', ['email' => 'fresh-qa@example.test']);
        $this->assertDatabaseCount('password_reset_tokens', 1);
    }
}
