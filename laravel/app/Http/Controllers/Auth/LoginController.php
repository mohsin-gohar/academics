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

        $throttleKey = Str::lower($email);
        $ipKey = 'login-ip:'.$request->ip();
        $maxAttempts = config('auth.limiter.max_attempts', 5);
        $decayMinutes = config('auth.limiter.decay_minutes', 15);

        if (RateLimiter::tooManyAttempts("login:{$throttleKey}", $maxAttempts) || RateLimiter::tooManyAttempts($ipKey, 25)) {
            $seconds = max(RateLimiter::availableIn("login:{$throttleKey}"), RateLimiter::availableIn($ipKey));
            throw ValidationException::withMessages([
                'email' => __("Too many login attempts. Please try again in {$seconds} seconds."),
            ]);
        }

        if (! Auth::attempt(['email' => $email, 'password' => $password, 'is_active' => 1], $request->boolean('remember'))) {
            RateLimiter::hit("login:{$throttleKey}", $decayMinutes * 60);
            RateLimiter::hit($ipKey, $decayMinutes * 60);
            throw ValidationException::withMessages([
                'email' => __('The provided credentials are incorrect or your account is inactive.'),
            ]);
        }

        RateLimiter::clear("login:{$throttleKey}");

        $request->session()->forget('clerk_auth');
        $request->session()->regenerate();

        $user = Auth::user();
        // Enforce school context for school-scoped roles.
        if (! $user->isSuperAdmin() && (! $user->school_id || ! $user->school || ! $user->school->isAccessible())) {
            $msg = $user->school && ! $user->school->isAccessible()
                ? __('Your institution account is currently suspended or its trial has expired.')
                : __('Your account is not associated with an active institution. Contact the administrator.');
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            throw ValidationException::withMessages([
                'email' => $msg,
            ]);
        }

        $user->forceFill(['last_login' => now()])->save();

        $request->session()->put('auth_version', (string) $user->session_version);
        $request->session()->put('user_role', $user->role);
        $request->session()->put('school_id', $user->school_id);

        return redirect()->intended(route('dashboard'))
            ->with('success', __('Welcome back, :name.', ['name' => $user->full_name]));
    }
}
