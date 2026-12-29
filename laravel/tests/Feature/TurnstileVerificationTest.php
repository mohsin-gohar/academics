<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

final class TurnstileVerificationTest extends TestCase
{
    private const VerifyUrl = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';
    private const Host = 'academics.example.test';

    private function configureWidget(): void
    {
        config([
            'app.url' => 'https://'.self::Host,
            'turnstile.enabled' => true,
            'turnstile.hostname' => self::Host,
            'turnstile.site_key' => 'fixture_widget_sitekey_1234',
            'turnstile.secret' => 'fixture_widget_secret_1234',
        ]);
        Http::preventStrayRequests();
    }

    private function payload(): array
    {
        return ['name' => 'Synthetic QA', 'email' => 'synthetic@example.test',
            'subject' => 'Test inquiry', 'message' => 'Synthetic test, not a real inquiry.'];
    }

    public function test_enabled_widget_renders_on_exact_surfaces_and_hides_secret(): void
    {
        $this->configureWidget();
        config(['app.academics_demo' => false]);
        foreach (['/login'=>'login','/register'=>'register','/contact'=>'contact','/forgot-password'=>'password-recovery'] as $url => $action) {
            $this->get($url)->assertOk()->assertSee('https://challenges.cloudflare.com/turnstile/v0/api.js', false)
                ->assertSee('data-action="'.$action.'"', false)->assertSee('fixture_widget_sitekey_1234')
                ->assertSee('data-verification-status', false)->assertSee('role="status"', false)
                ->assertSee('data-verification-retry', false)->assertSee('js/academics-turnstile.js', false)
                ->assertDontSee('fixture_widget_secret_1234');
        }
    }

    public function test_missing_malformed_oversized_and_query_only_tokens_never_reach_provider_or_mutate(): void
    {
        $this->configureWidget();
        Http::fake();
        foreach ([null, '', ['bad'], str_repeat('x',2049)] as $token) {
            $this->post('/contact', $this->payload() + ['cf-turnstile-response' => $token])
                ->assertRedirect(route('public.contact'))->assertSessionHasErrors('human-verification');
        }
        $this->post('/contact?cf-turnstile-response=unexpected-query', $this->payload())
            ->assertRedirect(route('public.contact'))->assertSessionHasErrors('human-verification');
        Http::assertNothingSent();
        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_rejects_wrong_action_wrong_host_provider_failures_and_replay(): void
    {
        $this->configureWidget();
        Http::fakeSequence(self::VerifyUrl)
            ->push(['success'=>true,'hostname'=>self::Host,'action'=>'register'])
            ->push(['success'=>true,'hostname'=>'attacker.example.test','action'=>'contact'])
            ->push(['success'=>'true','hostname'=>self::Host,'action'=>'contact'])
            ->push(['success'=>false,'error-codes'=>['timeout-or-duplicate']])
            ->pushStatus(503);
        foreach (range(1,5) as $i) {
            $this->post('/contact', $this->payload()+['cf-turnstile-response'=>'bad-'.$i])
                ->assertSessionHasErrors('human-verification');
            $this->assertDatabaseCount('contact_messages',0);
        }
        Http::assertSentCount(5);
    }

    public function test_valid_contact_reaches_existing_handler_once_and_duplicate_token_is_rejected(): void
    {
        $this->configureWidget();
        Http::fakeSequence(self::VerifyUrl)
            ->push(['success'=>true,'hostname'=>self::Host,'action'=>'contact'])
            ->push(['success'=>false,'error-codes'=>['timeout-or-duplicate']]);
        $payload = $this->payload()+['cf-turnstile-response'=>'synthetic-single-use'];
        $this->from('/contact')->post('/contact',$payload)->assertRedirect('/contact')->assertSessionHas('success');
        $this->assertDatabaseCount('contact_messages',1);
        $this->post('/contact',$payload)->assertSessionHasErrors('human-verification');
        $this->assertDatabaseCount('contact_messages',1);
        Http::assertSent(fn ($r) => $r->url() === self::VerifyUrl && $r['secret'] === 'fixture_widget_secret_1234'
            && $r['response'] === 'synthetic-single-use');
    }

    public function test_login_and_registration_reject_before_existing_handler_without_token(): void
    {
        $this->configureWidget();
        Http::fake();
        $this->post('/login', ['email'=>'synthetic@example.test','password'=>'SyntheticPassword123'])->assertSessionHasErrors('human-verification');
        $this->assertGuest();
        $this->post('/register', [])->assertSessionHasErrors('human-verification');
        $this->assertDatabaseCount('schools',0);
        $this->assertDatabaseCount('users',0);
        Http::assertNothingSent();
    }

    public function test_valid_login_still_requires_real_local_credentials_and_session_security(): void
    {
        $this->configureWidget();
        $school = School::create(['school_name'=>'Synthetic QA','school_code'=>'TS-QA','school_email'=>'school@example.test','owner_name'=>'QA Owner','status'=>'active','is_active'=>1]);
        $user = User::create(['full_name'=>'Synthetic Student','email'=>'student@example.test','school_id'=>$school->id,'role'=>'student','is_active'=>true,'password'=>bcrypt('SyntheticPassword123')]);
        Http::fakeSequence(self::VerifyUrl)->push(['success'=>true,'hostname'=>self::Host,'action'=>'login'])
            ->push(['success'=>true,'hostname'=>self::Host,'action'=>'login']);
        $this->post('/login',['email'=>$user->email,'password'=>'wrong-password','cf-turnstile-response'=>'good-1'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login',['email'=>$user->email,'password'=>'SyntheticPassword123','cf-turnstile-response'=>'good-2'])->assertRedirect();
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull(session('auth_version'));
    }

    public function test_demo_recovery_stays_disabled_and_production_recovery_is_gated(): void
    {
        $this->configureWidget();
        Http::fake();
        Notification::fake();
        config(['app.academics_demo'=>true]);
        $this->get('/forgot-password')->assertOk()->assertDontSee('data-academics-turnstile', false);
        $this->post('/forgot-password',['email'=>'synthetic@example.test'])->assertSessionHasErrors('email');
        config(['app.academics_demo'=>false]);
        $this->post('/forgot-password',['email'=>'synthetic@example.test'])->assertSessionHasErrors('human-verification');
        $this->assertDatabaseCount('password_reset_tokens',0);
        Notification::assertNothingSent();
        Http::assertNothingSent();
    }

    public function test_invalid_configuration_fails_closed_and_disabled_setting_keeps_existing_contact_workflow(): void
    {
        $this->configureWidget();
        Http::fake();
        config(['turnstile.hostname'=>'other.example.test']);
        $this->post('/contact',$this->payload()+['cf-turnstile-response'=>'x'])->assertStatus(503);
        $this->assertDatabaseCount('contact_messages',0);
        config(['turnstile.enabled'=>false]);
        $this->from('/contact')->post('/contact',$this->payload())->assertRedirect('/contact')->assertSessionHas('success');
        $this->assertDatabaseCount('contact_messages',1);
        Http::assertNothingSent();
    }

    public function test_network_exception_fails_closed_without_side_effects(): void
    {
        $this->configureWidget();
        $attempts = 0;
        Http::fake([self::VerifyUrl=>function () use (&$attempts) { $attempts++; throw new ConnectionException('simulated connection error'); }]);
        $this->post('/contact',$this->payload()+['cf-turnstile-response'=>'network-failure'])->assertSessionHasErrors('human-verification');
        $this->assertDatabaseCount('contact_messages',0);
        $this->assertSame(1, $attempts);
    }
}
