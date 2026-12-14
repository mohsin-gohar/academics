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
        $maxAttempts = config('auth.limiter.max_attempts', 5);
        $decayMinutes = config('auth.limiter.decay_minutes', 15);

        if (RateLimiter::tooManyAttempts("login:{$throttleKey}", $maxAttempts)) {
            $seconds = RateLimiter::availableIn("login:{$throttleKey}");
            throw ValidationException::withMessages([
                'email' => __("Too many login attempts. Please try again in {$seconds} seconds."),
            ]);
        }

        if (! Auth::attempt(['email' => $email, 'password' => $password, 'is_active' => 1], $request->boolean('remember'))) {
            RateLimiter::hit("login:{$throttleKey}", $decayMinutes * 60);
            throw ValidationException::withMessages([
                'email' => __('The provided credentials are incorrect or your account is inactive.'),
            ]);
        }

        RateLimiter::clear("login:{$throttleKey}");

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
