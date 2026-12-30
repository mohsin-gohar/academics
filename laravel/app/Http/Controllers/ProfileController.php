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

        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email,' . $user->id],
            'current_password' => ['required_with:password', 'nullable', 'current_password:web'],
            'password' => ['nullable', 'confirmed', Password::min(10)],
        ]);

        $payload = [
            'full_name' => $data['full_name'],
            'email' => $data['email'],
        ];

        $passwordChanged = ! empty($data['password']);
        if ($passwordChanged) {
            $payload['password'] = Hash::make($data['password']);
            $payload['session_version'] = \Illuminate\Support\Str::random(20);
            $payload['remember_token'] = null;
        }
        if ($user->email !== $data['email']) {
            $payload['email_verified_at'] = null;
        }

        $user->forceFill($payload)->save();
        if ($passwordChanged) {
            $request->session()->put('auth_version', (string) $user->session_version);
        }
        \App\Models\ActivityLog::create([
            'user_id' => $user->id,
            'action' => $passwordChanged ? 'profile_password_updated' : 'profile_updated',
            'entity_type' => 'User',
            'entity_id' => $user->id,
            'description' => $passwordChanged ? 'Profile and password updated.' : 'Profile updated.',
        ]);

        return back()->with('success', 'Profile updated successfully.');
    }
}
