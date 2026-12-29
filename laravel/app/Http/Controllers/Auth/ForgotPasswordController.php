<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class ForgotPasswordController extends Controller
{
    public function create()
    {
        return view('auth.forgot-password', ['demoMode' => config('app.academics_demo') === true]);
    }

    public function store(ForgotPasswordRequest $request): RedirectResponse
    {
        if (config('app.academics_demo') === true) {
            return redirect()->route('password.request')->withErrors(['email' => 'Email password recovery is unavailable in this demo. Existing accounts can sign in with their current password.']);
        }

        try {
            Password::sendResetLink(array_merge($request->only('email'), ['is_active' => 1]));
        } catch (TransportExceptionInterface|\InvalidArgumentException) {
            // Do not disclose a delivery failure for one address or log PII/credentials.
            Log::warning('Password recovery email transport unavailable.');
        }

        return back()->with('success', 'If an active account exists and email delivery is available, a password reset link will arrive.');
    }
}
