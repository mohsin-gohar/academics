<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $email = $request->validated('email');
        $password = $request->validated('password');

        // Throttle per email+IP pair, plus a per-IP counter so an attacker
        // cannot stuff credentials across many accounts from one address (B10).
        $throttleKey = 'login:' . Str::transliterate(Str::lower($email)) . '|' . $request->ip();
        $ipThrottleKey = 'login-ip:' . $request->ip();
        $maxAttempts = config('auth.limiter.max_attempts', 5);
        $ipMaxAttempts = config('auth.limiter.ip_max_attempts', 30);
        $decayMinutes = config('auth.limiter.decay_minutes', 15);
        $lockoutMessage = __('Too many login attempts. Please try again later.');

        if (RateLimiter::tooManyAttempts($throttleKey, $maxAttempts)
            || RateLimiter::tooManyAttempts($ipThrottleKey, $ipMaxAttempts)) {
            throw ValidationException::withMessages([
                'email' => $lockoutMessage,
            ]);
        }

        if (! Auth::attempt(['email' => $email, 'password' => $password, 'is_active' => 1], $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, $decayMinutes * 60);
            RateLimiter::hit($ipThrottleKey, $decayMinutes * 60);
            throw ValidationException::withMessages([
                'email' => __('The provided credentials are incorrect or your account is inactive.'),
            ]);
        }

        RateLimiter::clear($throttleKey);
        RateLimiter::clear($ipThrottleKey);

        $request->session()->regenerate();

        $user = Auth::user();
        // Pin the user's current session_version into this session so
        // EnforceSession can detect version bumps made by password resets
        // performed from other sessions.
        $request->session()->put('session_version', (int) ($user->session_version ?? 0));

        // Enforce school context for school-scoped roles.
        if (! $user->isSuperAdmin() && ! $user->school_id) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            throw ValidationException::withMessages([
                'email' => __('Your account is not associated with a school. Contact the administrator.'),
            ]);
        }

        $request->session()->put('auth_version', (string) $user->session_version);
        $request->session()->put('user_role', $user->role);

        return redirect()->intended(route('dashboard'))
            ->with('success', __('Welcome back, :name.', ['name' => $user->full_name]));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/login')->with('success', __('You have been logged out.'));
    }
}
