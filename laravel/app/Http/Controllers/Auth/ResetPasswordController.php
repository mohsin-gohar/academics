<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResetPasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;

class ResetPasswordController extends Controller
{
    public function create(Request $request, string $token)
    {
        if (config('app.academics_demo') === true) {
            return redirect()->route('password.request');
        }

        $email = $request->query('email');

        if (! is_string($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            return redirect()->route('password.request')->withErrors(['email' => __('passwords.token')]);
        }

        $user = User::where('email', $email)->where('is_active', true)->first();

        if (! $user || ! Password::broker()->tokenExists($user, $token)) {
            return redirect()->route('password.request')->withErrors(['email' => __('passwords.token')]);
        }

        return response()->view('auth.reset-password', ['token' => $token, 'email' => $email])
            ->header('Referrer-Policy', 'no-referrer')
            ->header('Cache-Control', 'no-store');
    }

    public function store(ResetPasswordRequest $request): RedirectResponse
    {
        if (config('app.academics_demo') === true) {
            return redirect()->route('password.request');
        }

        $status = Password::reset(
            array_merge($request->only('email', 'password', 'password_confirmation', 'token'), ['is_active' => 1]),
            function ($user, $password) {
                DB::transaction(function () use ($user, $password) {
                    $user->forceFill([
                        'password' => Hash::make($password),
                        'remember_token' => Str::random(60),
                        'session_version' => Str::random(20),
                    ])->save();

                    if (config('session.driver') === 'database') {
                        DB::connection(config('session.connection'))
                            ->table(config('session.table', 'sessions'))
                            ->where('user_id', $user->id)
                            ->delete();
                    }
                });
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect('/login')->with('success', __($status))
            : back()->withErrors(['email' => __($status)]);
    }
}
