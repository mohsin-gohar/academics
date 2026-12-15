<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class ContactFormTest extends TestCase
{
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Audit Tester',
            'email' => 'tester@example.test',
            'subject' => 'Audit inquiry',
            'message' => 'This is a sufficiently long audit test message.',
        ], $overrides);
    }

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('public-contact:127.0.0.1');
    }

    #[Test]
    public function contact_form_is_throttled_after_five_submissions(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/contact', $this->payload())->assertRedirect();
        }
        $this->assertDatabaseCount('contact_messages', 5);

        $this->post('/contact', $this->payload())
            ->assertSessionHasErrors('message');

        $this->assertDatabaseCount('contact_messages', 5);
    }

    #[Test]
    public function honeypot_submission_is_silently_rejected(): void
    {
        $this->post('/contact', $this->payload(['website' => 'https://spam.example']))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('contact_messages', 0);
    }

    #[Test]
    public function invalid_contact_submission_is_validated(): void
    {
        $this->post('/contact', $this->payload(['email' => 'not-an-email', 'message' => 'short']))
            ->assertSessionHasErrors(['email', 'message']);

        $this->assertDatabaseCount('contact_messages', 0);
    }
}
