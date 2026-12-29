<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

final class TurnstileVerification
{
    public function configured(): bool
    {
        $host = config('turnstile.hostname');
        $expected = parse_url((string) config('app.url'), PHP_URL_HOST);
        $siteKey = config('turnstile.site_key');
        $secret = config('turnstile.secret');

        return is_string($host) && $host !== '' && $host === $expected
            && filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false
            && is_string($siteKey) && preg_match('/\A[A-Za-z0-9_-]{10,200}\z/D', $siteKey) === 1
            && is_string($secret) && preg_match('/\A[A-Za-z0-9_-]{10,200}\z/D', $secret) === 1
            && (! app()->environment('production') || (
                $host !== 'localhost' && ! filter_var($host, FILTER_VALIDATE_IP)
                && str_contains($host, '.') && ! str_starts_with($siteKey, '1x000000000000')
                && ! str_starts_with($siteKey, '2x000000000000') && ! str_starts_with($siteKey, '3x000000000000')
                && ! str_starts_with($secret, '1x000000000000') && ! str_starts_with($secret, '2x000000000000')
                && ! str_starts_with($secret, '3x000000000000')
            ));
    }

    public function verify(mixed $token, string $action): bool
    {
        if (! $this->configured() || ! is_string($token) || trim($token) === '' || strlen($token) > 2048) {
            return false;
        }

        try {
            $response = Http::asForm()->acceptJson()->connectTimeout(3)->timeout(10)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => config('turnstile.secret'),
                    'response' => $token,
                ]);
            if (! $response->successful()) {
                return false;
            }

            $result = $response->json();

            return is_array($result)
                && ($result['success'] ?? null) === true
                && ($result['action'] ?? null) === $action
                && ($result['hostname'] ?? null) === config('turnstile.hostname');
        } catch (\Throwable) {
            // Do not log provider responses, verification tokens, or secrets.
            return false;
        }
    }
}
