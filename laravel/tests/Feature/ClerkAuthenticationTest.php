<?php

namespace Tests\Feature;

use App\Models\{ClerkIdentityLink, ClerkSessionGrant, School, User};
use Clerk\Backend\Helpers\Jwks\TokenTypes;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\{Auth, Http};
use Tests\TestCase;

class ClerkAuthenticationTest extends TestCase
{
    private string $privateKey = '';
    private string $issuer = 'https://academics-fixture.accounts.dev';
    private string $origin = 'http://localhost';
    private array $providerUsers = [];
    private array $providerSessions = [];
    private array $providerFailures = [];

    protected function setUp(): void
    {
        parent::setUp();
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($key, $this->privateKey);
        config(['app.url' => $this->origin, 'clerk.enabled' => true,
            'clerk.issuer' => $this->issuer, 'clerk.authorized_origin' => $this->origin,
            'clerk.publishable_key' => 'pk_test_'.base64_encode('academics-fixture.accounts.dev$'),
            'clerk.secret_key' => 'sk_test_synthetic_fixture', 'clerk.jwt_key' => openssl_pkey_get_details($key)['key'],
            'clerk.require_staff_mfa' => true]);
        Http::preventStrayRequests();
        Http::fake([
            'https://api.clerk.com/v1/users/*' => function ($request) {
                $id = basename($request->url());
                return isset($this->providerUsers[$id]) ? Http::response($this->providerUsers[$id]) : Http::response([], 404);
            },
            'https://api.clerk.com/v1/sessions/*' => function ($request) {
                $path = explode('/', parse_url($request->url(), PHP_URL_PATH));
                $sid = $path[3] ?? '';
                if (isset($this->providerFailures[$sid])) {
                    $failure = $this->providerFailures[$sid];
                    if ($failure === 'connection') {
                        return Http::failedConnection('Synthetic timeout');
                    }
                    return Http::response([], $failure[0], $failure[1] ?? []);
                }
                if (! isset($this->providerSessions[$sid])) {
                    return Http::response([], 404);
                }
                if ($request->method() === 'POST' && ($path[4] ?? '') === 'revoke') {
                    $this->providerSessions[$sid]['status'] = 'revoked';
                }
                return Http::response($this->providerSessions[$sid]);
            },
        ]);
    }

    private function school(string $code): School
    {
        return School::create(['school_name' => 'QA '.$code, 'school_code' => $code, 'school_email' => $code.'@example.test',
            'owner_name' => 'QA Owner', 'status' => 'active', 'is_active' => true]);
    }

    private function actor(School $school, string $role, string $name): User
    {
        return User::create(['school_id' => $school->id, 'full_name' => $name, 'email' => $name.'@example.test',
            'role' => $role, 'password' => bcrypt('SyntheticPassword123'), 'is_active' => true]);
    }

    private function provider(string $subject, string $email, string $sid): void
    {
        $this->providerUsers[$subject] = ['id' => $subject, 'banned' => false, 'locked' => false,
            'primary_email_address_id' => 'idn_primary',
            'email_addresses' => [['id' => 'idn_primary', 'email_address' => $email, 'verification' => ['status' => 'verified']]]];
        $this->providerSessions[$sid] = ['id' => $sid, 'user_id' => $subject, 'status' => 'active',
            'expire_at' => (time()+3600)*1000, 'abandon_at' => (time()+3600)*1000, 'actor' => null];
    }

    private function signed(string $subject, string $sid, array $override = [], ?string $category = null, ?string $private = null): array
    {
        $time = time();
        $claims = array_replace(['iss' => $this->issuer, 'azp' => $this->origin, 'sub' => $subject, 'sid' => $sid,
            'iat' => $time-2, 'nbf' => $time-2, 'exp' => $time+60, 'fva' => [0, 0], 'v' => 2], $override);
        return ['Authorization' => 'Bearer '.JWT::encode($claims, $private ?? $this->privateKey, 'RS256', 'synthetic-kid',
            ['cat' => $category ?? TokenTypes::SESSION_TOKEN_CATEGORY]), 'Origin' => $this->origin];
    }

    public function test_explicit_existing_account_binding_and_provider_login_never_uses_claimed_role(): void
    {
        $a = $this->school('A');
        $student = $this->actor($a, 'student', 'Student');
        $this->provider('user_A', $student->email, 'sess_linkA');
        $header = $this->signed('user_A', 'sess_linkA');
        $this->get('/login')->assertOk()->assertSee('Sign in with Clerk')->assertHeader('Pragma', 'no-cache');
        $this->get('/clerk/sign-in')->assertOk()->assertSee('Use existing ERP password instead');
        // A verified matching e-mail by itself cannot select or create a local account.
        $this->postJson('/clerk/exchange', [], $header)->assertUnauthorized();
        $this->assertGuest();
        $this->assertDatabaseCount('clerk_identity_links', 0);

        $this->actingAs($student)->get('/clerk/connect')->assertOk()->assertSee('Existing ERP password');
        $this->postJson('/clerk/connect', ['password' => 'wrong'], $header)->assertUnprocessable();
        $this->postJson('/clerk/connect', ['password' => 'SyntheticPassword123'], $header)->assertOk();
        $identity = ClerkIdentityLink::firstOrFail();
        $this->assertSame($student->id, $identity->user_id);
        $this->assertSame('user_A', $identity->subject);
        $this->assertNotNull(ClerkSessionGrant::firstOrFail()->revoked_at);
        $this->post('/logout')->assertRedirect('/login');
        // Provider session used to link cannot also exchange a local login.
        $this->postJson('/clerk/exchange', [], $header)->assertUnauthorized();
        $this->provider('user_A', $student->email, 'sess_loginA');
        $login = $this->signed('user_A', 'sess_loginA', ['role' => 'super_admin', 'school_id' => 999]);
        $this->postJson('/clerk/exchange', [], $login)->assertOk()->assertJson(['redirect' => '/dashboard']);
        $this->assertAuthenticatedAs($student);
        $this->get('/dashboard')->assertRedirect('/student');
        $this->get('/student/students')->assertForbidden();
        // Revocation of the external session is checked before protected access.
        $this->providerSessions['sess_loginA']['status'] = 'revoked';
        $this->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
        $this->assertNotNull(ClerkSessionGrant::where('session_key', ClerkSessionGrant::keyFor($this->issuer, 'sess_loginA'))->firstOrFail()->revoked_at);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_invalid_signature_claims_origins_and_replayed_session_are_rejected(): void
    {
        // Isolate the verifier matrix; rate limiting is exercised separately.
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $a = $this->school('A');
        $u = $this->actor($a, 'student', 'Student');
        $this->provider('user_A', $u->email, 'sess_validA');
        ClerkIdentityLink::create(['user_id' => $u->id, 'issuer' => $this->issuer, 'subject' => 'user_A',
            'identity_key' => ClerkIdentityLink::keyFor($this->issuer, 'user_A')]);
        $otherKey = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($otherKey, $private);
        $time = time();
        $invalid = [
            $this->signed('user_A', 'sess_validA', ['azp' => 'https://unexpected.example']),
            $this->signed('user_A', 'sess_validA', ['azp' => null]),
            $this->signed('user_A', 'sess_validA', ['iss' => 'https://other.accounts.dev']),
            $this->signed('user_A', 'sess_validA', ['exp' => $time-5]),
            $this->signed('user_A', 'sess_validA', ['nbf' => $time+20]),
            $this->signed('user_A', 'sess_validA', ['exp' => $time+3600]),
            $this->signed('user_A', 'sess_validA', ['act' => ['sub' => 'user_Other']]),
            $this->signed('user_A', 'sess_validA', ['sts' => 'pending']),
            $this->signed('user_A', 'sess_validA', [], TokenTypes::JWT_TEMPLATE_CATEGORY),
            $this->signed('user_A', 'sess_validA', [], null, $private),
            array_replace($this->signed('user_A', 'sess_validA'), ['Origin' => 'https://unexpected.example']),
            ['Authorization' => 'Bearer not-a-token', 'Origin' => $this->origin],
        ];
        foreach ($invalid as $header) {
            $this->postJson('/clerk/exchange', [], $header)->assertUnauthorized();
            $this->assertGuest();
        }
        $this->assertDatabaseCount('clerk_session_grants', 0);
        $this->providerSessions['sess_validA']['status'] = 'pending';
        $login = $this->signed('user_A', 'sess_validA');
        $this->postJson('/clerk/exchange', [], $login)->assertUnauthorized();
        $this->providerSessions['sess_validA']['status'] = 'active';
        $this->providerUsers['user_A']['locked'] = true;
        $this->postJson('/clerk/exchange', [], $login)->assertUnauthorized();
        $this->providerUsers['user_A']['locked'] = false;
        $this->postJson('/clerk/exchange', [], $login)->assertOk();
        $this->assertAuthenticatedAs($u);
        $this->post('/logout')->assertRedirect('/login');
        $this->assertSame('revoked', $this->providerSessions['sess_validA']['status']);
        Http::assertSent(fn ($r) => $r->method() === 'POST' && $r->url() === 'https://api.clerk.com/v1/sessions/sess_validA/revoke');
        // Even if a provider grants a new JWT for the same sid it cannot exchange again.
        $this->providerSessions['sess_validA']['status'] = 'active';
        $this->postJson('/clerk/exchange', [], $login)->assertUnauthorized();
        $this->assertGuest();
    }

    public function test_staff_factor_cross_school_binding_and_local_deactivation_are_enforced(): void
    {
        $a = $this->school('A'); $b = $this->school('B');
        $admin = $this->actor($a, 'school_admin', 'Admin');
        $foreign = $this->actor($b, 'school_admin', 'ForeignAdmin');
        $this->provider('user_Admin', $admin->email, 'sess_adminLink');
        $header = $this->signed('user_Admin', 'sess_adminLink');
        $this->actingAs($foreign)->postJson('/clerk/connect', ['password' => 'SyntheticPassword123'], $header)->assertUnprocessable();
        $this->flushSession(); $this->actingAs($admin);
        $this->postJson('/clerk/connect', ['password' => 'SyntheticPassword123'], $this->signed('user_Admin', 'sess_adminLink', ['fva' => [0,-1]]))->assertUnprocessable();
        $this->postJson('/clerk/connect', ['password' => 'SyntheticPassword123'], $header)->assertOk();
        $this->post('/logout')->assertRedirect('/login');
        $this->provider('user_Admin', $admin->email, 'sess_adminLogin');
        $this->postJson('/clerk/exchange', [], $this->signed('user_Admin', 'sess_adminLogin', ['fva' => [0,-1]]))->assertUnauthorized();
        $this->postJson('/clerk/exchange', [], $this->signed('user_Admin', 'sess_adminLogin'))->assertOk();
        $this->get('/school-admin')->assertOk();
        $a->update(['is_active' => false]);
        $this->get('/school-admin')->assertRedirect('/login');
        $this->assertGuest();
        $this->provider('user_Admin', $admin->email, 'sess_adminNew');
        $this->postJson('/clerk/exchange', [], $this->signed('user_Admin', 'sess_adminNew'))->assertUnauthorized();
        $a->update(['is_active' => true]);
        $admin->update(['is_active' => false]);
        $this->postJson('/clerk/exchange', [], $this->signed('user_Admin', 'sess_adminNew'))->assertUnauthorized();
    }

    public function test_local_disconnect_immutable_link_and_missing_configuration_keep_legacy_login(): void
    {
        $a = $this->school('A'); $student = $this->actor($a, 'student', 'Student');
        $this->provider('user_A', $student->email, 'sess_Link');
        $this->actingAs($student)->postJson('/clerk/connect', ['password' => 'SyntheticPassword123'], $this->signed('user_A', 'sess_Link'))->assertOk();
        $this->post('/clerk/disconnect', ['password' => 'SyntheticPassword123'])->assertSessionHas('success');
        $this->assertNotNull(ClerkIdentityLink::firstOrFail()->revoked_at);
        $this->provider('user_B', $student->email, 'sess_Other');
        $this->postJson('/clerk/connect', ['password' => 'SyntheticPassword123'], $this->signed('user_B', 'sess_Other'))->assertUnprocessable();
        $this->assertSame('user_A', ClerkIdentityLink::firstOrFail()->subject);
        $this->post('/logout')->assertRedirect('/login');
        $this->provider('user_A', $student->email, 'sess_AfterDisconnect');
        $this->postJson('/clerk/exchange', [], $this->signed('user_A', 'sess_AfterDisconnect'))->assertUnauthorized();
        config(['clerk.jwt_key' => null]);
        $this->get('/clerk/sign-in')->assertStatus(503);
        $response = $this->get('/login')->assertOk()->assertDontSee('Sign in with Clerk');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('Cookie', $response->headers->get('Vary'));
        $this->post('/login', ['email' => $student->email, 'password' => 'SyntheticPassword123'])->assertRedirect();
        $this->assertAuthenticatedAs($student);
    }

    public function test_exchange_endpoint_is_rate_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/clerk/exchange', [], ['Origin' => $this->origin])->assertUnauthorized();
        }
        $this->postJson('/clerk/exchange', [], ['Origin' => $this->origin])->assertTooManyRequests();
    }

    public function test_clerk_session_fails_closed_on_provider_missing_or_school_membership_change(): void
    {
        $a = $this->school('A'); $b = $this->school('B');
        $u = $this->actor($a, 'student', 'Student');
        ClerkIdentityLink::create(['user_id' => $u->id, 'issuer' => $this->issuer, 'subject' => 'user_A',
            'identity_key' => ClerkIdentityLink::keyFor($this->issuer, 'user_A')]);
        $this->provider('user_A', $u->email, 'sess_A');
        $this->postJson('/clerk/exchange', [], $this->signed('user_A', 'sess_A'))->assertOk();
        unset($this->providerSessions['sess_A']);
        $this->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
        $this->provider('user_A', $u->email, 'sess_B');
        $this->postJson('/clerk/exchange', [], $this->signed('user_A', 'sess_B'))->assertOk();
        $u->update(['school_id' => $b->id]);
        $this->get('/dashboard')->assertRedirect('/login');
        $this->assertGuest();
    }
    public function test_transient_provider_failures_deny_requests_without_revoking_and_recover(): void
    {
        $school = $this->school('A');
        $student = $this->actor($school, 'student', 'Student');
        ClerkIdentityLink::create(['user_id' => $student->id, 'issuer' => $this->issuer, 'subject' => 'user_A',
            'identity_key' => ClerkIdentityLink::keyFor($this->issuer, 'user_A')]);
        $this->provider('user_A', $student->email, 'sess_A');
        $this->postJson('/clerk/exchange', [], $this->signed('user_A', 'sess_A'))->assertOk();
        $grant = ClerkSessionGrant::firstOrFail();

        foreach ([[429, ['Retry-After' => '17']], [503], 'connection'] as $failure) {
            $this->providerFailures['sess_A'] = $failure;
            $response = $this->getJson('/dashboard')->assertStatus(503);
            $response->assertHeader('Retry-After', is_array($failure) && $failure[0] === 429 ? '17' : '10');
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
            // The write never reaches the controller, even with valid local credentials.
            $this->postJson('/clerk/disconnect', ['password' => 'SyntheticPassword123'])->assertStatus(503);
            $this->assertNull(ClerkIdentityLink::firstOrFail()->revoked_at);
            $this->assertNull($grant->fresh()->revoked_at);
            $this->assertAuthenticatedAs($student);
            unset($this->providerFailures['sess_A']);
            $this->get('/dashboard')->assertRedirect('/student');
        }

        // A definitive identity mismatch remains fail-closed and revokes the grant.
        $this->providerSessions['sess_A']['user_id'] = 'user_other';
        $this->getJson('/dashboard')->assertUnauthorized();
        $this->assertGuest();
        $this->assertNotNull($grant->fresh()->revoked_at);
    }

    public function test_local_logout_and_password_login_work_during_provider_outage(): void
    {
        $school = $this->school('A');
        $student = $this->actor($school, 'student', 'Student');
        ClerkIdentityLink::create(['user_id' => $student->id, 'issuer' => $this->issuer, 'subject' => 'user_A',
            'identity_key' => ClerkIdentityLink::keyFor($this->issuer, 'user_A')]);
        $this->provider('user_A', $student->email, 'sess_A');
        $this->postJson('/clerk/exchange', [], $this->signed('user_A', 'sess_A'))->assertOk();
        $this->providerFailures['sess_A'] = [503];
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
        $this->assertNotNull(ClerkSessionGrant::firstOrFail()->revoked_at);
        $calls = count(Http::recorded());
        $this->post('/login', ['email' => $student->email, 'password' => 'SyntheticPassword123'])->assertRedirect();
        $this->get('/dashboard')->assertRedirect('/student');
        $this->assertAuthenticatedAs($student);
        $this->assertCount($calls, Http::recorded());
    }
}
