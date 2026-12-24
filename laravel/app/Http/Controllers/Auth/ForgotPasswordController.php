<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Password;

class ForgotPasswordController extends Controller
{
    public function create()
    {
        return view('auth.forgot-password');
    }

    public function store(ForgotPasswordRequest $request): RedirectResponse
    {
        if (! config('mail.enabled')) {
            return back()->with('status', 'Email recovery is unavailable. Contact your school administrator.');
        }
        Password::sendResetLink(
            array_merge($request->only('email'), ['is_active' => 1])
        );

        // Enumeration-safe response: the broker result is deliberately not
        // surfaced. Whether or not the email exists (or the broker throttled
        // the send), the visitor sees the same generic confirmation, so the
        // endpoint cannot be used to discover which addresses are registered.
        return back()->with(
            'status',
            __('If an account exists for that email address, a password reset link has been sent.')
        )->with('success', 'If an active account exists, a password reset link has been sent.');
    }
}
