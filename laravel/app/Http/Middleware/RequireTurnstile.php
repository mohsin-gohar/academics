<?php

namespace App\Http\Middleware;

use App\Services\TurnstileVerification;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequireTurnstile
{
    public function __construct(private readonly TurnstileVerification $verification)
    {
    }

    public function handle(Request $request, Closure $next, string $action): Response
    {
        // Preserve the deliberately disabled email workflow in temporary demo mode.
        if (! config('turnstile.enabled') || ($action === 'password-recovery' && config('app.academics_demo') === true)) {
            return $next($request);
        }

        $formRoute = match ($action) {
            'login' => 'login',
            'register' => 'register',
            'contact' => 'public.contact',
            'password-recovery' => 'password.request',
            default => null,
        };
        abort_if($formRoute === null, 403);

        if (! $this->verification->configured()) {
            abort(503, 'Human verification is temporarily unavailable. Please try again later.');
        }

        $body = $request->isJson() ? $request->json()->all() : $request->request->all();
        $token = $body['cf-turnstile-response'] ?? null;
        if (! $this->verification->verify($token, $action)) {
            $message = 'Please complete the human verification and try again.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 403);
            }

            // No password or single-use challenge token is flashed into the session.
            return redirect()->route($formRoute)->withErrors(['human-verification' => $message]);
        }

        // Provider already redeemed this one-time token; do not allow downstream flash/logging.
        $request->request->remove('cf-turnstile-response');
        if ($request->isJson()) {
            $request->json()->remove('cf-turnstile-response');
        }

        return $next($request);
    }
}
