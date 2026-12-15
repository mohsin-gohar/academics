<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class RegistrationTransactionTest extends TestCase
{
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'school_name' => 'Rollback Academy',
            'school_code' => 'ROLL01',
            'subdomain' => 'rollback-academy',
            'school_email' => 'office@rollback.test',
            'school_phone' => '000-0000',
            'school_address' => 'Test address',
            'owner_name' => 'Rollback Owner',
            'admin_email' => 'owner@rollback.test',
            'password' => 'Str0ngPassword1',
            'password_confirmation' => 'Str0ngPassword1',
        ], $overrides);
    }

    #[Test]
    public function registration_creates_the_school_and_admin_together(): void
    {
        $this->post('/register', $this->payload())->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('schools', ['school_code' => 'ROLL01']);
        $this->assertDatabaseHas('users', ['email' => 'owner@rollback.test', 'role' => 'school_admin']);
    }

    #[Test]
    public function failed_admin_creation_rolls_back_the_school(): void
    {
        User::creating(function (): void {
            throw new \RuntimeException('forced user failure');
        });

        $this->withoutExceptionHandling();
        try {
            $this->post('/register', $this->payload());
            $this->fail('Expected the forced user failure to propagate.');
        } catch (\RuntimeException $e) {
            $this->assertSame('forced user failure', $e->getMessage());
        } finally {
            User::flushEventListeners();
        }

        $this->assertDatabaseMissing('schools', ['school_code' => 'ROLL01']);
        $this->assertDatabaseMissing('users', ['email' => 'owner@rollback.test']);
    }

    #[Test]
    public function duplicate_admin_email_does_not_create_a_second_school(): void
    {
        User::create([
            'full_name' => 'Existing Owner',
            'email' => 'owner@rollback.test',
            'password' => bcrypt('password123'),
            'role' => 'school_admin',
            'is_active' => 1,
        ]);

        $this->post('/register', $this->payload())
            ->assertSessionHasErrors('admin_email');

        $this->assertDatabaseMissing('schools', ['school_code' => 'ROLL01']);
    }
}
