<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(): View
    {
        $user = Auth::user();
        return view('profile.edit', compact('user'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $changing = $user->must_change_password || $request->filled('password') || $request->input('email') !== $user->email;
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email,' . $user->id],
            'current_password' => [$changing ? 'required' : 'nullable', 'current_password'],
            'password' => [$user->must_change_password ? 'required' : 'nullable', 'string', 'max:72',
                'different:current_password', 'confirmed', Password::min(10)],
        ]);

        $payload = [
            'full_name' => $data['full_name'],
            'email' => $data['email'],
        ];

        if (! empty($data['password'])) {
            $payload['password'] = Hash::make($data['password']);
        }

        if ($changing) {
            $payload['session_version'] = \Illuminate\Support\Str::random(20);
            $payload['remember_token'] = \Illuminate\Support\Str::random(60);
        }
        if (! empty($data['password'])) {
            $payload['must_change_password'] = false;
        }
        $user->forceFill($payload)->save();
        if ($changing) {
            $request->session()->regenerate();
            $request->session()->put('auth_version', $user->session_version);
        }

        return back()->with('success', 'Profile updated successfully.');
    }
}
