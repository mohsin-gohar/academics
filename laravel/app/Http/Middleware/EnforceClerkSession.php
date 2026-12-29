<?php

namespace App\Http\Middleware;

use App\Models\{ClerkIdentityLink, ClerkSessionGrant};
use App\Services\{ClerkAuthentication, ClerkProviderUnavailable};
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

class EnforceClerkSession
{
    public function __construct(private ClerkAuthentication $clerk) {}

    public function handle(Request $request, Closure $next)
    {
        $clerk = $this->clerk;
        $context = $request->session()->get('clerk_auth');
        if ($context === null) {
            return $next($request); // Existing local password sessions are unaffected.
        }
        $grant = null;
        try {
            if (! $clerk->configured() || ! Auth::check() || ! is_array($context)
                || ($context['issuer'] ?? null) !== config('clerk.issuer')
                || ! array_key_exists('school_id', $context) || $context['school_id'] !== Auth::user()->school_id
                || ($context['role'] ?? null) !== Auth::user()->role
                || ! is_string($context['sid'] ?? null) || ! is_string($context['subject'] ?? null)) {
                throw new RuntimeException('Clerk session unavailable.');
            }
            $identity = ClerkIdentityLink::where('user_id', Auth::id())->whereKey($context['identity_id'] ?? 0)
                ->whereNull('revoked_at')->firstOrFail();
            if ($identity->issuer !== $context['issuer'] || $identity->subject !== $context['subject']) {
                throw new RuntimeException('Clerk identity revoked.');
            }
            $grant = ClerkSessionGrant::where('clerk_identity_link_id', $identity->id)
                ->whereKey($context['grant_id'] ?? 0)->whereNull('revoked_at')->firstOrFail();
            if (! hash_equals($grant->session_key, ClerkSessionGrant::keyFor($context['issuer'], $context['sid']))
                || $grant->expires_at->isPast()) {
                throw new RuntimeException('Clerk session expired.');
            }
            // Provider-side logout/revocation is checked on each protected ERP request.
            $clerk->sessionExpiry($context['sid'], $context['subject']);
        } catch (ClerkProviderUnavailable $unavailable) {
            // No protected action is authorized by an unavailable provider.
            // A CSRF-protected explicit logout is the sole exception: it only
            // revokes local access, and reports if provider sign-out fails.
            if ($request->isMethod('POST') && $request->routeIs('logout')) {
                return $next($request);
            }
            $message = 'Authentication verification is temporarily unavailable. Your request was not processed. Try again later.';
            $headers = ['Retry-After' => (string) $unavailable->retryAfter];
            return $request->expectsJson()
                ? response()->json(['message' => $message], 503, $headers)
                : response($message, 503, $headers + ['Content-Type' => 'text/plain; charset=UTF-8']);
        } catch (\Throwable) {
            if ($grant) {
                try {
                    $grant->update(['revoked_at' => now()]);
                } catch (\Throwable) {
                    // Even when persistence fails, do not permit a local session.
                }
            }
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return $request->expectsJson()
                ? response()->json(['message' => 'Clerk session ended or could not be verified.'], 401)
                : redirect()->route('login')->withErrors(['email' => 'Clerk session ended or could not be verified. Sign in again.']);
        }
        return $next($request);
    }
}
