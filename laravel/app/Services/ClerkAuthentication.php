<?php

namespace App\Services;

use App\Models\User;
use Clerk\Backend\Helpers\Jwks\{AuthenticateRequest, AuthenticateRequestOptions};
use GuzzleHttp\Psr7\Request as PsrRequest;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Authentication only. No Clerk metadata is used as an ERP authorization input. */
class ClerkAuthentication
{
    public function configured(): bool
    {
        if (! config('clerk.enabled')) {
            return false;
        }
        $issuer = config('clerk.issuer');
        $origin = config('clerk.authorized_origin');
        $pk = config('clerk.publishable_key');
        $sk = config('clerk.secret_key');
        $key = $this->publicKey();
        if (! is_string($issuer) || ! preg_match('~^https://[a-z0-9.-]+$~D', $issuer)
            || ! is_string($origin) || ! preg_match('~^https?://[a-z0-9.\-]+(?::[0-9]{1,5})?$~D', $origin)
            || ! is_string($pk) || ! is_string($sk) || ! is_string($key)
            || ! preg_match('~^pk_(test|live)_[A-Za-z0-9_\-]+={0,2}$~D', $pk, $matches)
            || ! str_starts_with($sk, 'sk_'.$matches[1].'_')
            || ! @openssl_pkey_get_public($key)) {
            return false;
        }
        $details = openssl_pkey_get_details(openssl_pkey_get_public($key));
        if (! is_array($details) || ($details['type'] ?? null) !== OPENSSL_KEYTYPE_RSA || ($details['bits'] ?? 0) < 2048) {
            return false;
        }
        $appUrl = rtrim((string) config('app.url'), '/');
        if ($appUrl !== $origin) {
            return false;
        }
        $decoded = base64_decode(strtr(substr($pk, strlen('pk_'.$matches[1].'_')), '-_', '+/'), true);
        if ($decoded === false || ! str_ends_with($decoded, '$') || 'https://'.substr($decoded, 0, -1) !== $issuer) {
            return false;
        }
        if (app()->isProduction() || config('app.env') === 'production') {
            return $matches[1] === 'live' && str_starts_with($origin, 'https://')
                && ! str_ends_with($issuer, '.accounts.dev') && config('clerk.require_staff_mfa');
        }
        return $matches[1] === 'test';
    }

    private function publicKey(): ?string
    {
        $key = config('clerk.jwt_key');
        return is_string($key) && $key !== '' ? str_replace('\\n', "\n", $key) : null;
    }

    /** Return only verified minimal session claims. Reject ambiguous or absent origin/issuer. */
    public function verify(Request $request): array
    {
        if (! $this->configured()) {
            throw new RuntimeException('Clerk is not configured.');
        }
        $origin = config('clerk.authorized_origin');
        $token = $request->bearerToken();
        if (! is_string($token) || strlen($token) > 8192 || $request->header('Origin') !== $origin) {
            throw new RuntimeException('Invalid authentication request.');
        }
        // Pass only the Bearer token, not arbitrary Cookie headers. The
        // official SDK checks the session token category, signature and JWT dates.
        $state = AuthenticateRequest::authenticateRequest(
            new PsrRequest('POST', $origin, ['Authorization' => 'Bearer '.$token]),
            new AuthenticateRequestOptions(jwtKey: $this->publicKey(), authorizedParties: [$origin], clockSkewInMs: 0, acceptsToken: ['session_token'])
        );
        $claims = (array) $state->getPayload();
        $now = time();
        if (! $state->isAuthenticated() || ($claims['iss'] ?? null) !== config('clerk.issuer')
            || ($claims['azp'] ?? null) !== $origin || ! $this->subjectValid($claims['sub'] ?? null)
            || ! $this->sessionIdValid($claims['sid'] ?? null) || ! is_int($claims['exp'] ?? null)
            || ! is_int($claims['iat'] ?? null) || ! is_int($claims['nbf'] ?? null)
            || $claims['exp'] <= $now || $claims['iat'] > $now || $claims['nbf'] > $now
            || $claims['exp'] <= $claims['iat'] || $claims['exp'] - $claims['iat'] > 300
            || isset($claims['act']) || (isset($claims['sts']) && $claims['sts'] !== 'active')) {
            throw new RuntimeException('Invalid Clerk session.');
        }
        return ['issuer' => $claims['iss'], 'subject' => $claims['sub'], 'sid' => $claims['sid'],
            'second_factor' => is_array($claims['fva'] ?? null) && is_int($claims['fva'][1] ?? null) && $claims['fva'][1] >= 0];
    }

    public function requireFactor(User $user, array $claims): void
    {
        if ($user->isStaff() && config('clerk.require_staff_mfa') && ! $claims['second_factor']) {
            throw new RuntimeException('Staff Clerk sign-in requires a verified second factor.');
        }
    }

    /** Provider session must be active, not impersonated, and bound to the exact linked subject. */
    public function sessionExpiry(string $sid, string $subject): int
    {
        if (! $this->configured() || ! $this->sessionIdValid($sid) || ! $this->subjectValid($subject)) {
            throw new RuntimeException('Invalid Clerk session.');
        }
        try {
            $response = $this->api()->get('https://api.clerk.com/v1/sessions/'.$sid);
        } catch (ConnectionException) {
            throw new ClerkProviderUnavailable();
        }
        if (in_array($response->status(), [408, 429], true) || $response->serverError()) {
            // Respect a bounded numeric Retry-After and never retry here.
            $retry = $response->header('Retry-After');
            $seconds = preg_match('/\A[0-9]{1,4}\z/D', $retry) ? max(1, min(3600, (int) $retry)) : 10;
            throw new ClerkProviderUnavailable($seconds);
        }
        $session = $response->successful() ? $response->json() : null;
        if (! is_array($session) || ($session['id'] ?? null) !== $sid || ($session['user_id'] ?? null) !== $subject
            || ($session['status'] ?? null) !== 'active' || isset($session['actor'])
            || ! is_int($session['expire_at'] ?? null) || ! is_int($session['abandon_at'] ?? null)) {
            throw new RuntimeException('Provider session is not active.');
        }
        $expiry = intdiv(min($session['expire_at'], $session['abandon_at']), 1000);
        if ($expiry <= time()) {
            throw new RuntimeException('Provider session expired.');
        }
        return $expiry;
    }

    /** Used for explicit linking and at sign-in; provider emails never auto-select an ERP user. */
    public function requireVerifiedEmail(string $subject, string $expectedEmail): void
    {
        if (! $this->configured() || ! $this->subjectValid($subject)) {
            throw new RuntimeException('Invalid provider identity.');
        }
        try {
            $response = $this->api()->get('https://api.clerk.com/v1/users/'.$subject);
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            throw new ClerkProviderUnavailable('Identity provider is temporarily unreachable.');
        }
        if ($response->status() === 408 || $response->status() === 429 || $response->serverError()) {
            throw new ClerkProviderUnavailable('Identity provider is temporarily unavailable.');
        }
        $user = $response->successful() ? $response->json() : null;
        if (! is_array($user) || ($user['id'] ?? null) !== $subject || ($user['banned'] ?? null) !== false
            || ($user['locked'] ?? null) !== false || ($user['deprovisioned'] ?? false)
            || ! is_string($user['primary_email_address_id'] ?? null) || ! is_array($user['email_addresses'] ?? null)) {
            throw new RuntimeException('Provider account is not eligible.');
        }
        foreach ($user['email_addresses'] as $email) {
            if (is_array($email) && ($email['id'] ?? null) === $user['primary_email_address_id']
                && ($email['verification']['status'] ?? null) === 'verified'
                && is_string($email['email_address'] ?? null)
                && strcasecmp($expectedEmail, $email['email_address']) === 0) {
                return;
            }
        }
        throw new RuntimeException('Provider primary verified email does not match the existing account.');
    }

    public function revoke(string $sid): bool
    {
        if (! $this->configured() || ! $this->sessionIdValid($sid)) {
            return false;
        }
        try {
            $response = $this->api()->post('https://api.clerk.com/v1/sessions/'.$sid.'/revoke');
            return $response->successful() && $response->json('id') === $sid
                && in_array($response->json('status'), ['revoked','ended','expired'], true);
        } catch (\Throwable) {
            return false;
        }
    }

    private function api(): \Illuminate\Http\Client\PendingRequest
    {
        return Http::acceptJson()->withToken((string) config('clerk.secret_key'))
            ->withOptions(['allow_redirects' => false])->connectTimeout(2)->timeout(5);
    }

    private function subjectValid(mixed $value): bool
    {
        return is_string($value) && preg_match('/\Auser_[A-Za-z0-9]{1,100}\z/D', $value) === 1;
    }

    private function sessionIdValid(mixed $value): bool
    {
        return is_string($value) && preg_match('/\Asess_[A-Za-z0-9]{1,100}\z/D', $value) === 1;
    }
}
